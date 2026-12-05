<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Compra Confirmada — Recursos Pachabol</title>
</head>
<body style="margin:0; padding:0; background:#f3f7fa; font-family:'Helvetica Neue', Arial, sans-serif; color:#0f172a;">
  <table width="100%" cellpadding="0" cellspacing="0" style="padding:28px 14px;">
    <tr>
      <td align="center">
        <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px; width:100%; background:#ffffff; border-radius:18px; border:1px solid #dbe7f0; overflow:hidden; box-shadow:0 12px 30px rgba(6,69,74,0.08);">
          <tr>
            <td style="background:linear-gradient(135deg, #06454a 0%, #05b66c 100%); padding:26px 28px; color:#ffffff;">
              <div style="font-size:12px; text-transform:uppercase; letter-spacing:1.2px; opacity:0.88; font-weight:700;">Notificaciones Pachabol</div>
              <h1 style="margin:6px 0 0; font-size:22px; font-weight:800;">✓ ¡Tu compra ha sido confirmada!</h1>
            </td>
          </tr>
          <tr>
            <td style="padding:26px 28px;">
              <p style="margin:0 0 14px; font-size:15px; line-height:1.6;">
                Hola <strong>{{ $order->billing_name }}</strong>, hemos confirmado tu pago correctamente. Tus recursos digitales ya están desbloqueados y listos para descargar en tu cuenta.
              </p>

              <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fbfd; border:1px solid #e2ecf4; border-radius:12px; padding:14px 16px; margin-bottom:18px; font-size:13px;">
                <tr>
                  <td style="padding:4px 0; color:#475569;">Orden / Comprobante:</td>
                  <td style="padding:4px 0; text-align:right; font-weight:700; color:#06454a;">{{ $order->invoice_number }}</td>
                </tr>
                <tr>
                  <td style="padding:4px 0; color:#475569;">Autorización / Recaudación:</td>
                  <td style="padding:4px 0; text-align:right; font-weight:700;">{{ $order->authorization_code }}</td>
                </tr>
                <tr>
                  <td style="padding:4px 0; color:#475569;">Razón Social / CI-NIT:</td>
                  <td style="padding:4px 0; text-align:right;">{{ $order->billing_company ?: $order->billing_name }} ({{ $order->billing_nit ?: 'S/N' }})</td>
                </tr>
                <tr>
                  <td style="padding:4px 0; color:#475569;">Método de Pago:</td>
                  <td style="padding:4px 0; text-align:right;">{{ $order->payment_method }}</td>
                </tr>
                <tr>
                  <td style="padding:8px 0 2px; border-top:1px dashed #cbd5e1; font-weight:800; color:#06454a;">Total Pagado:</td>
                  <td style="padding:8px 0 2px; border-top:1px dashed #cbd5e1; text-align:right; font-size:16px; font-weight:800; color:#059669;">Bs. {{ number_format((float) $order->total_bob, 2) }}</td>
                </tr>
              </table>

              <h3 style="margin:0 0 10px; font-size:14px; color:#06454a; text-transform:uppercase; letter-spacing:0.5px;">Recursos incluidos en tu compra</h3>
              <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; margin-bottom:22px; font-size:13px;">
                @foreach($order->items as $item)
                  <tr>
                    <td style="padding:9px 0; border-bottom:1px solid #eef2f6;">
                      <strong>{{ $item->product_title }}</strong><br>
                      <span style="color:#64748b; font-size:11.5px;">{{ $item->category_label }}</span>
                    </td>
                    <td style="padding:9px 0; border-bottom:1px solid #eef2f6; text-align:right; font-weight:700; white-space:nowrap;">
                      Bs. {{ number_format((float) $item->subtotal_bob, 2) }}
                    </td>
                  </tr>
                @endforeach
              </table>

              <div style="text-align:center; margin:24px 0 10px;">
                <a href="{{ $perfilUrl }}" style="display:inline-block; background:#05b66c; color:#ffffff; text-decoration:none; font-weight:800; font-size:14px; padding:13px 26px; border-radius:999px;">
                  Acceder a Mis Descargas en Mi Perfil
                </a>
              </div>

              @if(!empty($order->libelula_invoice_url))
                <div style="text-align:center; margin-top:12px;">
                  <a href="{{ $order->libelula_invoice_url }}" style="font-size:12.5px; color:#0284c7; font-weight:700;">Ver Factura Electrónica Libélula</a>
                </div>
              @endif
            </td>
          </tr>
          <tr>
            <td style="background:#f8fafc; padding:16px 28px; font-size:11.5px; color:#64748b; text-align:center; border-top:1px solid #e2e8f0;">
              Enviado automáticamente por {{ $fromName }} ({{ $fromAddress }}) · Recursos Pachabol
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
