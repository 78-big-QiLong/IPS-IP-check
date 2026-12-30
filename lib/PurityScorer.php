<?php
declare(strict_types=1);

/**
 * IP 纯净度评分引擎（严格按约定公式）
 * - 正向得分：
 *   - 住宅 / 移动网络 IP：+80（特例 8.8.8.8 按住宅 IP 计 +80）
 *   - 原生 IP：+50
 *   - 广播 IP：+0；机房 IP（除 8.8.8.8）：+0
 * - 封顶与扣分顺序：
 *   1) 基础分 = min(100, 类型分 + 原生分)
 *   2) WebRTC 地区与 IP 不符：-10
 *   3) DNS 泄露不同地区取最多为基准，其他异类每条：-1
 *   4) 最终分 = max(0, 基础分 - WebRTC扣分 - DNS扣分)
 * - 风险等级：
 *   >89 极度纯净 | >79 纯净 | >49 普通 | >39 中风险 | <=39 高风险
 */
final class PurityScorer
{
    /**
     * @param array<string, mixed> $analysis IpAnalyzer::analyze() 输出
     * @param list<array<string, mixed>> $webrtcGeoList WebRTC 探测到的公网 IP 地理列表
     * @param list<array<string, mixed>> $dnsGeoList DNS 探测到的递归出口 IP 地理列表
     * @return array<string, mixed>
     */
    public static function evaluate(array $analysis, array $webrtcGeoList, array $dnsGeoList): array
    {
        $ip = (string)($analysis['ip'] ?? '');
        $geoCountry = strtoupper((string)($analysis['geo']['countryCode'] ?? ''));
        $isNative = (bool)($analysis['attributes']['isNative'] ?? false);
        $isResidential = (bool)($analysis['attributes']['isResidential'] ?? false);
        $isNonprofitRes = (bool)($analysis['attributes']['isNonprofitResidential'] ?? false);
        $isCloudNative60 = (bool)($analysis['attributes']['isCloudNative60'] ?? false);
        $isGoogleDns = ($ip === '8.8.8.8');

        // 1. 正向分（住宅/移动/非营利住宅级/8.8.8.8 为 +80；32 家指定云厂商原生 IP 为 +60，其余原生为 +50）
        $typeScore = ($isResidential || $isGoogleDns || $isNonprofitRes) ? 80 : 0;
        $nativeScore = $isNative
            ? (($isCloudNative60 && !$isGoogleDns && !$isResidential && !$isNonprofitRes) ? 60 : 50)
            : 0;
        $rawPositive = $typeScore + $nativeScore;
        $cappedBase = min(100, $rawPositive);

        // 2. WebRTC 扣分判定
        $webrtcMismatch = false;
        $webrtcPenalty = 0;
        if ($geoCountry !== '' && $webrtcGeoList !== []) {
            foreach ($webrtcGeoList as $w) {
                $wcc = strtoupper((string)($w['countryCode'] ?? ''));
                if ($wcc !== '' && $wcc !== $geoCountry) {
                    $webrtcMismatch = true;
                    break;
                }
            }
        }
        if ($webrtcMismatch) {
            $webrtcPenalty = 10;
        }

        // 3. DNS 泄露异类扣分判定（取出现次数最多的地区为基准，其他异类每条 -1）
        $dnsBaseRegion = '';
        $dnsOutlierCount = 0;
        $dnsPenalty = 0;
        $regionCounts = [];
        $validDns = [];
        foreach ($dnsGeoList as $d) {
            $locKey = (string)($d['locationKey'] ?? 'UNKNOWN');
            if ($locKey === 'UNKNOWN' || $locKey === '') {
                continue;
            }
            $validDns[] = $d;
            $regionCounts[$locKey] = ($regionCounts[$locKey] ?? 0) + 1;
        }

        if ($regionCounts !== []) {
            arsort($regionCounts);
            $dnsBaseRegion = (string)array_key_first($regionCounts);
            $baseCount = $regionCounts[$dnsBaseRegion];
            $dnsOutlierCount = max(0, count($validDns) - $baseCount);
            $dnsPenalty = $dnsOutlierCount;
        }

        // 4. 最终得分与分级
        $finalScore = max(0, $cappedBase - $webrtcPenalty - $dnsPenalty);
        [$level, $levelCode] = self::classify($finalScore);

        return [
            'score'      => $finalScore,
            'level'      => $level,
            'levelCode'  => $levelCode,
            'breakdown'  => [
                'typeScore'       => $typeScore,
                'nativeScore'     => $nativeScore,
                'rawPositive'     => $rawPositive,
                'cappedBase'      => $cappedBase,
                'webrtcPenalty'   => $webrtcPenalty,
                'webrtcMismatch'  => $webrtcMismatch,
                'dnsPenalty'      => $dnsPenalty,
                'dnsBaseRegion'   => $dnsBaseRegion,
                'dnsOutlierCount' => $dnsOutlierCount,
            ],
        ];
    }

    /** @return array{0: string, 1: string} */
    private static function classify(int $score): array
    {
        if ($score > 89) {
            return ['极度纯净', 'ultra'];
        }
        if ($score > 79) {
            return ['纯净', 'clean'];
        }
        if ($score > 49) {
            return ['普通', 'normal'];
        }
        if ($score > 39) {
            return ['中风险', 'medium'];
        }
        return ['高风险', 'high'];
    }
}
