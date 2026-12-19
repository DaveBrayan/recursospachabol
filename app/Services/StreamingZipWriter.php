<?php

namespace App\Services;

/**
 * Escritor ZIP / ZIP64 en streaming (método STORE, sin compresión CPU ni archivo temporal en disco).
 * Permite empaquetar descargas de 1 GB a 10 GB+ con consumo mínimo de RAM y respuesta instantánea.
 */
class StreamingZipWriter
{
    private const MAX_32BIT = 0xFFFFFFFF;
    private const MAX_16BIT = 0xFFFF;

    /** @var callable(string): void */
    private $outputFn;

    private int $offset = 0;

    /** @var array<int, array{name:string, crc:int, size:int, offset:int, dosTime:int, dosDate:int, isZip64:bool}> */
    private array $entries = [];

    private int $dosTime;
    private int $dosDate;

    /**
     * @param callable(string): void $outputFn
     */
    public function __construct(callable $outputFn)
    {
        $this->outputFn = $outputFn;
        $now = getdate();
        $year = max(1980, (int) $now['year']);
        $this->dosTime = ((int) $now['hours'] << 11) | ((int) $now['minutes'] << 5) | ((int) $now['seconds'] >> 1);
        $this->dosDate = (($year - 1980) << 9) | ((int) $now['mon'] << 5) | (int) $now['mday'];
    }

    /**
     * Agrega una entrada al ZIP transmitiendo sus bytes por chunks mediante $streamer.
     *
     * @param callable(callable(string): void): void $streamer Recibe $writeChunk($bytes)
     */
    public function addStreamedEntry(string $entryName, callable $streamer, int $expectedBytes = 0): void
    {
        $name = ltrim(str_replace('\\', '/', $entryName), '/');
        if ($name === '') {
            $name = 'archivo';
        }

        $localHeaderOffset = $this->offset;
        $useZip64Local = ($expectedBytes >= self::MAX_32BIT) || ($localHeaderOffset >= self::MAX_32BIT);

        $extra = '';
        $versionNeeded = 20;
        if ($useZip64Local) {
            $versionNeeded = 45;
            // ZIP64 Extended Information Extra Field (sizes 0 here; actual sizes in Data Descriptor)
            $extra = pack('vv', 0x0001, 16) . pack('PP', 0, 0);
        }

        // Flags: Bit 3 (0x0008 = Data Descriptor) + Bit 11 (0x0800 = UTF-8 filename)
        $flags = 0x0808;

        $localHeader = pack(
            'VvvvvvVVVvv',
            0x04034b50,
            $versionNeeded,
            $flags,
            0, // STORE (sin compresión CPU)
            $this->dosTime,
            $this->dosDate,
            0,
            0,
            0,
            strlen($name),
            strlen($extra)
        ) . $name . $extra;

        $this->emit($localHeader);

        $hashCtx = hash_init('crc32b');
        $size = 0;

        $streamer(function (string $chunk) use ($hashCtx, &$size): void {
            $len = strlen($chunk);
            if ($len === 0) {
                return;
            }
            hash_update($hashCtx, $chunk);
            $size += $len;
            $this->emit($chunk);
        });

        $crc = (int) hexdec(hash_final($hashCtx));

        if ($useZip64Local) {
            $dataDesc = pack('VVPP', 0x08074b50, $crc, $size, $size);
        } else {
            $dataDesc = pack('VVVV', 0x08074b50, $crc, $size, $size);
        }
        $this->emit($dataDesc);

        $needsZip64Cd = $useZip64Local || ($size >= self::MAX_32BIT) || ($localHeaderOffset >= self::MAX_32BIT);

        $this->entries[] = [
            'name' => $name,
            'crc' => $crc,
            'size' => $size,
            'offset' => $localHeaderOffset,
            'dosTime' => $this->dosTime,
            'dosDate' => $this->dosDate,
            'isZip64' => $needsZip64Cd,
        ];
    }

    public function addStringEntry(string $entryName, string $content): void
    {
        $this->addStreamedEntry($entryName, static function (callable $write) use ($content): void {
            if ($content !== '') {
                $write($content);
            }
        }, strlen($content));
    }

    public function finish(): void
    {
        $cdStartOffset = $this->offset;
        $cdSize = 0;
        $count = count($this->entries);
        $archiveNeedsZip64 = ($count >= self::MAX_16BIT) || ($cdStartOffset >= self::MAX_32BIT);

        foreach ($this->entries as $entry) {
            $name = $entry['name'];
            $size = $entry['size'];
            $off = $entry['offset'];

            $needSize64 = $size >= self::MAX_32BIT;
            $needOffset64 = $off >= self::MAX_32BIT;
            $extra = '';
            $versionNeeded = 20;

            if ($needSize64 || $needOffset64 || $entry['isZip64']) {
                $archiveNeedsZip64 = true;
                $versionNeeded = 45;
                $zip64Payload = '';
                if ($needSize64) {
                    $zip64Payload .= pack('PP', $size, $size);
                }
                if ($needOffset64) {
                    $zip64Payload .= pack('P', $off);
                }
                if ($zip64Payload !== '') {
                    $extra = pack('vv', 0x0001, strlen($zip64Payload)) . $zip64Payload;
                }
            }

            $cdRec = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                $versionNeeded === 45 ? 0x032d : 0x031e,
                $versionNeeded,
                0x0808,
                0,
                $entry['dosTime'],
                $entry['dosDate'],
                $entry['crc'],
                $needSize64 ? self::MAX_32BIT : $size,
                $needSize64 ? self::MAX_32BIT : $size,
                strlen($name),
                strlen($extra),
                0,
                0,
                0,
                0,
                $needOffset64 ? self::MAX_32BIT : $off
            ) . $name . $extra;

            $cdSize += strlen($cdRec);
            $this->emit($cdRec);
        }

        if ($cdSize >= self::MAX_32BIT) {
            $archiveNeedsZip64 = true;
        }

        if ($archiveNeedsZip64) {
            $zip64EocdOffset = $this->offset;
            // ZIP64 End of Central Directory Record (56 bytes total -> size of remaining record = 44)
            $zip64Eocd = pack(
                'VPvvVVPPPP',
                0x06064b50,
                44,
                0x032d,
                45,
                0,
                0,
                $count,
                $count,
                $cdSize,
                $cdStartOffset
            );
            $this->emit($zip64Eocd);

            // ZIP64 End of Central Directory Locator (20 bytes)
            $zip64Locator = pack(
                'VVPV',
                0x07064b50,
                0,
                $zip64EocdOffset,
                1
            );
            $this->emit($zip64Locator);
        }

        $eocd = pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            $count >= self::MAX_16BIT ? self::MAX_16BIT : $count,
            $count >= self::MAX_16BIT ? self::MAX_16BIT : $count,
            $cdSize >= self::MAX_32BIT ? self::MAX_32BIT : $cdSize,
            $cdStartOffset >= self::MAX_32BIT ? self::MAX_32BIT : $cdStartOffset,
            0
        );
        $this->emit($eocd);
    }

    private function emit(string $bytes): void
    {
        if ($bytes === '') {
            return;
        }
        $this->offset += strlen($bytes);
        ($this->outputFn)($bytes);
    }
}
