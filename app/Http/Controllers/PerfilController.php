<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CatalogoRecursosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PerfilController extends Controller
{
    public function __construct(private CatalogoRecursosService $catalogoService)
    {
    }

    /**
     * Página de Mi Perfil del comprador: mosaico de compras, explorador por carpetas y facturas.
     */
    public function index(Request $request): View
    {
        $catalogo = $this->catalogoService->catalogo();
        $user = Auth::user();
        $isGuestPreview = false;

        if ($user) {
            $orders = $user->orders()->with('items')->get();
            $profile = [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?: '+591 76767729',
                'company' => $user->company ?: 'Profesional Independiente',
                'nit' => $user->nit ?: 'Sin registrar',
                'city' => $user->city ?: 'Bolivia',
                'member_since' => $user->created_at?->format('d/m/Y') ?? date('d/m/Y'),
            ];
        } else {
            $isGuestPreview = true;
            $demoUser = User::where('email', 'carlos@pachabol.com')->with('orders.items')->first();

            if ($demoUser && $demoUser->orders->isNotEmpty()) {
                $orders = $demoUser->orders;
                $profile = [
                    'name' => $demoUser->name,
                    'email' => $demoUser->email,
                    'phone' => $demoUser->phone ?: '+591 76767729',
                    'company' => $demoUser->company ?: 'Consultora Técnica Andina SRL',
                    'nit' => $demoUser->nit ?: '4829103018',
                    'city' => $demoUser->city ?: 'La Paz, Bolivia',
                    'member_since' => $demoUser->created_at?->format('d/m/Y') ?? '15/01/2026',
                ];
            } else {
                $orders = $this->buildFallbackPreviewOrders($catalogo);
                $profile = [
                    'name' => 'Ing. Carlos Mendoza',
                    'email' => 'carlos@pachabol.com',
                    'phone' => '+591 76767729',
                    'company' => 'Consultora Técnica Andina SRL',
                    'nit' => '4829103018',
                    'city' => 'La Paz, Bolivia',
                    'member_since' => '15/01/2026',
                ];
            }
        }

        $purchasedMap = [];
        $invoices = [];
        $totalSpentBob = 0.0;

        foreach ($orders as $order) {
            $totalSpentBob += (float) $order->total_bob;
            $invoiceItems = [];

            foreach ($order->items as $item) {
                $slug = $item->product_slug;
                $prod = $catalogo[$slug] ?? null;
                $invoiceItems[] = [
                    'slug' => $slug,
                    'title' => $item->product_title,
                    'category' => $item->category_label,
                    'unit_price_bob' => number_format((float) $item->unit_price_bob, 2, '.', ''),
                    'quantity' => (int) $item->quantity,
                    'subtotal_bob' => number_format((float) $item->subtotal_bob, 2, '.', ''),
                ];

                if ($prod && !isset($purchasedMap[$slug])) {
                    $tree = $this->catalogoService->buildFolderTreeForProduct($prod);
                    $filesTotal = $this->catalogoService->countFilesInNode($tree);

                    $purchasedMap[$slug] = array_merge($prod, [
                        'invoice_number' => $order->invoice_number,
                        'purchased_at' => $order->purchased_at?->format('d/m/Y') ?? date('d/m/Y'),
                        'paid_price_bob' => number_format((float) $item->subtotal_bob, 2, '.', ''),
                        'files_total' => $filesTotal,
                        'folder_tree' => $tree,
                    ]);
                }
            }

            $invoices[] = [
                'id' => $order->id ?? $order->invoice_number,
                'invoice_number' => $order->invoice_number,
                'authorization_code' => $order->authorization_code,
                'billing_name' => $order->billing_name,
                'billing_email' => $order->billing_email,
                'billing_nit' => $order->billing_nit ?: 'S/N',
                'billing_company' => $order->billing_company ?: 'Particular',
                'payment_method' => $order->payment_method,
                'status' => $order->status,
                'coupon_code' => $order->coupon_code,
                'discount_percent' => (int) $order->discount_percent,
                'subtotal_bob' => number_format((float) $order->subtotal_bob, 2, '.', ''),
                'discount_bob' => number_format((float) $order->discount_bob, 2, '.', ''),
                'total_bob' => number_format((float) $order->total_bob, 2, '.', ''),
                'purchased_at' => $order->purchased_at?->format('d/m/Y H:i') ?? date('d/m/Y H:i'),
                'purchased_date' => $order->purchased_at?->format('d/m/Y') ?? date('d/m/Y'),
                'items' => $invoiceItems,
            ];
        }

        $purchasedResources = array_values($purchasedMap);
        $folderTrees = array_map(fn(array $r) => $r['folder_tree'], $purchasedResources);
        $totalFilesAvailable = array_sum(array_column($purchasedResources, 'files_total'));

        $stats = [
            'total_packs' => count($purchasedResources),
            'total_files' => $totalFilesAvailable,
            'total_invoices' => count($invoices),
            'total_spent_bob' => number_format($totalSpentBob, 2, '.', ''),
        ];

        $initials = collect(explode(' ', trim($profile['name'])))
            ->filter(fn(string $part) => !in_array(mb_strtolower(rtrim($part, '.')), ['ing', 'lic', 'dr', 'arq'], true))
            ->take(2)
            ->map(fn(string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
        if ($initials === '') {
            $initials = 'RP';
        }

        return view('perfil', compact(
            'isGuestPreview',
            'profile',
            'initials',
            'purchasedResources',
            'folderTrees',
            'invoices',
            'stats'
        ));
    }

    /**
     * Acceso rápido de demostración como cliente comprador verificado.
     */
    public function demoLogin(Request $request): RedirectResponse
    {
        $buyer = User::firstOrCreate(
            ['email' => 'carlos@pachabol.com'],
            [
                'name' => 'Ing. Carlos Mendoza',
                'phone' => '+591 76767729',
                'company' => 'Consultora Técnica Andina SRL',
                'nit' => '4829103018',
                'city' => 'La Paz, Bolivia',
                'password' => Hash::make('pachabol123'),
            ]
        );

        $this->catalogoService->seedDemoOrdersForUser($buyer);

        Auth::login($buyer, true);
        $request->session()->regenerate();

        return redirect()->route('perfil');
    }

    /**
     * Activa packs y facturas de muestra en la cuenta autenticada si aún no tiene compras.
     */
    public function seedDemoPurchases(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['ok' => false, 'message' => 'Debes iniciar sesión primero.'], 401);
        }

        $this->catalogoService->seedDemoOrdersForUser($user);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Recursos y facturas cargados en tu perfil.']);
        }

        return redirect()->route('perfil');
    }

    /**
     * Actualiza los datos de facturación y perfil del usuario autenticado.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['ok' => false, 'message' => 'Inicia sesión para guardar los cambios de tu perfil.'], 401);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:140'],
            'nit' => ['nullable', 'string', 'max:40'],
            'city' => ['nullable', 'string', 'max:100'],
        ], [
            'name.required' => 'Tu nombre completo es obligatorio.',
        ]);

        $user->update($validated);

        return response()->json([
            'ok' => true,
            'message' => 'Datos del perfil actualizados correctamente.',
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?: '',
                'company' => $user->company ?: '',
                'nit' => $user->nit ?: '',
                'city' => $user->city ?: '',
            ],
        ]);
    }

    /**
     * Descarga un archivo técnico dentro de la estructura de carpetas de un recurso.
     */
    public function downloadFile(string $slug, string $fileId): Response
    {
        $catalogo = $this->catalogoService->catalogo();
        abort_unless(isset($catalogo[$slug]), 404);

        $producto = $catalogo[$slug];
        $tree = $this->catalogoService->buildFolderTreeForProduct($producto);
        $file = $this->catalogoService->findFileNode($tree, $fileId);
        abort_unless($file !== null, 404);

        $content = implode("\r\n", [
            '============================================================',
            'RECURSOS PACHABOL - ARCHIVO DIGITAL AUTORIZADO',
            '============================================================',
            'Pack / Recurso : ' . $producto['full_title'],
            'Categoría      : ' . $producto['category'],
            'Archivo        : ' . $file['name'],
            'Formato        : ' . strtoupper((string) ($file['ext'] ?? 'DOC')),
            'Tamaño ref.    : ' . ($file['size'] ?? '1.0 MB'),
            'Actualización  : ' . ($file['updated_at'] ?? date('Y-m-d')),
            '------------------------------------------------------------',
            'Descripción:',
            $file['description'] ?? 'Documento técnico editable listo para implementar.',
            '------------------------------------------------------------',
            'Soporte técnico 24/7: contacto@pachabol.com | +591 76767729',
            '============================================================',
        ]);

        $downloadName = pathinfo($file['name'], PATHINFO_FILENAME) . '_Ficha_Recursos_Pachabol.txt';

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $downloadName . '"',
        ]);
    }

    /**
     * Pedidos de vista previa en memoria cuando la BD aún no tiene usuarios sembrados.
     *
     * @return array<int, object>
     */
    private function buildFallbackPreviewOrders(array $catalogo): array
    {
        $p1 = $catalogo['sistema-gerencial-360'] ?? null;
        $p2 = $catalogo['guia-para-la-elaboracion-del-formulario-de-nivel-de-categorizacion-ambiental-fnca'] ?? null;
        $p3 = $catalogo['estudio-de-carga-de-fuego'] ?? null;
        $p4 = $catalogo['documentacion-del-sistema-de-analisis-de-peligros-y-puntos-criticos-de-control-haccp'] ?? null;

        $orders = [];

        if ($p1 && $p2) {
            $sub1 = (float) $p1['price_bob'] + (float) $p2['price_bob'];
            $disc1 = round($sub1 * 0.10, 2);
            $orders[] = (object) [
                'id' => 1,
                'invoice_number' => 'REC-2026-00148',
                'authorization_code' => 'AUTH-PB-948210',
                'billing_name' => 'Ing. Carlos Mendoza',
                'billing_email' => 'carlos@pachabol.com',
                'billing_nit' => '4829103018',
                'billing_company' => 'Consultora Técnica Andina SRL',
                'payment_method' => 'QR Simple',
                'status' => 'Pagado',
                'coupon_code' => 'PACHABOL10',
                'discount_percent' => 10,
                'subtotal_bob' => $sub1,
                'discount_bob' => $disc1,
                'total_bob' => round($sub1 - $disc1, 2),
                'purchased_at' => now()->subDays(4),
                'items' => [
                    (object) [
                        'product_slug' => $p1['slug'],
                        'product_title' => $p1['full_title'],
                        'category_label' => $p1['category'],
                        'unit_price_bob' => $p1['price_bob'],
                        'quantity' => 1,
                        'subtotal_bob' => $p1['price_bob'],
                    ],
                    (object) [
                        'product_slug' => $p2['slug'],
                        'product_title' => $p2['full_title'],
                        'category_label' => $p2['category'],
                        'unit_price_bob' => $p2['price_bob'],
                        'quantity' => 1,
                        'subtotal_bob' => $p2['price_bob'],
                    ],
                ],
            ];
        }

        if ($p3) {
            $orders[] = (object) [
                'id' => 2,
                'invoice_number' => 'REC-2026-00121',
                'authorization_code' => 'AUTH-PB-881420',
                'billing_name' => 'Ing. Carlos Mendoza',
                'billing_email' => 'carlos@pachabol.com',
                'billing_nit' => '4829103018',
                'billing_company' => 'Consultora Técnica Andina SRL',
                'payment_method' => 'Visa •••• 4821',
                'status' => 'Pagado',
                'coupon_code' => null,
                'discount_percent' => 0,
                'subtotal_bob' => $p3['price_bob'],
                'discount_bob' => 0,
                'total_bob' => $p3['price_bob'],
                'purchased_at' => now()->subDays(16),
                'items' => [
                    (object) [
                        'product_slug' => $p3['slug'],
                        'product_title' => $p3['full_title'],
                        'category_label' => $p3['category'],
                        'unit_price_bob' => $p3['price_bob'],
                        'quantity' => 1,
                        'subtotal_bob' => $p3['price_bob'],
                    ],
                ],
            ];
        }

        if ($p4) {
            $sub3 = (float) $p4['price_bob'];
            $disc3 = round($sub3 * 0.15, 2);
            $orders[] = (object) [
                'id' => 3,
                'invoice_number' => 'FAC-2026-00089',
                'authorization_code' => 'AUTH-PB-734112',
                'billing_name' => 'Ing. Carlos Mendoza',
                'billing_email' => 'carlos@pachabol.com',
                'billing_nit' => '4829103018',
                'billing_company' => 'Consultora Técnica Andina SRL',
                'payment_method' => 'Mastercard •••• 9014',
                'status' => 'Pagado',
                'coupon_code' => 'PACK360',
                'discount_percent' => 15,
                'subtotal_bob' => $sub3,
                'discount_bob' => $disc3,
                'total_bob' => round($sub3 - $disc3, 2),
                'purchased_at' => now()->subDays(31),
                'items' => [
                    (object) [
                        'product_slug' => $p4['slug'],
                        'product_title' => $p4['full_title'],
                        'category_label' => $p4['category'],
                        'unit_price_bob' => $p4['price_bob'],
                        'quantity' => 1,
                        'subtotal_bob' => $p4['price_bob'],
                    ],
                ],
            ];
        }

        return $orders;
    }
}
