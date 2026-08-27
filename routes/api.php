<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BaremoComidaController;
use App\Http\Controllers\BaremoCombustibleController;
use App\Http\Controllers\BaremoPeajeController;
use App\Http\Controllers\ChoferController;
use App\Http\Controllers\ControlViajeController;
use App\Http\Controllers\RelacionViaticoController;
use App\Http\Controllers\ResumenSurtidoController;
use App\Http\Controllers\RutaController;
use App\Http\Controllers\SolicitudViaticoController;
use App\Http\Controllers\VehiculoController;
use App\Http\Controllers\TasaCambioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Auth (público)
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| Rutas protegidas (requieren token Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    /*
    |----------------------------------------------------------------------
    | Maestros: Vehículos y Choferes
    |----------------------------------------------------------------------
    */
    Route::middleware('permission:maestros.gestionar_vehiculos')->group(function () {
        Route::apiResource('vehiculos', VehiculoController::class);
    });

    Route::middleware('permission:maestros.gestionar_choferes')->group(function () {
        Route::apiResource('choferes', ChoferController::class)
            ->parameters(['choferes' => 'chofer']);
    });

    // Lectura de vehículos/choferes para roles que solo consultan (rutas, operador)
    Route::middleware('permission:combustible.ver|rutas.ver|viaticos.ver')->group(function () {
        Route::get('/vehiculos-listado', [VehiculoController::class, 'index']);
        Route::get('/choferes-listado', [ChoferController::class, 'index']);
    });

    /*
    |----------------------------------------------------------------------
    | Rutas (módulo standby, ya proyectado)
    |----------------------------------------------------------------------
    */
    Route::middleware('permission:rutas.planificar')->group(function () {
        Route::apiResource('rutas', RutaController::class)->except(['index', 'show']);
    });

    Route::middleware('permission:rutas.ver')->group(function () {
        Route::get('/rutas', [RutaController::class, 'index']);
        Route::get('/rutas/{ruta}', [RutaController::class, 'show']);
    });

    /*
    |----------------------------------------------------------------------
    | Baremos (solo Gerencia gestiona; el resto puede necesitar ver)
    |----------------------------------------------------------------------
    */
    Route::middleware('permission:maestros.gestionar_baremos')->group(function () {
        Route::apiResource('baremos-peaje', BaremoPeajeController::class)
            ->parameters(['baremos-peaje' => 'baremoPeaje']);

        Route::apiResource('baremos-comida', BaremoComidaController::class)
            ->parameters(['baremos-comida' => 'baremoComida']);

        Route::apiResource('baremos-combustible', BaremoCombustibleController::class)
            ->parameters(['baremos-combustible' => 'baremoCombustible']);
    });

 /*
    |----------------------------------------------------------------------
    | Módulo Viáticos
    |----------------------------------------------------------------------
    */

    // ==========================================
    // 1. CREACIÓN Y GESTIÓN DE SOLICITUDES
    // ==========================================
    Route::middleware('permission:viaticos.solicitar')->group(function () {
        Route::post('/solicitudes-viaticos/calcular-viaticos', [SolicitudViaticoController::class, 'calcularViaticos']);
        Route::post('/solicitudes-viaticos', [SolicitudViaticoController::class, 'store']);
        Route::patch('/solicitudes-viaticos/{solicitudViatico}', [SolicitudViaticoController::class, 'update']);
        
        // Sobrecargos
        Route::post('/solicitudes-viaticos/{solicitudViatico}/sobrecargos', [SolicitudViaticoController::class, 'agregarSobrecargo']);
        Route::delete('/solicitudes-viaticos/{solicitudViatico}/sobrecargos/{sobrecargo}', [SolicitudViaticoController::class, 'eliminarSobrecargo']);
        
        // ANTES: Route::get('solicitudes-viatico/{solicitudViatico}/pdf', [SolicitudViaticoController::class, 'descargarPdf']);
        Route::get('solicitudes-viaticos/{solicitudViatico}/excel', [SolicitudViaticoController::class, 'descargarExcel']);

        Route::post('/solicitudes-viaticos/{solicitudViatico}/comprobante', [SolicitudViaticoController::class, 'subirComprobanteTarjeta']);
    });

    // ==========================================
    // 2. APROBACIÓN DE SOLICITUDES
    // ==========================================
    Route::middleware('permission:viaticos.aprobar')->group(function () {
        Route::patch('/solicitudes-viaticos/{solicitudViatico}/aprobar', [SolicitudViaticoController::class, 'aprobar']);
        // NUEVO: Endpoint para rechazar/anular la solicitud
        Route::patch('/solicitudes-viaticos/{solicitudViatico}/rechazar', [SolicitudViaticoController::class, 'rechazar']); 
        Route::delete('/solicitudes-viaticos/{solicitudViatico}', [SolicitudViaticoController::class, 'destroy']);
    });

    // ==========================================
    // 3. CREACIÓN Y GESTIÓN DE RELACIONES (RENDICIÓN)
    // ==========================================
    Route::middleware('permission:viaticos.rendir')->group(function () {
        // Gestión de Gastos Individuales
        Route::post('/relaciones-viaticos/{relacionViatico}/gastos', [RelacionViaticoController::class, 'agregarGasto']);
        Route::delete('/relaciones-viaticos/{relacionViatico}/gastos/{gasto}', [RelacionViaticoController::class, 'eliminarGasto']);
        
        // Fotos de saldo
        Route::post('/relaciones-viaticos/{relacionViatico}/foto/{momento}', [RelacionViaticoController::class, 'subirFotoSaldo']);
        
        // Flujo de estados
        Route::patch('/relaciones-viaticos/{relacionViatico}/enviar-revision', [RelacionViaticoController::class, 'enviarRevision']);

        // Endpoint para listar relaciones disponibles para selección al crear un viaje
        Route::get('/relacion-viaticos/seleccion', [RelacionViaticoController::class, 'listarParaSeleccion']);
    });

    // ==========================================
    // 4. REVISIÓN Y APROBACIÓN DE RELACIONES
    // ==========================================
    Route::middleware('permission:viaticos.revisar')->group(function () {
        Route::patch('/relaciones-viaticos/{relacionViatico}/revisar', [RelacionViaticoController::class, 'revisar']);
    });

    // ==========================================
    // 5. LECTURA Y CONSULTAS (Agrupado)
    // ==========================================
   Route::middleware('permission:viaticos.ver')->group(function () {
    // Solicitudes
    Route::get('/solicitudes-viaticos', [SolicitudViaticoController::class, 'index']);
    Route::get('/solicitudes-viaticos/{solicitudViatico}', [SolicitudViaticoController::class, 'show']);
    
    // Relaciones
    Route::get('/relaciones-viaticos', [RelacionViaticoController::class, 'index']);
    
    // Rutas específicas ANTES que las dinámicas
    Route::get('/relaciones-viaticos/por-solicitud/{solicitud}', [RelacionViaticoController::class, 'porSolicitud']);
    Route::get('/relaciones-viaticos/seleccion', [RelacionViaticoController::class, 'listarParaSeleccion']);
    
    // Ruta dinámica (debe ir después)
    Route::get('/relaciones-viaticos/{relacionViatico}', [RelacionViaticoController::class, 'show']);
    Route::get('relaciones-viaticos/{relacionViatico}/excel', [RelacionViaticoController::class, 'descargarExcel']);
});
    
    /*
    |----------------------------------------------------------------------
    | Módulo Combustible
    |----------------------------------------------------------------------
    */
    Route::middleware('permission:combustible.registrar_viaje')->group(function () {
        Route::post('/control-viajes', [ControlViajeController::class, 'store']);
        Route::patch('/control-viajes/{controlViaje}/finalizar', [ControlViajeController::class, 'finalizar']);
    });

    Route::middleware('permission:combustible.ver')->group(function () {
        Route::get('/control-viajes', [ControlViajeController::class, 'index']);
        Route::get('/control-viajes/{controlViaje}', [ControlViajeController::class, 'show']);
    });

    Route::middleware('permission:combustible.registrar_surtido')->group(function () {
        Route::post('/control-viajes/{controlViaje}/surtidos', [ResumenSurtidoController::class, 'store']);
        Route::delete('/surtidos/{resumenSurtido}', [ResumenSurtidoController::class, 'destroy']);
    });

    Route::middleware('permission:combustible.ver')->group(function () {
        Route::get('/control-viajes/{controlViaje}/surtidos', [ResumenSurtidoController::class, 'index']);
        Route::get('/surtidos/{resumenSurtido}', [ResumenSurtidoController::class, 'show']);
    });

    Route::middleware('permission:rutas.ver')->group(function () {
    Route::get('/rutas', [RutaController::class, 'index']);
    Route::get('/rutas/{ruta}', [RutaController::class, 'show']);
    Route::get('/rutas/{ruta}/reporte-pdf', [RutaController::class, 'reportePdf']);
    });

    // ==========================================
    // 7. TASA DE CAMBIO (USD a Bs)
    // ==========================================


Route::get('tasa-cambio/actual', [TasaCambioController::class, 'actual']);
});