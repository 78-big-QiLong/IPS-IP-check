<?php
declare(strict_types=1);

/**
 * 安全出站 HTTPS 客户端（PHP 8.1+ 兼容）
 * 强制 HTTPS + TLS 1.3 + 严格证书校验（Fail-Closed）
 */
final class SecureHttpClient
{
    private const USER_AGENT = 'ip-check-env-inspector/1.0 (+https://example.com)';

    /**
     * @return array{status: int, body: string, effectiveUrl: string}|null
     */
    public static function getJson(string $url, int $timeoutSec = 4, bool $followRedirect = true): ?array
    {
        if (!str_starts_with($url, 'https://')) {
            throw new InvalidArgumentException('Fail-Closed: Only HTTPS outbound URLs are permitted.');
        }

        if (!function_exists('curl_init')) {
            return null;
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => $followRedirect,
            CURLOPT_MAXREDIRS      => 4,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSLVERSION     => defined('CURL_SSLVERSION_TLSv1_3') ? CURL_SSLVERSION_TLSv1_3 : 7,
            CURLOPT_CONNECTTIMEOUT => min(3, $timeoutSec),
            CURLOPT_TIMEOUT        => $timeoutSec,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json, application/rdap+json',
                'User-Agent: ' . self::USER_AGENT,
            ],
        ];

        curl_setopt_array($ch, $opts);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $effectiveUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);

        if (!is_string($body) || $status < 200 || $status >= 300) {
            return null;
        }

        return [
            'status'       => $status,
            'body'         => $body,
            'effectiveUrl' => $effectiveUrl,
        ];
    }
}
