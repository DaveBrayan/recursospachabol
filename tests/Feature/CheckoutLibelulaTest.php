<?php

namespace Tests\Feature;

use App\Mail\PurchaseConfirmedMail;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckoutLibelulaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_drawer_links_to_checkout_and_checkout_page_renders_auth_billing_and_qr_steps(): void
    {
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('Realizar Pago');
        $home->assertSee('id="cartWhatsappBtn"', false);
        $home->assertSee('data-checkout-url="' . route('checkout') . '"', false);

        $checkout = $this->get('/checkout');
        $checkout->assertStatus(200);
        $checkout->assertSee('class="store-hero"', false);
        $checkout->assertSee('id="checkoutWorkspace"', false);
        $checkout->assertSee('id="chkStepper1"', false);
        $checkout->assertSee('id="chkOpenLoginModalBtn"', false);
        $checkout->assertSee('id="chkOpenRegisterModalBtn"', false);
        $checkout->assertDontSee('id="chkLoginForm"', false);
        $checkout->assertDontSee('id="chkRegisterForm"', false);
        $checkout->assertSee('id="chkBillingForm"', false);
        $checkout->assertDontSee('id="chkDocType"', false);
        $checkout->assertDontSee('id="chkDocNumber"', false);
        $checkout->assertDontSee('id="chkDocComplement"', false);
        $checkout->assertDontSee('id="chkCompany"', false);
        $checkout->assertSee('id="chkGeneratePayBtn"', false);
        $checkout->assertSee('id="chkGeneratePayBtnLabel"', false);
        $checkout->assertSee('Generar QR');
        $checkout->assertSee('id="chkMethodQrBtn"', false);
        $checkout->assertSee('id="chkMethodCardBtn"', false);
        $checkout->assertSee('Moneda activa en <strong>Dólares (USD)</strong>: el cobro se procesará mediante <strong>Pago con Tarjeta</strong>.', false);
        $checkout->assertDontSee('al tipo de cambio configurado', false);
        $checkout->assertSee('id="chkPaymentResultBox"', false);
        $checkout->assertSee('id="chkQrImageWrap"', false);
        $checkout->assertSee('id="chkCardGatewayWrap"', false);
        $checkout->assertSee('id="chkOpenCardModalBtn"', false);
        $checkout->assertSee('id="chkCardModal"', false);
        $checkout->assertSee('id="chkCardPasarelaIframe"', false);
        $checkout->assertDontSee('id="chkCardExternalLink"', false);
        $checkout->assertSee('id="chkDownloadQrBtn"', false);
        $checkout->assertSee('id="chkLibelulaPayLink"', false);
        $checkout->assertDontSee('id="chkLibelulaIframe"', false);
    }

    public function test_checkout_requires_auth_registers_libelula_debt_and_confirms_via_callback_and_polling(): void
    {
        config(['services.libelula.appkey' => 'prod-appkey-test-1234']);

        $guestAttempt = $this->postJson('/api/checkout/libelula/registrar', [
            'nombre_cliente' => 'Ana',
            'apellido_cliente' => 'Perez',
            'email_cliente' => 'ana@pachabol.com',
            'codigo_tipo_documento' => '1',
            'numero_documento' => '4829103',
            'razon_social' => 'Ana Perez',
            'items' => [['slug' => 'sistema-gerencial-360']],
        ]);
        $guestAttempt->assertStatus(401)->assertJson(['require_auth' => true]);

        $otherUser = User::factory()->create(['email' => 'ocupado@pachabol.com']);

        $register = $this->postJson('/api/auth/register', [
            'username' => 'ana.perez',
            'name' => 'Ing. Ana Perez',
            'email' => 'ana@pachabol.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);
        $register->assertStatus(201)->assertJsonStructure(['csrf_token', 'user']);

        // En Checkout debe rechazar un correo que pertenece a otro usuario registrado
        $this->postJson('/api/checkout/libelula/registrar', [
            'nombre_cliente' => 'Ana',
            'apellido_cliente' => 'Perez',
            'email_cliente' => $otherUser->email,
            'codigo_tipo_documento' => '1',
            'numero_documento' => '4829103',
            'razon_social' => 'Ana Perez SRL',
            'items' => [['slug' => 'sistema-gerencial-360']],
        ])->assertStatus(422)->assertJsonValidationErrors(['email_cliente']);

        Http::fake([
            'https://api.libelula.bo/rest/deuda/registrar' => Http::response([
                'error' => 0,
                'mensaje' => 'Deuda registrada con éxito.',
                'id_transaccion' => 'tx-libelula-9988',
                'codigo_recaudacion' => '725103918',
                'qr_simple_url' => 'https://api.libelula.bo/qr/tx-libelula-9988.png',
                'url_pasarela_pagos' => 'https://www.libelula.bo/pagar?id=tx-libelula-9988',
            ], 200),
            'https://api.libelula.bo/rest/deuda/consultar_deudas/por_identificador' => Http::response([
                'error' => 0,
                'mensaje' => '1 deuda encontrada.',
                'datos' => [
                    'pagado' => true,
                    'forma_pago' => 'QR SIMPLE',
                    'codigo_recaudacion' => '725103918',
                    'facturas' => [
                        ['numero_factura' => 918, 'url' => 'https://www.libelula.bo/factura/918'],
                    ],
                ],
            ], 200),
        ]);

        $regPay = $this->postJson('/api/checkout/libelula/registrar', [
            'nombre_cliente' => 'Ana',
            'apellido_cliente' => 'Perez',
            'email_cliente' => 'ana@pachabol.com',
            'telefono' => '+591 71234567',
            'codigo_tipo_documento' => '1',
            'numero_documento' => '4829103',
            'razon_social' => 'Ana Perez SRL',
            'coupon_code' => 'PACHABOL10',
            'items' => [['slug' => 'sistema-gerencial-360']],
        ]);

        $regPay->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'id_transaccion' => 'tx-libelula-9988',
                'codigo_recaudacion' => '725103918',
                'qr_simple_url' => 'https://api.libelula.bo/qr/tx-libelula-9988.png',
                'url_pasarela_pagos' => 'https://www.libelula.bo/pagar?id=tx-libelula-9988',
            ]);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.libelula.bo/rest/deuda/registrar'
                && ($request['appkey'] ?? '') === 'prod-appkey-test-1234'
                && ($request['email_cliente'] ?? '') === 'ana@pachabol.com'
                && !empty($request['lineas_detalle_deuda']);
        });

        $order = Order::where('libelula_transaction_id', 'tx-libelula-9988')->first();
        $this->assertNotNull($order);
        $this->assertSame('Pendiente', $order->status);

        Mail::fake();

        // Verificar polling contra Libélula marca orden Pagado y envía correo de Notificaciones Pachabol
        $verify = $this->postJson('/api/checkout/libelula/verificar', [
            'order_id' => $order->id,
            'identificador' => $order->libelula_identificador,
        ]);
        $verify->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'paid' => true,
                'status' => 'Pagado',
            ]);

        $order->refresh();
        $this->assertSame('Pagado', $order->status);
        $this->assertSame('https://www.libelula.bo/factura/918', $order->libelula_invoice_url);
        Mail::assertSent(PurchaseConfirmedMail::class, function (PurchaseConfirmedMail $mail) {
            return $mail->hasTo('ana@pachabol.com') && $mail->hasFrom('notificaciones@pachabol.com');
        });

        // Probar también endpoint oficial de callback GET
        $order->update(['status' => 'Pendiente']);
        $cb = $this->getJson('/api/libelula/callback?transaction_id=tx-libelula-9988&invoice_id=INV555&invoice_url=https://www.libelula.bo/factura/INV555');
        $cb->assertStatus(200)->assertJson(['ok' => true, 'status' => 'Pagado']);
        $order->refresh();
        $this->assertSame('Pagado', $order->status);
        $this->assertSame('INV555', $order->libelula_invoice_id);
    }

    public function test_checkout_extracts_qr_png_from_libelula_gateway_when_api_omits_qr_simple_url(): void
    {
        config(['services.libelula.appkey' => 'prod-appkey-test-1234']);

        $user = User::factory()->create();
        $this->actingAs($user);

        Http::fake([
            'https://api.libelula.bo/rest/deuda/registrar' => Http::response([
                'error' => 0,
                'mensaje' => 'Deuda registrada con éxito.',
                'id_transaccion' => 'tx-embed-777',
                'codigo_recaudacion' => '756817702900',
                'url_pasarela_pagos' => 'https://pagos.libelula.bo/?id=8c8f978e-5d35-48cc-ac7f-c276f87e3bc8',
            ], 200),
            'https://pagos.libelula.bo/Pasarela.aspx/DesplegarProcesoPago' => Http::response([
                'd' => json_encode([
                    'ConfirmarProcesoPagoInfoData' => [
                        'DatosCodificados' => 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk',
                    ],
                ]),
            ], 200),
            'https://pagos.libelula.bo/*' => Http::response(
                '<script>/* SESSION_ID=sess-abc-12345 */</script>' .
                '<button type="button" id="qr-guid-999" class="btn btn-lg btn-forma-pago"><img src="images/atc_qr.png" /></button>',
                200
            ),
        ]);

        $res = $this->postJson('/api/checkout/libelula/registrar', [
            'nombre_cliente' => 'Carlos',
            'apellido_cliente' => 'Mendoza',
            'email_cliente' => $user->email,
            'codigo_tipo_documento' => '1',
            'numero_documento' => '4829103',
            'razon_social' => 'Carlos Mendoza',
            'items' => [['slug' => 'sistema-gerencial-360']],
        ]);

        $res->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'codigo_recaudacion' => '756817702900',
                'qr_simple_url' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk',
                'url_pasarela_pagos' => 'https://pagos.libelula.bo/?id=8c8f978e-5d35-48cc-ac7f-c276f87e3bc8',
            ]);
    }

    public function test_checkout_supports_usd_currency_conversion_and_card_payment_mode(): void
    {
        config(['services.libelula.appkey' => 'prod-appkey-test-1234']);

        $user = User::create([
            'name' => 'Ing. Carla Gómez',
            'username' => 'cgomez',
            'email' => 'carla@pachabol.com',
            'password' => bcrypt('secret123'),
            'city' => 'Cochabamba',
        ]);

        Http::fake([
            'https://api.libelula.bo/rest/deuda/registrar' => Http::response([
                'error' => 0,
                'mensaje' => 'Deuda USD registrada.',
                'id_transaccion' => 'txn-usd-001',
                'codigo_recaudacion' => '756817702999',
                'url_pasarela_pagos' => 'https://pagos.libelula.bo/?id=usd-card-999',
            ], 200),
        ]);

        $res = $this->actingAs($user)->postJson('/api/checkout/libelula/registrar', [
            'nombre_cliente' => 'Carla',
            'apellido_cliente' => 'Gómez',
            'email_cliente' => 'carla@pachabol.com',
            'items' => [
                ['slug' => 'sistema-gerencial-360'],
            ],
            'moneda_seleccionada' => 'USD',
            'metodo_pago_preferido' => 'tarjeta',
        ]);

        $res->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'codigo_recaudacion' => '756817702999',
                'qr_simple_url' => '',
                'url_pasarela_pagos' => 'https://pagos.libelula.bo/?id=usd-card-999',
                'payment_method_choice' => 'tarjeta',
                'moneda' => 'USD',
                'exchange_rate' => 6.96,
                'total_charge' => 7.04,
            ]);

        Http::assertSent(function ($request) {
            if ($request->url() !== 'https://api.libelula.bo/rest/deuda/registrar') {
                return false;
            }
            $data = $request->data();
            return ($data['moneda'] ?? null) === 'USD'
                && abs((float) ($data['lineas_detalle_deuda'][0]['costo_unitario'] ?? 0) - 7.04) < 0.01;
        });

        Http::assertNotSent(function ($request) {
            return str_starts_with($request->url(), 'https://pagos.libelula.bo/');
        });
    }

    public function test_checkout_paypal_creates_order_captures_payment_and_handles_webhook(): void
    {
        config([
            'services.paypal.enabled' => true,
            'services.paypal.environment' => 'sandbox',
            'services.paypal.client_id' => 'pp-client-test-123',
            'services.paypal.client_secret' => 'pp-secret-test-456',
            'services.paypal.webhook_id' => 'WH-TEST-999',
        ]);

        $user = User::create([
            'name' => 'Ing. Diego Paz',
            'username' => 'dpaz',
            'email' => 'diego@pachabol.com',
            'password' => bcrypt('secret123'),
            'city' => 'La Paz',
        ]);

        $page = $this->actingAs($user)->get('/checkout');
        $page->assertStatus(200);
        $page->assertSee('id="chkMethodPaypalBtn"', false);
        $page->assertSee('id="chkPayPalContainer"', false);
        $page->assertSee('data-paypal-enabled="1"', false);

        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'pp-token-abc',
                'token_type' => 'Bearer',
            ], 200),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
                'id' => '5O190127TN364715T',
                'status' => 'CREATED',
                'links' => [
                    ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=5O190127TN364715T'],
                ],
            ], 201),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders/5O190127TN364715T/capture' => Http::response([
                'id' => '5O190127TN364715T',
                'status' => 'COMPLETED',
                'purchase_units' => [
                    [
                        'payments' => [
                            'captures' => [
                                ['id' => 'CAP-99887766', 'status' => 'COMPLETED'],
                            ],
                        ],
                    ],
                ],
            ], 201),
            'https://api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response([
                'verification_status' => 'SUCCESS',
            ], 200),
        ]);

        $createRes = $this->actingAs($user)->postJson('/api/checkout/paypal/create-order', [
            'nombre_cliente' => 'Diego',
            'apellido_cliente' => 'Paz',
            'email_cliente' => 'diego@pachabol.com',
            'items' => [['slug' => 'sistema-gerencial-360']],
        ]);

        $createRes->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'paypal_order_id' => '5O190127TN364715T',
                'total_usd' => 7.04,
            ]);

        $order = Order::where('libelula_transaction_id', '5O190127TN364715T')->first();
        $this->assertNotNull($order);
        $this->assertSame('Pendiente', $order->status);
        $this->assertSame('PayPal (USD)', $order->payment_method);

        Mail::fake();

        $captureRes = $this->actingAs($user)->postJson('/api/checkout/paypal/capture-order', [
            'order_id' => $order->id,
            'paypal_order_id' => '5O190127TN364715T',
        ]);

        $captureRes->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'paid' => true,
                'status' => 'Pagado',
                'capture_id' => 'CAP-99887766',
            ]);

        $order->refresh();
        $this->assertSame('Pagado', $order->status);
        $this->assertSame('CAP-99887766', $order->authorization_code);

        Mail::assertSent(PurchaseConfirmedMail::class, function (PurchaseConfirmedMail $mail) {
            return $mail->hasTo('diego@pachabol.com');
        });

        // Probar webhook cuando orden sigue Pendiente
        $order->update(['status' => 'Pendiente']);
        $whRes = $this->postJson('/api/paypal/webhook', [
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'id' => 'CAP-WH-555',
                'custom_id' => $order->libelula_identificador,
            ],
        ], [
            'PAYPAL-TRANSMISSION-ID' => 'trans-001',
            'PAYPAL-TRANSMISSION-SIG' => 'sig-001',
        ]);

        $whRes->assertStatus(200)->assertJson(['ok' => true, 'matched' => true]);
        $order->refresh();
        $this->assertSame('Pagado', $order->status);
    }
}
