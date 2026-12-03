<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CatalogoRecursosService
{
    /**
     * Categorías principales de la tienda.
     */
    public function categoriasTienda(): array
    {
        return [
            'syso' => [
                'slug' => 'syso',
                'name' => 'SYSO · Seguridad Ocupacional',
                'short' => 'SYSO / SST',
                'icon' => 'hard-hat',
                'desc' => 'Monitoreos ocupacionales, PGSST, matrices IPER, carga de fuego y normativa SST.',
            ],
            'medio-ambiente' => [
                'slug' => 'medio-ambiente',
                'name' => 'Medio Ambiente & IRAPs',
                'short' => 'Medio Ambiente',
                'icon' => 'trees',
                'desc' => 'FNCA, Manifiesto Ambiental, RAI, IAA, Licencias y Sistema ISO 14001:2015.',
            ],
            'inocuidad-alimentaria' => [
                'slug' => 'inocuidad-alimentaria',
                'name' => 'Inocuidad Alimentaria',
                'short' => 'Inocuidad',
                'icon' => 'shield-check',
                'desc' => 'Documentación ISO 22000:2018, Sistema HACCP y Norma NM 324:2010.',
            ],
            'gestion-empresarial' => [
                'slug' => 'gestion-empresarial',
                'name' => 'Sistemas de Gestión & Gerencial',
                'short' => 'Gestión & ISO',
                'icon' => 'briefcase',
                'desc' => 'Sistema Gerencial 360™ y sistemas ISO 9001, ISO 45001 e ISO 39001.',
            ],
        ];
    }

    /**
     * Clasifica cada producto real en su categoría visual y tags de filtro.
     */
    public function classifyProduct(array $raw): array
    {
        $titleLower = mb_strtolower($raw['title'] ?? '');
        $catsLower = mb_strtolower(implode(' ', $raw['raw_categories'] ?? []));
        $combined = $titleLower . ' ' . $catsLower;

        if (str_contains($combined, '22000') || str_contains($combined, 'haccp') || str_contains($combined, 'nm 324')) {
            return [
                'store_category' => 'inocuidad-alimentaria',
                'category_label' => 'Inocuidad Alimentaria',
                'filter_tags' => ['todos', 'inocuidad-alimentaria'],
            ];
        }

        if (
            str_contains($combined, 'medio ambiente') ||
            str_contains($combined, 'irap') ||
            str_contains($combined, 'fnca') ||
            str_contains($combined, 'manifiesto ambiental') ||
            str_contains($combined, 'registro ambiental') ||
            str_contains($combined, 'informe ambiental') ||
            str_contains($combined, 'sustancias peligrosas') ||
            str_contains($combined, '14001')
        ) {
            return [
                'store_category' => 'medio-ambiente',
                'category_label' => 'Medio Ambiente',
                'filter_tags' => ['todos', 'medio-ambiente'],
            ];
        }

        if (
            str_contains($combined, 'gerencial') ||
            str_contains($combined, '9001') ||
            str_contains($combined, '39001') ||
            str_contains($combined, '45001') ||
            str_contains($combined, 'sistemas de gestión') ||
            str_contains($combined, '31000')
        ) {
            return [
                'store_category' => 'gestion-empresarial',
                'category_label' => 'Gestión & ISO',
                'filter_tags' => ['todos', 'gestion-empresarial'],
            ];
        }

        $tags = ['todos', 'syso', 'seguridad', 'salud-ocupacional'];
        $label = 'SYSO / SST';
        if (str_contains($combined, 'monitoreo') || str_contains($combined, 'ruido') || str_contains($combined, 'ergonom')) {
            $label = 'Monitoreos SST';
        } elseif (str_contains($combined, 'pgsst')) {
            $label = 'PGSST';
        } elseif (str_contains($combined, 'iper')) {
            $label = 'Matrices IPER';
        }

        return [
            'store_category' => 'syso',
            'category_label' => $label,
            'filter_tags' => $tags,
        ];
    }

    /**
     * Genera módulos limpios para la página de detalle según el producto.
     */
    public function buildModulesForProduct(array $raw, string $storeCategory): array
    {
        if (($raw['slug'] ?? '') === 'sistema-gerencial-360') {
            return [
                ['num' => '01', 'icon' => 'crown', 'title' => 'Liderazgo Gerencial', 'items' => ['Estrategias de liderazgo', 'Gestión de equipos', 'Mejores prácticas']],
                ['num' => '02', 'icon' => 'users', 'title' => 'Recursos Humanos', 'items' => ['Gestión del talento', 'Planillas y beneficios', 'Normativas laborales']],
                ['num' => '03', 'icon' => 'bar-chart-3', 'title' => 'Control del Negocio con Excel', 'items' => ['Dashboards y reportes', 'Control financiero', 'Análisis de datos']],
                ['num' => '04', 'icon' => 'file-spreadsheet', 'title' => 'Formatos Excel para Negocios', 'items' => ['Plantillas listas para usar', 'Reportes ejecutivos', 'Automatización']],
                ['num' => '05', 'icon' => 'building-2', 'title' => 'Organización de Empresas', 'items' => ['Planificación estratégica', 'Gestión de proyectos', 'Mejora continua']],
                ['num' => '06', 'icon' => 'file-signature', 'title' => 'Contratos y Manuales', 'items' => ['Modelos de contratos', 'Manuales corporativos', 'Documentos legales']],
            ];
        }

        $numbered = [];
        foreach ($raw['raw_items'] ?? [] as $txt) {
            if (preg_match_all('/\d+\.\s*([^0-9]+?)(?=(?:\s+\d+\.|$))/u', $txt, $matches)) {
                foreach ($matches[1] as $m) {
                    $clean = trim($m, " .·");
                    if ($clean !== '') {
                        $numbered[] = $clean;
                    }
                }
            }
        }

        $iconsByCategory = [
            'syso' => ['shield-alert', 'hard-hat', 'clipboard-check', 'activity', 'file-spreadsheet', 'book-open'],
            'medio-ambiente' => ['trees', 'sprout', 'waves', 'scale', 'file-check-2', 'book-open'],
            'inocuidad-alimentaria' => ['shield-check', 'sparkles', 'thermometer', 'clipboard-list', 'flask-conical', 'award'],
            'gestion-empresarial' => ['award', 'clipboard-check', 'bar-chart-3', 'file-spreadsheet', 'building-2', 'file-text'],
        ];
        $icons = $iconsByCategory[$storeCategory] ?? $iconsByCategory['syso'];

        if (!empty($numbered)) {
            $modules = [];
            foreach (array_slice($numbered, 0, 6) as $idx => $heading) {
                $modules[] = [
                    'num' => str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                    'icon' => $icons[$idx % count($icons)],
                    'title' => $heading,
                    'items' => [
                        'Material técnico editable incluido',
                        'Listo para adaptar a tu proyecto',
                    ],
                ];
            }

            if (count($modules) < 4) {
                $modules[] = [
                    'num' => str_pad((string) (count($modules) + 1), 2, '0', STR_PAD_LEFT),
                    'icon' => 'file-spreadsheet',
                    'title' => 'Planillas y Formatos Editables',
                    'items' => ['Archivos en Word y Excel', 'Cálculos y registros listos'],
                ];
            }

            return $modules;
        }

        return [
            ['num' => '01', 'icon' => $icons[0], 'title' => 'Documentación Técnica Completa', 'items' => ['Estructura profesional editable', 'Adaptable a tu empresa o rubro']],
            ['num' => '02', 'icon' => $icons[1], 'title' => 'Normativa Vigente Aplicada', 'items' => ['Referencias legales actualizadas', 'Criterios técnicos de cumplimiento']],
            ['num' => '03', 'icon' => $icons[2], 'title' => 'Planillas y Matrices en Excel', 'items' => ['Hojas de cálculo prácticas', 'Tablas y registros ordenados']],
            ['num' => '04', 'icon' => $icons[3], 'title' => 'Formatos Word Listos para Uso', 'items' => ['Informes, actas y anexos', 'Personalización rápida']],
            ['num' => '05', 'icon' => $icons[4], 'title' => 'Guía Metodológica Paso a Paso', 'items' => ['Ejemplos reales desarrollados', 'Flujo claro de implementación']],
            ['num' => '06', 'icon' => $icons[5], 'title' => 'Actualizaciones y Soporte', 'items' => ['Descarga inmediata 24/7', 'Asesoría directa Pachabol']],
        ];
    }

    /**
     * Catálogo completo cargado desde storage/app/catalogo_pachabol.json.
     */
    public function catalogo(): array
    {
        $jsonPath = storage_path('app/catalogo_pachabol.json');
        $rawList = File::exists($jsonPath)
            ? (json_decode(File::get($jsonPath), true) ?: [])
            : [];

        $featuredMeta = [
            'sistema-gerencial-360' => [
                'rank' => 1,
                'badge' => 'TOP #1 MÁS VENDIDO',
                'rating' => '5.0',
                'sales' => '+520 profesionales',
                'highlight' => true,
            ],
            'guia-para-la-elaboracion-del-formulario-de-nivel-de-categorizacion-ambiental-fnca' => [
                'rank' => 2,
                'badge' => 'DESTACADO AMBIENTAL',
                'rating' => '4.9',
                'sales' => '+340 descargas',
                'highlight' => false,
            ],
            'estudio-de-carga-de-fuego' => [
                'rank' => 3,
                'badge' => 'FAVORITO SYSO / SST',
                'rating' => '4.9',
                'sales' => '+410 descargas',
                'highlight' => false,
            ],
        ];
        $featuredSlugs = array_keys($featuredMeta);

        $catalogo = [];

        foreach ($rawList as $raw) {
            $slug = $raw['slug'];
            $classif = $this->classifyProduct($raw);
            $title = $raw['title'];

            $sub = str_replace('¡EL MATERIAL MAS ACTUALIZADO DEL MERCADO!', '', $raw['subtitle'] ?? '');
            $sub = trim(preg_replace('/^\s*[·•\-]+\s*|\s*[·•\-]+\s*$/u', '', $sub));
            $sub = trim(preg_replace('/\s+/', ' ', $sub));
            if ($sub === '' || strlen($sub) < 10) {
                $sub = 'Documentación técnica editable en Word y Excel con normativa vigente lista para tus proyectos.';
            }

            $words = explode(' ', $title);
            $half = max(1, (int) ceil(count($words) / 2));
            $line1 = implode(' ', array_slice($words, 0, $half));
            $line2 = implode(' ', array_slice($words, $half));

            $gallery = $raw['gallery'] ?? [['src' => 'images/card-syso-pro.jpg', 'alt' => $title]];
            $coverImg = $gallery[0]['src'];

            $oldPriceBob = (float) ($raw['old_price_bob'] ?? 150);
            $priceBob = (float) ($raw['price_bob'] ?? 99);
            $sellerInfo = $featuredMeta[$slug] ?? [
                'rank' => null,
                'badge' => 'PACK RECOMENDADO',
                'rating' => '4.9',
                'sales' => '+220 descargas',
                'highlight' => false,
            ];

            $catalogo[$slug] = [
                'id' => $raw['id'] ?? null,
                'slug' => $slug,
                'featured' => in_array($slug, $featuredSlugs, true),
                'seller_badge' => $sellerInfo['badge'],
                'seller_rating' => $sellerInfo['rating'],
                'seller_sales' => $sellerInfo['sales'],
                'seller_highlight' => $sellerInfo['highlight'],
                'store_category' => $classif['store_category'],
                'page_title' => $title . ' | Recursos Pachabol',
                'breadcrumb' => $title,
                'badge' => 'MATERIAL ACTUALIZADO',
                'title_line1' => $line1,
                'title_line2' => $line2 ?: 'PACHABOL',
                'full_title' => $title,
                'subtitle' => $sub,
                'category' => $classif['category_label'],
                'filter_tags' => $classif['filter_tags'],
                'files_count' => $raw['files_info'] ?: 'Archivos editables',
                'size' => 'Descarga 24/7',
                'format_label' => 'Word / Excel',
                'card_img' => $coverImg,
                'card_alt' => $title,
                'old_price_bob' => $oldPriceBob,
                'price_bob' => $priceBob,
                'savings_bob' => max(0, $oldPriceBob - $priceBob),
                'discount' => $raw['discount'] ?? '',
                'discount_label' => !empty($raw['discount'])
                    ? trim(str_ireplace('OFF', '', (string) $raw['discount'])) . ' DESCUENTO'
                    : '',
                'features' => [
                    'Descarga inmediata 24/7',
                    '100% Editable en Excel y Word',
                    'Pago con QR, Tarjeta o PayPal',
                ],
                'gallery' => $gallery,
                'modules' => $this->buildModulesForProduct($raw, $classif['store_category']),
                'bonus' => [
                    'title' => 'BONUS ESTRATÉGICO:',
                    'subtitle' => 'Acceso Inmediato + Soporte Técnico',
                    'desc' => 'Utiliza los recursos en cualquier momento adaptándolos a tus necesidades profesionales.',
                    'badge' => 'Sin costo adicional',
                ],
            ];
        }

        return $catalogo;
    }

    /**
     * Construye el árbol navegable de carpetas y archivos para un recurso adquirido.
     */
    public function buildFolderTreeForProduct(array $producto): array
    {
        $slug = $producto['slug'];
        $children = [
            [
                'id' => $slug . '-folder-00',
                'name' => '00. Guía de Inicio y Licencia',
                'type' => 'folder',
                'updated_at' => '2026-04-10',
                'children' => [
                    [
                        'id' => $slug . '-file-guia',
                        'name' => 'Leeme_Primero_Guia_Rapida.pdf',
                        'type' => 'file',
                        'ext' => 'pdf',
                        'size' => '1.2 MB',
                        'updated_at' => '2026-04-10',
                        'description' => 'Instrucciones de organización e implementación para ' . $producto['full_title'] . '.',
                    ],
                    [
                        'id' => $slug . '-file-licencia',
                        'name' => 'Licencia_Uso_Profesional_Pachabol.pdf',
                        'type' => 'file',
                        'ext' => 'pdf',
                        'size' => '420 KB',
                        'updated_at' => '2026-04-10',
                        'description' => 'Certificado de licencia digital emitida por Recursos Pachabol.',
                    ],
                ],
            ],
        ];

        $extCycle = ['xlsx', 'docx', 'pdf', 'pptx'];
        $sizePool = ['1.8 MB', '940 KB', '3.4 MB', '2.1 MB', '680 KB', '4.2 MB'];

        foreach ($producto['modules'] ?? [] as $mIdx => $mod) {
            $modNum = $mod['num'] ?? str_pad((string) ($mIdx + 1), 2, '0', STR_PAD_LEFT);
            $modFolderId = $slug . '-mod-' . $modNum;
            $modChildren = [];

            foreach ($mod['items'] ?? [] as $iIdx => $itemName) {
                $ext = $extCycle[($mIdx + $iIdx) % count($extCycle)];
                $safeBase = Str::slug($itemName, '_');
                if ($safeBase === '') {
                    $safeBase = 'archivo_' . ($iIdx + 1);
                }

                $modChildren[] = [
                    'id' => $modFolderId . '-f' . ($iIdx + 1),
                    'name' => Str::title(str_replace('_', ' ', $safeBase)) . '.' . $ext,
                    'type' => 'file',
                    'ext' => $ext,
                    'size' => $sizePool[($mIdx + $iIdx) % count($sizePool)],
                    'updated_at' => '2026-04-12',
                    'description' => $itemName . ' — Módulo ' . $modNum . ' (' . $mod['title'] . ').',
                ];
            }

            // Subcarpeta de plantillas editables dentro de cada módulo para navegación multinivel
            $modChildren[] = [
                'id' => $modFolderId . '-editables',
                'name' => 'Plantillas Editables (' . $modNum . ')',
                'type' => 'folder',
                'updated_at' => '2026-04-14',
                'children' => [
                    [
                        'id' => $modFolderId . '-ed-xlsx',
                        'name' => 'Matriz_Editable_' . Str::slug($mod['title'], '_') . '.xlsx',
                        'type' => 'file',
                        'ext' => 'xlsx',
                        'size' => '2.6 MB',
                        'updated_at' => '2026-04-14',
                        'description' => 'Hoja de cálculo automatizada con fórmulas editables para ' . $mod['title'] . '.',
                    ],
                    [
                        'id' => $modFolderId . '-ed-docx',
                        'name' => 'Formato_Informe_' . Str::slug($mod['title'], '_') . '.docx',
                        'type' => 'file',
                        'ext' => 'docx',
                        'size' => '1.1 MB',
                        'updated_at' => '2026-04-14',
                        'description' => 'Plantilla editable en Word lista para personalizar con el logo de tu empresa.',
                    ],
                ],
            ];

            $children[] = [
                'id' => $modFolderId,
                'name' => $modNum . '. ' . $mod['title'],
                'type' => 'folder',
                'updated_at' => '2026-04-14',
                'children' => $modChildren,
            ];
        }

        $children[] = [
            'id' => $slug . '-folder-bonus',
            'name' => '99. Normativa y Bonus Complementario',
            'type' => 'folder',
            'updated_at' => '2026-04-15',
            'children' => [
                [
                    'id' => $slug . '-bonus-checklist',
                    'name' => 'Checklist_Verificacion_Cumplimiento.xlsx',
                    'type' => 'file',
                    'ext' => 'xlsx',
                    'size' => '890 KB',
                    'updated_at' => '2026-04-15',
                    'description' => 'Lista de verificación técnica para auditoría interna.',
                ],
                [
                    'id' => $slug . '-bonus-guia',
                    'name' => 'Compendio_Normativa_Aplicable_Bolivia.pdf',
                    'type' => 'file',
                    'ext' => 'pdf',
                    'size' => '5.4 MB',
                    'updated_at' => '2026-04-15',
                    'description' => 'Referencia normativa compilada para proyectos en Bolivia.',
                ],
            ],
        ];

        return [
            'id' => $slug,
            'name' => $producto['full_title'],
            'slug' => $slug,
            'category' => $producto['category'],
            'store_category' => $producto['store_category'],
            'card_img' => asset($producto['card_img']),
            'type' => 'folder',
            'updated_at' => '2026-04-15',
            'children' => $children,
        ];
    }

    /**
     * Cuenta recursivamente los archivos dentro de un nodo de carpeta.
     */
    public function countFilesInNode(array $node): int
    {
        if (($node['type'] ?? '') === 'file') {
            return 1;
        }

        $count = 0;
        foreach ($node['children'] ?? [] as $child) {
            $count += $this->countFilesInNode($child);
        }

        return $count;
    }

    /**
     * Busca un archivo por ID dentro de un árbol de carpetas.
     */
    public function findFileNode(array $node, string $fileId): ?array
    {
        if (($node['type'] ?? '') === 'file' && ($node['id'] ?? '') === $fileId) {
            return $node;
        }

        foreach ($node['children'] ?? [] as $child) {
            $found = $this->findFileNode($child, $fileId);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * Siembra pedidos y facturas realistas para un usuario comprador (idempotente).
     */
    public function seedDemoOrdersForUser(User $user): void
    {
        if ($user->orders()->exists()) {
            return;
        }

        $catalogo = $this->catalogo();
        $blueprintOrders = [
            [
                'invoice_number' => 'REC-2026-' . str_pad((string) ($user->id * 100 + 48), 5, '0', STR_PAD_LEFT),
                'authorization_code' => 'AUTH-PB-' . str_pad((string) ($user->id * 37 + 9104), 6, '0', STR_PAD_LEFT),
                'payment_method' => 'QR Simple',
                'coupon_code' => 'PACHABOL10',
                'discount_percent' => 10,
                'purchased_at' => now()->subDays(4),
                'slugs' => [
                    'sistema-gerencial-360',
                    'guia-para-la-elaboracion-del-formulario-de-nivel-de-categorizacion-ambiental-fnca',
                ],
            ],
            [
                'invoice_number' => 'REC-2026-' . str_pad((string) ($user->id * 100 + 21), 5, '0', STR_PAD_LEFT),
                'authorization_code' => 'AUTH-PB-' . str_pad((string) ($user->id * 29 + 7420), 6, '0', STR_PAD_LEFT),
                'payment_method' => 'Visa •••• 4821',
                'coupon_code' => null,
                'discount_percent' => 0,
                'purchased_at' => now()->subDays(16),
                'slugs' => [
                    'estudio-de-carga-de-fuego',
                ],
            ],
            [
                'invoice_number' => 'FAC-2026-' . str_pad((string) ($user->id * 100 + 9), 5, '0', STR_PAD_LEFT),
                'authorization_code' => 'AUTH-PB-' . str_pad((string) ($user->id * 19 + 5312), 6, '0', STR_PAD_LEFT),
                'payment_method' => 'Mastercard •••• 9014',
                'coupon_code' => 'PACK360',
                'discount_percent' => 15,
                'purchased_at' => now()->subDays(31),
                'slugs' => [
                    'documentacion-del-sistema-de-analisis-de-peligros-y-puntos-criticos-de-control-haccp',
                ],
            ],
        ];

        foreach ($blueprintOrders as $bp) {
            $itemsData = [];
            $subtotal = 0.0;

            foreach ($bp['slugs'] as $slug) {
                if (!isset($catalogo[$slug])) {
                    continue;
                }
                $prod = $catalogo[$slug];
                $price = (float) $prod['price_bob'];
                $subtotal += $price;
                $itemsData[] = [
                    'product_slug' => $prod['slug'],
                    'product_title' => $prod['full_title'],
                    'category_label' => $prod['category'],
                    'unit_price_bob' => $price,
                    'quantity' => 1,
                    'subtotal_bob' => $price,
                ];
            }

            if (empty($itemsData)) {
                continue;
            }

            $discountPct = (int) $bp['discount_percent'];
            $discountBob = round($subtotal * ($discountPct / 100), 2);
            $totalBob = max(0, round($subtotal - $discountBob, 2));

            $order = Order::create([
                'user_id' => $user->id,
                'invoice_number' => $bp['invoice_number'],
                'authorization_code' => $bp['authorization_code'],
                'billing_name' => $user->name,
                'billing_email' => $user->email,
                'billing_nit' => $user->nit ?: '4829103018',
                'billing_company' => $user->company ?: 'Profesional Independiente',
                'payment_method' => $bp['payment_method'],
                'status' => 'Pagado',
                'coupon_code' => $bp['coupon_code'],
                'discount_percent' => $discountPct,
                'subtotal_bob' => $subtotal,
                'discount_bob' => $discountBob,
                'total_bob' => $totalBob,
                'purchased_at' => $bp['purchased_at'],
            ]);

            $order->items()->createMany($itemsData);
        }
    }
}
