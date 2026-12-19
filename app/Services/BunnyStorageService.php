<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\StreamInterface;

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
            'cdn_url' => trim((string) config('services.bunny.cdn_url', '')),
            'cdn_token_key' => trim((string) config('services.bunny.cdn_token_key', '')),
            'cdn_token_ttl' => max(60, (int) config('services.bunny.cdn_token_ttl', 3600)),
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
                    $cfg['cdn_url'] = trim((string) ($rows['bunny_cdn_url'] ?? $cfg['cdn_url']));
                    $cfg['cdn_token_key'] = trim((string) ($rows['bunny_cdn_token_key'] ?? $cfg['cdn_token_key']));
                    if (!empty($rows['bunny_cdn_token_ttl'])) {
                        $cfg['cdn_token_ttl'] = max(60, min(86400, (int) $rows['bunny_cdn_token_ttl']));
                    }
                }
            } catch (\Throwable) {
                // Fallback a configuración local si PachaDash DB no está accesible
            }
        }

        if (!str_starts_with($cfg['storage_host'], 'http://') && !str_starts_with($cfg['storage_host'], 'https://')) {
            $cfg['storage_host'] = 'https://' . $cfg['storage_host'];
        }
        $cfg['storage_host'] = rtrim($cfg['storage_host'], '/');

        if ($cfg['cdn_url'] !== '') {
            if (!str_starts_with($cfg['cdn_url'], 'http://') && !str_starts_with($cfg['cdn_url'], 'https://')) {
                $cfg['cdn_url'] = 'https://' . $cfg['cdn_url'];
            }
            $cfg['cdn_url'] = rtrim($cfg['cdn_url'], '/');
        }

        return $cfg;
    }

    public function isCdnEnabled(?array $cfg = null): bool
    {
        $cfg = $cfg ?? $this->getConfig();
        return !empty($cfg['enabled']) && trim((string) ($cfg['cdn_url'] ?? '')) !== '';
    }

    /**
     * Construye la URL directa de descarga en Pull Zone CDN (descargas.pachabol.com)
     * con firma SHA-256 Base64URL (Bunny Token Authentication) y expiración temporal.
     */
    public function buildSignedCdnUrl(string $remotePath, ?array $cfg = null, ?int $expiresOverride = null): string
    {
        $cfg = $cfg ?? $this->getConfig();
        $baseUrl = rtrim((string) ($cfg['cdn_url'] ?? ''), '/');
        if ($baseUrl === '') {
            return '';
        }

        $clean = $this->normalizePath($remotePath);
        if ($clean === '') {
            return '';
        }

        $segments = array_map(
            static fn (string $seg): string => rawurlencode($seg),
            array_filter(explode('/', $clean), static fn ($s) => $s !== '')
        );
        $encodedPath = '/' . implode('/', $segments);
        $signaturePath = '/' . $clean;

        $tokenKey = trim((string) ($cfg['cdn_token_key'] ?? ''));
        if ($tokenKey === '') {
            return $baseUrl . $encodedPath;
        }

        $ttl = max(60, (int) ($cfg['cdn_token_ttl'] ?? 3600));
        $expires = $expiresOverride ?? (time() + $ttl);
        $rawHash = hash('sha256', $tokenKey . $signaturePath . $expires, true);
        $token = str_replace('=', '', strtr(base64_encode($rawHash), '+/', '-_'));

        return $baseUrl . $encodedPath . '?token=' . $token . '&expires=' . $expires;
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
     * Abre un stream PSR-7 hacia Bunny.net (Guzzle stream => true) usando la verificación SSL
     * automática de Laravel y validando el código HTTP antes de enviar cabeceras de descarga.
     *
     * @return array{ok:bool, stream?:StreamInterface, status_code?:int, content_type?:string, message?:string}
     */
    public function openStream(string $remotePath): array
    {
        $cfg = $this->getConfig();
        if (!$this->isConfigured($cfg)) {
            return ['ok' => false, 'status_code' => 422, 'message' => 'Almacenamiento Bunny.net no configurado.'];
        }

        $clean = $this->normalizePath($remotePath);
        if ($clean === '') {
            return ['ok' => false, 'status_code' => 422, 'message' => 'Ruta de archivo inválida.'];
        }

        $url = $this->buildObjectUrl($clean, $cfg);

        try {
            $response = Http::timeout(0)
                ->connectTimeout(20)
                ->withOptions([
                    'stream' => true,
                    'read_timeout' => 300,
                ])
                ->withHeaders([
                    'AccessKey' => $cfg['api_key'],
                ])
                ->get($url);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $isSslErr = str_contains($msg, 'cURL error 60')
                || str_contains($msg, 'cURL error 77')
                || str_contains($msg, 'SSL certificate problem');

            if ($isSslErr && app()->isLocal()) {
                try {
                    $response = Http::timeout(0)
                        ->connectTimeout(20)
                        ->withoutVerifying()
                        ->withOptions([
                            'stream' => true,
                            'read_timeout' => 300,
                        ])
                        ->withHeaders([
                            'AccessKey' => $cfg['api_key'],
                        ])
                        ->get($url);
                } catch (\Throwable $retryEx) {
                    Log::error('BunnyStorageService openStream retry failed', ['path' => $clean, 'error' => $retryEx->getMessage()]);
                    return ['ok' => false, 'status_code' => 502, 'message' => 'Error conectando con almacenamiento: ' . $retryEx->getMessage()];
                }
            } else {
                Log::error('BunnyStorageService openStream failed', ['path' => $clean, 'error' => $msg]);
                return ['ok' => false, 'status_code' => 502, 'message' => 'Error conectando con almacenamiento: ' . $msg];
            }
        }

        if (!$response->successful()) {
            Log::error('BunnyStorageService HTTP error', [
                'path' => $clean,
                'status' => $response->status(),
            ]);
            return [
                'ok' => false,
                'status_code' => $response->status(),
                'message' => 'No se pudo obtener el archivo desde el almacenamiento (HTTP ' . $response->status() . ').',
            ];
        }

        return [
            'ok' => true,
            'status_code' => $response->status(),
            'stream' => $response->toPsrResponse()->getBody(),
            'content_type' => (string) ($response->header('Content-Type') ?: $this->guessMimeType($clean)),
        ];
    }

    /**
     * Lee y transmite un stream PSR-7 ya abierto por chunks de 64 KB (0 RAM).
     */
    public function pumpStream(StreamInterface $stream, callable $onChunk): int
    {
        if ($stream->isSeekable() && $stream->tell() > 0) {
            $stream->rewind();
        }
        $bytes = 0;
        while (!$stream->eof()) {
            $chunk = $stream->read(65536);
            if ($chunk === '') {
                break;
            }
            $bytes += strlen($chunk);
            $onChunk($chunk);
        }
        $stream->close();
        return $bytes;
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
        $opened = $this->openStream($remotePath);
        if (empty($opened['ok']) || empty($opened['stream'])) {
            return $opened;
        }

        $bytes = $this->pumpStream($opened['stream'], $onChunk);

        return [
            'ok' => true,
            'status_code' => (int) ($opened['status_code'] ?? 200),
            'bytes' => $bytes,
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
