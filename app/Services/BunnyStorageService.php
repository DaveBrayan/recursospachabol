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
