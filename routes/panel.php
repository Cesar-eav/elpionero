<?php

use App\Http\Controllers\Panel\EditorialController;
use App\Http\Controllers\Panel\EntrevistaController;
use App\Http\Controllers\Panel\InicioController;
use App\Http\Controllers\Panel\NoticiaController;
use Illuminate\Support\Facades\Route;

/*
 * Panel del equipo. web.php carga este archivo con prefijo `panel`, nombres `panel.*` y solo para el rol admin.
 * El listado de cada sección se llama `panel.{seccion}.index`: con eso el menú enlaza solo (App\Support\Panel).
 */

Route::get('/', InicioController::class)->name('inicio');

Route::resource('noticias', NoticiaController::class)->except('show');
Route::resource('entrevistas', EntrevistaController::class)->except('show');
Route::resource('editoriales', EditorialController::class)->except('show')->parameters(['editoriales' => 'editorial']);
