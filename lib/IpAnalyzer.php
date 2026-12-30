<?php
declare(strict_types=1);

require_once __DIR__ . '/MmdbReader.php';
require_once __DIR__ . '/Ip2RegionReader.php';
require_once __DIR__ . '/AsnInfoReader.php';
require_once __DIR__ . '/SecureHttpClient.php';

/**
 * 多源互补 IP 环境分析器
 * 数据源优先级与互补：
 * 1. 本地 IP2PROXY-LITE-PX10.MMDB（代理/机房/住宅/ISP/地理）
 * 2. 本地 IP2LOCATION-LITE-ASN.MMDB（ASN/组织/CIDR）
 * 3. 可选本地 GeoLite2-City.mmdb / ip2region.xdb（放入 data/ 自动启用）
 * 4. 在线 api.ip.sb/geoip/{ip}（TLS 1.3 精细全球城市/经纬度/时区/ASN）
 * 5. 在线 rdap.org/ip/{ip}（TLS 1.3 RIR 注册机构与注册国家）
 * 6. 前端直连 my.ippure.com/v1/info 传入数据（风险分/是否原生/是否住宅）
 */
final class IpAnalyzer
{
    /** @var list<string> 非营利性组织住宅级特例（标记“住宅级”，按 +80 分计） */
    private const NONPROFIT_RES_ASNS = ['46997', '401720'];

    /** @var list<string> 指定云/CDN/机房厂商 ASN（原生 IP 按 +60 分计） */
    private const CLOUD_NATIVE_60_ASNS = [
        '16509', '14618', '15169', '8075', '31898', '36351',
        '45102', '37963', '45090', '132203', '55990',
        '14061', '20473', '63949', '16276', '24940', '51167', '141995',
        '12876', '28753', '7203', '9370', '15395',
        '9009', '212238', '21859', '25820', '7489', '3223',
        '13335', '54113', '20940',
    ];

    private ?MmdbReader $px10 = null;
    private ?MmdbReader $asnDb = null;
    private ?MmdbReader $geoLite = null;
    private ?Ip2RegionReader $ip2region = null;
    private ?AsnInfoReader $asnInfo = null;

    /** @var array<string, array<string, mixed>> 进程内去重缓存 */
    private array $geoCache = [];

    private string $cacheDir = '';

    public function __construct(string $dataDir)
    {
        $this->cacheDir = $dataDir . DIRECTORY_SEPARATOR . 'cache';
        $px10Path = $dataDir . DIRECTORY_SEPARATOR . 'IP2PROXY-LITE-PX10.MMDB';
        if (is_readable($px10Path)) {
            try { $this->px10 = new MmdbReader($px10Path); } catch (Throwable) {}
        }

        $asnPath = $dataDir . DIRECTORY_SEPARATOR . 'IP2LOCATION-LITE-ASN.MMDB';
        if (is_readable($asnPath)) {
            try { $this->asnDb = new MmdbReader($asnPath); } catch (Throwable) {}
        }

        $geoLitePath = $dataDir . DIRECTORY_SEPARATOR . 'GeoLite2-City.mmdb';
        if (is_readable($geoLitePath)) {
            try { $this->geoLite = new MmdbReader($geoLitePath); } catch (Throwable) {}
        }

        $xdbPath = $dataDir . DIRECTORY_SEPARATOR . 'ip2region.xdb';
        if (is_readable($xdbPath)) {
            try { $this->ip2region = new Ip2RegionReader($xdbPath); } catch (Throwable) {}
        }

        $asCsvPath = $dataDir . DIRECTORY_SEPARATOR . 'as.csv';
        if (is_readable($asCsvPath)) {
            try { $this->asnInfo = new AsnInfoReader($asCsvPath); } catch (Throwable) {}
        }
    }

    /** 获取当前已加载的本地数据库状态 */
    public function getLoadedDatabases(): array
    {
        return [
            'px10'      => $this->px10 !== null,
            'asn'       => $this->asnDb !== null,
            'asnInfo'   => $this->asnInfo !== null,
            'geolite2'  => $this->geoLite !== null,
            'ip2region' => $this->ip2region !== null,
        ];
    }

    /**
     * 安全提取访问者真实 IP（防伪造与注入）
     */
    public static function resolveClientIp(): string
    {
        $candidates = [
            $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
            $_SERVER['HTTP_X_REAL_IP'] ?? '',
            $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '',
            $_SERVER['REMOTE_ADDR'] ?? '',
        ];

        foreach ($candidates as $raw) {
            if (!is_string($raw) || $raw === '') {
                continue;
            }
            $parts = explode(',', $raw);
            foreach ($parts as $part) {
                $ip = trim($part);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }

        $fallback = trim((string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
        return filter_var($fallback, FILTER_VALIDATE_IP) ? $fallback : '127.0.0.1';
    }

    /**
     * 对目标 IP 执行全维度分析
     * @param array<string, mixed>|null $ippureData 前端直连 my.ippure.com/v1/info 提供的 JSON
     * @return array<string, mixed>
     */
    public function analyze(string $ip, ?array $ippureData = null): array
    {
        $isPublic = (bool)filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        $ipVersion = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? 'IPv6' : 'IPv4';

        $px = $this->px10?->get($ip) ?? [];
        $asnRec = $this->asnDb?->get($ip) ?? [];
        $geoLiteRec = $this->geoLite?->get($ip) ?? [];
        $xdbRaw = $this->ip2region?->search($ip);

        $ipsb = $isPublic ? $this->fetchIpSbGeo($ip) : [];
        $rdap = $isPublic ? $this->fetchRdapRegistration($ip) : [];

        // 1. 精细地理位置融合（优先 GeoLite2 -> ip.sb -> ippure -> PX10）
        $countryCode = $this->firstNonEmpty([
            $geoLiteRec['country']['iso_code'] ?? null,
            $ipsb['country_code'] ?? null,
            $ippureData['countryCode'] ?? null,
            $this->cleanDash($px['country_code'] ?? null),
        ]);

        $country = $this->firstNonEmpty([
            $geoLiteRec['country']['names']['zh-CN'] ?? ($geoLiteRec['country']['names']['en'] ?? null),
            $ipsb['country'] ?? null,
            $ippureData['country'] ?? null,
            $this->cleanDash($px['country_name'] ?? null),
        ]);

        $region = $this->firstNonEmpty([
            $geoLiteRec['subdivisions'][0]['names']['zh-CN'] ?? ($geoLiteRec['subdivisions'][0]['names']['en'] ?? null),
            $ipsb['region'] ?? null,
            $ippureData['region'] ?? null,
            $this->cleanDash($px['region_name'] ?? null),
        ]);

        $city = $this->firstNonEmpty([
            $geoLiteRec['city']['names']['zh-CN'] ?? ($geoLiteRec['city']['names']['en'] ?? null),
            $ipsb['city'] ?? null,
            $ippureData['city'] ?? null,
            $this->cleanDash($px['city_name'] ?? null),
        ]);

        // ip2region.xdb 文本补充（格式：国家|区域|省份|城市|ISP）
        $xdbDetail = null;
        if (is_string($xdbRaw) && $xdbRaw !== '') {
            $xdbDetail = $xdbRaw;
            $seg = explode('|', $xdbRaw);
            if ($region === '' && isset($seg[2]) && $seg[2] !== '0') {
                $region = $seg[2];
            }
            if ($city === '' && isset($seg[3]) && $seg[3] !== '0') {
                $city = $seg[3];
            }
        }

        $latitude = $geoLiteRec['location']['latitude']
            ?? $ipsb['latitude']
            ?? ($ippureData['latitude'] ?? null);
        $longitude = $geoLiteRec['location']['longitude']
            ?? $ipsb['longitude']
            ?? ($ippureData['longitude'] ?? null);
        $timezone = $this->firstNonEmpty([
            $geoLiteRec['location']['time_zone'] ?? null,
            $ipsb['timezone'] ?? null,
            $ippureData['timezone'] ?? null,
        ]);
        $postalCode = $this->firstNonEmpty([
            $geoLiteRec['postal']['code'] ?? null,
            $ipsb['postal_code'] ?? null,
            $ippureData['postalCode'] ?? null,
        ]);

        // 2. ASN / ISP / 组织信息（同时兼容 IP2Location 与 MaxMind GeoLite2-ASN 键名）
        $asnRaw = $this->firstNonEmpty([
            isset($asnRec['autonomous_system_number']) ? (string)$asnRec['autonomous_system_number'] : null,
            isset($asnRec['asn']) && $asnRec['asn'] !== '-' ? (string)$asnRec['asn'] : null,
            isset($ipsb['asn']) ? (string)$ipsb['asn'] : null,
            isset($ippureData['asn']) ? (string)$ippureData['asn'] : null,
            $this->cleanDash($px['asn'] ?? null),
        ]);
        $asnNumber = ltrim($asnRaw, 'ASas ');
        $asnCsvRec = ($asnNumber !== '' && $this->asnInfo !== null) ? $this->asnInfo->lookup($asnNumber) : null;

        $asOrg = $this->firstNonEmpty([
            $this->cleanDash($asnRec['autonomous_system_organization'] ?? null),
            $this->cleanDash($asnRec['as'] ?? null),
            $asnCsvRec['description'] ?? null,
            $ipsb['asn_organization'] ?? null,
            $ippureData['asOrganization'] ?? null,
            $this->cleanDash($px['as'] ?? null),
            $ipsb['organization'] ?? null,
        ]);

        $isp = $this->firstNonEmpty([
            $ipsb['isp'] ?? null,
            $this->cleanDash($px['isp'] ?? null),
            $asOrg,
        ]);

        // 3. 代理 / 住宅 / 机房类型综合判定（兼容 IP2Proxy-PX10 与 GeoIP2-Anonymous-IP 布尔字段）
        $proxyFlags = [];
        if (!empty($px['is_tor_exit_node']))      $proxyFlags[] = 'TOR';
        if (!empty($px['is_anonymous_vpn']))      $proxyFlags[] = 'VPN';
        if (!empty($px['is_hosting_provider']))   $proxyFlags[] = 'DCH';
        if (!empty($px['is_public_proxy']))       $proxyFlags[] = 'PUB';
        if (!empty($px['is_anonymous']))          $proxyFlags[] = 'ANON';
        if (!empty($px['is_residential_proxy']))  $proxyFlags[] = 'RES';

        $proxyType = $this->firstNonEmpty([
            $this->cleanDash($px['proxy_type'] ?? null),
            $proxyFlags !== [] ? implode('/', $proxyFlags) : null,
        ]);
        $usageType = $this->cleanDash($px['usage_type'] ?? null);
        $threat = $this->cleanDash($px['threat'] ?? null);
        $provider = $this->cleanDash($px['provider'] ?? null);

        $isGoogleDnsSpecial = ($ip === '8.8.8.8');
        $isNonprofitRes = in_array($asnNumber, self::NONPROFIT_RES_ASNS, true);
        $isCloudNative60 = in_array($asnNumber, self::CLOUD_NATIVE_60_ASNS, true);

        $orgSignals = trim(implode(' ', array_filter([
            $asnCsvRec['handle'] ?? '',
            $asnCsvRec['description'] ?? '',
            $asOrg,
            $isp,
            $rdap['name'] ?? '',
        ])));
        $isResidential = $this->determineIsResidential(
            $ip,
            $asnNumber,
            $ippureData,
            $proxyType,
            $proxyFlags,
            $usageType,
            $orgSignals
        );

        // 4. 注册地 RIR 与原生/广播判定（RDAP 缺失时回退本地 as.csv 国家代码）
        $rirName = $rdap['rir'] ?? '';
        $regCountry = strtoupper($this->firstNonEmpty([
            $rdap['country'] ?? null,
            $asnCsvRec['countryCode'] ?? null,
        ]));
        $geoCountry = strtoupper($countryCode);

        $isNative = $this->determineIsNative($regCountry, $geoCountry, $ippureData);

        $sourcesUsed = [];
        if ($px !== []) $sourcesUsed[] = 'IP2Proxy-PX10';
        if ($asnRec !== []) $sourcesUsed[] = 'IP2Location-ASN';
        if ($asnCsvRec !== null) $sourcesUsed[] = 'as.csv';
        if ($geoLiteRec !== []) $sourcesUsed[] = 'GeoLite2-City';
        if ($xdbDetail !== null) $sourcesUsed[] = 'ip2region';
        if ($ipsb !== []) $sourcesUsed[] = 'ip.sb';
        if ($rdap !== []) $sourcesUsed[] = 'RDAP';
        if (is_array($ippureData) && $ippureData !== []) $sourcesUsed[] = 'IPPure';

        return [
            'ip'                 => $ip,
            'ipVersion'          => $ipVersion,
            'isPublic'           => $isPublic,
            'geo'                => [
                'countryCode' => $geoCountry,
                'country'     => $country,
                'region'      => $region,
                'city'        => $city,
                'postalCode'  => $postalCode,
                'timezone'    => $timezone,
                'latitude'    => $latitude !== null ? (float)$latitude : null,
                'longitude'   => $longitude !== null ? (float)$longitude : null,
                'xdbRaw'      => $xdbDetail,
            ],
            'registration'       => [
                'rir'         => $rirName !== '' ? $rirName : '未知',
                'countryCode' => $regCountry !== '' ? $regCountry : '未知',
                'cidr'        => $this->firstNonEmpty([$rdap['cidr'] ?? null, $this->cleanDash($asnRec['cidr'] ?? null)]),
                'networkName' => $rdap['name'] ?? '',
            ],
            'network'            => [
                'asn'             => $asnNumber !== '' ? 'AS' . ltrim($asnNumber, 'ASas') : '',
                'asOrganization'  => $asOrg,
                'isp'             => $isp,
                'proxyType'       => $proxyType,
                'usageType'       => $usageType,
                'threat'          => $threat,
                'provider'        => $provider,
                'fraudScore'      => isset($ippureData['fraudScore']) ? (int)$ippureData['fraudScore'] : null,
            ],
            'attributes'         => [
                'isNative'               => $isNative,
                'nativeLabel'            => $isNative ? '原生 IP' : '广播 IP',
                'isResidential'          => $isResidential,
                'isNonprofitResidential' => $isNonprofitRes,
                'isCloudNative60'        => $isCloudNative60,
                'isGoogleDnsSpecial'     => $isGoogleDnsSpecial,
                'typeNote'               => $isNonprofitRes ? '非营利性组织' : '',
                'typeLabel'              => $isGoogleDnsSpecial
                    ? '机房特例 (按住宅计分)'
                    : ($isNonprofitRes
                        ? '住宅级'
                        : ($isResidential ? '住宅 / 移动网络 IP' : '机房 / 数据中心 IP')),
            ],
            'sources'            => $sourcesUsed,
        ];
    }

    /**
     * 轻量查询任意 IP 的国家/地区（用于 WebRTC 与 DNS 泄露归属比对）
     * @return array{ip: string, countryCode: string, country: string, region: string, city: string, isp: string, locationKey: string}
     */
    public function lookupQuickGeo(string $ip): array
    {
        if (isset($this->geoCache[$ip])) {
            return $this->geoCache[$ip];
        }

        $px = $this->px10?->get($ip) ?? [];
        $geoLiteRec = $this->geoLite?->get($ip) ?? [];
        $asnRec = $this->asnDb?->get($ip) ?? [];

        $cc = $this->firstNonEmpty([
            $geoLiteRec['country']['iso_code'] ?? null,
            $this->cleanDash($px['country_code'] ?? null),
        ]);
        $country = $this->firstNonEmpty([
            $geoLiteRec['country']['names']['zh-CN'] ?? ($geoLiteRec['country']['names']['en'] ?? null),
            $this->cleanDash($px['country_name'] ?? null),
        ]);
        $region = $this->firstNonEmpty([
            $geoLiteRec['subdivisions'][0]['names']['zh-CN'] ?? ($geoLiteRec['subdivisions'][0]['names']['en'] ?? null),
            $this->cleanDash($px['region_name'] ?? null),
        ]);
        $city = $this->firstNonEmpty([
            $geoLiteRec['city']['names']['zh-CN'] ?? ($geoLiteRec['city']['names']['en'] ?? null),
            $this->cleanDash($px['city_name'] ?? null),
        ]);
        $isp = $this->firstNonEmpty([
            $this->cleanDash($px['isp'] ?? null),
            $this->cleanDash($asnRec['autonomous_system_organization'] ?? null),
            $this->cleanDash($asnRec['as'] ?? null),
        ]);

        // 本地库未命中时，补充调用 ip.sb
        if ($cc === '' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            $ipsb = $this->fetchIpSbGeo($ip);
            $cc = (string)($ipsb['country_code'] ?? '');
            $country = (string)($ipsb['country'] ?? $country);
            $region = (string)($ipsb['region'] ?? $region);
            $city = (string)($ipsb['city'] ?? $city);
            $isp = $this->firstNonEmpty([$ipsb['isp'] ?? null, $ipsb['asn_organization'] ?? null, $isp]);
        }

        $cc = strtoupper($cc);
        $locKey = $cc !== '' ? $cc : 'UNKNOWN';

        $res = [
            'ip'          => $ip,
            'countryCode' => $cc,
            'country'     => $country !== '' ? $country : '未知',
            'region'      => $region,
            'city'        => $city,
            'isp'         => $isp,
            'locationKey' => $locKey,
        ];
        $this->geoCache[$ip] = $res;
        return $res;
    }

    /** 上游结果按 IP 文件缓存（降低并发与上游慢响应）；仅缓存非空结果 */
    private function cached(string $key, int $ttl, callable $fn): array
    {
        $f = $this->cacheDir . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.json';
        if (is_file($f) && time() - (int)@filemtime($f) < $ttl) {
            $raw = @file_get_contents($f);
            $d = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($d) && $d) {
                return $d;
            }
        }
        $d = $fn();
        if ($d) {
            if (!is_dir($this->cacheDir)) {
                @mkdir($this->cacheDir, 0750, true);
            }
            @file_put_contents($f, json_encode($d, JSON_UNESCAPED_UNICODE), LOCK_EX);
            if (random_int(1, 50) === 1) {
                foreach (glob($this->cacheDir . DIRECTORY_SEPARATOR . '*.json') ?: [] as $old) {
                    if (time() - (int)@filemtime($old) > 7200) {
                        @unlink($old);
                    }
                }
            }
        }
        return $d;
    }

    /** @return array<string, mixed> */
    private function fetchIpSbGeo(string $ip): array
    {
        return $this->cached('sb:' . $ip, 1800, fn() => $this->fetchIpSbGeoRaw($ip));
    }

    /** @return array<string, mixed> */
    private function fetchIpSbGeoRaw(string $ip): array
    {
        $url = 'https://api.ip.sb/geoip/' . rawurlencode($ip);
        $resp = SecureHttpClient::getJson($url, 3, false);
        if ($resp === null) {
            return [];
        }
        $decoded = json_decode($resp['body'], true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @return array{rir: string, country: string, cidr: string, name: string} */
    private function fetchRdapRegistration(string $ip): array
    {
        return $this->cached('rdap:' . $ip, 3600, fn() => $this->fetchRdapRegistrationRaw($ip));
    }

    /** @return array{rir: string, country: string, cidr: string, name: string} */
    private function fetchRdapRegistrationRaw(string $ip): array
    {
        $url = 'https://rdap.org/ip/' . rawurlencode($ip);
        $resp = SecureHttpClient::getJson($url, 6, true);
        if ($resp === null) {
            return [];
        }
        $decoded = json_decode($resp['body'], true);
        if (!is_array($decoded)) {
            return [];
        }

        $effective = strtolower($resp['effectiveUrl']);
        $rir = 'RIR';
        if (str_contains($effective, 'arin.net')) {
            $rir = 'ARIN';
        } elseif (str_contains($effective, 'ripe.net')) {
            $rir = 'RIPE NCC';
        } elseif (str_contains($effective, 'apnic.net')) {
            $rir = 'APNIC';
        } elseif (str_contains($effective, 'lacnic.net')) {
            $rir = 'LACNIC';
        } elseif (str_contains($effective, 'afrinic.net')) {
            $rir = 'AFRINIC';
        }

        $country = isset($decoded['country']) && is_string($decoded['country']) ? strtoupper(trim($decoded['country'])) : '';
        // ARIN 等 RIR 顶层无 country 字段，回退从 entities[].vcardArray 提取注册国家
        if ($country === '' && isset($decoded['entities']) && is_array($decoded['entities'])) {
            $country = $this->extractRdapCountryFromEntities($decoded['entities']);
        }

        $name = isset($decoded['name']) && is_string($decoded['name']) ? trim($decoded['name']) : '';
        $cidr = '';
        if (isset($decoded['cidr0_cidrs'][0]) && is_array($decoded['cidr0_cidrs'][0])) {
            $c = $decoded['cidr0_cidrs'][0];
            $prefix = $c['v4prefix'] ?? ($c['v6prefix'] ?? '');
            $len = $c['length'] ?? '';
            if ($prefix !== '' && $len !== '') {
                $cidr = "{$prefix}/{$len}";
            }
        }

        return [
            'rir'     => $rir,
            'country' => $country,
            'cidr'    => $cidr,
            'name'    => $name,
        ];
    }

    /** @param list<mixed> $entities */
    private function extractRdapCountryFromEntities(array $entities): string
    {
        // 优先取 role 为 registrant 的实体
        usort($entities, static function (mixed $a, mixed $b): int {
            $ra = is_array($a) && is_array($a['roles'] ?? null) && in_array('registrant', $a['roles'], true) ? 0 : 1;
            $rb = is_array($b) && is_array($b['roles'] ?? null) && in_array('registrant', $b['roles'], true) ? 0 : 1;
            return $ra <=> $rb;
        });

        foreach ($entities as $entity) {
            if (!is_array($entity) || !isset($entity['vcardArray'][1]) || !is_array($entity['vcardArray'][1])) {
                continue;
            }
            foreach ($entity['vcardArray'][1] as $prop) {
                if (!is_array($prop) || ($prop[0] ?? '') !== 'adr') {
                    continue;
                }
                $params = is_array($prop[1] ?? null) ? $prop[1] : [];
                $ccParam = $params['cc'] ?? '';
                if (is_string($ccParam) && preg_match('/^[A-Za-z]{2}$/', trim($ccParam)) === 1) {
                    return strtoupper(trim($ccParam));
                }
                $parts = is_array($prop[3] ?? null) ? $prop[3] : [];
                $structCountry = isset($parts[6]) && is_string($parts[6]) ? trim($parts[6]) : '';
                if ($structCountry !== '') {
                    $mapped = $this->mapCountryNameToIso($structCountry);
                    if ($mapped !== '') {
                        return $mapped;
                    }
                }
                $label = isset($params['label']) && is_string($params['label']) ? trim($params['label']) : '';
                if ($label !== '') {
                    $lines = preg_split('/\r?\n/', $label) ?: [];
                    $lastLine = trim((string)end($lines));
                    $mapped = $this->mapCountryNameToIso($lastLine);
                    if ($mapped !== '') {
                        return $mapped;
                    }
                }
            }
        }
        return '';
    }

    private function mapCountryNameToIso(string $name): string
    {
        $n = strtoupper(trim($name));
        if (preg_match('/^[A-Z]{2}$/', $n) === 1) {
            return $n;
        }
        $map = [
            'UNITED STATES' => 'US', 'UNITED STATES OF AMERICA' => 'US', 'USA' => 'US',
            'JAPAN' => 'JP',
            'HONG KONG' => 'HK', 'HONG KONG SAR' => 'HK',
            'CHINA' => 'CN', 'PEOPLE\'S REPUBLIC OF CHINA' => 'CN',
            'TAIWAN' => 'TW', 'TAIWAN, PROVINCE OF CHINA' => 'TW',
            'MACAO' => 'MO', 'MACAU' => 'MO',
            'SINGAPORE' => 'SG',
            'KOREA, REPUBLIC OF' => 'KR', 'SOUTH KOREA' => 'KR', 'REPUBLIC OF KOREA' => 'KR', 'KOREA' => 'KR',
            'UNITED KINGDOM' => 'GB', 'GREAT BRITAIN' => 'GB', 'UK' => 'GB',
            'GERMANY' => 'DE',
            'FRANCE' => 'FR',
            'NETHERLANDS' => 'NL', 'THE NETHERLANDS' => 'NL',
            'CANADA' => 'CA',
            'AUSTRALIA' => 'AU',
            'NEW ZEALAND' => 'NZ',
            'RUSSIA' => 'RU', 'RUSSIAN FEDERATION' => 'RU',
            'INDIA' => 'IN',
            'INDONESIA' => 'ID',
            'MALAYSIA' => 'MY',
            'THAILAND' => 'TH',
            'VIETNAM' => 'VN', 'VIET NAM' => 'VN',
            'PHILIPPINES' => 'PH',
            'BRAZIL' => 'BR',
            'MEXICO' => 'MX',
            'SWITZERLAND' => 'CH',
            'SWEDEN' => 'SE',
            'NORWAY' => 'NO',
            'FINLAND' => 'FI',
            'DENMARK' => 'DK',
            'IRELAND' => 'IE',
            'ITALY' => 'IT',
            'SPAIN' => 'ES',
            'PORTUGAL' => 'PT',
            'POLAND' => 'PL',
            'CZECHIA' => 'CZ', 'CZECH REPUBLIC' => 'CZ',
            'AUSTRIA' => 'AT',
            'BELGIUM' => 'BE',
            'LUXEMBOURG' => 'LU',
            'UKRAINE' => 'UA',
            'TURKEY' => 'TR', 'TURKIYE' => 'TR',
            'ISRAEL' => 'IL',
            'UNITED ARAB EMIRATES' => 'AE', 'UAE' => 'AE',
            'SAUDI ARABIA' => 'SA',
            'SOUTH AFRICA' => 'ZA',
            'ARGENTINA' => 'AR',
            'CHILE' => 'CL',
            'COLOMBIA' => 'CO',
        ];
        return $map[$n] ?? '';
    }

    /** @param list<string> $proxyFlags */
    private function determineIsResidential(
        string $ip,
        string $asnNumber,
        ?array $ippureData,
        string $proxyType,
        array $proxyFlags,
        string $usageType,
        string $orgText
    ): bool {
        if ($ip === '8.8.8.8' || in_array($asnNumber, self::NONPROFIT_RES_ASNS, true)) {
            return true;
        }

        // 指定 32 家云/CDN/机房厂商一律判为非住宅（原生按 +60 分算，8.8.8.8 已在上方特判）
        if ($asnNumber !== '' && in_array($asnNumber, self::CLOUD_NATIVE_60_ASNS, true)) {
            return false;
        }

        $pt = strtoupper($proxyType);
        $ut = strtoupper($usageType);

        // 1. 匿名/代理/机房布尔与代码标记直接判定为非住宅
        $nonResFlags = ['DCH', 'VPN', 'TOR', 'PUB', 'WEB', 'SES', 'ANON', 'HOSTING'];
        foreach ($nonResFlags as $flag) {
            if (in_array($flag, $proxyFlags, true) || $pt === $flag) {
                return false;
            }
        }

        // 2. 优先采信前端直连 IPPure 的住宅/机房判断（本机自动检测时最准确）
        if (is_array($ippureData) && array_key_exists('isResidential', $ippureData) && is_bool($ippureData['isResidential'])) {
            return $ippureData['isResidential'];
        }

        // 3. IP2Proxy / UsageType 明确分类
        if (str_contains($ut, 'DCH') || str_contains($ut, 'CDN') || str_contains($ut, 'SES') || str_contains($ut, 'RSV')) {
            return false;
        }
        if (in_array('RES', $proxyFlags, true) || $pt === 'RES' || str_contains($ut, 'MOB')) {
            return true;
        }

        // 4. 知名云厂商 / 机房 / CDN ASN 集合（搜索模式零误判）
        $knownDcAsns = [
            '13335', '16509', '14618', '8075', '396982', '45102', '37963',
            '132203', '45090', '14061', '20473', '63949', '24940', '16276', '60068',
            '9009', '212238', '54113', '31898', '51167', '12876', '60781', '174',
            '21859', '36352', '25820', '53667', '46606', '32934', '20940', '16625',
            '19551', '36183', '136907', '55990', '58519', '38365', '23724',
            '46562', '394711', '62567', '398101', '26496', '46606', '133119',
            '9318', '13414', '6185', '2906', '36459', '15133', '54994', '395954',
            '202425', '62240', '40676', '35916', '8100', '199636', '210644', '49505',
        ];
        if ($asnNumber !== '' && in_array($asnNumber, $knownDcAsns, true)) {
            return false;
        }

        // 5. 常见机房 / 云商 / CDN / 托管组织关键词（避免误伤 CHINANET-BACKBONE 等电信骨干家宽）
        $dcPattern = '/(?:^|[\s\-_])(amazon|aws|alibaba|aliyun|tencent|bytedance|volcengine|huawei\s*cloud|baidu\s*cloud|ucloud|google|microsoft|azure|cloudflare|digitalocean|vultr|linode|akamai|fastly|ovh|hetzner|contabo|leaseweb|scaleway|equinix|oracle|choopa|datacamp|m247|zenlayer|cogent|g-?core|sharktech|psychz|quadranet|dmit|it7|bandwagon|colocrossing|racknerd|greencloud|hosthatch|buyvm|frantech|kamatera|ionos|godaddy|namecheap|bluehost|siteground|dreamhost|kinsta|wp\s*engine|hosting|hoster|server|servers|datacenter|data\s*center|colocation|colo|vps|cloud|idc|cdn|proxy|vpn|private\s*relay|icloud)(?:$|[\s\-_,.])/i';
        if ($orgText !== '' && preg_match($dcPattern, $orgText) === 1) {
            return false;
        }

        // 6. 明确家宽 / 移动运营商关键词白名单
        $ispPattern = '/\b(comcast|xfinity|verizon|at&t|att|charter|spectrum|cox|frontier|centurylink|lumen|windstream|altice|optimum|rogers|bell\s*canada|telus|shaw|videotron|t-?mobile|sprint|vodafone|deutsche\s*telekom|telekom|orange|telefonica|movistar|bt\b|british\s*telecom|virgin\s*media|sky\s*broadband|talktalk|free\s*sas|bouygues|sfr|swisscom|kpn|telia|telenor|tpg|telstra|optus|chinanet|china\s*telecom|chinatelecom|china\s*unicom|chinaunicom|china\s*mobile|chinamobile|cmi\b|hkbn|hkt\b|pccw|smartone|3hk|chunghwa|hinet|seednet|fareastone|taiwan\s*mobile|softbank|kddi|ntt\s*docomo|ntt\s*comm|ocn|j:com|plala|so-net|korea\s*telecom|kt\s*corp|sk\s*broadband|lg\s*uplus|singtel|starhub|m1\b|unifi|tm\s*net|maxis|celcom|digi|ais\b|true\s*internet|dtac|pldt|globe\s*telecom|viettel|vnpt|fpt\s*telecom|telkom|indihome|jio|airtel|bsnl|broadband|wireless|mobile|cellular|cable|fiber|fibre|dsl|ftth|residential|telecom|telecommunications|communications)\b/i';
        if ($orgText !== '' && preg_match($ispPattern, $orgText) === 1) {
            return true;
        }

        // 7. 兜底 Fail-Closed：无住宅证据时保守判为非住宅（机房），彻底杜绝未知 IPv4 全判住宅
        return false;
    }

    private function determineIsNative(string $regCountry, string $geoCountry, ?array $ippureData): bool
    {
        // 核心规则：注册地国家与实际工作地（Geo）国家一致即为原生 IP，否则为广播 IP
        if ($regCountry !== '' && $geoCountry !== '') {
            return $regCountry === $geoCountry;
        }

        // RDAP 未取到注册国家时，回退至 IPPure isBroadcast
        if (is_array($ippureData) && array_key_exists('isBroadcast', $ippureData) && is_bool($ippureData['isBroadcast'])) {
            return !$ippureData['isBroadcast'];
        }

        return false;
    }

    private function cleanDash(mixed $val): string
    {
        if (!is_string($val)) {
            return '';
        }
        $v = trim($val);
        return ($v === '' || $v === '-') ? '' : $v;
    }

    /** @param list<mixed> $candidates */
    private function firstNonEmpty(array $candidates): string
    {
        foreach ($candidates as $c) {
            if (is_string($c) && trim($c) !== '' && trim($c) !== '-') {
                return trim($c);
            }
        }
        return '';
    }
}
