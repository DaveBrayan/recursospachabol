<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class LibelulaGatewayService
{
    public function getConfig(): array
    {
        $cfg = [
            'enabled' => false,
            'environment' => 'production',
            'api_url' => rtrim((string) config('services.libelula.api_url', 'https://api.libelula.bo'), '/'),
            'appkey' => trim((string) config('services.libelula.appkey', '')),
            'moneda' => (string) config('services.libelula.moneda', 'BOB'),
            'callback_url' => '',
            'url_retorno' => '',
            'expiration_hours' => 48,
            'emite_factura' => false,
            'tipo_factura' => 'Servicios',
            'codigo_documento_sector' => '1',
            'codigo_punto_venta' => '',
            'actividad_economica' => '',
            'codigo_producto_sin' => '',
        ];

        $dashDb = trim((string) config('database.connections.pachadash_mysql.database', ''));
        if ($dashDb !== '' && !app()->runningUnitTests()) {
            try {
                $rows = DB::connection('pachadash_mysql')
                    ->table('system_settings')
                    ->where('group', 'payments_libelula')
                    ->pluck('value', 'key')
                    ->toArray();

                if (!empty($rows)) {
                    $cfg['enabled'] = ($rows['libelula_enabled'] ?? '0') === '1';
                    $cfg['environment'] = (string) ($rows['libelula_environment'] ?? $cfg['environment']);
                    $cfg['api_url'] = rtrim((string) ($rows['libelula_api_url'] ?? $cfg['api_url']), '/');
                    if (!empty($rows['libelula_appkey'])) {
                        $cfg['appkey'] = trim((string) $rows['libelula_appkey']);
                    }
                    $cfg['moneda'] = (string) ($rows['libelula_moneda'] ?? 'BOB');
                    $cfg['emite_factura'] = ($rows['libelula_emite_factura'] ?? '0') === '1';
                    $cfg['tipo_factura'] = (string) ($rows['libelula_tipo_factura'] ?? 'Servicios');
                    $cfg['codigo_documento_sector'] = (string) ($rows['libelula_codigo_documento_sector'] ?? '1');
                    $cfg['codigo_punto_venta'] = (string) ($rows['libelula_codigo_punto_venta'] ?? '');
                    $cfg['actividad_economica'] = (string) ($rows['libelula_actividad_economica'] ?? '');
                    $cfg['codigo_producto_sin'] = (string) ($rows['libelula_codigo_producto_sin'] ?? '');
                    $cfg['callback_url'] = (string) ($rows['libelula_callback_url'] ?? '');
                    $cfg['url_retorno'] = (string) ($rows['libelula_url_retorno'] ?? '');
                    $cfg['expiration_hours'] = max(1, (int) ($rows['libelula_expiration_hours'] ?? 48));

                    $systems = json_decode((string) ($rows['libelula_systems_json'] ?? '[]'), true);
                    if (is_array($systems)) {
                        foreach ($systems as $sys) {
                            if (strtolower((string) ($sys['key'] ?? '')) === 'recursos') {
                                if (!empty($sys['callback_url'])) {
                                    $cfg['callback_url'] = (string) $sys['callback_url'];
                                }
                                if (!empty($sys['url_retorno'])) {
                                    $cfg['url_retorno'] = (string) $sys['url_retorno'];
                                }
                                if (!empty($sys['expiration_hours'])) {
                                    $cfg['expiration_hours'] = max(1, (int) $sys['expiration_hours']);
                                }
                                break;
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Fallback a config local si la BD central no es alcanzable
            }
        }

        return $cfg;
    }

    public function hasAppKey(): bool
    {
        return $this->getConfig()['appkey'] !== '';
    }

    /**
     * 1. REGISTRAR DEUDA — Manual Libélula v2.145 (POST /rest/deuda/registrar)
     */
    public function registrarDeuda(array $payloadData): array
    {
        $cfg = $this->getConfig();
        if ($cfg['appkey'] === '') {
            return [
                'ok' => false,
                'status_code' => 422,
                'message' => 'La llave AppKey de Libélula aún no está configurada en Ajustes Generales de PachaDash.',
                'data' => null,
            ];
        }

        $callbackUrl = $cfg['callback_url'] ?: route('api.libelula.callback');
        $urlRetorno = $cfg['url_retorno'] ?: route('perfil');
        $expDate = now()->addHours($cfg['expiration_hours'])->format('Y-m-d H:i');

        $payload = array_merge([
            'appkey' => $cfg['appkey'],
            'callback_url' => $callbackUrl,
            'url_retorno' => $urlRetorno,
            'fecha_vencimiento' => $expDate,
            'moneda' => $cfg['moneda'] ?: 'BOB',
            'emite_factura' => (bool) $cfg['emite_factura'],
        ], $payloadData);

        if (!empty($payload['emite_factura'])) {
            $payload['tipo_factura'] = $payload['tipo_factura'] ?? ($cfg['tipo_factura'] ?: 'Servicios');
            $payload['codigo_documento_sector'] = $payload['codigo_documento_sector'] ?? ($cfg['codigo_documento_sector'] ?: '1');
            if ($cfg['codigo_punto_venta'] !== '') {
                $payload['codigo_punto_venta'] = $cfg['codigo_punto_venta'];
            }
        }

        if (!empty($payload['lineas_detalle_deuda']) && is_array($payload['lineas_detalle_deuda'])) {
            foreach ($payload['lineas_detalle_deuda'] as &$line) {
                if ($cfg['actividad_economica'] !== '' && empty($line['actividad_economica'])) {
                    $line['actividad_economica'] = $cfg['actividad_economica'];
                }
                if ($cfg['codigo_producto_sin'] !== '' && empty($line['codigo_producto_sin'])) {
                    $line['codigo_producto_sin'] = $cfg['codigo_producto_sin'];
                }
            }
            unset($line);
        }

        return $this->postEndpoint($cfg['api_url'] . '/rest/deuda/registrar', $payload);
    }

    /**
     * Abre en segundo plano la URL oficial de la deuda en Libélula (pagos.libelula.bo)
     * cuando el comercio no devuelve qr_simple_url directo, selecciona QR Simple y
     * extrae la imagen QR en Base64 PNG lista para mostrar y descargar en /checkout.
     */
    public function extraerQrDesdePasarela(string $paymentUrl): ?string
    {
        $paymentUrl = trim($paymentUrl);
        if ($paymentUrl === '' || !filter_var($paymentUrl, FILTER_VALIDATE_URL)) {
            return null;
        }

        $jar = new \GuzzleHttp\Cookie\CookieJar();
        $verifyOption = $this->resolveSslVerifyOption();

        try {
            $pageResponse = Http::timeout(15)
                ->withOptions([
                    'verify' => $verifyOption,
                    'cookies' => $jar,
                    'allow_redirects' => true,
                ])
                ->get($paymentUrl);
        } catch (\Throwable $e) {
            if (!app()->isLocal()) {
                return null;
            }
            try {
                $verifyOption = false;
                $pageResponse = Http::timeout(15)
                    ->withOptions([
                        'verify' => false,
                        'cookies' => $jar,
                        'allow_redirects' => true,
                    ])
                    ->get($paymentUrl);
            } catch (\Throwable) {
                return null;
            }
        }

        if (!$pageResponse->successful()) {
            return null;
        }

        $html = (string) $pageResponse->body();
        $effectiveUrl = (string) ($pageResponse->effectiveUri() ?: $paymentUrl);

        $query = [];
        parse_str((string) parse_url($effectiveUrl, PHP_URL_QUERY), $query);
        $sessionId = trim((string) ($query['SESSION_ID'] ?? $query['session_id'] ?? ''));

        if ($sessionId === '' && preg_match('/SESSION_ID=([A-Za-z0-9-]+)/i', $html, $sm)) {
            $sessionId = $sm[1];
        }
        if ($sessionId === '') {
            return null;
        }

        $qrGuid = null;
        if (preg_match_all('/<button\b([^>]*)>(.*?)<\/button>/si', $html, $btnMatches, PREG_SET_ORDER)) {
            foreach ($btnMatches as $match) {
                $attrs = $match[1];
                $inner = $match[2];
                if (stripos($attrs, 'btn-forma-pago') === false) {
                    continue;
                }
                if (preg_match('/\bid\s*=\s*["\']([^"\']+)["\']/i', $attrs, $idMatch)) {
                    if (stripos($inner, 'qr') !== false || stripos($attrs, 'qr') !== false) {
                        $qrGuid = $idMatch[1];
                        break;
                    }
                    if ($qrGuid === null) {
                        $qrGuid = $idMatch[1];
                    }
                }
            }
        }

        if (empty($qrGuid)) {
            return null;
        }

        $parts = parse_url($effectiveUrl);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? 'pagos.libelula.bo';
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $endpoint = "{$scheme}://{$host}{$port}/Pasarela.aspx/DesplegarProcesoPago";

        try {
            $qrResp = Http::timeout(15)
                ->withOptions([
                    'verify' => $verifyOption,
                    'cookies' => $jar,
                ])
                ->withHeaders([
                    'Referer' => $effectiveUrl,
                    'X-Requested-With' => 'XMLHttpRequest',
                ])
                ->acceptJson()
                ->asJson()
                ->post($endpoint, [
                    'pSessionId' => $sessionId,
                    'pGuidFormaPago' => $qrGuid,
                ]);
        } catch (\Throwable) {
            return null;
        }

        if (!$qrResp->successful()) {
            return null;
        }

        $outer = $qrResp->json();
        $innerJson = is_array($outer) ? ($outer['d'] ?? '') : '';
        $inner = is_string($innerJson) ? json_decode($innerJson, true) : (is_array($innerJson) ? $innerJson : null);
        if (!is_array($inner)) {
            return null;
        }

        $b64 = trim((string) ($inner['ConfirmarProcesoPagoInfoData']['DatosCodificados'] ?? ''));
        if ($b64 === '') {
            return null;
        }

        if (str_starts_with($b64, 'data:image/')) {
            return $b64;
        }

        return 'data:image/png;base64,' . $b64;
    }

    /**
     * 8. CONSULTA DE DEUDAS POR IDENTIFICADOR — Manual Libélula v2.145
     */
    public function consultarDeudaPorIdentificador(?string $identificador = null, ?string $codigoRecaudacion = null): array
    {
        $cfg = $this->getConfig();
        if ($cfg['appkey'] === '') {
            return [
                'ok' => false,
                'status_code' => 422,
                'message' => 'Falta AppKey de Libélula.',
                'data' => null,
            ];
        }

        $payload = ['appkey' => $cfg['appkey']];
        if (!empty($identificador)) {
            $payload['identificador'] = $identificador;
        }
        if (!empty($codigoRecaudacion)) {
            $payload['codigo_recaudacion'] = $codigoRecaudacion;
        }

        return $this->postEndpoint($cfg['api_url'] . '/rest/deuda/consultar_deudas/por_identificador', $payload);
    }

    protected function resolveSslVerifyOption(): bool|string
    {
        $candidates = [
            ini_get('curl.cainfo') ?: '',
            ini_get('openssl.cafile') ?: '',
            base_path('storage/certs/cacert.pem'),
            'C:/php82/extras/ssl/cacert.pem',
            'C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt',
            'C:/Program Files/Git/usr/ssl/certs/ca-bundle.crt',
            '/etc/ssl/certs/ca-certificates.crt',
            '/etc/pki/tls/certs/ca-bundle.crt',
        ];

        foreach ($candidates as $path) {
            $clean = trim((string) $path);
            if ($clean !== '' && is_file($clean)) {
                return $clean;
            }
        }

        return true;
    }

    protected function postEndpoint(string $url, array $payload): array
    {
        $verifyOption = $this->resolveSslVerifyOption();

        try {
            $response = Http::timeout(15)
                ->withOptions(['verify' => $verifyOption])
                ->acceptJson()
                ->asJson()
                ->post($url, $payload);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $isSslIssuerErr = str_contains($msg, 'cURL error 60')
                || str_contains($msg, 'cURL error 77')
                || str_contains($msg, 'SSL certificate problem');

            if ($isSslIssuerErr && app()->isLocal()) {
                try {
                    $response = Http::timeout(15)
                        ->withoutVerifying()
                        ->acceptJson()
                        ->asJson()
                        ->post($url, $payload);
                } catch (\Throwable $retryEx) {
                    return [
                        'ok' => false,
                        'status_code' => 502,
                        'message' => 'No se pudo conectar con Libélula: ' . $retryEx->getMessage(),
                        'data' => null,
                    ];
                }
            } else {
                return [
                    'ok' => false,
                    'status_code' => 502,
                    'message' => 'No se pudo conectar con Libélula: ' . $msg,
                    'data' => null,
                ];
            }
        }

        $json = $response->json();
        if (!is_array($json)) {
            return [
                'ok' => false,
                'status_code' => $response->status(),
                'message' => 'Libélula devolvió una respuesta no válida (HTTP ' . $response->status() . ').',
                'data' => $response->body(),
            ];
        }

        $hasError = isset($json['error']) && ((int) $json['error'] !== 0 && $json['error'] !== false);
        $ok = $response->successful() && !$hasError;

        return [
            'ok' => $ok,
            'status_code' => $response->status(),
            'message' => $json['mensaje'] ?? ($ok ? 'Operación exitosa en Libélula.' : 'Error en Libélula.'),
            'data' => $json,
        ];
    }
}
