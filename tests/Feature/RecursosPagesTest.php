<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecursosPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_full_faq_card_auth_modal_and_contactos_links(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('<title>Recursos Pachabol</title>', false);
        $response->assertDontSee('Recursos para Ingenieros');
        $response->assertDontSee('Recursos Digitales Especializados para Ingenieros');
        $response->assertSee('Recursos Digitales Especializados');
        $response->assertSee('Respaldado por los profesionales de la empresa Pachabol');
        $response->assertSee('images/why-corporate-pachabol.jpg');
        $response->assertSee('¿Qué softwares necesito para abrir los recursos?');
        $response->assertSee('Aportes de la Comunidad');
        $response->assertSee('id="heroSearchInput"', false);
        $response->assertSee('faq-showcase--full');
        $response->assertSee('faq-art--full');
        $response->assertSee('id="authModal"', false);
        $response->assertSee('id="tabLoginBtn"', false);
        $response->assertSee('id="tabRegisterBtn"', false);
        $response->assertSee('id="cartContinueBtn"', false);
        $response->assertSee('id="floatingCartBtn"', false);
        $response->assertSee('id="floatingCurrencyToggle"', false);
        $response->assertSee('id="floatingCartCount"', false);
        $response->assertDontSee('id="cartBtn"', false);
        $response->assertSee('id="loginBtn"', false);
        $response->assertDontSee('id="navProfileBtn"', false);
        $response->assertSee('Seguir Comprando');
        $response->assertSee(route('contactos'), false);
        $response->assertSee(route('perfil'), false);
        $response->assertSee('data-home-url="' . route('home') . '"', false);
        $response->assertSee('id="drawerLoginBtn"', false);
        $response->assertSee('images/Logo moderno de Recursos Pachabol.png');
        $response->assertDontSee('images/logo_RI1-300x113.png');
        $response->assertDontSee('images/logo-pachabol.jpg');
        $response->assertSee('SISTEMA GERENCIAL 360™');
        $response->assertSee('ESTUDIO DE CARGA DE FUEGO');
        $response->assertSee('GUÍA PARA LA ELABORACIÓN DEL FORMULARIO DE NIVEL DE CATEGORIZACIÓN AMBIENTAL (FNCA)');
        $response->assertSee('card-discount discount--animated', false);
        $response->assertSee('DESCUENTO');
        $response->assertSee('showcase-card', false);
        $response->assertSee('bento-media-wrap', false);
        $response->assertSee('bento-price-cutout', false);
        $response->assertSee('bento-promo-bar', false);
        $response->assertSee('bento-tags', false);
        $response->assertSee('bento-actions', false);
        $response->assertSee('Ver Detalles');
        $response->assertSee('Agregar al carrito');
        $response->assertDontSee('bento-head-row', false);
        $this->assertSame(3, substr_count($response->getContent(), 'showcase-card'));
    }

    public function test_tienda_page_renders_unified_mosaic_and_distinctive_categories(): void
    {
        $response = $this->get('/tienda');

        $response->assertStatus(200);
        $response->assertSee('Tienda de Recursos Digitales');
        $response->assertSee('id="storeMosaicGrid"', false);
        $response->assertSee('id="storePagination"', false);
        $response->assertSee('Mostrando 1–9 de 33 recursos');
        $response->assertSee('card-discount discount--animated', false);
        $response->assertSee('DESCUENTO');
        $response->assertDontSee('card--bestseller');
        $this->assertSame(9, substr_count($response->getContent(), 'class="mosaic-slot"'));

        $response->assertSee('card-cat-pill cat-syso', false);
        $response->assertSee('card-cat-pill cat-ambiente', false);
        $response->assertSee('card-cat-pill cat-gestion', false);

        $page4 = $this->get('/tienda?page=4');
        $page4->assertStatus(200)
            ->assertSee('Mostrando 28–33 de 33 recursos');
        $this->assertSame(6, substr_count($page4->getContent(), 'class="mosaic-slot"'));

        $inocuidad = $this->get('/tienda?categoria=inocuidad-alimentaria');
        $inocuidad->assertStatus(200)
            ->assertSee('card-cat-pill cat-inocuidad', false);
    }

    public function test_contactos_page_and_ajax_form_work(): void
    {
        $page = $this->get('/contactos');
        $page->assertStatus(200)
            ->assertSee('Envíanos un mensaje directo')
            ->assertSee('contacto@pachabol.com')
            ->assertSee('76767729')
            ->assertDontSee('laboratorio@pachabol.com')
            ->assertDontSee('76358189')
            ->assertDontSee('3lf4u6')
            ->assertSee('id="contactForm"', false);

        $invalid = $this->postJson('/api/contactos/enviar', [
            'nombre' => '',
            'email' => 'no-email',
            'mensaje' => 'corto',
        ]);
        $invalid->assertStatus(422)
            ->assertJsonValidationErrors(['nombre', 'email', 'asunto', 'mensaje']);

        $valid = $this->postJson('/api/contactos/enviar', [
            'nombre' => 'Ing. Carlos Mendoza',
            'email' => 'carlos@pachabol.com',
            'telefono' => '76767729',
            'asunto' => 'Consulta sobre recursos y plantillas',
            'mensaje' => 'Necesito información sobre los manuales SST editables.',
        ]);
        $valid->assertStatus(200)
            ->assertJson(['ok' => true]);
    }

    public function test_auth_modal_register_logout_and_login_work(): void
    {
        $register = $this->postJson('/api/auth/register', [
            'username' => 'laura.rojas',
            'name' => 'Ing. Laura Rojas',
            'email' => 'laura@pachabol.com',
            'password' => 'secreto123',
            'password_confirmation' => 'secreto123',
        ]);
        $register->assertStatus(201)
            ->assertJson(['ok' => true])
            ->assertJsonPath('user.username', 'laura.rojas')
            ->assertJsonPath('user.email', 'laura@pachabol.com');

        // Rechazar usuario similar y correo duplicado
        $this->postJson('/api/auth/register', [
            'username' => 'Laura_Rojas',
            'name' => 'Otra Laura',
            'email' => 'laura2@pachabol.com',
            'password' => 'secreto123',
            'password_confirmation' => 'secreto123',
        ])->assertStatus(422)->assertJsonValidationErrors(['username']);

        $this->assertAuthenticated();

        $logout = $this->postJson('/api/auth/logout');
        $logout->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertGuest();

        // Como invitado verificando disponibilidad antes de crear cuenta
        $this->postJson('/api/auth/check-availability', [
            'username' => 'Laura-Rojas',
            'email' => 'laura@pachabol.com',
        ])->assertStatus(200)
            ->assertJsonPath('username_available', false)
            ->assertJsonPath('email_available', false);

        $badLogin = $this->postJson('/api/auth/login', [
            'email' => 'laura@pachabol.com',
            'password' => 'wrongpass',
        ]);
        $badLogin->assertStatus(422)->assertJson(['ok' => false]);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'laura@pachabol.com',
            'password' => 'secreto123',
        ]);
        $login->assertStatus(200)
            ->assertJson(['ok' => true, 'must_change_password' => false])
            ->assertJsonPath('user.name', 'Ing. Laura Rojas');

        $this->assertAuthenticated();
        $this->postJson('/api/auth/logout')->assertStatus(200);

        // Iniciar sesión usando el nombre de usuario en vez del correo
        $this->postJson('/api/auth/login', [
            'email' => 'laura.rojas',
            'password' => 'secreto123',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        // Verificar flujo de clave provisional obligatoria
        $laura = \App\Models\User::where('email', 'laura@pachabol.com')->first();
        $laura->update(['must_change_password' => true]);
        $this->postJson('/api/auth/logout')->assertStatus(200);

        $this->postJson('/api/auth/login', [
            'email' => 'laura.rojas',
            'password' => 'secreto123',
        ])->assertStatus(200)->assertJson(['ok' => true, 'must_change_password' => true]);

        $this->postJson('/api/auth/force-change-password', [
            'password' => 'nuevaClave99',
            'password_confirmation' => 'nuevaClave99',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertFalse((bool) $laura->fresh()->must_change_password);
        $this->postJson('/api/auth/logout')->assertStatus(200);

        // Verificar flujo Olvidé mi contraseña (verificar correo + envío link)
        $this->postJson('/api/auth/forgot-password', [
            'email' => 'noexiste@pachabol.com',
        ])->assertStatus(422);

        \Illuminate\Support\Facades\Mail::fake();
        $this->postJson('/api/auth/forgot-password', [
            'email' => 'laura@pachabol.com',
        ])->assertStatus(200)->assertJson(['ok' => true]);
    }

    public function test_ajax_search_and_coupon_endpoints_work(): void
    {
        $home = $this->getJson('/api/recursos/buscar?scope=home');
        $home->assertStatus(200)
            ->assertJson(['ok' => true, 'total' => 3]);

        $all = $this->getJson('/api/recursos/buscar?scope=tienda');
        $all->assertStatus(200)
            ->assertJson(['ok' => true, 'total' => 33]);

        $query360 = $this->getJson('/api/recursos/buscar?q=360');
        $query360->assertStatus(200)
            ->assertJson(['ok' => true, 'total' => 1])
            ->assertJsonFragment(['slug' => 'sistema-gerencial-360']);

        $validCoupon = $this->postJson('/api/cupon/validar', ['code' => 'PACHABOL10']);
        $validCoupon->assertStatus(200)
            ->assertJson(['ok' => true, 'code' => 'PACHABOL10', 'percent' => 10]);

        $invalidCoupon = $this->postJson('/api/cupon/validar', ['code' => 'INVALIDO']);
        $invalidCoupon->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_detalle_renders_zoom_stage_and_icon_modules_without_module_images(): void
    {
        $response = $this->get('/detalle');

        $response->assertStatus(200);
        $response->assertSee('SISTEMA GERENCIAL 360™');
        $response->assertDontSee('MATERIAL ACTUALIZADO');
        $response->assertDontSee('100% Editable en Excel y Word');
        $response->assertSee('Actualizado');
        $response->assertSee('product-updated-pill', false);
        $response->assertSee('offer-editable-note', false);
        $response->assertSee('product-sheet-card', false);
        $response->assertSee('Descripción y Contenido del Producto');
        $response->assertSee('no todos los recursos son editables');
        $response->assertSee('discount--animated', false);
        $response->assertSee('DESCUENTO');
        $response->assertSee('payment-badges', false);
        $response->assertSee('QR Simple');
        $response->assertDontSee('images/pagos.jpg');
        $response->assertSee('id="heroImageStage"', false);
        $response->assertSee('id="openZoomModalBtn"', false);
        $response->assertSee('modules--pro');
        $response->assertDontSee('images/mod-liderazgo.jpg');

        $cargaFuego = $this->get('/detalle/estudio-de-carga-de-fuego');
        $cargaFuego->assertStatus(200)
            ->assertSee('ESTUDIO DE CARGA DE FUEGO')
            ->assertSee('Memoria descriptiva y cálculo completo de carga de fuego ponderada')
            ->assertDontSee('MATERIAL ACTUALIZADO');
    }

    public function test_mi_perfil_page_renders_mosaic_folder_explorer_and_invoices(): void
    {
        // Invitado sin sesión es redirigido a Home (sin perfil demo Carlos Mendoza)
        $guestPage = $this->get('/mi-perfil');
        $guestPage->assertRedirect(route('home'));

        // Solo perfiles creados acceden a Mi Perfil
        $otherUser = \App\Models\User::factory()->create([
            'username' => 'otro.usuario',
            'email' => 'otro@pachabol.com',
        ]);
        $user = \App\Models\User::factory()->create([
            'name' => 'Ing. Sofía Vargas',
            'username' => 'sofia.vargas',
            'first_name' => 'Sofía',
            'last_name' => 'Vargas',
            'email' => 'sofia@pachabol.com',
            'company' => 'Ingeniería Andina SRL',
            'nit' => '98765432',
            'doc_type' => '5',
            'doc_complement' => 'LP',
        ]);
        app(\App\Services\CatalogoRecursosService::class)->seedDemoOrdersForUser($user);

        $this->actingAs($user);

        $authPage = $this->get('/mi-perfil');
        $authPage->assertStatus(200)
            ->assertSee('Ing. Sofía Vargas')
            ->assertSee('sofia.vargas')
            ->assertSee('Ingeniería Andina SRL')
            ->assertSee('Comprador Verificado')
            ->assertSee('Recibos')
            ->assertDontSee('Empresa / Institución')
            ->assertDontSee('id="profCity"', false)
            ->assertDontSee('Total en Compras')
            ->assertDontSee('Facturas y Recibos')
            ->assertSee('profile-resources-list')
            ->assertSee('profile-resource-row')
            ->assertSee('Sugerencias y Temas Relacionados')
            ->assertSee('id="profileSuggestionsSection"', false)
            ->assertSee('id="explorerDownloadAllBtn"', false)
            ->assertSee('id="explorerSelectionBar"', false)
            ->assertSee('id="explorerDownloadSelectedBtn"', false)
            ->assertSee('id="navProfileBtn"', false)
            ->assertSee('id="profileLogoutBtn"', false)
            ->assertSee('id="tabBtnRecursos"', false)
            ->assertSee('id="tabBtnFacturas"', false)
            ->assertSee('id="tabBtnAportar"', false)
            ->assertSee('id="purchasedMosaicGrid"', false)
            ->assertSee('id="profileFolderView"', false)
            ->assertSee('id="folderExplorerApp"', false)
            ->assertSee('id="tabPanelFacturas"', false)
            ->assertSee('id="invoicesList"', false)
            ->assertSee('SISTEMA GERENCIAL 360™')
            ->assertSee('id="invoiceModal"', false)
            ->assertDontSee('id="loginBtn"', false)
            ->assertDontSee('carlos@pachabol.com')
            ->assertDontSee('Vista Previa de Comprador');

        // No puede cambiar el usuario
        $this->postJson('/api/perfil/actualizar', [
            'username' => 'hacked.user',
            'first_name' => 'Sofía',
            'last_name' => 'Vargas',
            'email' => 'sofia@pachabol.com',
            'doc_type' => '5',
            'nit' => '99887766',
            'razon_social' => 'Ingeniería Bolivia SRL',
        ])->assertStatus(422)->assertJsonValidationErrors(['username']);

        // No puede usar un correo que pertenece a otro usuario
        $this->postJson('/api/perfil/actualizar', [
            'first_name' => 'Sofía',
            'last_name' => 'Vargas',
            'email' => $otherUser->email,
            'doc_type' => '5',
            'nit' => '99887766',
            'razon_social' => 'Ingeniería Bolivia SRL',
        ])->assertStatus(422)->assertJsonValidationErrors(['email']);

        // Sí puede cambiar a un correo libre y actualizar los campos del checkout
        $update = $this->postJson('/api/perfil/actualizar', [
            'first_name' => 'Sofía',
            'last_name' => 'Vargas Actualizada',
            'email' => 'sofia.nueva@pachabol.com',
            'doc_type' => '5',
            'nit' => '99887766',
            'doc_complement' => 'CB',
            'phone' => '+591 70001122',
            'razon_social' => 'Ingeniería Bolivia SRL',
        ]);
        $update->assertStatus(200)
            ->assertJson(['ok' => true])
            ->assertJsonPath('profile.email', 'sofia.nueva@pachabol.com')
            ->assertJsonPath('profile.username', 'sofia.vargas')
            ->assertJsonPath('profile.razon_social', 'Ingeniería Bolivia SRL');

        // Cambiar contraseña desde Mi Perfil
        $this->postJson('/api/perfil/password', [
            'current_password' => 'incorrecta',
            'password' => 'nuevaPass2026',
            'password_confirmation' => 'nuevaPass2026',
        ])->assertStatus(422);

        $this->postJson('/api/perfil/password', [
            'current_password' => 'password',
            'password' => 'nuevaPass2026',
            'password_confirmation' => 'nuevaPass2026',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('nuevaPass2026', $user->fresh()->password));

        $download = $this->get('/mi-perfil/descargar/sistema-gerencial-360/sistema-gerencial-360-file-guia');
        $download->assertStatus(200);
        $this->assertStringContainsString(
            'attachment;',
            (string) $download->headers->get('Content-Disposition')
        );

        // Descargar Todo en ZIP
        $zipAll = $this->get('/mi-perfil/descargar-pack/sistema-gerencial-360');
        $zipAll->assertStatus(200);
        $this->assertStringContainsString(
            'sistema-gerencial-360-completo.zip',
            (string) $zipAll->headers->get('Content-Disposition')
        );

        // Descargar selección múltiple de carpetas/archivos en ZIP
        $zipSel = $this->post('/mi-perfil/descargar-seleccion', [
            'slug' => 'sistema-gerencial-360',
            'nodes' => ['sistema-gerencial-360-folder-00'],
        ]);
        $zipSel->assertStatus(200);
        $this->assertStringContainsString(
            'sistema-gerencial-360-seleccion.zip',
            (string) $zipSel->headers->get('Content-Disposition')
        );
    }

    public function test_aportes_comunidad_page_and_free_download_work(): void
    {
        Storage::fake('local');

        $page = $this->get('/aportes-comunidad');
        $page->assertStatus(200)
            ->assertSee('Aportes de la Comunidad')
            ->assertSee('GRATIS')
            ->assertSee('Subido por:')
            ->assertSee('data-authenticated="0"', false)
            ->assertSee('id="communityContributeBtn"', false)
            ->assertSee('Checklist Básico de Inspección de EPP en Obra');

        $download = $this->get('/aportes-comunidad/descargar/checklist-inspeccion-epp-syso');
        $download->assertStatus(200);
        $this->assertStringContainsString(
            'attachment;',
            (string) $download->headers->get('Content-Disposition')
        );

        // Invitado no puede subir aporte sin iniciar sesión
        $guestUpload = $this->postJson('/api/perfil/aportes', [
            'title' => 'Intento sin login',
        ]);
        $guestUpload->assertStatus(401)->assertJson(['require_auth' => true]);

        // Registrar/autenticar usuario para publicar aporte desde Mi Perfil
        $this->postJson('/api/auth/register', [
            'username' => 'mariela.quispe',
            'name' => 'Mariela Quispe',
            'email' => 'mariela@pachabol.com',
            'password' => 'secreto123',
            'password_confirmation' => 'secreto123',
        ])->assertStatus(201);

        $perfilAportar = $this->get('/mi-perfil?tab=aportar');
        $perfilAportar->assertStatus(200)
            ->assertSee('id="tabBtnAportar"', false)
            ->assertSee('id="communityUploadForm"', false);

        $file = UploadedFile::fake()->create('guia-primeros-auxilios.pdf', 120, 'application/pdf');
        $uploadRes = $this->post('/api/perfil/aportes', [
            'title' => 'Manual de Primeros Auxilios en Planta',
            'area' => 'syso',
            'format_label' => 'PDF',
            'author_name' => 'Mariela Quispe',
            'description' => 'Procedimiento operativo gratuito para brigadas de emergencia y primeros auxilios.',
            'file' => $file,
        ], ['Accept' => 'application/json']);

        $uploadRes->assertStatus(201)
            ->assertJson(['ok' => true])
            ->assertJsonPath('contribution.author_name', 'Mariela Quispe')
            ->assertJsonPath('contribution.status', 'pendiente');

        $slug = $uploadRes->json('contribution.slug');
        $id = $uploadRes->json('contribution.id');

        // Aporte recién enviado queda pendiente hasta ser aprobado por el administrador
        $this->get('/mi-perfil?tab=aportar')
            ->assertStatus(200)
            ->assertSee('Manual de Primeros Auxilios en Planta')
            ->assertSee('Pendiente de aprobación');

        $this->get('/aportes-comunidad')
            ->assertStatus(200)
            ->assertDontSee('Manual de Primeros Auxilios en Planta');

        $this->get('/aportes-comunidad/descargar/' . $slug)
            ->assertStatus(404);

        // Simular aprobación del administrador (como ocurre desde PachaDash)
        \App\Models\CommunityContribution::where('id', $id)->update([
            'status' => 'aprobado',
            'is_active' => true,
            'reviewed_at' => now(),
        ]);

        // Verificar que ya aprobado aparece en Aportes de la Comunidad con el nombre de quien subió y descarga
        $communityAfter = $this->get('/aportes-comunidad');
        $communityAfter->assertStatus(200)
            ->assertSee('Manual de Primeros Auxilios en Planta')
            ->assertSee('Mariela Quispe')
            ->assertSee('Subido por:');

        $uploadedDownload = $this->get('/aportes-comunidad/descargar/' . $slug);
        $uploadedDownload->assertStatus(200);
        $this->assertStringContainsString(
            'guia-primeros-auxilios.pdf',
            (string) $uploadedDownload->headers->get('Content-Disposition')
        );

        // Eliminar aporte publicado por el propietario
        $this->deleteJson('/api/perfil/aportes/' . $id)
            ->assertStatus(200)
            ->assertJson(['ok' => true]);
    }

    public function test_mi_perfil_renders_synced_bunny_folders_privately_and_streams_real_files(): void
    {
        config([
            'services.bunny.enabled' => true,
            'services.bunny.storage_zone' => 'pachabol-drive',
            'services.bunny.api_key' => 'bunny-secret-key-test',
            'services.bunny.storage_host' => 'https://storage.bunnycdn.com',
            'services.bunny.base_path' => 'PachaDash',
        ]);

        $this->partialMock(\App\Services\RecursosCmsSyncService::class, function ($mock) {
            $mock->shouldReceive('getProducts')->andReturn([
                [
                    'id' => 1,
                    'slug' => 'sistema-gerencial-360',
                    'title' => 'SISTEMA GERENCIAL 360™',
                    'category_slug' => 'liderazgo',
                    'category_label' => 'Liderazgo',
                    'price_bob' => 129,
                    'old_price_bob' => 250,
                    'is_active' => 1,
                    'folders' => json_encode([
                        [
                            'id' => 'bn-fol-1',
                            'name' => '01. Matrices Gerenciales',
                            'updated_at' => '2026-12-12',
                            'folders' => [
                                [
                                    'id' => 'bn-fol-1-sub',
                                    'name' => 'Anexos Subcarpeta',
                                    'updated_at' => '2026-12-12',
                                    'folders' => [],
                                    'files' => [
                                        [
                                            'id' => 'bn-real-sub',
                                            'name' => 'Anexo_Plan.pdf',
                                            'ext' => 'pdf',
                                            'size' => '450 KB',
                                            'updated_at' => '2026-12-12',
                                            'bunny_path' => 'PachaDash/sistema-gerencial-360/01. Matrices Gerenciales/Anexos Subcarpeta/Anexo_Plan.pdf',
                                        ],
                                    ],
                                ],
                            ],
                            'files' => [
                                [
                                    'id' => 'bn-real-1',
                                    'name' => 'Matriz_Real.xlsx',
                                    'ext' => 'xlsx',
                                    'size' => '1.00 GB',
                                    'size_bytes' => 1073741824,
                                    'updated_at' => '2026-12-12',
                                    'bunny_path' => 'PachaDash/sistema-gerencial-360/01. Matrices Gerenciales/Matriz_Real.xlsx',
                                ],
                            ],
                        ],
                    ]),
                ],
            ]);
        });

        $user = \App\Models\User::factory()->create([
            'name' => 'Ing. Carla Rojas',
            'username' => 'carla.rojas',
            'email' => 'carla@pachabol.com',
        ]);
        app(\App\Services\CatalogoRecursosService::class)->seedDemoOrdersForUser($user);
        $this->actingAs($user);

        // El explorador web muestra las carpetas y archivos reales SIN exponer rutas o URLs de Bunny.net
        $page = $this->get('/mi-perfil');
        $page->assertStatus(200)
            ->assertSee('01. Matrices Gerenciales')
            ->assertSee('Anexos Subcarpeta')
            ->assertSee('Matriz_Real.xlsx')
            ->assertSee('profile-res-size-chip', false)
            ->assertSee('1.00 GB')
            ->assertDontSee('storage.bunnycdn.com')
            ->assertDontSee('pachabol-drive')
            ->assertDontSee('bunny_path')
            ->assertDontSee('PachaDash/sistema-gerencial-360');

        Http::fake([
            'https://storage.bunnycdn.com/pachabol-drive/PachaDash/sistema-gerencial-360/01.%20Matrices%20Gerenciales/Matriz_Real.xlsx' => Http::response(
                'REAL_EXCEL_BINARY_BYTES_2026',
                200,
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
            ),
            'https://storage.bunnycdn.com/pachabol-drive/PachaDash/sistema-gerencial-360/01.%20Matrices%20Gerenciales/Anexos%20Subcarpeta/Anexo_Plan.pdf' => Http::response(
                '%PDF-1.4 REAL_PDF_BYTES',
                200,
                ['Content-Type' => 'application/pdf']
            ),
        ]);

        // Descarga individual directa vía servidor Recursos Pachabol
        $dl = $this->get('/mi-perfil/descargar/sistema-gerencial-360/bn-real-1');
        $dl->assertStatus(200);
        $this->assertStringContainsString('Matriz_Real.xlsx', (string) $dl->headers->get('Content-Disposition'));
        $this->assertSame('REAL_EXCEL_BINARY_BYTES_2026', $dl->getContent());

        // Descarga completa en ZIP con archivos binarios reales y subcarpetas
        $zipResp = $this->get('/mi-perfil/descargar-pack/sistema-gerencial-360');
        $zipResp->assertStatus(200);
        $zipFile = $zipResp->baseResponse->getFile()->getPathname();

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($zipFile) === true);
        $this->assertSame('REAL_EXCEL_BINARY_BYTES_2026', $zip->getFromName('SISTEMA GERENCIAL 360™/01. Matrices Gerenciales/Matriz_Real.xlsx'));
        $this->assertSame('%PDF-1.4 REAL_PDF_BYTES', $zip->getFromName('SISTEMA GERENCIAL 360™/01. Matrices Gerenciales/Anexos Subcarpeta/Anexo_Plan.pdf'));
        $zip->close();

        // Con Pull Zone CDN + Token Authentication activos:
        // 1) Firma SHA-256 Base64URL exacta
        // 2) /mi-perfil/descargar redirige directo a descargas.pachabol.com sin pasar bytes por cPanel
        // 3) /mi-perfil/preparar-descarga-pack devuelve entradas firmadas para ZIP rápido en navegador
        config([
            'services.bunny.cdn_url' => 'https://descargas.pachabol.com',
            'services.bunny.cdn_token_key' => 'mi-clave-secreta-cdn',
            'services.bunny.cdn_token_ttl' => 1800,
        ]);

        $bunnySvc = app(\App\Services\BunnyStorageService::class);
        $fixedExp = 1800000000;
        $signedDemo = $bunnySvc->buildSignedCdnUrl(
            'PachaDash/sistema-gerencial-360/01. Matrices Gerenciales/Matriz_Real.xlsx',
            null,
            $fixedExp
        );
        $expectedToken = str_replace(
            '=',
            '',
            strtr(base64_encode(hash('sha256', 'mi-clave-secreta-cdn/PachaDash/sistema-gerencial-360/01. Matrices Gerenciales/Matriz_Real.xlsx1800000000', true)), '+/', '-_')
        );
        $this->assertSame(
            'https://descargas.pachabol.com/PachaDash/sistema-gerencial-360/01.%20Matrices%20Gerenciales/Matriz_Real.xlsx?token=' . $expectedToken . '&expires=1800000000',
            $signedDemo
        );

        $redirectDl = $this->get('/mi-perfil/descargar/sistema-gerencial-360/bn-real-1');
        $redirectDl->assertStatus(302);
        $loc = (string) $redirectDl->headers->get('Location');
        $this->assertStringStartsWith('https://descargas.pachabol.com/PachaDash/sistema-gerencial-360/01.%20Matrices%20Gerenciales/Matriz_Real.xlsx?token=', $loc);

        $prep = $this->postJson('/mi-perfil/preparar-descarga-pack', [
            'slug' => 'sistema-gerencial-360',
        ]);
        $prep->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'mode' => 'cdn_zip',
                'zip_filename' => 'sistema-gerencial-360-completo.zip',
            ])
            ->assertJsonCount(2, 'entries');
    }
}
