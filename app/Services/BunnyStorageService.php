<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class BunnyStorageService
{
    public const DEFAULT_HOST = 'https://storage.bunnycdn.com';

    public function getConfig(): array
    {
        $cfg = [
            'enabled' => (bool) config('services.bunny.enabled', false),
            'storage_zone' => trim((string) config('services.bunny.storage_zone', '')),
            'api_key' => trim((string) config('services.bunny.api_key', '')),
            'storage_host' => trim((string) config('services.bunny.storage_host', self::DEFAULT_HOST)) ?: self::DEFAULT_HOST,
            'base_path' => $this->normalizePath((string) config('services.bunny.base_path', 'PachaDash')),
        ];

        $dashDb = trim((string) config('database.connections.pachadash_mysql.database', ''));
        if ($dashDb !== '' && !app()->runningUnitTests()) {
            try {
                $rows = DB::connection('pachadash_mysql')
                    ->table('system_settings')
                    ->where('group', 'storage_bunny')
                    ->pluck('value', 'key')
                    ->toArray();

                if (!empty($rows)) {
                    $cfg['enabled'] = ($rows['bunny_enabled'] ?? '0') === '1';
                    $cfg['storage_zone'] = trim((string) ($rows['bunny_storage_zone'] ?? $cfg['storage_zone']));
                    $cfg['api_key'] = trim((string) ($rows['bunny_api_key'] ?? $cfg['api_key']));
                    $cfg['storage_host'] = trim((string) ($rows['bunny_storage_host'] ?? $cfg['storage_host'])) ?: self::DEFAULT_HOST;
                    $cfg['base_path'] = $this->normalizePath((string) ($rows['bunny_base_path'] ?? $cfg['base_path']));
                }
            } catch (\Throwable) {
                // Fallback a configuración local si PachaDash DB no está accesible
            }
        }

        if (!str_starts_with($cfg['storage_host'], 'http://') && !str_starts_with($cfg['storage_host'], 'https://')) {
            $cfg['storage_host'] = 'https://' . $cfg['storage_host'];
        }
        $cfg['storage_host'] = rtrim($cfg['storage_host'], '/');

        return $cfg;
    }

    public function isConfigured(?array $cfg = null): bool
    {
        $cfg = $cfg ?? $this->getConfig();
        return $cfg['storage_zone'] !== '' && $cfg['api_key'] !== '' && $cfg['storage_host'] !== '';
    }

    public function isEnabled(?array $cfg = null): bool
    {
        $cfg = $cfg ?? $this->getConfig();
        return !empty($cfg['enabled']) && $this->isConfigured($cfg);
    }

    public function normalizePath(string $path): string
    {
        $clean = str_replace('\\', '/', trim($path));
        $parts = [];
        foreach (explode('/', $clean) as $segment) {
            $segment = trim($segment);
            if ($segment === '' || $segment === '.' || $segment === '..') {
                continue;
            }
            $parts[] = $segment;
        }
        return implode('/', $parts);
    }

    public function buildObjectUrl(string $remotePath, ?array $cfg = null): string
    {
        $cfg = $cfg ?? $this->getConfig();
        $clean = $this->normalizePath($remotePath);
        $segments = array_map(static fn (string $seg): string => rawurlencode($seg), array_filter(explode('/', $clean), static fn ($s) => $s !== ''));
        $encoded = implode('/', $segments);

        return rtrim((string) $cfg['storage_host'], '/')
            . '/'
            . rawurlencode((string) $cfg['storage_zone'])
            . ($encoded !== '' ? '/' . $encoded : '');
    }

    /**
     * Descarga los bytes crudos de un objeto desde Bunny.net para entregarlo vía backend de Recursos Pachabol.
     * Nunca expone URLs ni credenciales de Bunny.net al navegador del comprador.
     *
     * @return array{ok:bool, body?:string, content_type?:string, message?:string}
     */
    public function downloadFile(string $remotePath): array
    {
        $cfg = $this->getConfig();
        if (!$this->isConfigured($cfg)) {
            return ['ok' => false, 'message' => 'Almacenamiento Bunny.net no configurado.'];
        }

        $clean = $this->normalizePath($remotePath);
        if ($clean === '') {
            return ['ok' => false, 'message' => 'Ruta de archivo inválida.'];
        }

        $url = $this->buildObjectUrl($clean, $cfg);

        try {
            $response = Http::timeout(90)
                ->withHeaders([
                    'AccessKey' => $cfg['api_key'],
                ])
                ->get($url);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'body' => $response->body(),
                    'content_type' => (string) ($response->header('Content-Type') ?: $this->guessMimeType($clean)),
                ];
            }

            return [
                'ok' => false,
                'message' => 'No se pudo obtener el archivo desde el almacenamiento (HTTP ' . $response->status() . ').',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Error descargando archivo privado: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Transmite un archivo de gran tamaño (1 GB - 10 GB+) por chunks directamente desde Bunny.net
     * sin cargarlo completo en memoria RAM de PHP.
     *
     * @param callable(string): void $onChunk
     * @return array{ok:bool, status_code?:int, bytes?:int, message?:string}
     */
    public function streamFile(string $remotePath, callable $onChunk): array
    {
        $cfg = $this->getConfig();
        if (!$this->isConfigured($cfg)) {
            return ['ok' => false, 'message' => 'Almacenamiento Bunny.net no configurado.'];
        }

        $clean = $this->normalizePath($remotePath);
        if ($clean === '') {
            return ['ok' => false, 'message' => 'Ruta de archivo inválida.'];
        }

        $url = $this->buildObjectUrl($clean, $cfg);

        // En pruebas PHPUnit usar Http::fake() para mantener compatibilidad con mocks
        if (app()->runningUnitTests()) {
            try {
                $response = Http::timeout(90)
                    ->withHeaders(['AccessKey' => $cfg['api_key']])
                    ->get($url);

                if (!$response->successful()) {
                    return [
                        'ok' => false,
                        'status_code' => $response->status(),
                        'message' => 'No se pudo obtener el archivo desde el almacenamiento (HTTP ' . $response->status() . ').',
                    ];
                }

                $body = $response->body();
                if ($body !== '') {
                    $onChunk($body);
                }

                return [
                    'ok' => true,
                    'status_code' => $response->status(),
                    'bytes' => strlen($body),
                ];
            } catch (\Throwable $e) {
                return ['ok' => false, 'message' => 'Error descargando archivo privado: ' . $e->getMessage()];
            }
        }

        if (!function_exists('curl_init')) {
            $dl = $this->downloadFile($clean);
            if (empty($dl['ok'])) {
                return $dl;
            }
            $body = (string) ($dl['body'] ?? '');
            if ($body !== '') {
                $onChunk($body);
            }
            return ['ok' => true, 'bytes' => strlen($body)];
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return ['ok' => false, 'message' => 'No se pudo inicializar cURL para transmitir el archivo.'];
        }

        $bytesReceived = 0;
        $httpCode = 0;
        $headerParsed = false;

        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER => ['AccessKey: ' . $cfg['api_key']],
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_LOW_SPEED_LIMIT => 1024,
            CURLOPT_LOW_SPEED_TIME => 180,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $headerLine) use (&$httpCode, &$headerParsed): int {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $headerLine, $m)) {
                    $httpCode = (int) $m[1];
                } elseif (trim($headerLine) === '') {
                    $headerParsed = true;
                }
                return strlen($headerLine);
            },
            CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use ($onChunk, &$bytesReceived, &$httpCode): int {
                if ($httpCode === 0) {
                    $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
                }
                if ($httpCode >= 400) {
                    return strlen($chunk);
                }
                $len = strlen($chunk);
                if ($len > 0) {
                    $bytesReceived += $len;
                    $onChunk($chunk);
                }
                return $len;
            },
        ]);

        $ok = curl_exec($ch);
        $curlErr = curl_error($ch);
        $finalCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($ok === false || $curlErr !== '') {
            return [
                'ok' => false,
                'status_code' => $finalCode ?: 502,
                'message' => 'Error transmitiendo archivo desde el almacenamiento: ' . ($curlErr ?: 'conexión interrumpida'),
            ];
        }

        if ($finalCode >= 400 || $finalCode === 0) {
            return [
                'ok' => false,
                'status_code' => $finalCode,
                'message' => 'No se pudo obtener el archivo desde el almacenamiento (HTTP ' . $finalCode . ').',
            ];
        }

        return [
            'ok' => true,
            'status_code' => $finalCode,
            'bytes' => $bytesReceived,
        ];
    }

    public function guessMimeType(string $filename): string
    {
        return match (strtolower((string) pathinfo($filename, PATHINFO_EXTENSION))) {
            'pdf' => 'application/pdf',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls' => 'application/vnd.ms-excel',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc' => 'application/msword',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'ppt' => 'application/vnd.ms-powerpoint',
            'zip' => 'application/zip',
            'rar' => 'application/vnd.rar',
            'csv' => 'text/csv; charset=UTF-8',
            'txt' => 'text/plain; charset=UTF-8',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'svg' => 'image/svg+xml',
            default => 'application/octet-stream',
        };
    }
}
