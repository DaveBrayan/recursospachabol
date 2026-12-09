<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CatalogoRecursosService;
use App\Services\LibelulaGatewayService;
use App\Services\PayPalGatewayService;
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
        private PayPalGatewayService $paypal,
        private RecursosMailService $mailService
    ) {
    }

    /**
     * Página dedicada de Checkout (Login / Registro + Datos + QR / Tarjeta Libélula / PayPal).
     */
    public function index(): View
    {
        $user = Auth::user();
        $gw = $this->libelula->getConfig();
        $ppCfg = $this->paypal->getConfig();
        $currencyCfg = app(RecursosCmsSyncService::class)->getCurrencySettings();
        $gatewayReady = $gw['appkey'] !== '';
        $paypalReady = $this->paypal->isEnabled();
        $paypalClientId = $paypalReady ? $ppCfg['client_id'] : '';
        $moneda = $currencyCfg['default_currency'] ?? ($gw['moneda'] ?? 'BOB');
        $emiteFactura = (bool) ($gw['emite_factura'] ?? false);

        return view('checkout', compact(
            'user',
            'gatewayReady',
            'paypalReady',
            'paypalClientId',
            'moneda',
            'emiteFactura',
            'currencyCfg'
        ));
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
                'message' => 'Inicia sesión o crea tu cuenta en el Paso 1 para realizar el pago.',
            ], 401);
        }

        $validated = $request->validate([
            'nombre_cliente' => ['required', 'string', 'min:2', 'max:100'],
            'apellido_cliente' => ['required', 'string', 'min:2', 'max:100'],
            'email_cliente' => ['required', 'email', 'max:190'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'codigo_tipo_documento' => ['nullable', 'string', 'in:1,2,3,4,5,CI,CIX,PAS,OD,NIT'],
            'numero_documento' => ['nullable', 'string', 'max:40'],
            'complemento_documento' => ['nullable', 'string', 'max:15'],
            'razon_social' => ['nullable', 'string', 'max:140'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'moneda_seleccionada' => ['nullable', 'string', 'in:BOB,USD'],
            'metodo_pago_preferido' => ['nullable', 'string', 'in:qr,tarjeta'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.slug' => ['required', 'string', 'max:180'],
        ], [
            'nombre_cliente.required' => 'Ingresa tu nombre.',
            'apellido_cliente.required' => 'Ingresa tu apellido.',
            'email_cliente.required' => 'Ingresa tu correo para comprobante y acceso.',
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
        $docType = trim((string) ($validated['codigo_tipo_documento'] ?? '')) ?: ($user->doc_type ?: '1');
        $docNumber = trim((string) ($validated['numero_documento'] ?? '')) ?: ($user->nit ?: '0');
        $docComplement = trim((string) ($validated['complemento_documento'] ?? '')) ?: (string) ($user->doc_complement ?? '');
        $razonSocial = trim((string) ($validated['razon_social'] ?? '')) ?: ($user->company ?: trim($firstName . ' ' . $lastName));

        $user->update(array_filter([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'name' => trim($firstName . ' ' . $lastName),
            'phone' => trim((string) ($validated['telefono'] ?? '')) ?: null,
            'doc_type' => $docType,
            'nit' => $docNumber !== '0' ? $docNumber : null,
            'doc_complement' => $docComplement ?: null,
            'company' => $razonSocial ?: null,
        ], fn($v) => $v !== null));

        $identificador = 'RP-' . date('YmdHis') . '-' . strtoupper(Str::random(6));
        $invoiceNumber = 'REC-' . date('Y') . '-' . strtoupper(Str::random(6));

        $order = Order::create([
            'user_id' => $user->id,
            'invoice_number' => $invoiceNumber,
            'authorization_code' => 'LIB-PEND',
            'libelula_identificador' => $identificador,
            'billing_name' => trim($firstName . ' ' . $lastName),
            'billing_email' => $validated['email_cliente'],
            'billing_nit' => $docNumber,
            'billing_company' => $razonSocial,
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
            'nombre_cliente' => $firstName,
            'apellido_cliente' => $lastName,
            'codigo_cliente' => 'USR-' . $user->id,
            'codigo_tipo_documento' => $docType,
            'numero_documento' => $docNumber,
            'complemento_documento' => $docComplement,
            'razon_social' => $razonSocial,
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

    /**
     * Crea una orden PayPal Checkout v2 en USD (POST /api/checkout/paypal/create-order).
     */
    public function crearOrdenPayPal(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'ok' => false,
                'require_auth' => true,
                'message' => 'Inicia sesión o crea tu cuenta en el Paso 1 para pagar con PayPal.',
            ], 401);
        }

        if (!$this->paypal->isEnabled()) {
            return response()->json([
                'ok' => false,
                'message' => 'PayPal Checkout no está habilitado o faltan credenciales en PachaDash → Ajustes → Pasarela de Pagos.',
            ], 422);
        }

        $validated = $request->validate([
            'nombre_cliente' => ['required', 'string', 'min:2', 'max:100'],
            'apellido_cliente' => ['required', 'string', 'min:2', 'max:100'],
            'email_cliente' => ['required', 'email', 'max:190'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.slug' => ['required', 'string', 'max:180'],
        ], [
            'nombre_cliente.required' => 'Ingresa tu nombre.',
            'apellido_cliente.required' => 'Ingresa tu apellido.',
            'email_cliente.required' => 'Ingresa tu correo para comprobante y acceso.',
            'items.required' => 'Tu carrito está vacío.',
        ]);

        $catalogo = $this->catalogoService->catalogo();
        $orderItems = [];
        $subtotal = 0.0;
        $usdSubtotal = 0.0;

        $currencyCfg = app(RecursosCmsSyncService::class)->getCurrencySettings();
        $exchangeRate = max(0.1, (float) ($currencyCfg['usd_exchange_rate'] ?? 6.96));

        foreach ($validated['items'] as $reqItem) {
            $slug = (string) $reqItem['slug'];
            if (!isset($catalogo[$slug])) {
                continue;
            }
            $prod = $catalogo[$slug];
            $price = round((float) $prod['price_bob'], 2);
            $subtotal += $price;
            $usdSubtotal += round($price / $exchangeRate, 2);

            $orderItems[] = [
                'product_slug' => $prod['slug'],
                'product_title' => $prod['full_title'],
                'category_label' => $prod['category'] ?? 'Recursos Digitales',
                'unit_price_bob' => $price,
                'quantity' => 1,
                'subtotal_bob' => $price,
            ];
        }

        if (empty($orderItems)) {
            return response()->json([
                'ok' => false,
                'message' => 'Los productos seleccionados no están disponibles en el catálogo.',
            ], 422);
        }

        $billingEmail = mb_strtolower(trim($validated['email_cliente']));
        $emailTakenByOther = \App\Models\User::whereRaw('LOWER(email) = ?', [$billingEmail])
            ->where('id', '!=', $user->id)
            ->exists();
        if ($emailTakenByOther) {
            return response()->json([
                'ok' => false,
                'message' => 'El correo electrónico ingresado ya pertenece a otra cuenta registrada.',
                'errors' => ['email_cliente' => ['Este correo ya está registrado por otro usuario.']],
            ], 422);
        }

        $couponPct = $this->resolveCouponPercent($validated['coupon_code'] ?? '');
        $couponCode = $couponPct > 0 ? strtoupper(trim((string) $validated['coupon_code'])) : null;
        $discountBob = round($subtotal * ($couponPct / 100), 2);
        $totalBob = max(0, round($subtotal - $discountBob, 2));
        $usdDiscount = $couponPct > 0 ? round($usdSubtotal * ($couponPct / 100), 2) : 0.0;
        $totalUsd = max(0.01, round($usdSubtotal - $usdDiscount, 2));

        $firstName = trim($validated['nombre_cliente']);
        $lastName = trim($validated['apellido_cliente']);
        $user->update(array_filter([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'name' => trim($firstName . ' ' . $lastName),
            'phone' => trim((string) ($validated['telefono'] ?? '')) ?: null,
        ], fn($v) => $v !== null));

        $identificador = 'PP-' . date('YmdHis') . '-' . strtoupper(Str::random(6));
        $invoiceNumber = 'REC-' . date('Y') . '-' . strtoupper(Str::random(6));

        $order = Order::create([
            'user_id' => $user->id,
            'invoice_number' => $invoiceNumber,
            'authorization_code' => 'PP-PEND',
            'libelula_identificador' => $identificador,
            'billing_name' => trim($firstName . ' ' . $lastName),
            'billing_email' => $validated['email_cliente'],
            'billing_nit' => (string) ($user->nit ?: '0'),
            'billing_company' => (string) ($user->company ?: trim($firstName . ' ' . $lastName)),
            'payment_method' => 'PayPal (USD)',
            'status' => 'Pendiente',
            'coupon_code' => $couponCode,
            'discount_percent' => $couponPct,
            'subtotal_bob' => $subtotal,
            'discount_bob' => $discountBob,
            'total_bob' => $totalBob,
            'purchased_at' => now(),
        ]);
        $order->items()->createMany($orderItems);

        $res = $this->paypal->createOrder([
            'total_usd' => $totalUsd,
            'identificador' => $identificador,
            'invoice_number' => $invoiceNumber,
            'description' => 'Compra Recursos Pachabol (' . count($orderItems) . ' pack' . (count($orderItems) > 1 ? 's' : '') . ')',
        ]);

        $ppData = is_array($res['data']) ? $res['data'] : [];
        if (!$res['ok'] || empty($ppData['id'])) {
            $order->update([
                'libelula_raw_response' => json_encode($ppData ?: ['error' => $res['message']], JSON_UNESCAPED_UNICODE),
            ]);
            return response()->json([
                'ok' => false,
                'message' => $res['message'],
                'paypal' => $ppData,
            ], 422);
        }

        $approveUrl = '';
        foreach (($ppData['links'] ?? []) as $lnk) {
            if (($lnk['rel'] ?? '') === 'approve' && !empty($lnk['href'])) {
                $approveUrl = (string) $lnk['href'];
                break;
            }
        }

        $order->update([
            'libelula_transaction_id' => (string) $ppData['id'],
            'libelula_payment_url' => $approveUrl ?: null,
            'libelula_raw_response' => json_encode($ppData, JSON_UNESCAPED_UNICODE),
        ]);

        return response()->json([
            'ok' => true,
            'order_id' => $order->id,
            'identificador' => $identificador,
            'paypal_order_id' => (string) $ppData['id'],
            'approve_url' => $approveUrl,
            'total_usd' => $totalUsd,
            'exchange_rate' => $exchangeRate,
        ]);
    }

    /**
     * Captura y confirma el pago en PayPal tras aprobación del cliente.
     */
    public function capturarOrdenPayPal(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['ok' => false, 'message' => 'Sesión no iniciada.'], 401);
        }

        $paypalOrderId = trim((string) $request->input('paypal_order_id', ''));
        $orderId = $request->input('order_id');

        if ($paypalOrderId === '' && empty($orderId)) {
            return response()->json(['ok' => false, 'message' => 'Falta identificador de orden PayPal.'], 422);
        }

        $order = Order::where('user_id', $user->id)
            ->when($orderId, fn($q) => $q->where('id', $orderId))
            ->when($paypalOrderId !== '', fn($q) => $q->where('libelula_transaction_id', $paypalOrderId))
            ->first();

        if (!$order) {
            return response()->json(['ok' => false, 'message' => 'Orden no encontrada.'], 404);
        }

        if ($order->status === 'Pagado') {
            return response()->json([
                'ok' => true,
                'paid' => true,
                'status' => 'Pagado',
                'redirect_url' => route('perfil'),
                'message' => '¡Pago confirmado en PayPal! Tus recursos ya están habilitados en Mi Perfil.',
            ]);
        }

        $targetPpId = $paypalOrderId ?: (string) $order->libelula_transaction_id;
        $cap = $this->paypal->captureOrder($targetPpId);
        $data = is_array($cap['data']) ? $cap['data'] : [];
        $topStatus = strtoupper((string) ($data['status'] ?? ''));
        $captureObj = $data['purchase_units'][0]['payments']['captures'][0] ?? [];
        $captureStatus = strtoupper((string) ($captureObj['status'] ?? ''));

        if (!$cap['ok'] || ($topStatus !== 'COMPLETED' && $captureStatus !== 'COMPLETED')) {
            return response()->json([
                'ok' => false,
                'paid' => false,
                'message' => $cap['message'] ?: 'PayPal no confirmó la captura del pago.',
                'paypal' => $data,
            ], 422);
        }

        $captureId = (string) ($captureObj['id'] ?? $targetPpId);
        $order->update([
            'status' => 'Pagado',
            'payment_method' => 'PayPal (USD)',
            'authorization_code' => $captureId ?: $targetPpId,
            'libelula_codigo_recaudacion' => $captureId ?: null,
            'purchased_at' => now(),
            'libelula_raw_response' => json_encode($data, JSON_UNESCAPED_UNICODE),
        ]);

        $this->mailService->sendPurchaseConfirmation($order);

        return response()->json([
            'ok' => true,
            'paid' => true,
            'status' => 'Pagado',
            'capture_id' => $captureId,
            'redirect_url' => route('perfil'),
            'message' => '¡Pago confirmado con PayPal! Tus recursos ya están desbloqueados en Mi Perfil.',
        ]);
    }

    /**
     * Webhook oficial de PayPal (POST /api/paypal/webhook).
     */
    public function paypalWebhook(Request $request): JsonResponse
    {
        $event = $request->json()->all();
        if (!is_array($event) || empty($event['event_type'])) {
            $event = $request->all();
        }

        if (!$this->paypal->verifyWebhookSignature($request->headers->all(), $event)) {
            return response()->json(['ok' => false, 'message' => 'Firma de webhook PayPal inválida.'], 401);
        }

        $eventType = strtoupper((string) ($event['event_type'] ?? ''));
        $resource = is_array($event['resource'] ?? null) ? $event['resource'] : [];

        if (!in_array($eventType, ['PAYMENT.CAPTURE.COMPLETED', 'CHECKOUT.ORDER.COMPLETED', 'CHECKOUT.ORDER.APPROVED'], true)) {
            return response()->json(['ok' => true, 'ignored' => $eventType]);
        }

        $customId = trim((string) ($resource['custom_id'] ?? ($resource['purchase_units'][0]['custom_id'] ?? '')));
        $ppOrderId = trim((string) ($resource['supplementary_data']['related_ids']['order_id'] ?? ($resource['id'] ?? '')));
        $captureId = trim((string) ($resource['id'] ?? ''));

        $order = Order::when($customId !== '', fn($q) => $q->where('libelula_identificador', $customId))
            ->when($customId === '' && $ppOrderId !== '', fn($q) => $q->where('libelula_transaction_id', $ppOrderId))
            ->first();

        if (!$order && $ppOrderId !== '') {
            $order = Order::where('libelula_transaction_id', $ppOrderId)->first();
        }

        if (!$order) {
            return response()->json(['ok' => true, 'matched' => false]);
        }

        if ($order->status !== 'Pagado' && $eventType !== 'CHECKOUT.ORDER.APPROVED') {
            $order->update([
                'status' => 'Pagado',
                'payment_method' => 'PayPal (USD)',
                'authorization_code' => $captureId ?: ($order->libelula_transaction_id ?: 'PP-WH'),
                'libelula_codigo_recaudacion' => $captureId ?: $order->libelula_codigo_recaudacion,
                'purchased_at' => now(),
                'libelula_raw_response' => json_encode($event, JSON_UNESCAPED_UNICODE),
            ]);
            $this->mailService->sendPurchaseConfirmation($order);
        }

        return response()->json(['ok' => true, 'matched' => true, 'order_id' => $order->id]);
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
