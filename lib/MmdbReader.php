<?php
declare(strict_types=1);

/**
 * 零依赖纯 PHP MaxMind DB (MMDB) 读取器（兼容 PHP 8.1+，支持 IPv4/IPv6）
 * 用于直接读取 IP2PROXY-LITE-PX10.MMDB、IP2LOCATION-LITE-ASN.MMDB 及可选 GeoLite2-City.mmdb
 */
final class MmdbReader
{
    private const METADATA_MARKER = "\xAB\xCD\xEFMaxMind.com";
    private const DATA_SECTION_SEPARATOR_SIZE = 16;

    /** @var resource */
    private $fp;
    private int $fileSize;
    private int $nodeCount;
    private int $recordSize;
    private int $ipVersion;
    private int $nodeByteSize;
    private int $searchTreeSize;
    private int $dataSectionStart;
    private int $ipv4StartNode = 0;

    public function __construct(string $filePath)
    {
        if (!is_readable($filePath)) {
            throw new RuntimeException("MMDB file not readable: {$filePath}");
        }
        $size = filesize($filePath);
        if ($size === false || $size < 32) {
            throw new RuntimeException("Invalid MMDB file size.");
        }
        $fp = fopen($filePath, 'rb');
        if ($fp === false) {
            throw new RuntimeException("Unable to open MMDB file.");
        }
        $this->fp = $fp;
        $this->fileSize = $size;

        $metaStart = $this->findMetadataStart();
        $meta = $this->decodeAt($metaStart)[0];
        if (!is_array($meta)) {
            throw new RuntimeException("Corrupted MMDB metadata.");
        }

        $this->nodeCount = (int)($meta['node_count'] ?? 0);
        $this->recordSize = (int)($meta['record_size'] ?? 0);
        $this->ipVersion = (int)($meta['ip_version'] ?? 4);
        $this->nodeByteSize = intdiv($this->recordSize, 4);
        $this->searchTreeSize = $this->nodeCount * $this->nodeByteSize;
        $this->dataSectionStart = $this->searchTreeSize + self::DATA_SECTION_SEPARATOR_SIZE;

        if ($this->ipVersion === 6) {
            $this->ipv4StartNode = $this->computeIpv4StartNode();
        }
    }

    public function __destruct()
    {
        if (is_resource($this->fp)) {
            fclose($this->fp);
        }
    }

    /** @return array<string, mixed>|null */
    public function get(string $ip): ?array
    {
        $packed = @inet_pton($ip);
        if ($packed === false) {
            return null;
        }
        $bitCount = strlen($packed) * 8;
        if ($bitCount === 128 && $this->ipVersion === 4) {
            return null;
        }

        $node = ($bitCount === 32 && $this->ipVersion === 6) ? $this->ipv4StartNode : 0;
        for ($i = 0; $i < $bitCount; $i++) {
            if ($node >= $this->nodeCount) {
                break;
            }
            $byte = ord($packed[$i >> 3]);
            $bit = ($byte >> (7 - ($i & 7))) & 1;
            $node = $this->readNode($node, $bit);
        }

        if ($node === $this->nodeCount) {
            return null;
        }
        if ($node > $this->nodeCount) {
            $offset = ($node - $this->nodeCount) + $this->searchTreeSize;
            $val = $this->decodeAt($offset)[0];
            return is_array($val) ? $val : null;
        }
        return null;
    }

    private function computeIpv4StartNode(): int
    {
        $node = 0;
        for ($i = 0; $i < 96 && $node < $this->nodeCount; $i++) {
            $node = $this->readNode($node, 0);
        }
        return $node;
    }

    private function findMetadataStart(): int
    {
        $maxScan = min(131072, $this->fileSize);
        fseek($this->fp, $this->fileSize - $maxScan);
        $buf = fread($this->fp, $maxScan);
        if ($buf === false) {
            throw new RuntimeException("Failed to scan MMDB metadata.");
        }
        $pos = strrpos($buf, self::METADATA_MARKER);
        if ($pos === false) {
            throw new RuntimeException("MMDB metadata marker not found.");
        }
        return ($this->fileSize - $maxScan) + $pos + strlen(self::METADATA_MARKER);
    }

    private function readNode(int $nodeNum, int $index): int
    {
        $base = $nodeNum * $this->nodeByteSize;
        switch ($this->recordSize) {
            case 24:
                $bytes = $this->readBytes($base + $index * 3, 3);
                return (ord($bytes[0]) << 16) | (ord($bytes[1]) << 8) | ord($bytes[2]);
            case 28:
                $bytes = $this->readBytes($base, 7);
                $mid = ord($bytes[3]);
                if ($index === 0) {
                    return (($mid >> 4) << 24) | (ord($bytes[0]) << 16) | (ord($bytes[1]) << 8) | ord($bytes[2]);
                }
                return (($mid & 0x0F) << 24) | (ord($bytes[4]) << 16) | (ord($bytes[5]) << 8) | ord($bytes[6]);
            case 32:
                $bytes = $this->readBytes($base + $index * 4, 4);
                return unpack('N', $bytes)[1];
            default:
                throw new RuntimeException("Unsupported MMDB record size: {$this->recordSize}");
        }
    }

    private function readBytes(int $offset, int $length): string
    {
        if ($length === 0) {
            return '';
        }
        fseek($this->fp, $offset);
        $data = fread($this->fp, $length);
        if ($data === false || strlen($data) !== $length) {
            throw new RuntimeException("Unexpected EOF in MMDB at offset {$offset}.");
        }
        return $data;
    }

    /** @return array{0: mixed, 1: int} */
    private function decodeAt(int $offset): array
    {
        $ctrl = ord($this->readBytes($offset, 1));
        $offset++;

        $type = $ctrl >> 5;
        if ($type === 1) {
            // Pointer
            [$ptr, $offset] = $this->decodePointer($ctrl, $offset);
            $val = $this->decodeAt($this->dataSectionStart + $ptr)[0];
            return [$val, $offset];
        }

        if ($type === 0) {
            $type = 7 + ord($this->readBytes($offset, 1));
            $offset++;
        }

        [$size, $offset] = $this->decodeSize($ctrl & 0x1F, $offset);

        switch ($type) {
            case 2: // UTF-8 string
            case 4: // Bytes
                return [$this->readBytes($offset, $size), $offset + $size];
            case 3: // Double
                return [unpack('E', $this->readBytes($offset, 8))[1], $offset + 8];
            case 5: // uint16
            case 6: // uint32
                return [$this->decodeUint($offset, $size), $offset + $size];
            case 7: // Map
                $map = [];
                for ($i = 0; $i < $size; $i++) {
                    [$key, $offset] = $this->decodeAt($offset);
                    [$val, $offset] = $this->decodeAt($offset);
                    $map[(string)$key] = $val;
                }
                return [$map, $offset];
            case 8: // int32
                $bytes = $this->readBytes($offset, $size);
                $bytes = str_pad($bytes, 4, "\x00", STR_PAD_LEFT);
                $u = unpack('N', $bytes)[1];
                return [$u >= 0x80000000 ? $u - 0x100000000 : $u, $offset + $size];
            case 9: // uint64
            case 10: // uint128
                return [$this->decodeBigUint($offset, $size), $offset + $size];
            case 11: // Array
                $arr = [];
                for ($i = 0; $i < $size; $i++) {
                    [$val, $offset] = $this->decodeAt($offset);
                    $arr[] = $val;
                }
                return [$arr, $offset];
            case 14: // Boolean
                return [$size !== 0, $offset];
            case 15: // Float
                return [unpack('G', $this->readBytes($offset, 4))[1], $offset + 4];
            default:
                return [null, $offset + $size];
        }
    }

    /** @return array{0: int, 1: int} */
    private function decodePointer(int $ctrl, int $offset): array
    {
        $ptrSize = (($ctrl >> 3) & 0x03) + 1;
        $base = $ptrSize === 4 ? 0 : ($ctrl & 0x07);
        $packed = $this->readBytes($offset, $ptrSize);
        $val = $base;
        for ($i = 0; $i < $ptrSize; $i++) {
            $val = ($val << 8) | ord($packed[$i]);
        }
        $add = [1 => 0, 2 => 2048, 3 => 526336, 4 => 0][$ptrSize];
        return [$val + $add, $offset + $ptrSize];
    }

    /** @return array{0: int, 1: int} */
    private function decodeSize(int $sizeBits, int $offset): array
    {
        if ($sizeBits < 29) {
            return [$sizeBits, $offset];
        }
        if ($sizeBits === 29) {
            return [29 + ord($this->readBytes($offset, 1)), $offset + 1];
        }
        if ($sizeBits === 30) {
            $b = $this->readBytes($offset, 2);
            return [285 + ((ord($b[0]) << 8) | ord($b[1])), $offset + 2];
        }
        $b = $this->readBytes($offset, 3);
        return [65821 + ((ord($b[0]) << 16) | (ord($b[1]) << 8) | ord($b[2])), $offset + 3];
    }

    private function decodeUint(int $offset, int $size): int
    {
        if ($size === 0) {
            return 0;
        }
        $bytes = $this->readBytes($offset, $size);
        $val = 0;
        for ($i = 0; $i < $size; $i++) {
            $val = ($val << 8) | ord($bytes[$i]);
        }
        return $val;
    }

    private function decodeBigUint(int $offset, int $size): string
    {
        if ($size === 0) {
            return '0';
        }
        $bytes = $this->readBytes($offset, $size);
        if ($size <= 7) {
            return (string)$this->decodeUint($offset, $size);
        }
        return '0x' . bin2hex($bytes);
    }
}
