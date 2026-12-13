<?php

use App\Http\Controllers\Panel\CableATierraController;
use App\Http\Controllers\Panel\ColumnaController;
use App\Http\Controllers\Panel\ColumnistaController;
use App\Http\Controllers\Panel\DenunciaController;
use App\Http\Controllers\Panel\EditorialController;
use App\Http\Controllers\Panel\EntrevistaController;
use App\Http\Controllers\Panel\InicioController;
use App\Http\Controllers\Panel\NoticiaController;
use App\Http\Controllers\Panel\RevistaController;
use App\Http\Controllers\Panel\SolicitudController;
use App\Http\Controllers\Panel\SuscriptorController;
use App\Http\Controllers\Panel\TemaController;
use Illuminate\Support\Facades\Route;

/*
 * Panel del equipo. web.php carga este archivo con prefijo `panel`, nombres `panel.*` y solo para el rol admin.
 * El listado de cada sección se llama `panel.{seccion}.index`: con eso el menú enlaza solo (App\Support\Panel).
 */

Route::get('/', InicioController::class)->name('inicio');

// El `show` de una columna es su pantalla de revisión
Route::resource('columnas', ColumnaController::class)->parameters(['columnas' => 'articulo']);
Route::post('columnas/{articulo}/aprobar', [ColumnaController::class, 'aprobar'])->name('columnas.aprobar');
Route::post('columnas/{articulo}/devolver', [ColumnaController::class, 'devolver'])->name('columnas.devolver');

Route::resource('revistas', RevistaController::class)->except('show');
Route::resource('temas', TemaController::class)->only('index', 'store', 'update', 'destroy');
Route::post('temas/{tema}/mover', [TemaController::class, 'mover'])->name('temas.mover');

// El `show` es la vista previa de lo guardado
Route::resource('cable-a-tierra', CableATierraController::class)->parameters(['cable-a-tierra' => 'cable']);
Route::post('cable-a-tierra/imagenes', [CableATierraController::class, 'subirImagen'])->name('cable-a-tierra.imagenes');

Route::resource('columnistas', ColumnistaController::class);
Route::post('columnistas/{columnista}/invitar', [ColumnistaController::class, 'invitar'])->name('columnistas.invitar');

Route::resource('solicitudes', SolicitudController::class)->only('index', 'update', 'destroy')->parameters(['solicitudes' => 'solicitud']);
Route::post('solicitudes/{solicitud}/invitar', [SolicitudController::class, 'invitar'])->name('solicitudes.invitar');

// El modelo enlaza por slug en el sitio público; aquí se pide por id
Route::get('denuncias', [DenunciaController::class, 'index'])->name('denuncias.index');
Route::post('denuncias/{denuncia:id}/aprobar', [DenunciaController::class, 'aprobar'])->name('denuncias.aprobar');
Route::post('denuncias/{denuncia:id}/rechazar', [DenunciaController::class, 'rechazar'])->name('denuncias.rechazar');
Route::delete('denuncias/{denuncia:id}', [DenunciaController::class, 'destroy'])->name('denuncias.destroy');

Route::get('suscriptores', [SuscriptorController::class, 'index'])->name('suscriptores.index');
Route::view('limpiador', 'panel.limpiador')->name('limpiador.index');

Route::resource('noticias', NoticiaController::class)->except('show');
Route::resource('entrevistas', EntrevistaController::class)->except('show');
Route::resource('editoriales', EditorialController::class)->except('show')->parameters(['editoriales' => 'editorial']);
