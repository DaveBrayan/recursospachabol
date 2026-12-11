<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class PayPalGatewayService
{
    public function getConfig(): array
    {
        $cfg = [
            'enabled' => (bool) config('services.paypal.enabled', false),
            'environment' => strtolower((string) config('services.paypal.environment', 'sandbox')),
            'client_id' => trim((string) config('services.paypal.client_id', '')),
            'client_secret' => trim((string) config('services.paypal.client_secret', '')),
            'webhook_id' => trim((string) config('services.paypal.webhook_id', '')),
            'brand_name' => trim((string) config('services.paypal.brand_name', 'Recursos Pachabol')) ?: 'Recursos Pachabol',
        ];

        $dashDb = trim((string) config('database.connections.pachadash_mysql.database', ''));
        if ($dashDb !== '' && !app()->runningUnitTests()) {
            try {
                $rows = DB::connection('pachadash_mysql')
                    ->table('system_settings')
                    ->where('group', 'payments_paypal')
                    ->pluck('value', 'key')
                    ->toArray();

                if (!empty($rows)) {
                    $cfg['enabled'] = ($rows['paypal_enabled'] ?? '0') === '1';
                    $cfg['environment'] = strtolower(trim((string) ($rows['paypal_environment'] ?? $cfg['environment'])));
                    $cfg['client_id'] = trim((string) ($rows['paypal_client_id'] ?? $cfg['client_id']));
                    $cfg['client_secret'] = trim((string) ($rows['paypal_client_secret'] ?? $cfg['client_secret']));
                    $cfg['webhook_id'] = trim((string) ($rows['paypal_webhook_id'] ?? $cfg['webhook_id']));
                    $cfg['brand_name'] = trim((string) ($rows['paypal_brand_name'] ?? '')) ?: 'Recursos Pachabol';
                }
            } catch (\Throwable) {
                // Fallback a configuración local si PachaDash DB no está accesible
            }
        }

        if (!in_array($cfg['environment'], ['sandbox', 'live'], true)) {
            $cfg['environment'] = 'sandbox';
        }

        return $cfg;
    }

    public function isEnabled(): bool
    {
        $cfg = $this->getConfig();
        return !empty($cfg['enabled']) && $cfg['client_id'] !== '' && $cfg['client_secret'] !== '';
    }

    public function baseUrl(?string $environment = null): string
    {
        $env = strtolower(trim((string) ($environment ?: ($this->getConfig()['environment'] ?? 'sandbox'))));
        return $env === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    public function getAccessToken(): array
    {
        $cfg = $this->getConfig();
        if ($cfg['client_id'] === '' || $cfg['client_secret'] === '') {
            return [
                'ok' => false,
                'status_code' => 422,
                'message' => 'Faltan el Client ID o Client Secret de PayPal en PachaDash → Ajustes → Pasarela de Pagos.',
                'token' => null,
            ];
        }

        $url = $this->baseUrl($cfg['environment']) . '/v1/oauth2/token';
        $verifyOption = $this->resolveSslVerifyOption();

        try {
            $response = Http::timeout(15)
                ->withOptions(['verify' => $verifyOption])
                ->withBasicAuth($cfg['client_id'], $cfg['client_secret'])
                ->asForm()
                ->acceptJson()
                ->post($url, ['grant_type' => 'client_credentials']);
        } catch (\Throwable $e) {
            if (app()->isLocal()) {
                try {
                    $response = Http::timeout(15)
                        ->withoutVerifying()
                        ->withBasicAuth($cfg['client_id'], $cfg['client_secret'])
                        ->asForm()
                        ->acceptJson()
                        ->post($url, ['grant_type' => 'client_credentials']);
                } catch (\Throwable $retryEx) {
                    return [
                        'ok' => false,
                        'status_code' => 502,
                        'message' => 'Error de conexión con PayPal: ' . $retryEx->getMessage(),
                        'token' => null,
                    ];
                }
            } else {
                return [
                    'ok' => false,
                    'status_code' => 502,
                    'message' => 'Error de conexión con PayPal: ' . $e->getMessage(),
                    'token' => null,
                ];
            }
        }

        $json = $response->json();
        if (!$response->successful() || empty($json['access_token'])) {
            $rawErr = (string) ($json['error_description'] ?? ($json['error'] ?? 'PayPal rechazó la autenticación OAuth2.'));
            \Illuminate\Support\Facades\Log::warning('PayPal OAuth2 token failed', [
                'environment' => $cfg['environment'],
                'client_id_prefix' => substr($cfg['client_id'], 0, 10),
                'has_secret' => $cfg['client_secret'] !== '',
                'status' => $response->status(),
                'response' => $json,
            ]);

            if ($response->status() === 401 || str_contains(strtolower($rawErr), 'authentication failed')) {
                $altEnv = $cfg['environment'] === 'live' ? 'sandbox' : 'live';
                $altUrl = $this->baseUrl($altEnv) . '/v1/oauth2/token';
                try {
                    $altResp = Http::timeout(10)
                        ->withOptions(['verify' => $verifyOption])
                        ->withBasicAuth($cfg['client_id'], $cfg['client_secret'])
                        ->asForm()
                        ->acceptJson()
                        ->post($altUrl, ['grant_type' => 'client_credentials']);
                    $altJson = $altResp->json();
                    if ($altResp->successful() && !empty($altJson['access_token'])) {
                        $curLabel = $cfg['environment'] === 'live' ? 'Live' : 'Sandbox';
                        $altLabel = $altEnv === 'live' ? 'Live' : 'Sandbox';
                        return [
                            'ok' => false,
                            'status_code' => 422,
                            'message' => "Desajuste en PachaDash: las credenciales son de {$altLabel} pero Entorno PayPal está en {$curLabel}. Cámbialo a {$altLabel} y guarda ajustes.",
                            'token' => null,
                        ];
                    }
                } catch (\Throwable) {
                    // Continuar con mensaje estándar
                }

                $curLabel = $cfg['environment'] === 'live' ? 'Live' : 'Sandbox';
                $rawErr = "Client Authentication failed en modo {$curLabel}. Revisa en PachaDash → Ajustes → Pasarela de Pagos que el Client ID, Client Secret y Entorno ({$curLabel}) correspondan a la misma App REST de developer.paypal.com.";
            }

            return [
                'ok' => false,
                'status_code' => $response->status(),
                'message' => $rawErr,
                'token' => null,
            ];
        }

        return [
            'ok' => true,
            'status_code' => 200,
            'message' => 'OK',
            'token' => (string) $json['access_token'],
        ];
    }

    /**
     * Crea una orden PayPal Checkout v2 en USD (POST /v2/checkout/orders).
     */
    public function createOrder(array $orderData): array
    {
        $cfg = $this->getConfig();
        $auth = $this->getAccessToken();
        if (!$auth['ok']) {
            return [
                'ok' => false,
                'status_code' => $auth['status_code'],
                'message' => $auth['message'],
                'data' => null,
            ];
        }

        $totalUsd = number_format(max(0.01, (float) ($orderData['total_usd'] ?? 0)), 2, '.', '');
        $identificador = (string) ($orderData['identificador'] ?? '');
        $invoiceNumber = (string) ($orderData['invoice_number'] ?? $identificador);
        $description = mb_substr((string) ($orderData['description'] ?? 'Compra Recursos Pachabol'), 0, 127);

        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [
                [
                    'reference_id' => $identificador ?: 'default',
                    'custom_id' => $identificador,
                    'invoice_id' => $invoiceNumber,
                    'description' => $description,
                    'amount' => [
                        'currency_code' => 'USD',
                        'value' => $totalUsd,
                    ],
                ],
            ],
            'application_context' => [
                'brand_name' => mb_substr($cfg['brand_name'], 0, 127),
                'landing_page' => 'NO_PREFERENCE',
                'shipping_preference' => 'NO_SHIPPING',
                'user_action' => 'PAY_NOW',
            ],
        ];

        return $this->postJsonApi(
            $this->baseUrl($cfg['environment']) . '/v2/checkout/orders',
            $auth['token'],
            $payload,
            ['PayPal-Request-Id' => $identificador ?: uniqid('pp_', true)]
        );
    }

    /**
     * Captura el pago aprobado en PayPal (POST /v2/checkout/orders/{id}/capture).
     */
    public function captureOrder(string $paypalOrderId): array
    {
        $cfg = $this->getConfig();
        $auth = $this->getAccessToken();
        if (!$auth['ok']) {
            return [
                'ok' => false,
                'status_code' => $auth['status_code'],
                'message' => $auth['message'],
                'data' => null,
            ];
        }

        $cleanId = trim($paypalOrderId);
        return $this->postJsonApi(
            $this->baseUrl($cfg['environment']) . '/v2/checkout/orders/' . urlencode($cleanId) . '/capture',
            $auth['token'],
            new \stdClass(),
            ['PayPal-Request-Id' => 'cap_' . $cleanId]
        );
    }

    /**
     * Verifica firma criptográfica de webhook oficial de PayPal (/v1/notifications/verify-webhook-signature).
     */
    public function verifyWebhookSignature(array $headers, array $eventBody): bool
    {
        $cfg = $this->getConfig();
        if ($cfg['webhook_id'] === '') {
            return true;
        }

        $auth = $this->getAccessToken();
        if (!$auth['ok']) {
            return false;
        }

        $normHeaders = [];
        foreach ($headers as $k => $v) {
            $normHeaders[strtolower((string) $k)] = is_array($v) ? (string) ($v[0] ?? '') : (string) $v;
        }

        $payload = [
            'auth_algo' => $normHeaders['paypal-auth-algo'] ?? '',
            'cert_url' => $normHeaders['paypal-cert-url'] ?? '',
            'transmission_id' => $normHeaders['paypal-transmission-id'] ?? '',
            'transmission_sig' => $normHeaders['paypal-transmission-sig'] ?? '',
            'transmission_time' => $normHeaders['paypal-transmission-time'] ?? '',
            'webhook_id' => $cfg['webhook_id'],
            'webhook_event' => $eventBody,
        ];

        if ($payload['transmission_id'] === '' || $payload['transmission_sig'] === '') {
            return false;
        }

        $res = $this->postJsonApi(
            $this->baseUrl($cfg['environment']) . '/v1/notifications/verify-webhook-signature',
            $auth['token'],
            $payload
        );

        return $res['ok'] && strtoupper((string) ($res['data']['verification_status'] ?? '')) === 'SUCCESS';
    }

    protected function postJsonApi(string $url, string $token, mixed $payload, array $extraHeaders = []): array
    {
        $verifyOption = $this->resolveSslVerifyOption();
        $headers = array_merge([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ], $extraHeaders);

        try {
            $response = Http::timeout(15)
                ->withOptions(['verify' => $verifyOption])
                ->withToken($token)
                ->withHeaders($headers)
                ->post($url, $payload);
        } catch (\Throwable $e) {
            if (app()->isLocal()) {
                try {
                    $response = Http::timeout(15)
                        ->withoutVerifying()
                        ->withToken($token)
                        ->withHeaders($headers)
                        ->post($url, $payload);
                } catch (\Throwable $retryEx) {
                    return [
                        'ok' => false,
                        'status_code' => 502,
                        'message' => 'No se pudo conectar con PayPal: ' . $retryEx->getMessage(),
                        'data' => null,
                    ];
                }
            } else {
                return [
                    'ok' => false,
                    'status_code' => 502,
                    'message' => 'No se pudo conectar con PayPal: ' . $e->getMessage(),
                    'data' => null,
                ];
            }
        }

        $json = $response->json();
        if (!is_array($json)) {
            return [
                'ok' => false,
                'status_code' => $response->status(),
                'message' => 'PayPal devolvió una respuesta inesperada (HTTP ' . $response->status() . ').',
                'data' => $response->body(),
            ];
        }

        $ok = $response->successful();
        $errMsg = 'Operación exitosa en PayPal.';
        if (!$ok) {
            $issue = strtoupper(trim((string) ($json['details'][0]['issue'] ?? $json['name'] ?? '')));
            $desc = trim((string) ($json['details'][0]['description'] ?? $json['message'] ?? $json['error_description'] ?? 'Error al procesar con PayPal.'));
            if ($issue === 'PAYEE_ACCOUNT_RESTRICTED' || str_contains(strtoupper($desc), 'PAYEE_ACCOUNT_RESTRICTED')) {
                $errMsg = 'PayPal rechazó el cobro (PAYEE_ACCOUNT_RESTRICTED): la cuenta PayPal receptora no está habilitada para recibir pagos comerciales (en Bolivia las cuentas Live solo permiten enviar; usa una cuenta Business de país habilitado o modo Sandbox).';
            } else {
                $errMsg = $issue !== '' ? "[{$issue}] {$desc}" : $desc;
            }
            \Illuminate\Support\Facades\Log::warning('PayPal API error', [
                'url' => $url,
                'status' => $response->status(),
                'issue' => $issue,
                'response' => $json,
            ]);
        }

        return [
            'ok' => $ok,
            'status_code' => $response->status(),
            'message' => $errMsg,
            'data' => $json,
        ];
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
}
