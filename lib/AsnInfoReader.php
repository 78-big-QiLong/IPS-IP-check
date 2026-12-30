<?php
declare(strict_types=1);

/**
 * 零依赖纯 PHP as.csv 二分查找读取器（兼容 PHP 8.1+）
 * 适配严格按 ASN 数值升序排列的 quantcdn/asn-info as.csv（12万+条，< 0.5ms / 次）
 */
final class AsnInfoReader
{
    /** @var resource */
    private $fp;
    private int $fileSize;
    private int $dataStart;

    public function __construct(string $csvPath)
    {
        if (!is_readable($csvPath)) {
            throw new RuntimeException("as.csv not readable: {$csvPath}");
        }
        $size = filesize($csvPath);
        if ($size === false || $size < 16) {
            throw new RuntimeException('Invalid as.csv size.');
        }
        $fp = fopen($csvPath, 'rb');
        if ($fp === false) {
            throw new RuntimeException('Unable to open as.csv.');
        }
        $this->fp = $fp;
        $this->fileSize = $size;

        // 跳过表头行
        fgets($this->fp);
        $this->dataStart = (int)ftell($this->fp);
    }

    public function __destruct()
    {
        if (is_resource($this->fp)) {
            fclose($this->fp);
        }
    }

    /**
     * @return array{asn: string, handle: string, description: string, countryCode: string}|null
     */
    public function lookup(int|string $asn): ?array
    {
        $numStr = ltrim(trim((string)$asn), 'ASas ');
        if ($numStr === '' || !ctype_digit($numStr)) {
            return null;
        }
        $target = (int)$numStr;

        $low = $this->dataStart;
        $high = $this->fileSize;

        // 二分逼近至 <= 4KB 区间后顺序精确扫完，避免行首对齐遗漏边界记录
        while (($high - $low) > 4096) {
            $mid = intdiv($low + $high, 2);
            fseek($this->fp, $mid);
            fgets($this->fp); // 丢弃半行
            $line = fgets($this->fp);
            if ($line === false) {
                $high = $mid;
                continue;
            }
            $row = $this->parseRow($line);
            if ($row === null) {
                $high = $mid;
                continue;
            }
            $cur = (int)$row['asn'];
            if ($cur === $target) {
                return $row;
            }
            if ($cur < $target) {
                $low = (int)ftell($this->fp);
            } else {
                $high = $mid;
            }
        }

        // 小区间精确扫描（从 low 前退一行确保覆盖 mid 边界）
        $scanStart = max($this->dataStart, $low - 256);
        fseek($this->fp, $scanStart);
        if ($scanStart > $this->dataStart) {
            fgets($this->fp);
        }
        $limit = min($this->fileSize, $high + 512);
        while (ftell($this->fp) < $limit) {
            $line = fgets($this->fp);
            if ($line === false) {
                break;
            }
            $row = $this->parseRow($line);
            if ($row === null) {
                continue;
            }
            $cur = (int)$row['asn'];
            if ($cur === $target) {
                return $row;
            }
            if ($cur > $target) {
                break;
            }
        }

        return null;
    }

    /**
     * @return array{asn: string, handle: string, description: string, countryCode: string}|null
     */
    private function parseRow(string $line): ?array
    {
        $line = trim($line);
        if ($line === '') {
            return null;
        }
        $cols = str_getcsv($line, ',', '"', '\\');
        if (count($cols) < 4 || !ctype_digit((string)$cols[0])) {
            return null;
        }
        $cc = strtoupper(trim((string)$cols[3]));
        return [
            'asn'         => (string)$cols[0],
            'handle'      => trim((string)$cols[1]),
            'description' => trim((string)$cols[2]),
            'countryCode' => preg_match('/^[A-Z]{2}$/', $cc) === 1 ? $cc : '',
        ];
    }
}
