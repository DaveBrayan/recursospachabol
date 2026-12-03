<?php

namespace App\Http\Controllers;

use App\Services\CatalogoRecursosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecursoController extends Controller
{
    public function __construct(private CatalogoRecursosService $catalogoService)
    {
    }

    /**
     * Categorías principales de la tienda.
     */
    protected function categoriasTienda(): array
    {
        return $this->catalogoService->categoriasTienda();
    }

    /**
     * Catálogo completo cargado desde storage/app/catalogo_pachabol.json.
     */
    protected function catalogo(): array
    {
        return $this->catalogoService->catalogo();
    }

    /**
     * Página principal (Home).
     */
    public function home(): View
    {
        $catalogo = $this->catalogo();

        $recursos = array_values(array_filter(
            $catalogo,
            fn(array $item) => $item['featured'] === true
        ));

        $categorias = [
            ['slug' => 'todos', 'label' => 'Todos'],
            ['slug' => 'medio-ambiente', 'label' => 'Medio Ambiente'],
            ['slug' => 'syso', 'label' => 'SYSO / SST'],
            ['slug' => 'inocuidad-alimentaria', 'label' => 'Inocuidad Alimentaria'],
            ['slug' => 'gestion-empresarial', 'label' => 'Gestión & ISO'],
        ];

        $faqs = [
            [
                'q' => '¿Cómo se realizan las descargas?',
                'a' => 'Después de completar tu compra podrás acceder a los recursos digitales y descargarlos de forma inmediata.',
            ],
            [
                'q' => '¿Qué métodos de pago están disponibles?',
                'a' => 'Puedes realizar tu pago mediante QR y tarjeta, según las opciones habilitadas al comprar.',
            ],
            [
                'q' => '¿Las plantillas son editables?',
                'a' => 'Sí, los recursos indicados como editables pueden adaptarse completamente a tus necesidades profesionales.',
            ],
        ];

        $totalCatalogo = count($catalogo);

        return view('home', compact('recursos', 'categorias', 'faqs', 'totalCatalogo'));
    }

    /**
     * Página de Tienda: productos reales paginados de 9 en 9 (mosaico 3x3).
     */
    public function tienda(Request $request): View
    {
        $catalogo = array_values($this->catalogo());
        $categoriasMeta = $this->categoriasTienda();
        $categoriaActiva = trim((string) $request->query('categoria', 'todos'));
        $totalProductos = count($catalogo);

        $filtrados = array_values(array_filter($catalogo, function (array $item) use ($categoriaActiva) {
            if ($categoriaActiva === '' || $categoriaActiva === 'todos') {
                return true;
            }

            return ($item['store_category'] ?? '') === $categoriaActiva
                || in_array($categoriaActiva, $item['filter_tags'] ?? [], true);
        }));

        $perPage = 9;
        $totalFiltrados = count($filtrados);
        $lastPage = max(1, (int) ceil($totalFiltrados / $perPage));
        $currentPage = min($lastPage, max(1, (int) $request->query('page', 1)));
        $offset = ($currentPage - 1) * $perPage;
        $productos = array_slice($filtrados, $offset, $perPage);

        $fromItem = $totalFiltrados > 0 ? $offset + 1 : 0;
        $toItem = min($totalFiltrados, $offset + count($productos));

        return view('tienda', compact(
            'productos',
            'categoriasMeta',
            'categoriaActiva',
            'totalProductos',
            'totalFiltrados',
            'currentPage',
            'lastPage',
            'perPage',
            'fromItem',
            'toItem'
        ));
    }

    /**
     * Endpoint AJAX para buscar y filtrar recursos en tiempo real.
     */
    public function buscar(Request $request): JsonResponse
    {
        $query = mb_strtolower(trim((string) $request->query('q', '')));
        $categoria = trim((string) $request->query('categoria', 'todos'));
        $scope = trim((string) $request->query('scope', 'home'));

        $catalogo = $this->catalogo();

        $filtrados = array_filter($catalogo, function (array $item) use ($query, $categoria, $scope) {
            if ($scope === 'home' && $query === '' && $categoria === 'todos' && !$item['featured']) {
                return false;
            }

            if ($categoria !== '' && $categoria !== 'todos') {
                if (!in_array($categoria, $item['filter_tags'] ?? [], true) && ($item['store_category'] ?? '') !== $categoria) {
                    return false;
                }
            }

            if ($query !== '') {
                $searchable = mb_strtolower(implode(' ', [
                    $item['full_title'],
                    $item['subtitle'],
                    $item['category'],
                    implode(' ', array_column($item['modules'] ?? [], 'title')),
                ]));

                return str_contains($searchable, $query);
            }

            return true;
        });

        $items = array_values(array_map(function (array $item) {
            return [
                'slug' => $item['slug'],
                'store_category' => $item['store_category'],
                'category' => $item['category'],
                'full_title' => $item['full_title'],
                'subtitle' => $item['subtitle'],
                'files_count' => $item['files_count'],
                'size' => $item['size'],
                'format_label' => $item['format_label'] ?? 'Editable',
                'price_bob' => number_format($item['price_bob'], 2, '.', ''),
                'old_price_bob' => number_format($item['old_price_bob'], 2, '.', ''),
                'savings_bob' => number_format($item['savings_bob'] ?? 0, 2, '.', ''),
                'discount' => $item['discount'],
                'discount_label' => $item['discount_label'],
                'seller_badge' => $item['seller_badge'] ?? 'PACK RECOMENDADO',
                'seller_rating' => $item['seller_rating'] ?? '4.9',
                'seller_sales' => $item['seller_sales'] ?? '+220 descargas',
                'seller_highlight' => $item['seller_highlight'] ?? false,
                'card_img' => asset($item['card_img']),
                'card_alt' => $item['card_alt'],
                'detail_url' => route('detalle', $item['slug']),
                'filter_tags' => $item['filter_tags'] ?? ['todos'],
            ];
        }, $filtrados));

        return response()->json([
            'ok' => true,
            'query' => $query,
            'categoria' => $categoria,
            'total' => count($items),
            'items' => $items,
        ]);
    }

    /**
     * Validación AJAX de cupones de descuento para el carrito lateral.
     */
    public function validarCupon(Request $request): JsonResponse
    {
        $code = strtoupper(trim((string) $request->input('code', $request->query('code', ''))));

        $cupones = [
            'PACHABOL10' => ['percent' => 10, 'label' => '10% de descuento bienvenida'],
            'PACK360' => ['percent' => 15, 'label' => '15% de descuento Pack 360'],
            'INGENIERO20' => ['percent' => 20, 'label' => '20% de descuento especial Ingenieros'],
        ];

        if ($code === '' || !isset($cupones[$code])) {
            return response()->json([
                'ok' => false,
                'message' => 'Código inválido. Prueba con PACHABOL10, PACK360 o INGENIERO20.',
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'code' => $code,
            'percent' => $cupones[$code]['percent'],
            'label' => $cupones[$code]['label'],
        ]);
    }

    /**
     * Página de detalle del recurso (basada en Detalle_plantilla.html).
     */
    public function detalle(?string $slug = null): View
    {
        $catalogo = $this->catalogo();
        $firstKey = array_key_first($catalogo);
        $key = ($slug && isset($catalogo[$slug])) ? $slug : ($catalogo['sistema-gerencial-360']['slug'] ?? $firstKey);
        $producto = $catalogo[$key];

        $faqs = [
            [
                'q' => '¿Los recursos son descargables de inmediato?',
                'a' => 'Sí. Una vez confirmado el pago, tendrás acceso a la descarga de los recursos.',
            ],
            [
                'q' => '¿El pago es seguro?',
                'a' => 'La compra cuenta con opciones de pago y un proceso diseñado para proteger tus datos.',
            ],
            [
                'q' => '¿Hay algún costo adicional?',
                'a' => 'No. Todos los archivos y guías listadas están incluidas sin cargos ocultos.',
            ],
        ];

        return view('detalle', compact('producto', 'faqs'));
    }

    /**
     * Página dedicada de Contactos y Soporte 24/7.
     */
    public function contactos(): View
    {
        $canales = [
            [
                'icon' => 'message-circle',
                'title' => 'WhatsApp Directo',
                'value' => '+591 76358189',
                'value' => '+591 76767729',
                'desc' => 'Atención inmediata con asesores técnicos para consultas y compras.',
                'href' => 'https://wa.link/3lf4u6',
                'href' => 'https://wa.me/59176767729',
                'cta' => 'Chatear ahora',
                'external' => true,
            ],
            [
                'icon' => 'mail',
                'title' => 'Correo Electrónico',
                'value' => 'contacto@pachabol.com',
                'desc' => 'Soporte para licencias, facturación y requerimientos corporativos.',
                'href' => 'mailto:contacto@pachabol.com',
                'cta' => 'Enviar correo',
                'external' => false,
            ],
            [
                'icon' => 'map-pin',
                'title' => 'Oficina Central',
                'value' => 'La Paz · Bolivia',
                'desc' => 'Av. Raúl Salmón #26, Edif. Victoria, Planta Baja Of. 7.',
                'href' => '#contactFormCard',
                'cta' => 'Escribir mensaje',
                'external' => false,
            ],
        ];

        return view('contactos', compact('canales'));
    }

    /**
     * Procesa el formulario de contacto vía AJAX.
     */
    public function enviarContacto(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'asunto' => ['required', 'string', 'max:160'],
            'mensaje' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'nombre.required' => 'Por favor ingresa tu nombre completo.',
            'email.required' => 'Ingresa un correo electrónico de contacto.',
            'email.email' => 'El formato del correo electrónico no es válido.',
            'asunto.required' => 'Selecciona o indica el motivo de tu consulta.',
            'mensaje.required' => 'Cuéntanos brevemente en qué podemos ayudarte.',
            'mensaje.min' => 'El mensaje debe tener al menos 10 caracteres.',
        ]);

        return response()->json([
            'ok' => true,
            'message' => '¡Mensaje recibido! Un asesor de Pachabol responderá a ' . $data['email'] . ' a la brevedad.',
            'data' => $data,
        ]);
    }
}
