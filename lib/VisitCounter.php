<?php
declare(strict_types=1);

/**
 * 零数据库原子访问量计数器（基于 flock 文件锁）
 */
final class VisitCounter
{
    private string $filePath;

    public function __construct(string $filePath)
    {
        $this->filePath = $filePath;
    }

    public function incrementAndGet(): int
    {
        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }

        $fp = @fopen($this->filePath, 'c+b');
        if ($fp === false) {
            return 1;
        }

        try {
            if (!flock($fp, LOCK_EX)) {
                return 1;
            }
            $raw = stream_get_contents($fp);
            $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
            $count = is_array($data) && isset($data['total']) ? (int)$data['total'] : 0;
            $count++;

            $payload = json_encode([
                'total'      => $count,
                'updated_at' => gmdate('c'),
            ], JSON_UNESCAPED_SLASHES);

            rewind($fp);
            ftruncate($fp, 0);
            fwrite($fp, is_string($payload) ? $payload : '{"total":1}');
            fflush($fp);
            flock($fp, LOCK_UN);
            return $count;
        } finally {
            fclose($fp);
        }
    }

    public function get(): int
    {
        if (!is_readable($this->filePath)) {
            return 0;
        }
        $raw = @file_get_contents($this->filePath);
        if (!is_string($raw) || $raw === '') {
            return 0;
        }
        $data = json_decode($raw, true);
        return is_array($data) && isset($data['total']) ? (int)$data['total'] : 0;
    }
}
