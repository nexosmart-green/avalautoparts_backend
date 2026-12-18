<?php

declare(strict_types=1);

use App\Modules\Avisos\Contracts\AvisosPermiso;
use App\Modules\Avisos\Http\Controllers\AvisosDeCompaniaController;
use App\Modules\Avisos\Http\Controllers\MisAvisosController;
use App\Modules\Avisos\Http\Controllers\PlantillasController;
use App\Modules\Avisos\Http\Controllers\PreferenciaCorreoController;
use App\Modules\Avisos\Http\Controllers\SuscripcionesController;
use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Identidad\Contracts\IdentidadPermiso;
use App\Shared\Permisos\Permiso;
use Illuminate\Support\Facades\Route;

/*
| Avisos (§4, §6.1). Con sesión y sin permiso de la matriz: la bandeja propia y el correo propio (Mi cuenta).
| El resto, con su permiso.
*/

Route::prefix('avisos')->name('avisos.')->middleware('auth:sanctum')->group(function (): void {
    Route::get('/', [MisAvisosController::class, 'index'])->name('index');
    Route::get('resumen', [MisAvisosController::class, 'resumen'])->name('resumen');
    Route::post('leidos', [MisAvisosController::class, 'leerTodos'])->name('leer-todos');
    Route::post('{aviso}/leido', [MisAvisosController::class, 'leer'])->whereUuid('aviso')->name('leer');
    Route::get('mi-correo', [PreferenciaCorreoController::class, 'mia'])->name('mi-correo.show');
    Route::put('mi-correo', [PreferenciaCorreoController::class, 'cambiarMia'])->name('mi-correo.update');

    Route::middleware(Permiso::requiere(AvisosPermiso::Configurar))->group(function (): void {
        Route::get('preferencias', [PreferenciaCorreoController::class, 'index'])->name('preferencias.index');
        Route::put('preferencias/{user:uuid}', [PreferenciaCorreoController::class, 'cambiar'])->name('preferencias.update');
    });

    // "A quienes ustedes elijan" (§5.2): quien configura los avisos o quien pone los horarios de acceso.
    Route::middleware(Permiso::requiere(AvisosPermiso::Configurar, IdentidadPermiso::Franjas))->group(function (): void {
        Route::get('suscripciones/{tipo}', [SuscripcionesController::class, 'show'])->where('tipo', '[a-z0-9_]+')->name('suscripciones.show');
        Route::put('suscripciones/{tipo}', [SuscripcionesController::class, 'update'])->where('tipo', '[a-z0-9_]+')->name('suscripciones.update');
    });

    Route::middleware(Permiso::requiere(IdentidadPermiso::Parametros))->group(function (): void {
        Route::get('plantillas', [PlantillasController::class, 'index'])->name('plantillas.index');
        Route::put('plantillas/{plantilla:uuid}', [PlantillasController::class, 'update'])->name('plantillas.update');
    });

    Route::middleware(Permiso::requiere(CasosPermiso::Companias))->group(function (): void {
        Route::get('companias/{compania}/tramitadores', [AvisosDeCompaniaController::class, 'show'])->whereNumber('compania')->name('companias.show');
        Route::put('companias/{compania}/tramitadores', [AvisosDeCompaniaController::class, 'update'])->whereNumber('compania')->name('companias.update');
        Route::get('companias/{compania}/envios', [AvisosDeCompaniaController::class, 'envios'])->whereNumber('compania')->name('companias.envios');
    });
});
