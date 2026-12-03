<?php

use App\Http\Controllers\AuthModalController;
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
Route::get('/contactos', [RecursoController::class, 'contactos'])->name('contactos');
Route::get('/mi-perfil', [PerfilController::class, 'index'])->name('perfil');
Route::post('/mi-perfil/demo-login', [PerfilController::class, 'demoLogin'])->name('perfil.demo');
Route::get('/mi-perfil/descargar/{slug}/{fileId}', [PerfilController::class, 'downloadFile'])->name('perfil.descargar');

Route::get('/api/recursos/buscar', [RecursoController::class, 'buscar'])->name('api.recursos.buscar');
Route::post('/api/cupon/validar', [RecursoController::class, 'validarCupon'])->name('api.cupon.validar');
Route::post('/api/contactos/enviar', [RecursoController::class, 'enviarContacto'])->name('api.contactos.enviar');
Route::post('/api/perfil/actualizar', [PerfilController::class, 'updateProfile'])->name('api.perfil.actualizar');
Route::post('/api/perfil/cargar-demo', [PerfilController::class, 'seedDemoPurchases'])->name('api.perfil.cargar-demo');

Route::post('/api/auth/login', [AuthModalController::class, 'login'])->name('api.auth.login');
Route::post('/api/auth/register', [AuthModalController::class, 'register'])->name('api.auth.register');
Route::post('/api/auth/logout', [AuthModalController::class, 'logout'])->name('api.auth.logout');

Route::get('/detalle/{slug?}', [RecursoController::class, 'detalle'])->name('detalle');
Route::get('/recurso/{slug}', [RecursoController::class, 'detalle'])->name('recurso.detalle');
