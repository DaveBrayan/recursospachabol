<?php

namespace App\Http\Controllers;

use App\Models\CommunityContribution;
use App\Models\User;
use App\Services\BunnyStorageService;
use App\Services\CatalogoRecursosService;
use App\Services\StreamingZipWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PerfilController extends Controller
{
    public function __construct(
        private CatalogoRecursosService $catalogoService,
        private BunnyStorageService $bunnyStorage
    ) {
    }

    /**
     * Página de Mi Perfil del comprador: solo cuentas creadas e iniciadas en sesión.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('home');
        }

        $catalogo = $this->catalogoService->catalogo();
        $isGuestPreview = false;

        $orders = $user->orders()->with('items')->get();
        $fullNameParts = preg_split('/\s+/', trim((string) $user->name), 2) ?: [];
        $firstName = $user->first_name ?: ($fullNameParts[0] ?? '');
        $lastName = $user->last_name ?: ($fullNameParts[1] ?? '');
        $docTypeCode = (string) ($user->doc_type ?: '1');
        $docLabels = [
            '1' => 'CI',
            '5' => 'NIT',
            '2' => 'CIX',
            '3' => 'PAS',
            '4' => 'OD',
        ];
        $docTypeLabel = $docLabels[$docTypeCode] ?? 'CI';

        $profile = [
            'name' => $user->name,
            'username' => $user->username ?: '—',
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $user->email,
            'phone' => $user->phone ?: '',
            'phone_display' => $user->phone ?: 'Sin registrar',
            'razon_social' => $user->company ?: $user->name,
            'doc_type' => $docTypeCode,
            'doc_type_label' => $docTypeLabel,
            'nit' => $user->nit ?: '',
            'nit_display' => $user->nit ? ($user->nit . ($user->doc_complement ? '-' . $user->doc_complement : '')) : 'Sin registrar',
            'doc_complement' => $user->doc_complement ?: '',
            'member_since' => $user->created_at?->format('d/m/Y') ?? date('d/m/Y'),
        ];

        $purchasedMap = [];
        $invoices = [];
        $totalSpentBob = 0.0;

        foreach ($orders as $order) {
            $isPaidOrder = ($order->status ?? 'Pagado') === 'Pagado';
            if ($isPaidOrder) {
                $totalSpentBob += (float) $order->total_bob;
            }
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

                if ($isPaidOrder && $prod && !isset($purchasedMap[$slug])) {
                    $tree = $this->catalogoService->buildFolderTreeForProduct($prod);
                    $filesTotal = $this->catalogoService->countFilesInNode($tree);
                    $totalBytes = (int) ($tree['total_bytes'] ?? $this->catalogoService->calculateTreeSizeBytes($tree));
                    $totalSizeLabel = (string) ($tree['total_size_label'] ?? $this->catalogoService->formatBytes($totalBytes));

                    $purchasedMap[$slug] = array_merge($prod, [
                        'invoice_number' => $order->invoice_number,
                        'purchased_at' => $order->purchased_at?->format('d/m/Y') ?? date('d/m/Y'),
                        'paid_price_bob' => number_format((float) $item->subtotal_bob, 2, '.', ''),
                        'files_total' => $filesTotal,
                        'total_size_bytes' => $totalBytes,
                        'total_size_label' => $totalSizeLabel,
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

        $userContributions = $user ? $user->contributions()->latest()->get() : collect();
        $reqTab = (string) $request->query('tab', 'recursos');
        $activeTab = in_array($reqTab, ['recursos', 'facturas', 'aportar'], true) ? $reqTab : 'recursos';

        // Sugerencias de temas relacionados (recursos no comprados aún, priorizando categorías adquiridas)
        $purchasedSlugs = array_keys($purchasedMap);
        $purchasedCategories = array_values(array_unique(array_map(
            fn(array $r) => (string) ($r['store_category'] ?? ''),
            $purchasedResources
        )));

        $candidatePool = array_values(array_filter(
            $catalogo,
            fn(array $prod) => !in_array($prod['slug'], $purchasedSlugs, true)
        ));

        usort($candidatePool, function (array $a, array $b) use ($purchasedCategories) {
            $aMatch = in_array($a['store_category'] ?? '', $purchasedCategories, true) ? 1 : 0;
            $bMatch = in_array($b['store_category'] ?? '', $purchasedCategories, true) ? 1 : 0;
            if ($aMatch !== $bMatch) {
                return $bMatch <=> $aMatch;
            }
            return ($b['featured'] ?? false) <=> ($a['featured'] ?? false);
        });

        $relatedSuggestions = array_slice($candidatePool, 0, 4);
        $mustChangePassword = (bool) $user->must_change_password;
        $fastCdnEnabled = $this->bunnyStorage->isCdnEnabled();

        return view('perfil', compact(
            'profile',
            'initials',
            'purchasedResources',
            'folderTrees',
            'invoices',
            'stats',
            'userContributions',
            'activeTab',
            'relatedSuggestions',
            'mustChangePassword',
            'fastCdnEnabled'
        ));
    }

    /**
     * Publica un nuevo aporte gratuito para la comunidad desde Mi Perfil (sin imagen).
     */
    public function storeCommunityContribution(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'ok' => false,
                'require_auth' => true,
                'message' => 'Inicia sesión o crea tu cuenta para enviar un aporte.',
            ], 401);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:4', 'max:180'],
            'area' => ['required', 'string', 'in:syso,medio-ambiente,inocuidad,gestion'],
            'format_label' => ['required', 'string', 'max:80'],
            'author_name' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:1200'],
            'file' => ['required', 'file', 'max:25600', 'mimes:pdf,doc,docx,xls,xlsx,csv,zip,rar,ppt,pptx,txt,dwg,dxf,odt,ods'],
        ], [
            'title.required' => 'Ingresa el título del aporte o recurso.',
            'title.min' => 'El título debe tener al menos 4 caracteres.',
            'area.required' => 'Selecciona la categoría o área.',
            'format_label.required' => 'Indica el formato o software requerido.',
            'description.required' => 'Describe brevemente qué contiene tu aporte.',
            'description.min' => 'La descripción debe tener al menos 10 caracteres.',
            'file.required' => 'Adjunta el archivo que deseas compartir.',
            'file.mimes' => 'Formato no permitido. Sube PDF, Word, Excel, CSV, ZIP/RAR, PowerPoint, AutoCAD o TXT.',
            'file.max' => 'El archivo no puede superar los 25 MB.',
        ]);

        $areaLabels = [
            'syso' => 'SYSO · Seguridad',
            'medio-ambiente' => 'Medio Ambiente',
            'inocuidad' => 'Inocuidad Alimentaria',
            'gestion' => 'Gestión Empresarial',
        ];

        $uploadedFile = $request->file('file');
        $storedPath = Storage::disk('local')->putFile('comunidad_uploads', $uploadedFile);
        $authorName = trim((string) ($validated['author_name'] ?? '')) ?: $user->name;
        $slugBase = Str::slug($validated['title']) ?: 'aporte-comunidad';
        $slug = Str::limit($slugBase, 120, '') . '-' . strtolower(Str::random(6));

        $contribution = CommunityContribution::create([
            'user_id' => $user->id,
            'author_name' => $authorName,
            'slug' => $slug,
            'title' => trim($validated['title']),
            'area' => $validated['area'],
            'area_label' => $areaLabels[$validated['area']] ?? 'Gestión Empresarial',
            'format_label' => trim($validated['format_label']),
            'description' => trim($validated['description']),
            'file_path' => $storedPath,
            'original_filename' => $uploadedFile->getClientOriginalName(),
            'file_size_bytes' => (int) $uploadedFile->getSize(),
            'downloads_count' => 0,
            'is_active' => false,
            'status' => 'pendiente',
        ]);

        return response()->json([
            'ok' => true,
            'message' => '¡Tu aporte fue enviado! Será revisado y publicado en Aportes de la Comunidad tras aprobación del administrador.',
            'contribution' => [
                'id' => $contribution->id,
                'slug' => $contribution->slug,
                'title' => $contribution->title,
                'area' => $contribution->area,
                'area_label' => $contribution->area_label,
                'format_label' => $contribution->format_label,
                'author_name' => $contribution->author_name,
                'description' => $contribution->description,
                'original_filename' => $contribution->original_filename,
                'status' => $contribution->status,
                'moderation_note' => $contribution->moderation_note,
                'download_url' => route('comunidad.descargar', $contribution->slug),
                'comunidad_url' => route('comunidad'),
                'destroy_url' => route('api.perfil.aportes.destroy', $contribution->id),
                'created_at' => $contribution->created_at?->format('d/m/Y') ?? date('d/m/Y'),
            ],
        ], 201);
    }

    /**
     * Elimina un aporte comunitario creado por el usuario autenticado.
     */
    public function destroyCommunityContribution(int $id): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['ok' => false, 'message' => 'Sesión no iniciada.'], 401);
        }

        $contribution = CommunityContribution::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$contribution) {
            return response()->json(['ok' => false, 'message' => 'Aporte no encontrado.'], 404);
        }

        if ($contribution->file_path && Storage::disk('local')->exists($contribution->file_path)) {
            Storage::disk('local')->delete($contribution->file_path);
        }

        $contribution->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Aporte eliminado correctamente.',
        ]);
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

        if ($request->has('username')) {
            $reqUsername = mb_strtolower(trim((string) $request->input('username')));
            if ($reqUsername !== '' && $reqUsername !== mb_strtolower((string) $user->username)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'El nombre de usuario no se puede modificar.',
                    'errors' => ['username' => ['El nombre de usuario no se puede modificar.']],
                ], 422);
            }
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'min:2', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'doc_type' => ['required', 'string', 'in:1,2,3,4,5'],
            'nit' => ['nullable', 'string', 'max:40'],
            'doc_complement' => ['nullable', 'string', 'max:20'],
            'razon_social' => ['required', 'string', 'min:2', 'max:140'],
        ], [
            'first_name.required' => 'Ingresa tu nombre(s).',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'doc_type.required' => 'Selecciona el tipo de documento.',
            'razon_social.required' => 'La Razón Social / Nombre Completo es obligatoria.',
        ]);

        $emailLower = mb_strtolower(trim($validated['email']));
        $emailTaken = User::whereRaw('LOWER(email) = ?', [$emailLower])
            ->where('id', '!=', $user->id)
            ->exists();

        if ($emailTaken) {
            return response()->json([
                'ok' => false,
                'message' => 'Este correo electrónico ya está registrado por otro usuario.',
                'errors' => ['email' => ['Este correo electrónico ya está en uso por otra cuenta.']],
            ], 422);
        }

        $firstName = trim($validated['first_name']);
        $lastName = trim((string) ($validated['last_name'] ?? ''));
        $fullName = trim($firstName . ' ' . $lastName);
        $docType = (string) $validated['doc_type'];
        $nit = trim((string) ($validated['nit'] ?? ''));
        $docComplement = trim((string) ($validated['doc_complement'] ?? ''));
        $razonSocial = trim($validated['razon_social']);
        $phone = trim((string) ($validated['phone'] ?? ''));

        $user->update([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'name' => $fullName,
            'email' => $emailLower,
            'phone' => $phone ?: null,
            'doc_type' => $docType,
            'nit' => $nit ?: null,
            'doc_complement' => $docComplement ?: null,
            'company' => $razonSocial,
        ]);

        $docLabels = ['1' => 'CI', '5' => 'NIT', '2' => 'CIX', '3' => 'PAS', '4' => 'OD'];
        $docLabel = $docLabels[$docType] ?? 'CI';

        return response()->json([
            'ok' => true,
            'message' => 'Datos del perfil actualizados correctamente.',
            'profile' => [
                'name' => $user->name,
                'username' => $user->username ?: '—',
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $user->email,
                'phone' => $phone,
                'phone_display' => $phone ?: 'Sin registrar',
                'doc_type' => $docType,
                'doc_type_label' => $docLabel,
                'nit' => $nit,
                'doc_complement' => $docComplement,
                'nit_display' => $nit ? ($nit . ($docComplement ? '-' . $docComplement : '')) : 'Sin registrar',
                'razon_social' => $razonSocial,
            ],
        ]);
    }

    /**
     * Cambia la contraseña del usuario autenticado desde Mi Perfil.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['ok' => false, 'message' => 'Inicia sesión para cambiar tu contraseña.'], 401);
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ], [
            'current_password.required' => 'Ingresa tu contraseña actual.',
            'password.required' => 'Ingresa tu nueva contraseña.',
            'password.min' => 'La nueva contraseña debe tener al menos 6 caracteres.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
        ]);

        if (!Hash::check($validated['current_password'], (string) $user->password)) {
            return response()->json([
                'ok' => false,
                'message' => 'La contraseña actual ingresada no es correcta.',
                'errors' => ['current_password' => ['Contraseña actual incorrecta.']],
            ], 422);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
            'reset_token' => null,
            'reset_token_expires_at' => null,
        ]);

        return response()->json([
            'ok' => true,
            'message' => '¡Tu contraseña ha sido actualizada correctamente!',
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
        $tree = $this->catalogoService->buildFolderTreeForProduct($producto, true);
        $file = $this->catalogoService->findFileNode($tree, $fileId);
        abort_unless($file !== null, 404);

        $bunnyPath = trim((string) ($file['bunny_path'] ?? ''));
        if ($bunnyPath !== '') {
            if ($this->bunnyStorage->isCdnEnabled()) {
                $signedUrl = $this->bunnyStorage->buildSignedCdnUrl($bunnyPath);
                if ($signedUrl !== '') {
                    return redirect()->away($signedUrl);
                }
            }

            $safeName = preg_replace('/[\\\\\\/:"*?<>|]+/', '_', (string) $file['name']) ?: 'archivo';
            $mime = $this->bunnyStorage->guessMimeType($safeName);

            if (app()->runningUnitTests()) {
                $downloaded = $this->bunnyStorage->downloadFile($bunnyPath);
                abort_if(empty($downloaded['ok']), 502, $downloaded['message'] ?? 'No se pudo obtener el archivo.');
                $contentType = (string) ($downloaded['content_type'] ?? $mime);

                return response((string) ($downloaded['body'] ?? ''), 200, [
                    'Content-Type' => $contentType,
                    'Content-Disposition' => 'attachment; filename="' . $safeName . '"',
                ]);
            }

            $opened = $this->bunnyStorage->openStream($bunnyPath);
            abort_if(empty($opened['ok']) || empty($opened['stream']), 502, $opened['message'] ?? 'No se pudo obtener el archivo.');

            $headers = [
                'Content-Type' => (string) ($opened['content_type'] ?? $mime),
                'Cache-Control' => 'private, no-store, no-cache',
                'X-Accel-Buffering' => 'no',
            ];
            $expectedBytes = (int) ($file['size_bytes'] ?? 0);
            if ($expectedBytes > 0) {
                $headers['Content-Length'] = (string) $expectedBytes;
            }

            $stream = $opened['stream'];

            return response()->streamDownload(function () use ($stream): void {
                @set_time_limit(0);
                @ini_set('zlib.output_compression', '0');
                while (ob_get_level() > 0) {
                    if (!@ob_end_clean()) {
                        break;
                    }
                }

                $this->bunnyStorage->pumpStream($stream, static function (string $chunk): void {
                    echo $chunk;
                    flush();
                });
            }, $safeName, $headers);
        }

        $content = $this->renderFileContent($producto, $file);
        $downloadName = pathinfo($file['name'], PATHINFO_FILENAME) . '_Ficha_Recursos_Pachabol.txt';

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $downloadName . '"',
        ]);
    }

    /**
     * Descarga todo el pack comprado empaquetado en un archivo ZIP.
     */
    public function downloadAllZip(string $slug): Response
    {
        $catalogo = $this->catalogoService->catalogo();
        abort_unless(isset($catalogo[$slug]), 404);

        $producto = $catalogo[$slug];
        $tree = $this->catalogoService->buildFolderTreeForProduct($producto, true);
        $files = [];
        $this->collectFilesFromNode($tree, '', $files, null);

        abort_if(empty($files), 404);

        return $this->streamZipDownload($producto, $files, $slug . '-completo.zip');
    }

    /**
     * Descarga únicamente las carpetas y archivos seleccionados en un ZIP.
     */
    public function downloadSelectedZip(Request $request): Response
    {
        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:180'],
            'nodes' => ['required', 'array', 'min:1'],
            'nodes.*' => ['required', 'string', 'max:200'],
        ]);

        $slug = (string) $validated['slug'];
        $catalogo = $this->catalogoService->catalogo();
        abort_unless(isset($catalogo[$slug]), 404);

        $producto = $catalogo[$slug];
        $tree = $this->catalogoService->buildFolderTreeForProduct($producto, true);
        $selectedIds = array_values(array_unique(array_map('strval', $validated['nodes'])));

        $files = [];
        $this->collectFilesFromNode($tree, '', $files, $selectedIds, false);

        abort_if(empty($files), 422, 'No se encontraron archivos válidos en la selección.');

        return $this->streamZipDownload($producto, $files, $slug . '-seleccion.zip');
    }

    /**
     * Genera enlaces CDN firmados y temporales para armar o descargar packs a velocidad completa (150+ Mbps)
     * directo desde el navegador sin pasar los gigabytes por el servidor cPanel.
     */
    public function preparePackDownload(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'ok' => false,
                'message' => 'Inicia sesión para descargar tus recursos.',
            ], 401);
        }

        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:180'],
            'nodes' => ['nullable', 'array'],
            'nodes.*' => ['required', 'string', 'max:200'],
        ]);

        $slug = (string) $validated['slug'];
        $catalogo = $this->catalogoService->catalogo();
        if (!isset($catalogo[$slug])) {
            return response()->json(['ok' => false, 'message' => 'Recurso no encontrado.'], 404);
        }

        $producto = $catalogo[$slug];
        $tree = $this->catalogoService->buildFolderTreeForProduct($producto, true);
        $selectedIds = !empty($validated['nodes'])
            ? array_values(array_unique(array_map('strval', $validated['nodes'])))
            : null;

        $files = [];
        $this->collectFilesFromNode($tree, '', $files, $selectedIds, false);
        if (empty($files)) {
            return response()->json(['ok' => false, 'message' => 'No se encontraron archivos para descargar.'], 404);
        }

        $isSelection = $selectedIds !== null;
        $zipFilename = $slug . ($isSelection ? '-seleccion.zip' : '-completo.zip');
        $fallbackUrl = $isSelection ? route('perfil.descargar-seleccion') : route('perfil.descargar-pack', $slug);

        if (!$this->bunnyStorage->isCdnEnabled()) {
            return response()->json([
                'ok' => true,
                'mode' => 'server',
                'zip_filename' => $zipFilename,
                'fallback_url' => $fallbackUrl,
            ]);
        }

        $cfg = $this->bunnyStorage->getConfig();
        $entries = [];
        $totalBytes = 0;

        foreach ($files as $item) {
            $node = $item['node'];
            $bunnyPath = trim((string) ($node['bunny_path'] ?? ''));
            $bytes = (int) ($node['size_bytes'] ?? 0);

            if ($bunnyPath !== '') {
                $totalBytes += max(0, $bytes);
                $entries[] = [
                    'path' => $item['path'],
                    'url' => $this->bunnyStorage->buildSignedCdnUrl($bunnyPath, $cfg),
                    'size_bytes' => $bytes,
                ];
                continue;
            }

            $entryName = pathinfo($item['path'], PATHINFO_DIRNAME);
            $fileBase = pathinfo($item['path'], PATHINFO_BASENAME) . '.txt';
            $fullEntry = ($entryName && $entryName !== '.') ? ($entryName . '/' . $fileBase) : $fileBase;
            $textContent = $this->renderFileContent($producto, $node);
            $totalBytes += strlen($textContent);

            $entries[] = [
                'path' => $fullEntry,
                'url' => null,
                'text_content' => $textContent,
                'size_bytes' => strlen($textContent),
            ];
        }

        $singleArchiveUrl = null;
        if (count($entries) === 1 && !empty($entries[0]['url'])) {
            $ext = strtolower((string) pathinfo((string) $entries[0]['path'], PATHINFO_EXTENSION));
            if (in_array($ext, ['zip', 'rar', '7z'], true)) {
                $singleArchiveUrl = $entries[0]['url'];
            }
        }

        return response()->json([
            'ok' => true,
            'mode' => $singleArchiveUrl ? 'direct_archive' : 'cdn_zip',
            'zip_filename' => $zipFilename,
            'single_archive_url' => $singleArchiveUrl,
            'total_bytes' => $totalBytes,
            'fallback_url' => $fallbackUrl,
            'entries' => $entries,
        ]);
    }

    /**
     * Recolecta archivos de un nodo (todos si $selectedIds es null, o los coincidentes / descendientes).
     *
     * @param array<int, string>|null $selectedIds
     * @param array<string, array{path: string, node: array}> $collected
     */
    private function collectFilesFromNode(
        array $node,
        string $prefix,
        array &$collected,
        ?array $selectedIds,
        bool $ancestorSelected = false
    ): void {
        $id = (string) ($node['id'] ?? '');
        $name = preg_replace('/[\\\\\\/:"*?<>|]+/', '_', (string) ($node['name'] ?? 'item')) ?: 'item';
        $isSelected = $ancestorSelected || $selectedIds === null || ($id !== '' && in_array($id, $selectedIds, true));

        if (($node['type'] ?? '') === 'file') {
            if ($isSelected && $id !== '') {
                $entryPath = ltrim($prefix . '/' . $name, '/');
                $collected[$id] = [
                    'path' => $entryPath,
                    'node' => $node,
                ];
            }
            return;
        }

        $nextPrefix = ($prefix === '' && str_starts_with($id, '') && ($node['slug'] ?? '') !== '')
            ? $name
            : ltrim($prefix . '/' . $name, '/');

        foreach ($node['children'] ?? [] as $child) {
            $this->collectFilesFromNode($child, $nextPrefix, $collected, $selectedIds, $isSelected);
        }
    }

    /**
     * Empaqueta y transmite la lista de archivos recolectados en ZIP / ZIP64 al vuelo
     * (sin saturar RAM ni disco temporal, apto para packs de 1 GB a 10 GB+).
     */
    private function streamZipDownload(array $producto, array $files, string $zipFilename): Response
    {
        $prefetchedStreams = [];
        if (!app()->runningUnitTests()) {
            foreach ($files as $idx => $item) {
                $bunnyPath = trim((string) ($item['node']['bunny_path'] ?? ''));
                if ($bunnyPath !== '') {
                    $opened = $this->bunnyStorage->openStream($bunnyPath);
                    abort_if(empty($opened['ok']) || empty($opened['stream']), 502, $opened['message'] ?? 'No se pudo obtener el archivo desde el almacenamiento.');
                    $prefetchedStreams[$idx] = $opened['stream'];
                    break;
                }
            }
        }

        $writeArchive = function (callable $emitChunk) use ($producto, $files, $prefetchedStreams): void {
            $zip = new StreamingZipWriter($emitChunk);

            foreach ($files as $idx => $item) {
                $node = $item['node'];
                $bunnyPath = trim((string) ($node['bunny_path'] ?? ''));
                if ($bunnyPath !== '') {
                    $expectedBytes = (int) ($node['size_bytes'] ?? 0);
                    $stream = $prefetchedStreams[$idx] ?? null;

                    if ($stream !== null) {
                        $zip->addStreamedEntry($item['path'], function (callable $writeEntryChunk) use ($stream): void {
                            $this->bunnyStorage->pumpStream($stream, $writeEntryChunk);
                        }, $expectedBytes);
                        continue;
                    }

                    $opened = $this->bunnyStorage->openStream($bunnyPath);
                    if (!empty($opened['ok']) && !empty($opened['stream'])) {
                        $nextStream = $opened['stream'];
                        $zip->addStreamedEntry($item['path'], function (callable $writeEntryChunk) use ($nextStream): void {
                            $this->bunnyStorage->pumpStream($nextStream, $writeEntryChunk);
                        }, $expectedBytes);
                    } else {
                        Log::warning('Saltando archivo inaccesible en ZIP', [
                            'bunny_path' => $bunnyPath,
                            'error' => $opened['message'] ?? 'unknown',
                        ]);
                        $zip->addStringEntry(
                            $item['path'] . '.error.txt',
                            'No se pudo obtener este archivo desde el almacenamiento: ' . ($opened['message'] ?? 'Error de lectura.')
                        );
                    }
                    continue;
                }

                $entryName = pathinfo($item['path'], PATHINFO_DIRNAME);
                $fileBase = pathinfo($item['path'], PATHINFO_BASENAME) . '.txt';
                $fullEntry = ($entryName && $entryName !== '.') ? ($entryName . '/' . $fileBase) : $fileBase;
                $zip->addStringEntry($fullEntry, $this->renderFileContent($producto, $node));
            }

            $zip->finish();
        };

        if (app()->runningUnitTests()) {
            $tmpBase = tempnam(sys_get_temp_dir(), 'rpzip_');
            $zipPath = $tmpBase . '.zip';
            @unlink($tmpBase);

            $fh = fopen($zipPath, 'wb');
            if ($fh === false) {
                abort(500, 'No se pudo generar el paquete ZIP.');
            }
            try {
                $writeArchive(static function (string $chunk) use ($fh): void {
                    fwrite($fh, $chunk);
                });
            } catch (\Throwable $e) {
                fclose($fh);
                @unlink($zipPath);
                abort(502, $e->getMessage());
            }
            fclose($fh);

            return response()->download($zipPath, $zipFilename, [
                'Content-Type' => 'application/zip',
            ])->deleteFileAfterSend(true);
        }

        return response()->streamDownload(function () use ($writeArchive): void {
            @set_time_limit(0);
            @ini_set('zlib.output_compression', '0');
            while (ob_get_level() > 0) {
                if (!@ob_end_clean()) {
                    break;
                }
            }

            $writeArchive(static function (string $chunk): void {
                echo $chunk;
                flush();
            });
        }, $zipFilename, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store, no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function renderFileContent(array $producto, array $file): string
    {
        return implode("\r\n", [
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
    }
}
