<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CatalogoRecursosService
{
    public function __construct(private ?RecursosCmsSyncService $cmsSync = null)
    {
        $this->cmsSync ??= app(RecursosCmsSyncService::class);
    }

    /**
     * Categorías principales de la tienda.
     */
    public function categoriasTienda(): array
    {
        $defaults = [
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

        $dbCats = $this->cmsSync->getCategories();
        if (empty($dbCats)) {
            return $defaults;
        }

        $synced = [];
        foreach ($dbCats as $cat) {
            $slug = (string) ($cat['slug'] ?? '');
            if ($slug === '') {
                continue;
            }
            $synced[$slug] = [
                'slug' => $slug,
                'name' => (string) ($cat['name'] ?? ($defaults[$slug]['name'] ?? $slug)),
                'short' => (string) ($cat['short_name'] ?? ($defaults[$slug]['short'] ?? $slug)),
                'icon' => (string) ($cat['icon'] ?? ($defaults[$slug]['icon'] ?? 'layers')),
                'desc' => (string) ($cat['description'] ?? ($defaults[$slug]['desc'] ?? '')),
            ];
        }

        return !empty($synced) ? $synced : $defaults;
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
                'files_count' => $raw['files_info'] ?: 'Documentos y plantillas',
                'size' => 'Descarga 24/7',
                'format_label' => 'Word, Excel, PDF y complementarios',
                'updated_at' => $raw['updated_at'] ?? '2026',
                'updated_note' => 'Actualizado · Normativa vigente',
                'is_updated' => true,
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
                    'Incluye archivos editables y de consulta (según recurso)',
                    'Actualizaciones incluidas ante cambios normativos',
                    'Pago con QR, Tarjeta o PayPal',
                ],
                'gallery' => $gallery,
                'modules' => ($modules = $this->buildModulesForProduct($raw, $classif['store_category'])),
                'sheet' => $this->buildProductSheet($raw, $classif['store_category'], $modules, $title, $sub, (string) ($raw['files_info'] ?? '')),
                'bonus' => [
                    'title' => 'RESPALDO Y ACTUALIZACIONES:',
                    'subtitle' => 'Acceso Inmediato + Actualización Normativa + Soporte',
                    'desc' => 'Actualizamos nuestros recursos cuando cambia la normativa vigente o se subsana alguna observación técnica.',
                    'badge' => 'Incluido sin costo',
                ],
            ];
        }

        return $this->mergeWithPachadashProducts($catalogo);
    }

    /**
     * Sincroniza cambios de productos gestionados desde PachaDash sobre el catálogo base.
     */
    protected function mergeWithPachadashProducts(array $catalogo): array
    {
        $dbProducts = $this->cmsSync->getProducts();
        if (empty($dbProducts)) {
            return $catalogo;
        }

        foreach ($dbProducts as $row) {
            $slug = (string) ($row['slug'] ?? '');
            if ($slug === '') {
                continue;
            }

            if (!(bool) ($row['is_active'] ?? true)) {
                unset($catalogo[$slug]);
                continue;
            }

            $title = trim((string) ($row['title'] ?? '')) ?: ($catalogo[$slug]['full_title'] ?? 'Recurso Técnico');
            $sub = trim((string) ($row['subtitle'] ?? '')) ?: ($catalogo[$slug]['subtitle'] ?? '');
            $words = explode(' ', $title);
            $half = max(1, (int) ceil(count($words) / 2));
            $line1 = implode(' ', array_slice($words, 0, $half));
            $line2 = implode(' ', array_slice($words, $half)) ?: 'PACHABOL';

            $priceBob = (float) ($row['price_bob'] ?? ($catalogo[$slug]['price_bob'] ?? 99));
            $oldPriceBob = (float) ($row['old_price_bob'] ?? ($catalogo[$slug]['old_price_bob'] ?? 150));
            $discountText = trim((string) ($row['discount_text'] ?? ($catalogo[$slug]['discount'] ?? '')));
            $gallery = is_string($row['gallery'] ?? null) ? json_decode($row['gallery'], true) : ($row['gallery'] ?? null);
            $modules = is_string($row['modules'] ?? null) ? json_decode($row['modules'], true) : ($row['modules'] ?? null);
            $folders = is_string($row['folders'] ?? null) ? json_decode($row['folders'], true) : ($row['folders'] ?? null);
            $features = is_string($row['features'] ?? null) ? json_decode($row['features'], true) : ($row['features'] ?? null);
            $bonus = is_string($row['bonus'] ?? null) ? json_decode($row['bonus'], true) : ($row['bonus'] ?? null);
            $storeCat = (string) ($row['category_slug'] ?? ($catalogo[$slug]['store_category'] ?? 'syso'));
            $catLabel = (string) ($row['category_label'] ?? ($catalogo[$slug]['category'] ?? 'SYSO / SST'));

            if (isset($catalogo[$slug])) {
                $existing = $catalogo[$slug];
                $resolvedGallery = (is_array($gallery) && !empty($gallery)) ? $gallery : $existing['gallery'];
                $resolvedModules = (is_array($modules) && !empty($modules)) ? $modules : $existing['modules'];
                $resolvedFeatures = (is_array($features) && !empty($features)) ? $features : $existing['features'];
                $resolvedFilesCount = trim((string) ($row['files_info'] ?? '')) ?: $existing['files_count'];

                $catalogo[$slug] = array_merge($existing, [
                    'featured' => (bool) ($row['featured'] ?? $existing['featured']),
                    'seller_badge' => trim((string) ($row['badge'] ?? '')) ?: $existing['seller_badge'],
                    'seller_highlight' => (bool) ($row['is_top_seller'] ?? $existing['seller_highlight']),
                    'store_category' => $storeCat,
                    'page_title' => $title . ' | Recursos Pachabol',
                    'breadcrumb' => $title,
                    'title_line1' => $line1,
                    'title_line2' => $line2,
                    'full_title' => $title,
                    'subtitle' => $sub,
                    'category' => $catLabel,
                    'filter_tags' => ['todos', $storeCat],
                    'files_count' => $resolvedFilesCount,
                    'size' => trim((string) ($row['size_label'] ?? '')) ?: $existing['size'],
                    'format_label' => trim((string) ($row['format_label'] ?? '')) ?: $existing['format_label'],
                    'card_img' => $resolvedGallery[0]['src'] ?? $existing['card_img'],
                    'card_alt' => $title,
                    'old_price_bob' => $oldPriceBob,
                    'price_bob' => $priceBob,
                    'savings_bob' => max(0, $oldPriceBob - $priceBob),
                    'discount' => $discountText,
                    'discount_label' => $discountText !== '' ? trim(str_ireplace('OFF', '', $discountText)) . ' DESCUENTO' : '',
                    'features' => $resolvedFeatures,
                    'gallery' => $resolvedGallery,
                    'modules' => $resolvedModules,
                    'folders' => (is_array($folders) && !empty($folders)) ? $folders : ($existing['folders'] ?? []),
                    'sheet' => $this->buildProductSheet(['slug' => $slug], $storeCat, $resolvedModules, $title, $sub, $resolvedFilesCount),
                    'bonus' => (is_array($bonus) && !empty($bonus['title'])) ? $bonus : $existing['bonus'],
                ]);
                continue;
            }

            $resolvedGallery = (is_array($gallery) && !empty($gallery)) ? $gallery : [['src' => 'images/card-syso-pro.jpg', 'alt' => $title]];
            $resolvedModules = (is_array($modules) && !empty($modules)) ? $modules : $this->buildModulesForProduct(['slug' => $slug], $storeCat);
            $resolvedFilesCount = trim((string) ($row['files_info'] ?? '')) ?: 'Documentos y plantillas';

            $catalogo[$slug] = [
                'id' => $row['id'] ?? null,
                'slug' => $slug,
                'featured' => (bool) ($row['featured'] ?? false),
                'seller_badge' => trim((string) ($row['badge'] ?? '')) ?: 'PACK RECOMENDADO',
                'seller_rating' => '5.0',
                'seller_sales' => '+120 descargas',
                'seller_highlight' => (bool) ($row['is_top_seller'] ?? false),
                'store_category' => $storeCat,
                'page_title' => $title . ' | Recursos Pachabol',
                'breadcrumb' => $title,
                'badge' => 'MATERIAL ACTUALIZADO',
                'title_line1' => $line1,
                'title_line2' => $line2,
                'full_title' => $title,
                'subtitle' => $sub,
                'category' => $catLabel,
                'filter_tags' => ['todos', $storeCat],
                'files_count' => $resolvedFilesCount,
                'size' => trim((string) ($row['size_label'] ?? '')) ?: 'Descarga 24/7',
                'format_label' => trim((string) ($row['format_label'] ?? '')) ?: 'Word, Excel, PDF y complementarios',
                'updated_at' => '2026',
                'updated_note' => 'Actualizado · Normativa vigente',
                'is_updated' => true,
                'card_img' => $resolvedGallery[0]['src'] ?? 'images/card-syso-pro.jpg',
                'card_alt' => $title,
                'old_price_bob' => $oldPriceBob,
                'price_bob' => $priceBob,
                'savings_bob' => max(0, $oldPriceBob - $priceBob),
                'discount' => $discountText,
                'discount_label' => $discountText !== '' ? trim(str_ireplace('OFF', '', $discountText)) . ' DESCUENTO' : '',
                'features' => (is_array($features) && !empty($features)) ? $features : [
                    'Descarga inmediata 24/7',
                    'Incluye archivos editables y de consulta (según recurso)',
                    'Actualizaciones incluidas ante cambios normativos',
                    'Pago con QR, Tarjeta o PayPal',
                ],
                'gallery' => $resolvedGallery,
                'modules' => $resolvedModules,
                'folders' => is_array($folders) ? $folders : [],
                'sheet' => $this->buildProductSheet(['slug' => $slug], $storeCat, $resolvedModules, $title, $sub, $resolvedFilesCount),
                'bonus' => (is_array($bonus) && !empty($bonus['title'])) ? $bonus : [
                    'title' => 'RESPALDO Y ACTUALIZACIONES:',
                    'subtitle' => 'Acceso Inmediato + Actualización Normativa + Soporte',
                    'desc' => 'Actualizamos nuestros recursos cuando cambia la normativa vigente o se subsana alguna observación técnica.',
                    'badge' => 'Incluido sin costo',
                ],
            ];
        }

        // Reordenar colocando primero los productos más recientes de PachaDash (id DESC)
        $ordered = [];
        foreach ($dbProducts as $row) {
            $slug = (string) ($row['slug'] ?? '');
            if ($slug !== '' && isset($catalogo[$slug])) {
                $ordered[$slug] = $catalogo[$slug];
            }
        }
        foreach ($catalogo as $slug => $item) {
            if (!isset($ordered[$slug])) {
                $ordered[$slug] = $item;
            }
        }

        return $ordered;
    }

    /**
     * Construye la ficha descriptiva unificada del recurso (Descripción, Qué incluye,
     * Contenido técnico específico y Beneficios con política de actualización).
     */
    public function buildProductSheet(
        array $raw,
        string $storeCategory,
        array $modules,
        string $title,
        string $subtitle,
        string $filesInfo = ''
    ): array {
        $titleLower = mb_strtolower($title);
        $rawItems = array_values(array_filter(
            $raw['raw_items'] ?? [],
            fn($txt) => is_string($txt) && trim($txt) !== '' && stripos($txt, 'MATERIAL MAS ACTUALIZADO') === false
        ));

        $commercialByCat = [
            'syso' => "Recurso técnico de Seguridad y Salud Ocupacional ({$title}), estructurado con criterios prácticos para facilitar su elaboración, revisión y adaptación a las condiciones de tu empresa o institución.",
            'medio-ambiente' => "Documentación técnica ambiental ({$title}) orientada al cumplimiento normativo, elaboración de instrumentos regulatorios de prevención y control, y gestión ambiental aplicada.",
            'inocuidad-alimentaria' => "Paquete técnico especializado en Inocuidad Alimentaria ({$title}) con guías, procedimientos y registros diseñados para implementar sistemas sanitarios y preventivos confiables.",
            'gestion-empresarial' => "Herramienta técnica de Gestión Empresarial ({$title}) con metodologías, plantillas y formatos estructurados para optimizar procesos, indicadores y control organizacional.",
        ];

        $commercial = $commercialByCat[$storeCategory] ?? $commercialByCat['syso'];
        if ($subtitle !== '' && mb_strlen($subtitle) > 25 && !str_contains(mb_strtolower($subtitle), 'editable en word y excel')) {
            $commercial .= ' ' . rtrim($subtitle, '.') . '.';
        }

        $includes = [
            'Documento técnico y guía metodológica principal del recurso.',
            'Formatos, planillas y registros de apoyo listos para adaptar.',
            'Documentación normativa vigente de referencia y anexos correspondientes.',
            $filesInfo !== ''
                ? "Contenido del paquete: {$filesInfo} organizado en carpetas."
                : 'Archivos organizados por módulos en formatos propios del pack (Word, Excel, PDF, ZIP u otros).',
        ];

        $technical = [];
        if (str_contains($titleLower, 'pgsst')) {
            $technical = [
                'Desarrollo de los 13 puntos exigidos para el PGSST.',
                'Ejemplos adaptables para cada apartado del programa.',
                'Matriz de Identificación de Peligros y Evaluación de Riesgos (IPER).',
                'Estudios de carga de fuego y criterios de prevención contra incendios.',
                'Monitoreos ocupacionales de ruido, iluminación, ventilación y estrés térmico.',
                'Informe de simulacro, planillas de registro y cronogramas.',
                'Documentación normativa boliviana y anexos de respaldo.',
            ];
        } elseif (str_contains($titleLower, 'carga de fuego')) {
            $technical = [
                'Memoria descriptiva y cálculo completo de carga de fuego ponderada.',
                'Clasificación de riesgo de incendio por área o sector evaluado.',
                'Dimensionamiento de extintores portátiles y señalización requerida.',
                'Planillas de cálculo automatizadas en Excel y formatos de informe.',
                'Anexos técnicos y referencias normativas vigentes.',
            ];
        } elseif (str_contains($titleLower, 'monitoreo') || str_contains($titleLower, 'ruido') || str_contains($titleLower, 'ergonom')) {
            $technical = [
                'Metodología de medición e informe técnico de monitoreo ocupacional.',
                'Tablas comparativas frente a límites permisibles y normativa vigente.',
                'Mapas/puntos de muestreo, análisis de exposición y medidas de control.',
                'Planillas de registro de campo y formatos anexos.',
            ];
        } elseif (str_contains($titleLower, 'fnca') || str_contains($titleLower, 'manifiesto') || str_contains($titleLower, 'irap') || $storeCategory === 'medio-ambiente') {
            $technical = [
                'Llenado técnico completo del instrumento ambiental según normativa.',
                'Identificación de factores, impactos ambientales y medidas de mitigación.',
                'Plan de Aplicación y Seguimiento Ambiental (PASA) / matrices ambientales.',
                'Anexos de respaldo, planillas de control y guías metodológicas.',
            ];
        } elseif ($storeCategory === 'inocuidad-alimentaria') {
            $technical = [
                'Manual de Buenas Prácticas de Manufactura (BPM) y POES sanitarios.',
                'Análisis de Peligros y Puntos Críticos de Control (HACCP / ISO 22000).',
                'Registros diarios de higiene, temperaturas, trazabilidad y limpieza.',
                'Listas de verificación para auditorías internas e inspecciones.',
            ];
        }

        // Enriquecer o usar títulos reales de módulos cuando no haya lista específica previa
        if (empty($technical)) {
            foreach ($modules as $mod) {
                $mTitle = trim((string) ($mod['title'] ?? ''));
                if ($mTitle !== '') {
                    $subItems = array_slice($mod['items'] ?? [], 0, 2);
                    $technical[] = $mTitle . (!empty($subItems) ? ': ' . implode(', ', $subItems) . '.' : '.');
                }
            }
        }
        if (!empty($rawItems)) {
            foreach (array_slice($rawItems, 0, 5) as $rLine) {
                $clean = trim($rLine);
                if ($clean !== '' && !in_array($clean, $technical, true) && mb_strlen($clean) > 6) {
                    $technical[] = $clean;
                }
            }
        }

        $benefits = [
            'Material técnico elaborado para facilitar su aplicación práctica en proyectos reales.',
            'Archivos editables incluidos donde aplique para adaptar a tu empresa (ojo: no todos los archivos son editables).',
            'Descarga inmediata 24/7 después de confirmar el pago en tu perfil.',
            'Actualización continua: actualizamos el recurso si cambia la normativa o se subsana algún documento, notificándolo como Actualizado.',
            'Asesoría directa por WhatsApp para resolver dudas sobre el contenido.',
        ];

        return [
            'commercial_description' => $commercial,
            'includes' => $includes,
            'technical_content' => $technical,
            'benefits' => $benefits,
            'editable_notice' => 'Ojo: no todos los recursos son editables. Según el pack, puede incluir documentos editables (Word/Excel) junto con archivos PDF, planos, diseños o comprimidos de referencia.',
        ];
    }

    /**
     * Construye el árbol navegable de carpetas y archivos para un recurso adquirido.
     *
     * Cuando el producto tiene carpetas reales sincronizadas desde PachaDash / Bunny.net,
     * las devuelve en formato del explorador web (ocultando rutas privadas de almacenamiento
     * al frontend cuando $includePrivatePaths es false).
     */
    public function buildFolderTreeForProduct(array $producto, bool $includePrivatePaths = false): array
    {
        $slug = (string) ($producto['slug'] ?? 'recurso');
        $dbFolders = $producto['folders'] ?? [];
        if (is_array($dbFolders) && !empty($dbFolders)) {
            $children = $this->buildDbFolderChildren($slug, $dbFolders, $includePrivatePaths);
            if (!empty($children)) {
                $root = [
                    'id' => $slug,
                    'name' => $producto['full_title'] ?? $slug,
                    'slug' => $slug,
                    'category' => $producto['category'] ?? 'Recursos',
                    'store_category' => $producto['store_category'] ?? 'syso',
                    'card_img' => asset($producto['card_img'] ?? 'images/card-syso-pro.jpg'),
                    'type' => 'folder',
                    'updated_at' => date('Y-m-d'),
                    'children' => $children,
                ];
                $totalBytes = $this->calculateTreeSizeBytes($root);
                $root['total_bytes'] = $totalBytes;
                $root['total_size_label'] = $this->formatBytes($totalBytes);
                return $root;
            }
        }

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

        $root = [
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
        $totalBytes = $this->calculateTreeSizeBytes($root);
        $root['total_bytes'] = $totalBytes;
        $root['total_size_label'] = $this->formatBytes($totalBytes);
        return $root;
    }

    /**
     * Convierte recursivamente la estructura `folders` de PachaDash al formato del explorador web.
     */
    protected function buildDbFolderChildren(string $slug, array $folders, bool $includePrivatePaths = false, string $prefix = ''): array
    {
        $nodes = [];
        foreach (array_values($folders) as $idx => $fol) {
            if (!is_array($fol)) {
                continue;
            }
            $folderName = trim((string) ($fol['name'] ?? 'Carpeta ' . ($idx + 1)));
            $folderId = trim((string) ($fol['id'] ?? '')) ?: ($slug . '-folder-' . $prefix . str_pad((string) $idx, 2, '0', STR_PAD_LEFT));
            $folderUpdated = (string) ($fol['updated_at'] ?? date('Y-m-d'));

            $children = [];
            $subFolders = is_array($fol['folders'] ?? null) ? $fol['folders'] : [];
            if (!empty($subFolders)) {
                $children = $this->buildDbFolderChildren($slug, $subFolders, $includePrivatePaths, $prefix . $idx . '-');
            }

            foreach (array_values($fol['files'] ?? []) as $fIdx => $fl) {
                if (!is_array($fl)) {
                    continue;
                }
                $fileName = trim((string) ($fl['name'] ?? 'Archivo_' . ($fIdx + 1) . '.pdf'));
                $ext = strtolower(trim((string) ($fl['ext'] ?? ''))) ?: (strtolower((string) pathinfo($fileName, PATHINFO_EXTENSION)) ?: 'file');
                $fileId = trim((string) ($fl['id'] ?? '')) ?: ($folderId . '-f' . ($fIdx + 1));

                $sizeText = trim((string) ($fl['size'] ?? '1.0 MB')) ?: '1.0 MB';
                $sizeBytes = (int) ($fl['size_bytes'] ?? 0);
                if ($sizeBytes <= 0) {
                    $sizeBytes = $this->parseSizeToBytes($sizeText);
                }

                $item = [
                    'id' => $fileId,
                    'name' => $fileName,
                    'type' => 'file',
                    'ext' => $ext,
                    'size' => $sizeText,
                    'size_bytes' => $sizeBytes,
                    'updated_at' => (string) ($fl['updated_at'] ?? $folderUpdated),
                    'description' => trim((string) ($fl['description'] ?? 'Documento técnico editable listo para implementar.')),
                ];

                if ($includePrivatePaths && !empty($fl['bunny_path'])) {
                    $item['bunny_path'] = (string) $fl['bunny_path'];
                }

                $children[] = $item;
            }

            $nodes[] = [
                'id' => $folderId,
                'name' => $folderName,
                'type' => 'folder',
                'updated_at' => $folderUpdated,
                'children' => $children,
            ];
        }

        return $nodes;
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
     * Calcula recursivamente el peso total en bytes de una carpeta o pack.
     */
    public function calculateTreeSizeBytes(array $node): int
    {
        if (($node['type'] ?? '') === 'file') {
            $bytes = (int) ($node['size_bytes'] ?? 0);
            if ($bytes > 0) {
                return $bytes;
            }
            return $this->parseSizeToBytes((string) ($node['size'] ?? ''));
        }

        $total = 0;
        foreach ($node['children'] ?? [] as $child) {
            $total += $this->calculateTreeSizeBytes($child);
        }

        return $total;
    }

    public function parseSizeToBytes(string $sizeLabel): int
    {
        $clean = strtoupper(trim($sizeLabel));
        if ($clean === '' || !preg_match('/([\d.,]+)\s*(TB|GB|MB|KB|B)?/', $clean, $m)) {
            return 0;
        }
        $num = (float) str_replace(',', '.', $m[1]);
        $unit = $m[2] ?? 'B';

        return (int) round(match ($unit) {
            'TB' => $num * 1099511627776,
            'GB' => $num * 1073741824,
            'MB' => $num * 1048576,
            'KB' => $num * 1024,
            default => $num,
        });
    }

    public function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 KB';
        }
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        if ($bytes < 1073741824) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        return number_format($bytes / 1073741824, 2) . ' GB';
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
