<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class RecursosCmsSyncService
{
    protected ?array $contentsCache = null;
    protected ?array $currencyCache = null;

    public function canQueryPachadash(): bool
    {
        if (app()->runningUnitTests()) {
            return false;
        }

        return trim((string) config('database.connections.pachadash_mysql.database', '')) !== '';
    }

    /**
     * Valores por defecto alineados con el frontend vigente de Recursos Pachabol.
     */
    public function defaults(): array
    {
        return [
            'recSiteTitle' => 'Recursos Pachabol',
            'recBrandName' => 'Recursos Pachabol',
            'recHeroTag' => 'Aprende · Trabaja · Crece',
            'recHeroTitle' => 'Recursos Digitales Especializados',
            'recHeroDesc' => 'Plantillas editables, normativas y herramientas técnicas listas para impulsar tu desarrollo profesional.',
            'recHeroSearchPlaceholder' => 'Buscar manuales, matrices IPER, EIA, BPM...',
            'recHeroImg' => 'images/hero-recursos-pro.jpg',
            'recStatTotalRecursos' => '+33',
            'recStatTotalArchivos' => '+1,800',
            'recStatTotalCategorias' => '4',
            'recStatSoporte' => 'Soporte 24/7',
            'recFeaturedTitle' => 'Recursos Más Vendidos',
            'recFeaturedSubtitle' => 'Los 3 packs favoritos y más descargados por especialistas para implementar de inmediato.',
            'recWhyPill' => 'Respaldo Profesional',
            'recWhyTitle' => 'Recursos Pachabol',
            'recWhyDesc' => 'Respaldado por los profesionales de la empresa Pachabol. Recursos técnicos actualizados y verificados para elevar la calidad de tus proyectos.',
            'recWhyImg' => 'images/why-corporate-pachabol.jpg',
            'recStoreTag' => 'Catálogo Técnico Completo',
            'recStoreTitle' => 'Tienda de Recursos Digitales',
            'recStoreDesc' => 'Explora nuestros packs digitales especializados organizados en mosaico con su categoría distintiva.',
            'recStorePerPage' => '9',
            'recCommunityTag' => 'Recursos Gratuitos · Acceso Libre',
            'recCommunityTitle' => 'Aportes de la Comunidad',
            'recCommunityDesc' => 'Materiales técnicos compartidos de forma gratuita por la comunidad y los profesionales de Pachabol para apoyar tu labor diaria.',
            'recContactWhatsapp' => '+591 76767729',
            'recContactEmail' => 'contacto@pachabol.com',
            'recContactAddress' => 'Av. Raúl Salmón #26, Edif. Victoria, Planta Baja Of. 7 · La Paz, Bolivia',
            'recFooterDesc' => 'Tu aliado en el acceso a recursos técnicos, normativas y herramientas especializadas para profesionales.',
            'recFooterCopy' => 'Pachabol. Todos los derechos reservados.',
        ];
    }

    /**
     * Devuelve los textos e imágenes sincronizados desde PachaDash (recursos_contents).
     */
    public function getPageContents(): array
    {
        if ($this->contentsCache !== null) {
            return $this->contentsCache;
        }

        $merged = $this->defaults();

        if ($this->canQueryPachadash()) {
            try {
                $rows = DB::connection('pachadash_mysql')
                    ->table('recursos_contents')
                    ->pluck('value', 'key')
                    ->toArray();

                foreach ($rows as $k => $v) {
                    if ($v !== null && $v !== '') {
                        $merged[$k] = $v;
                    }
                }
            } catch (\Throwable) {
                // Fallback limpio a defaults si PachaDash DB no está accesible
            }
        }

        return $this->contentsCache = $merged;
    }

    /**
     * Obtiene las FAQs configuradas en PachaDash (recFaqsJson) o null si usa fallback.
     *
     * @return array<int, array{q: string, a: string}>|null
     */
    public function getFaqs(): ?array
    {
        $contents = $this->getPageContents();
        if (empty($contents['recFaqsJson'])) {
            return null;
        }

        $decoded = is_array($contents['recFaqsJson'])
            ? $contents['recFaqsJson']
            : json_decode((string) $contents['recFaqsJson'], true);

        if (!is_array($decoded) || empty($decoded)) {
            return null;
        }

        $clean = array_values(array_filter(array_map(function ($row) {
            if (!is_array($row) || empty($row['q']) || empty($row['a'])) {
                return null;
            }
            return ['q' => (string) $row['q'], 'a' => (string) $row['a']];
        }, $decoded)));

        return !empty($clean) ? $clean : null;
    }

    /**
     * Obtiene categorías activas gestionadas en PachaDash.
     */
    public function getCategories(): array
    {
        if (!$this->canQueryPachadash()) {
            return [];
        }

        try {
            return DB::connection('pachadash_mysql')
                ->table('recursos_categories')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn($c) => (array) $c)
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Obtiene productos guardados en PachaDash (recursos_products).
     */
    public function getProducts(): array
    {
        if (!$this->canQueryPachadash()) {
            return [];
        }

        try {
            return DB::connection('pachadash_mysql')
                ->table('recursos_products')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get()
                ->map(fn($p) => (array) $p)
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Busca un cupón activo en PachaDash (recursos_coupons) antes del fallback local.
     */
    public function findActiveCoupon(string $code): ?array
    {
        $code = strtoupper(trim($code));
        if ($code === '' || !$this->canQueryPachadash()) {
            return null;
        }

        try {
            $row = DB::connection('pachadash_mysql')
                ->table('recursos_coupons')
                ->where('code', $code)
                ->where('is_active', true)
                ->first();

            if (!$row) {
                return null;
            }

            if (!empty($row->starts_at) && now()->lt($row->starts_at)) {
                return null;
            }
            if (!empty($row->expires_at) && now()->gt(\Carbon\Carbon::parse($row->expires_at)->endOfDay())) {
                return null;
            }
            if ((int) ($row->max_uses ?? 0) > 0 && (int) ($row->used_count ?? 0) >= (int) $row->max_uses) {
                return null;
            }

            $pct = ($row->discount_type ?? 'percent') === 'percent'
                ? (int) round((float) $row->discount_value)
                : 0;

            return [
                'code' => $row->code,
                'percent' => $pct,
                'label' => $row->label ?: ($pct . '% de descuento'),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Obtiene configuración global de moneda y tipo de cambio desde PachaDash (general).
     */
    public function getCurrencySettings(): array
    {
        if ($this->currencyCache !== null) {
            return $this->currencyCache;
        }

        $cfg = [
            'default_currency' => 'BOB',
            'bob_enabled' => true,
            'usd_enabled' => true,
            'usd_exchange_rate' => 6.96,
        ];

        if (!$this->canQueryPachadash()) {
            return $this->currencyCache = $cfg;
        }

        try {
            $rows = DB::connection('pachadash_mysql')
                ->table('system_settings')
                ->whereIn('key', ['default_currency', 'currency_bob_enabled', 'currency_usd_enabled', 'usd_exchange_rate'])
                ->pluck('value', 'key')
                ->toArray();

            if (!empty($rows)) {
                $def = strtoupper((string) ($rows['default_currency'] ?? 'BOB'));
                $bob = ($rows['currency_bob_enabled'] ?? '1') === '1';
                $usd = ($rows['currency_usd_enabled'] ?? '1') === '1';
                if (!$bob && !$usd) {
                    $bob = true;
                }
                if ($def === 'USD' && !$usd) {
                    $def = 'BOB';
                } elseif ($def === 'BOB' && !$bob) {
                    $def = 'USD';
                }
                $rate = (float) str_replace(',', '.', (string) ($rows['usd_exchange_rate'] ?? 6.96));

                $cfg = [
                    'default_currency' => in_array($def, ['BOB', 'USD'], true) ? $def : 'BOB',
                    'bob_enabled' => $bob,
                    'usd_enabled' => $usd,
                    'usd_exchange_rate' => $rate >= 0.1 ? round($rate, 2) : 6.96,
                ];
            }
        } catch (\Throwable) {
            // Fallback limpio
        }

        return $this->currencyCache = $cfg;
    }
}
