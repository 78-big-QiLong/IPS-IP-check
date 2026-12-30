<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

ini_set('display_errors', '0');
$__fail = static function (string $m): void {
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    echo json_encode(['ok' => false, 'error' => $m], JSON_UNESCAPED_UNICODE);
};
ob_start();
set_error_handler(static function (int $no, string $str, string $file, int $line): bool {
    if (!(error_reporting() & $no) || in_array($no, [E_DEPRECATED, E_NOTICE, E_WARNING, E_USER_WARNING, E_USER_NOTICE, E_USER_DEPRECATED], true)) {
        return true;
    }
    throw new ErrorException($str, 0, $no, $file, $line);
});
set_exception_handler(static function (Throwable $e) use ($__fail): void {
    $__fail(basename($e->getFile()) . ':' . $e->getLine() . ' ' . $e->getMessage());
});
register_shutdown_function(static function () use ($__fail): void {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        $__fail(basename($e['file']) . ':' . $e['line'] . ' ' . $e['message']);
    }
});

require_once __DIR__ . '/../lib/IpAnalyzer.php';
require_once __DIR__ . '/../lib/PurityScorer.php';
require_once __DIR__ . '/../lib/VisitCounter.php';

$dataDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data';
$counter = new VisitCounter($dataDir . DIRECTORY_SEPARATOR . 'counter.json');
$analyzer = new IpAnalyzer($dataDir);

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

// 解析输入负载（POST 携带前端探测到的 IPPure / WebRTC / DNS 数据）
$payload = [];
if ($method === 'POST') {
    $rawBody = file_get_contents('php://input');
    if (is_string($rawBody) && $rawBody !== '' && strlen($rawBody) <= 65536) {
        $decoded = json_decode($rawBody, true);
        if (is_array($decoded)) {
            $payload = $decoded;
        }
    }
}

// 确定目标 IP（优先取前端 ip.sb / ippure 探测到的公网 IP，并严格校验；否则取服务端连接 IP）
$serverClientIp = IpAnalyzer::resolveClientIp();
$targetIp = $serverClientIp;

$ippure = is_array($payload['ippure'] ?? null) ? $payload['ippure'] : null;
if ($ippure !== null && isset($ippure['ip']) && is_string($ippure['ip']) && filter_var($ippure['ip'], FILTER_VALIDATE_IP)) {
    $targetIp = $ippure['ip'];
} elseif (isset($payload['clientIp']) && is_string($payload['clientIp']) && filter_var($payload['clientIp'], FILTER_VALIDATE_IP)) {
    $targetIp = $payload['clientIp'];
}

// 仅在首次初始化请求（或未标记 skipCount）时累加访问量
$skipCount = !empty($payload['skipCount']) || (isset($_GET['skipCount']) && $_GET['skipCount'] === '1');
$visits = $skipCount ? $counter->get() : $counter->incrementAndGet();

// 主 IP 全维度分析
$analysis = $analyzer->analyze($targetIp, $ippure);

// 过滤并查询 WebRTC 公网 IP 地区
$webrtcIps = is_array($payload['webrtcIps'] ?? null) ? $payload['webrtcIps'] : [];
$webrtcGeoList = [];
$seenWebrtc = [];
foreach ($webrtcIps as $wip) {
    if (!is_string($wip)) {
        continue;
    }
    $wip = trim($wip);
    if (isset($seenWebrtc[$wip]) || count($webrtcGeoList) >= 8) {
        continue;
    }
    if (filter_var($wip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        $seenWebrtc[$wip] = true;
        $webrtcGeoList[] = $analyzer->lookupQuickGeo($wip);
    }
}

// 过滤并查询 DNS 出口 IP 地区
$dnsIps = is_array($payload['dnsIps'] ?? null) ? $payload['dnsIps'] : [];
$dnsGeoList = [];
$seenDns = [];
foreach ($dnsIps as $dip) {
    if (!is_string($dip)) {
        continue;
    }
    $dip = trim($dip);
    if (isset($seenDns[$dip]) || count($dnsGeoList) >= 16) {
        continue;
    }
    if (filter_var($dip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        $seenDns[$dip] = true;
        $dnsGeoList[] = $analyzer->lookupQuickGeo($dip);
    }
}

// 计算纯净度评分
$purity = PurityScorer::evaluate($analysis, $webrtcGeoList, $dnsGeoList);

echo json_encode([
    'ok'             => true,
    'timestamp'      => gmdate('c'),
    'visits'         => $visits,
    'serverClientIp' => $serverClientIp,
    'databases'      => $analyzer->getLoadedDatabases(),
    'analysis'       => $analysis,
    'webrtc'         => [
        'publicIps' => $webrtcGeoList,
        'mismatch'  => $purity['breakdown']['webrtcMismatch'],
    ],
    'dns'            => [
        'resolvers'    => $dnsGeoList,
        'baseRegion'   => $purity['breakdown']['dnsBaseRegion'],
        'outlierCount' => $purity['breakdown']['dnsOutlierCount'],
    ],
    'purity'         => $purity,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
