<?php

use App\Http\Controllers\AuthModalController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\RecursoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — Pachabol Recursos
|--------------------------------------------------------------------------
*/

Route::get('/', [RecursoController::class, 'home'])->name('home');
Route::get('/tienda', [RecursoController::class, 'tienda'])->name('tienda');
Route::get('/aportes-comunidad', [RecursoController::class, 'comunidad'])->name('comunidad');
Route::get('/aportes-comunidad/descargar/{slug}', [RecursoController::class, 'descargarAporte'])->name('comunidad.descargar');
Route::get('/contactos', [RecursoController::class, 'contactos'])->name('contactos');
Route::get('/mi-perfil', [PerfilController::class, 'index'])->name('perfil');
Route::get('/mi-perfil/descargar/{slug}/{fileId}', [PerfilController::class, 'downloadFile'])->name('perfil.descargar');
Route::get('/mi-perfil/descargar-pack/{slug}', [PerfilController::class, 'downloadAllZip'])->name('perfil.descargar-pack');
Route::post('/mi-perfil/descargar-seleccion', [PerfilController::class, 'downloadSelectedZip'])->name('perfil.descargar-seleccion');
Route::post('/mi-perfil/preparar-descarga-pack', [PerfilController::class, 'preparePackDownload'])->name('perfil.preparar-pack');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
Route::post('/api/checkout/libelula/registrar', [CheckoutController::class, 'registrarPago'])->name('api.checkout.registrar');
Route::post('/api/checkout/libelula/verificar', [CheckoutController::class, 'verificarEstado'])->name('api.checkout.verificar');
Route::match(['get', 'post'], '/api/libelula/callback', [CheckoutController::class, 'libelulaCallback'])->name('api.libelula.callback');
Route::post('/api/checkout/paypal/create-order', [CheckoutController::class, 'crearOrdenPayPal'])->name('api.checkout.paypal.create');
Route::post('/api/checkout/paypal/capture-order', [CheckoutController::class, 'capturarOrdenPayPal'])->name('api.checkout.paypal.capture');
Route::post('/api/paypal/webhook', [CheckoutController::class, 'paypalWebhook'])->name('api.paypal.webhook');

Route::get('/api/recursos/buscar', [RecursoController::class, 'buscar'])->name('api.recursos.buscar');
Route::post('/api/cupon/validar', [RecursoController::class, 'validarCupon'])->name('api.cupon.validar');
Route::post('/api/contactos/enviar', [RecursoController::class, 'enviarContacto'])->name('api.contactos.enviar');
Route::post('/api/perfil/actualizar', [PerfilController::class, 'updateProfile'])->name('api.perfil.actualizar');
Route::post('/api/perfil/password', [PerfilController::class, 'updatePassword'])->name('api.perfil.password');
Route::post('/api/perfil/aportes', [PerfilController::class, 'storeCommunityContribution'])->name('api.perfil.aportes.store');
Route::delete('/api/perfil/aportes/{id}', [PerfilController::class, 'destroyCommunityContribution'])->name('api.perfil.aportes.destroy');

Route::post('/api/auth/login', [AuthModalController::class, 'login'])->name('api.auth.login');
Route::post('/api/auth/register', [AuthModalController::class, 'register'])->name('api.auth.register');
Route::post('/api/auth/check-availability', [AuthModalController::class, 'checkAvailability'])->name('api.auth.check');
Route::post('/api/auth/force-change-password', [AuthModalController::class, 'forceChangePassword'])->name('api.auth.force-password');
Route::post('/api/auth/forgot-password', [AuthModalController::class, 'forgotPassword'])->name('api.auth.forgot');
Route::get('/restablecer-contrasena/{token}', [AuthModalController::class, 'showResetForm'])->name('password.reset.form');
Route::post('/api/auth/reset-password', [AuthModalController::class, 'resetPassword'])->name('api.auth.reset');
Route::post('/api/auth/logout', [AuthModalController::class, 'logout'])->name('api.auth.logout');

Route::get('/detalle/{slug?}', [RecursoController::class, 'detalle'])->name('detalle');
Route::get('/recurso/{slug}', [RecursoController::class, 'detalle'])->name('recurso.detalle');
