<?php

namespace App\Http\Controllers;

use App\Models\CommunityContribution;
use App\Services\CatalogoRecursosService;
use App\Services\RecursosCmsSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecursoController extends Controller
{
    public function __construct(
        private CatalogoRecursosService $catalogoService,
        private RecursosCmsSyncService $cmsSync
    ) {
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

        $faqs = $this->cmsSync->getFaqs() ?? [
            [
                'q' => '¿Cómo se realizan las descargas?',
                'a' => 'Después de completar tu compra podrás acceder a los recursos digitales y descargarlos de forma inmediata.',
            ],
            [
                'q' => '¿Qué métodos de pago están disponibles?',
                'a' => 'Puedes realizar tu pago mediante QR y tarjeta, según las opciones habilitadas al comprar.',
            ],
            [
                'q' => '¿Qué softwares necesito para abrir los recursos?',
                'a' => 'Dependiendo de cada recurso, encontrarás archivos en Microsoft Word (.docx), Excel (.xlsx), PDF, paquetes comprimidos WinZip/WinRAR (.zip/.rar) y, en packs específicos de planos o diseño, formatos para AutoCAD (.dwg), Photoshop (.psd) o Illustrator (.ai).',
            ],
            [
                'q' => '¿Las plantillas son editables?',
                'a' => 'Según el tipo de material, gran parte de los recursos se entrega en formatos editables y otros en archivos de consulta o diseño especializado.',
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

        $perPage = max(3, min(36, (int) ($this->cmsSync->getPageContents()['recStorePerPage'] ?? 9)));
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
     * Lista base de aportes gratuitos de la comunidad.
     */
    protected function catalogoComunidad(): array
    {
        return [
            [
                'slug' => 'checklist-inspeccion-epp-syso',
                'title' => 'Checklist Básico de Inspección de EPP en Obra',
                'description' => 'Lista práctica en tabla lista para imprimir o abrir en Excel para control diario de casco, guantes, calzado y arnés.',
                'area' => 'syso',
                'area_label' => 'SYSO · Seguridad',
                'cat_class' => 'cat-syso',
                'icon' => 'hard-hat',
                'format' => 'CSV / Excel',
                'author' => 'Comunidad & Pachabol',
                'filename' => 'checklist-inspeccion-epp-syso.csv',
                'content' => "ITEM,ELEMENTO EPP,CRITERIO DE INSPECCION,ESTADO (CUMPLE/NO CUMPLE),OBSERVACIONES\r\n1,Casco de seguridad,Sin fisuras y barbiquejo firme,,\r\n2,Lentes de proteccion,Visor limpio sin rayaduras profundas,,\r\n3,Guantes de trabajo,Costuras intactas segun riesgo de tarea,,\r\n4,Calzado con puntera,Suela antideslizante en buen estado,,\r\n5,Arnes cuerpo entero,Cintas sin desgaste y mosquetones operativos,,\r\n",
            ],
            [
                'slug' => 'formato-acta-comite-mixto-hyso',
                'title' => 'Guía Esquema de Acta para Reunión de Comité Mixto',
                'description' => 'Estructura base gratuita para documentar reuniones mensuales de higiene, seguridad ocupacional y bienestar.',
                'area' => 'syso',
                'area_label' => 'SYSO · Seguridad',
                'cat_class' => 'cat-syso',
                'icon' => 'clipboard-check',
                'format' => 'Texto / Word (.doc)',
                'author' => 'Aporte Técnico Pachabol',
                'filename' => 'guia-acta-comite-mixto.doc',
                'content' => "ACTA DE REUNION ORDINARIA - COMITE MIXTO DE HIGIENE Y SEGURIDAD OCUPACIONAL\n===========================================================================\nEmpresa / Institucion: ___________________________\nFecha y Hora: ____/____/202__   Ciudad: ____________\n\n1. ASISTENTES:\n- Presidente del Comite:\n- Secretario:\n- Vocales:\n\n2. ORDEN DEL DIA:\n- Revision de inspecciones del mes.\n- Seguimiento a acciones correctivas.\n- Capacitaciones ejecutadas y programadas.\n\n3. ACUERDOS Y COMPROMISOS:\n- Responsable | Accion | Fecha limite\n",
            ],
            [
                'slug' => 'matriz-basica-residuos-solidos',
                'title' => 'Planilla Modelo de Registro Diario de Residuos Sólidos',
                'description' => 'Tabla referencial para registrar generación y segregación de residuos aprovechables, comunes y especiales.',
                'area' => 'medio-ambiente',
                'area_label' => 'Medio Ambiente',
                'cat_class' => 'cat-ambiente',
                'icon' => 'trees',
                'format' => 'CSV / Excel',
                'author' => 'Comunidad Ambiental',
                'filename' => 'registro-residuos-solidos.csv',
                'content' => "FECHA,AREA GENERADORA,TIPO DE RESIDUO,CATEGORIA,PESO_KG,DESTINO FINAL,RESPONSABLE\r\n,Produccion,Carton y papel,Aprovechable,,,\r\n,Oficinas,Plasticos limpios,Reciclable,,,\r\n,Mantenimiento,Trapos con aceite,Especial / Peligroso,,,\r\n",
            ],
            [
                'slug' => 'checklist-buenas-practicas-bpm',
                'title' => 'Lista de Verificación Rápida BPM e Higiene del Personal',
                'description' => 'Formato práctico gratuito para verificar indumentaria, lavado de manos y limpieza inicial en áreas de alimentos.',
                'area' => 'inocuidad',
                'area_label' => 'Inocuidad Alimentaria',
                'cat_class' => 'cat-inocuidad',
                'icon' => 'shield-check',
                'format' => 'CSV / Excel',
                'author' => 'Comunidad & Pachabol',
                'filename' => 'checklist-bpm-higiene.csv',
                'content' => "NRO,REQUISITO BPM,CUMPLE,NO CUMPLE,ACCION CORRECTIVA\r\n1,Uso correcto de cofia y barbijo,,,\r\n2,Lavado y desinfeccion de manos al ingreso,,,\r\n3,Ausencia de joyas relojes y esmalte,,,\r\n4,Superficies de contacto limpias y sanitizadas,,,\r\n",
            ],
            [
                'slug' => 'plantilla-control-indicadores-kpi',
                'title' => 'Tabla Starter de Seguimiento Mensual de KPIs Operativos',
                'description' => 'Plantilla ligera gratuita para registrar meta mensual, valor ejecutado y porcentaje de cumplimiento por área.',
                'area' => 'gestion',
                'area_label' => 'Gestión Empresarial',
                'cat_class' => 'cat-gestion',
                'icon' => 'briefcase',
                'format' => 'CSV / Excel',
                'author' => 'Aporte Técnico Pachabol',
                'filename' => 'seguimiento-kpi-mensual.csv',
                'content' => "AREA,INDICADOR,META,EJECUTADO,CUMPLIMIENTO_PCT,OBSERVACIONES\r\nOperaciones,Cumplimiento cronograma,95%,,,\r\nSeguridad,Inspecciones ejecutadas,100%,,,\r\nCalidad,No conformidades cerradas a tiempo,90%,,,\r\n",
            ],
        ];
    }

    /**
     * Sección Aportes de la Comunidad (recursos gratuitos).
     */
    public function comunidad(): View
    {
        $areaMeta = [
            'syso' => ['area_label' => 'SYSO · Seguridad', 'cat_class' => 'cat-syso', 'icon' => 'hard-hat'],
            'medio-ambiente' => ['area_label' => 'Medio Ambiente', 'cat_class' => 'cat-ambiente', 'icon' => 'trees'],
            'inocuidad' => ['area_label' => 'Inocuidad Alimentaria', 'cat_class' => 'cat-inocuidad', 'icon' => 'shield-check'],
            'gestion' => ['area_label' => 'Gestión Empresarial', 'cat_class' => 'cat-gestion', 'icon' => 'briefcase'],
        ];

        $uploaded = CommunityContribution::where('is_active', true)
            ->where('status', 'aprobado')
            ->latest()
            ->get()
            ->map(function (CommunityContribution $row) use ($areaMeta) {
                $meta = $areaMeta[$row->area] ?? $areaMeta['gestion'];

                return [
                    'slug' => $row->slug,
                    'title' => $row->title,
                    'description' => $row->description,
                    'area' => $row->area,
                    'area_label' => $row->area_label ?: $meta['area_label'],
                    'cat_class' => $meta['cat_class'],
                    'icon' => $meta['icon'],
                    'format' => $row->format_label,
                    'author' => $row->author_name,
                    'filename' => $row->original_filename,
                    'created_at' => $row->created_at?->format('d/m/Y') ?? date('d/m/Y'),
                ];
            })
            ->all();

        $aportes = array_merge($uploaded, $this->catalogoComunidad());

        return view('comunidad', compact('aportes'));
    }

    /**
     * Descarga directa y gratuita de un aporte de la comunidad.
     */
    public function descargarAporte(string $slug)
    {
        $dbContribution = CommunityContribution::where('slug', $slug)
            ->where('is_active', true)
            ->where('status', 'aprobado')
            ->first();

        if ($dbContribution && \Illuminate\Support\Facades\Storage::disk('local')->exists($dbContribution->file_path)) {
            $dbContribution->increment('downloads_count');

            return \Illuminate\Support\Facades\Storage::disk('local')->download(
                $dbContribution->file_path,
                $dbContribution->original_filename
            );
        }

        $aportes = collect($this->catalogoComunidad())->keyBy('slug');
        if (!$aportes->has($slug)) {
            abort(404);
        }

        $item = $aportes->get($slug);
        $filename = $item['filename'];
        $content = $item['content'];

        return response($content, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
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

        $cmsCoupon = $this->cmsSync->findActiveCoupon($code);
        if ($cmsCoupon && ($cmsCoupon['percent'] ?? 0) > 0) {
            return response()->json([
                'ok' => true,
                'code' => $cmsCoupon['code'],
                'percent' => $cmsCoupon['percent'],
                'label' => $cmsCoupon['label'],
            ]);
        }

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
        $cms = $this->cmsSync->getPageContents();
        $waText = $cms['recContactWhatsapp'] ?? '+591 76767729';
        $waDigits = preg_replace('/\D+/', '', $waText) ?: '59176767729';
        $email = $cms['recContactEmail'] ?? 'contacto@pachabol.com';
        $address = $cms['recContactAddress'] ?? 'Av. Raúl Salmón #26, Edif. Victoria, Planta Baja Of. 7 · La Paz, Bolivia';

        $canales = [
            [
                'icon' => 'message-circle',
                'title' => 'WhatsApp Directo',
                'value' => $waText,
                'desc' => 'Atención inmediata con asesores técnicos para consultas y compras.',
                'href' => 'https://wa.me/' . $waDigits,
                'cta' => 'Chatear ahora',
                'external' => true,
            ],
            [
                'icon' => 'mail',
                'title' => 'Correo Electrónico',
                'value' => $email,
                'desc' => 'Soporte para licencias, facturación y requerimientos corporativos.',
                'href' => 'mailto:' . $email,
                'cta' => 'Enviar correo',
                'external' => false,
            ],
            [
                'icon' => 'map-pin',
                'title' => 'Oficina Central',
                'value' => 'La Paz · Bolivia',
                'desc' => $address,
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
