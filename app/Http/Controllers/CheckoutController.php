<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CatalogoRecursosService;
use App\Services\LibelulaGatewayService;
use App\Services\RecursosCmsSyncService;
use App\Services\RecursosMailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private CatalogoRecursosService $catalogoService,
        private LibelulaGatewayService $libelula,
        private RecursosMailService $mailService
    ) {
    }

    /**
     * Página dedicada de Checkout (Login / Registro + Datos + QR / Pago Libélula).
     */
    public function index(): View
    {
        $user = Auth::user();
        $gw = $this->libelula->getConfig();
        $currencyCfg = app(RecursosCmsSyncService::class)->getCurrencySettings();
        $gatewayReady = $gw['appkey'] !== '';
        $moneda = $currencyCfg['default_currency'] ?? ($gw['moneda'] ?? 'BOB');
        $emiteFactura = (bool) ($gw['emite_factura'] ?? false);

        return view('checkout', compact('user', 'gatewayReady', 'moneda', 'emiteFactura', 'currencyCfg'));
    }

    /**
     * Crea la orden en estado Pendiente y registra la deuda en Libélula (/rest/deuda/registrar)
     * devolviendo qr_simple_url y url_pasarela_pagos.
     */
    public function registrarPago(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'ok' => false,
                'require_auth' => true,
                'message' => 'Inicia sesión o crea tu cuenta en el Paso 1 para generar tu QR de pago.',
            ], 401);
        }

        $validated = $request->validate([
            'nombre_cliente' => ['required', 'string', 'min:2', 'max:100'],
            'apellido_cliente' => ['required', 'string', 'min:2', 'max:100'],
            'email_cliente' => ['required', 'email', 'max:190'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'codigo_tipo_documento' => ['required', 'string', 'in:1,2,3,4,5,CI,CIX,PAS,OD,NIT'],
            'numero_documento' => ['required', 'string', 'min:4', 'max:40'],
            'complemento_documento' => ['nullable', 'string', 'max:15'],
            'razon_social' => ['required', 'string', 'min:2', 'max:140'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'moneda_seleccionada' => ['nullable', 'string', 'in:BOB,USD'],
            'metodo_pago_preferido' => ['nullable', 'string', 'in:qr,tarjeta'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.slug' => ['required', 'string', 'max:180'],
        ], [
            'nombre_cliente.required' => 'Ingresa tu nombre.',
            'apellido_cliente.required' => 'Ingresa tu apellido.',
            'email_cliente.required' => 'Ingresa tu correo para comprobante y acceso.',
            'numero_documento.required' => 'Ingresa tu número de CI o NIT para el cobro.',
            'razon_social.required' => 'Ingresa el nombre o razón social para el comprobante.',
            'items.required' => 'Tu carrito está vacío.',
        ]);

        $catalogo = $this->catalogoService->catalogo();
        $orderItems = [];
        $lineasDeuda = [];
        $subtotal = 0.0;

        foreach ($validated['items'] as $idx => $reqItem) {
            $slug = (string) $reqItem['slug'];
            if (!isset($catalogo[$slug])) {
                continue;
            }
            $prod = $catalogo[$slug];
            $price = round((float) $prod['price_bob'], 2);
            $subtotal += $price;

            $orderItems[] = [
                'product_slug' => $prod['slug'],
                'product_title' => $prod['full_title'],
                'category_label' => $prod['category'] ?? 'Recursos Digitales',
                'unit_price_bob' => $price,
                'quantity' => 1,
                'subtotal_bob' => $price,
            ];

            $lineasDeuda[] = [
                'concepto' => mb_substr($prod['full_title'], 0, 120),
                'cantidad' => 1,
                'costo_unitario' => $price,
                'descuento_unitario' => 0,
                'codigo_producto' => 'REC-' . strtoupper(substr(md5($prod['slug']), 0, 8)) . '-' . ($idx + 1),
            ];
        }

        if (empty($orderItems)) {
            return response()->json([
                'ok' => false,
                'message' => 'Los productos seleccionados no están disponibles en el catálogo.',
            ], 422);
        }

        $couponPct = $this->resolveCouponPercent($validated['coupon_code'] ?? '');
        $couponCode = $couponPct > 0 ? strtoupper(trim((string) $validated['coupon_code'])) : null;
        $discountBob = round($subtotal * ($couponPct / 100), 2);
        $totalBob = max(0, round($subtotal - $discountBob, 2));

        $currencyCfg = app(RecursosCmsSyncService::class)->getCurrencySettings();
        $exchangeRate = max(0.1, (float) ($currencyCfg['usd_exchange_rate'] ?? 6.96));
        $selectedCurr = strtoupper(trim((string) ($validated['moneda_seleccionada'] ?? $currencyCfg['default_currency'] ?? 'BOB')));
        if ($selectedCurr === 'USD' && empty($currencyCfg['usd_enabled'])) {
            $selectedCurr = 'BOB';
        } elseif ($selectedCurr === 'BOB' && empty($currencyCfg['bob_enabled'])) {
            $selectedCurr = 'USD';
        }

        $payMethodChoice = strtolower(trim((string) ($validated['metodo_pago_preferido'] ?? ($selectedCurr === 'USD' ? 'tarjeta' : 'qr'))));
        if ($selectedCurr === 'USD') {
            $payMethodChoice = 'tarjeta';
        }

        $chargeDiscount = $discountBob;
        $chargeTotal = $totalBob;
        if ($selectedCurr === 'USD') {
            $usdSum = 0.0;
            foreach ($lineasDeuda as $i => $ln) {
                $unitUsd = round(((float) $ln['costo_unitario']) / $exchangeRate, 2);
                $lineasDeuda[$i]['costo_unitario'] = $unitUsd;
                $usdSum += $unitUsd * (int) $ln['cantidad'];
            }
            $chargeDiscount = $couponPct > 0 ? round($usdSum * ($couponPct / 100), 2) : 0.0;
            $chargeTotal = max(0, round($usdSum - $chargeDiscount, 2));
        }

        $billingEmail = mb_strtolower(trim($validated['email_cliente']));
        $emailTakenByOther = \App\Models\User::whereRaw('LOWER(email) = ?', [$billingEmail])
            ->where('id', '!=', $user->id)
            ->exists();

        if ($emailTakenByOther) {
            return response()->json([
                'ok' => false,
                'message' => 'El correo electrónico ingresado ya pertenece a otra cuenta registrada. Usa tu correo o uno disponible.',
                'errors' => [
                    'email_cliente' => ['Este correo ya está registrado por otro usuario.'],
                ],
            ], 422);
        }

        // Actualizar datos útiles en el perfil del comprador (sincronizado con Mi Perfil)
        $firstName = trim($validated['nombre_cliente']);
        $lastName = trim($validated['apellido_cliente']);
        $user->update(array_filter([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'name' => trim($firstName . ' ' . $lastName),
            'phone' => trim((string) ($validated['telefono'] ?? '')) ?: null,
            'doc_type' => (string) $validated['codigo_tipo_documento'],
            'nit' => trim((string) $validated['numero_documento']),
            'doc_complement' => trim((string) ($validated['complemento_documento'] ?? '')) ?: null,
            'company' => trim((string) $validated['razon_social']),
        ], fn($v) => $v !== null));

        $identificador = 'RP-' . date('YmdHis') . '-' . strtoupper(Str::random(6));
        $invoiceNumber = 'REC-' . date('Y') . '-' . strtoupper(Str::random(6));

        $order = Order::create([
            'user_id' => $user->id,
            'invoice_number' => $invoiceNumber,
            'authorization_code' => 'LIB-PEND',
            'libelula_identificador' => $identificador,
            'billing_name' => trim($validated['nombre_cliente'] . ' ' . $validated['apellido_cliente']),
            'billing_email' => $validated['email_cliente'],
            'billing_nit' => $validated['numero_documento'],
            'billing_company' => $validated['razon_social'],
            'payment_method' => $payMethodChoice === 'tarjeta'
                ? "Libélula · Tarjeta ({$selectedCurr})"
                : "Libélula · QR Simple ({$selectedCurr})",
            'status' => 'Pendiente',
            'coupon_code' => $couponCode,
            'discount_percent' => $couponPct,
            'subtotal_bob' => $subtotal,
            'discount_bob' => $discountBob,
            'total_bob' => $totalBob,
            'purchased_at' => now(),
        ]);
        $order->items()->createMany($orderItems);

        // Registrar deuda en Libélula (Manual v2.145) en la moneda seleccionada
        $libelulaPayload = [
            'moneda' => $selectedCurr,
            'email_cliente' => $validated['email_cliente'],
            'identificador_deuda' => $identificador,
            'descripcion' => 'Compra Recursos Pachabol (' . count($orderItems) . ' pack' . (count($orderItems) > 1 ? 's' : '') . ')',
            'nombre_cliente' => $validated['nombre_cliente'],
            'apellido_cliente' => $validated['apellido_cliente'],
            'codigo_cliente' => 'USR-' . $user->id,
            'codigo_tipo_documento' => $validated['codigo_tipo_documento'],
            'numero_documento' => $validated['numero_documento'],
            'complemento_documento' => $validated['complemento_documento'] ?? '',
            'razon_social' => $validated['razon_social'],
            'descuento_global' => $chargeDiscount,
            'lineas_detalle_deuda' => $lineasDeuda,
            'lineas_metadatos' => [
                ['nombre' => 'Sistema', 'dato' => 'Recursos Pachabol'],
                ['nombre' => 'Orden', 'dato' => $invoiceNumber],
                ['nombre' => 'MonedaCobro', 'dato' => $selectedCurr],
                ['nombre' => 'MetodoPago', 'dato' => $payMethodChoice === 'tarjeta' ? 'Tarjeta' : 'QR Simple'],
            ],
        ];

        $res = $this->libelula->registrarDeuda($libelulaPayload);
        $data = is_array($res['data']) ? $res['data'] : [];

        if (!$res['ok']) {
            $order->update([
                'libelula_raw_response' => json_encode($data ?: ['error' => $res['message']], JSON_UNESCAPED_UNICODE),
            ]);
            return response()->json([
                'ok' => false,
                'message' => $res['message'],
                'libelula' => $data,
            ], 422);
        }

        $txId = (string) ($data['id_transaccion'] ?? '');
        $payUrl = (string) ($data['url_pasarela_pagos'] ?? '');
        $qrUrl = $payMethodChoice === 'qr' ? (string) ($data['qr_simple_url'] ?? '') : '';
        $codRecaudacion = (string) ($data['codigo_recaudacion'] ?? '');

        if ($payMethodChoice === 'qr' && $qrUrl === '' && $payUrl !== '') {
            $qrUrl = (string) ($this->libelula->extraerQrDesdePasarela($payUrl) ?? '');
        }

        $order->update([
            'libelula_transaction_id' => $txId ?: null,
            'libelula_payment_url' => $payUrl ?: null,
            'libelula_qr_url' => $qrUrl ?: null,
            'libelula_codigo_recaudacion' => $codRecaudacion ?: null,
            'libelula_raw_response' => json_encode($data, JSON_UNESCAPED_UNICODE),
        ]);

        return response()->json([
            'ok' => true,
            'message' => $res['message'],
            'order_id' => $order->id,
            'identificador' => $identificador,
            'id_transaccion' => $txId,
            'payment_method_choice' => $payMethodChoice,
            'moneda' => $selectedCurr,
            'exchange_rate' => $exchangeRate,
            'total_charge' => $chargeTotal,
            'qr_simple_url' => $qrUrl,
            'url_pasarela_pagos' => $payUrl,
            'codigo_recaudacion' => $codRecaudacion,
            'subtotal_bob' => $subtotal,
            'discount_bob' => $discountBob,
            'total_bob' => $totalBob,
        ]);
    }

    /**
     * Consulta en vivo a Libélula (/rest/deuda/consultar_deudas/por_identificador)
     * para confirmar si el QR o pago en pasarela ya fue liquidado.
     */
    public function verificarEstado(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['ok' => false, 'message' => 'Sesión no iniciada.'], 401);
        }

        $identificador = trim((string) $request->input('identificador', ''));
        $orderId = $request->input('order_id');

        $order = Order::where('user_id', $user->id)
            ->when($orderId, fn($q) => $q->where('id', $orderId))
            ->when(!$orderId && $identificador !== '', fn($q) => $q->where('libelula_identificador', $identificador))
            ->first();

        if (!$order) {
            return response()->json(['ok' => false, 'message' => 'Orden no encontrada.'], 404);
        }

        if ($order->status === 'Pagado') {
            return response()->json([
                'ok' => true,
                'paid' => true,
                'status' => 'Pagado',
                'payment_method' => $order->payment_method,
                'invoice_url' => $order->libelula_invoice_url,
                'redirect_url' => route('perfil'),
            ]);
        }

        $res = $this->libelula->consultarDeudaPorIdentificador(
            $order->libelula_identificador,
            $order->libelula_codigo_recaudacion
        );

        $raw = is_array($res['data']) ? $res['data'] : [];
        $datos = is_array($raw['datos'] ?? null) ? $raw['datos'] : $raw;
        $isPaid = !empty($datos['pagado']);

        if ($isPaid) {
            $formaPago = (string) ($datos['forma_pago'] ?? 'Libélula QR / Online');
            $facturas = is_array($datos['facturas'] ?? null) ? $datos['facturas'] : [];
            $firstInv = $facturas[0] ?? [];

            $order->update([
                'status' => 'Pagado',
                'payment_method' => 'Libélula · ' . $formaPago,
                'authorization_code' => (string) ($datos['codigo_recaudacion'] ?? ($order->libelula_codigo_recaudacion ?: 'LIB-OK')),
                'libelula_invoice_id' => !empty($firstInv['numero_factura']) ? (string) $firstInv['numero_factura'] : $order->libelula_invoice_id,
                'libelula_invoice_url' => !empty($firstInv['url']) ? (string) $firstInv['url'] : $order->libelula_invoice_url,
                'purchased_at' => now(),
                'libelula_raw_response' => json_encode($raw, JSON_UNESCAPED_UNICODE),
            ]);

            $this->mailService->sendPurchaseConfirmation($order);

            return response()->json([
                'ok' => true,
                'paid' => true,
                'status' => 'Pagado',
                'payment_method' => $order->payment_method,
                'invoice_url' => $order->libelula_invoice_url,
                'redirect_url' => route('perfil'),
                'message' => '¡Pago confirmado en Libélula! Tus recursos ya están desbloqueados en Mi Perfil.',
            ]);
        }

        return response()->json([
            'ok' => true,
            'paid' => false,
            'status' => 'Pendiente',
            'message' => 'El pago aún figura pendiente en Libélula. Si acabas de pagar, espera unos segundos y verifica nuevamente.',
        ]);
    }

    /**
     * Callback oficial de Libélula (Manual v2.145: GET / POST con transaction_id, invoice_id, invoice_url).
     */
    public function libelulaCallback(Request $request): JsonResponse
    {
        $txId = trim((string) ($request->input('transaction_id') ?: $request->input('id_transaccion') ?: ''));
        $identificador = trim((string) ($request->input('identificador') ?: ''));
        $invoiceId = trim((string) ($request->input('invoice_id') ?: ''));
        $invoiceUrl = trim((string) ($request->input('invoice_url') ?: ''));

        if ($txId === '' && $identificador === '') {
            return response()->json(['ok' => false, 'message' => 'Falta transaction_id o identificador.'], 422);
        }

        $order = Order::when($txId !== '', fn($q) => $q->where('libelula_transaction_id', $txId))
            ->when($txId === '' && $identificador !== '', fn($q) => $q->where('libelula_identificador', $identificador))
            ->first();

        if (!$order) {
            return response()->json(['ok' => false, 'message' => 'Transacción no encontrada.'], 404);
        }

        $order->update([
            'status' => 'Pagado',
            'authorization_code' => $invoiceId !== '' ? $invoiceId : ($order->libelula_codigo_recaudacion ?: 'LIB-CB'),
            'libelula_invoice_id' => $invoiceId !== '' ? $invoiceId : $order->libelula_invoice_id,
            'libelula_invoice_url' => $invoiceUrl !== '' ? $invoiceUrl : $order->libelula_invoice_url,
            'purchased_at' => now(),
            'libelula_raw_response' => json_encode($request->all(), JSON_UNESCAPED_UNICODE),
        ]);

        $this->mailService->sendPurchaseConfirmation($order);

        return response()->json([
            'ok' => true,
            'status' => 'Pagado',
            'order_id' => $order->id,
            'invoice_number' => $order->invoice_number,
        ]);
    }

    protected function resolveCouponPercent(string $rawCode): int
    {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            return 0;
        }

        $dashDb = trim((string) config('database.connections.pachadash_mysql.database', ''));
        if ($dashDb !== '' && !app()->runningUnitTests()) {
            try {
                $coupon = DB::connection('pachadash_mysql')
                    ->table('recursos_coupons')
                    ->where('code', $code)
                    ->where('is_active', 1)
                    ->first();
                if ($coupon && ($coupon->discount_type ?? 'percent') === 'percent') {
                    return max(0, min(95, (int) round((float) $coupon->discount_value)));
                }
            } catch (\Throwable $e) {
                // Fallback al mapa estándar
            }
        }

        $localCoupons = [
            'PACHABOL10' => 10,
            'PACK360' => 15,
            'INGENIERO20' => 20,
        ];

        return $localCoupons[$code] ?? 0;
    }
}
