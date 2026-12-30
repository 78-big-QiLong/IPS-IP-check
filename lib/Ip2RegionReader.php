<?php
declare(strict_types=1);

/**
 * 零依赖纯 PHP ip2region.xdb (v2) IPv4 读取器（可选插槽：放入 data/ip2region.xdb 即自动生效）
 */
final class Ip2RegionReader
{
    private const HEADER_LEN = 256;
    private const VECTOR_COLS = 256;
    private const VECTOR_SIZE = 8;
    private const SEG_SIZE = 14;

    /** @var resource */
    private $fp;

    public function __construct(string $filePath)
    {
        $fp = @fopen($filePath, 'rb');
        if ($fp === false) {
            throw new RuntimeException("Unable to open xdb file: {$filePath}");
        }
        $this->fp = $fp;
    }

    public function __destruct()
    {
        if (is_resource($this->fp)) {
            fclose($this->fp);
        }
    }

    public function search(string $ip): ?string
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return null;
        }
        $ipInt = (int)sprintf('%u', ip2long($ip));
        $il0 = ($ipInt >> 24) & 0xFF;
        $il1 = ($ipInt >> 16) & 0xFF;
        $idx = $il0 * self::VECTOR_COLS * self::VECTOR_SIZE + $il1 * self::VECTOR_SIZE;

        fseek($this->fp, self::HEADER_LEN + $idx);
        $buf = fread($this->fp, 8);
        if ($buf === false || strlen($buf) !== 8) {
            return null;
        }
        $v = unpack('VsPtr/VePtr', $buf);
        $sPtr = $v['sPtr'];
        $ePtr = $v['ePtr'];
        if ($sPtr === 0 || $ePtr === 0) {
            return null;
        }

        $l = 0;
        $h = intdiv($ePtr - $sPtr, self::SEG_SIZE);
        while ($l <= $h) {
            $m = ($l + $h) >> 1;
            $p = $sPtr + $m * self::SEG_SIZE;
            fseek($this->fp, $p);
            $seg = fread($this->fp, self::SEG_SIZE);
            if ($seg === false || strlen($seg) !== self::SEG_SIZE) {
                return null;
            }
            $u = unpack('Vsip/Veip/vlen/Vptr', $seg);
            if ($ipInt < $u['sip']) {
                $h = $m - 1;
            } elseif ($ipInt > $u['eip']) {
                $l = $m + 1;
            } else {
                fseek($this->fp, $u['ptr']);
                $region = fread($this->fp, $u['len']);
                return $region !== false ? $region : null;
            }
        }
        return null;
    }
}
