<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ArticuloApiController;
use App\Http\Controllers\Api\RevistaApiController;
use App\Http\Controllers\Api\ColumnistaApiController;
use App\Http\Controllers\Api\EditorialApiController;
use App\Http\Controllers\Api\NoticiaApiController;
use App\Http\Controllers\Api\EntrevistaApiController;
use App\Http\Controllers\Api\CableATierraApiController;
use App\Http\Controllers\Api\AtractivoApiController;
use App\Http\Controllers\Api\CategoriaApiController;
use App\Http\Controllers\Api\DenunciaApiController;
use App\Http\Controllers\Api\SolicitudColumnistaApiController;
use App\Http\Controllers\Api\TemaApiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Todo /api/* es del panel admin: sesión web (cookie + CSRF que axios ya envía) y rol admin.
// Ninguna vista pública ni Pindoor consume esta API.
Route::middleware(['web', 'auth', 'admin'])->group(function () {

// Rutas API para Artículos
Route::prefix('articulos')->group(function () {
    Route::get('/', [ArticuloApiController::class, 'index']);
    Route::post('/{articulo}/aprobar', [ArticuloApiController::class, 'aprobar']);
    Route::post('/{articulo}/devolver', [ArticuloApiController::class, 'devolver']);
    Route::get('/{articulo}', [ArticuloApiController::class, 'show']);
    Route::post('/', [ArticuloApiController::class, 'store']);
    Route::put('/{articulo}', [ArticuloApiController::class, 'update']);
    Route::delete('/{articulo}', [ArticuloApiController::class, 'destroy']);
});

// Rutas API para Revistas
Route::prefix('revistas')->group(function () {
    Route::get('/', [RevistaApiController::class, 'index']);
    Route::get('/pdfs', [RevistaApiController::class, 'pdfs']); // antes del comodín
    Route::get('/{revista}', [RevistaApiController::class, 'show']);
    Route::post('/', [RevistaApiController::class, 'store']);
    Route::put('/{revista}', [RevistaApiController::class, 'update']);
    Route::delete('/{revista}', [RevistaApiController::class, 'destroy']);
});

// Rutas API para Temas
Route::prefix('temas')->group(function () {
    Route::get('/', [TemaApiController::class, 'index']);
    Route::post('/ordenar', [TemaApiController::class, 'ordenar']);
    Route::post('/', [TemaApiController::class, 'store']);
    Route::put('/{tema}', [TemaApiController::class, 'update']);
    Route::delete('/{tema}', [TemaApiController::class, 'destroy']);
});

// Rutas API para Columnistas
Route::prefix('columnistas')->group(function () {
    Route::get('/', [ColumnistaApiController::class, 'index']);
    Route::get('/available-images', [ColumnistaApiController::class, 'getAvailableImages']);
    Route::post('/{columnista}/invitar', [ColumnistaApiController::class, 'invitar']);
    Route::get('/{columnista}', [ColumnistaApiController::class, 'show']);
    Route::post('/', [ColumnistaApiController::class, 'store']);
    Route::put('/{columnista}', [ColumnistaApiController::class, 'update']);
    Route::delete('/{columnista}', [ColumnistaApiController::class, 'destroy']);
});

// Rutas API para Editoriales
Route::prefix('editoriales')->group(function () {
    Route::get('/', [EditorialApiController::class, 'index']);
    Route::get('/{editorial}', [EditorialApiController::class, 'show']);
    Route::post('/', [EditorialApiController::class, 'store']);
    Route::put('/{editorial}', [EditorialApiController::class, 'update']);
    Route::delete('/{editorial}', [EditorialApiController::class, 'destroy']);
});

// Rutas API para Noticias
Route::prefix('noticias')->group(function () {
    Route::get('/', [NoticiaApiController::class, 'index']);
    Route::get('/{noticia}', [NoticiaApiController::class, 'show']);
    Route::post('/', [NoticiaApiController::class, 'store']);
    Route::put('/{noticia}', [NoticiaApiController::class, 'update']);
    Route::delete('/{noticia}', [NoticiaApiController::class, 'destroy']);
});

// Rutas API para Entrevistas
Route::prefix('entrevistas')->group(function () {
    Route::get('/', [EntrevistaApiController::class, 'index']);
    Route::get('/{entrevista}', [EntrevistaApiController::class, 'show']);
    Route::post('/', [EntrevistaApiController::class, 'store']);
    Route::put('/{entrevista}', [EntrevistaApiController::class, 'update']);
    Route::delete('/{entrevista}', [EntrevistaApiController::class, 'destroy']);
});

// Rutas API para Cable a Tierra
Route::prefix('cable-a-tierra')->group(function () {
    Route::get('/', [CableATierraApiController::class, 'index']);
    Route::post('/upload-imagen', [CableATierraApiController::class, 'uploadImagen']);
    Route::get('/{cableATierra}', [CableATierraApiController::class, 'show']);
    Route::post('/', [CableATierraApiController::class, 'store']);
    Route::put('/{cableATierra}', [CableATierraApiController::class, 'update']);
    Route::delete('/{cableATierra}', [CableATierraApiController::class, 'destroy']);
});

// Rutas API para Atractivos
Route::prefix('atractivos')->group(function () {
    Route::get('/', [AtractivoApiController::class, 'index']);
    Route::get('/{atractivo}', [AtractivoApiController::class, 'show']);
    Route::post('/', [AtractivoApiController::class, 'store']);
    Route::put('/{atractivo}', [AtractivoApiController::class, 'update']);
    Route::delete('/{atractivo}', [AtractivoApiController::class, 'destroy']);
});

// Rutas para obtener listas simples (sin paginación)
Route::get('/revistas-list', function () {
    return \App\Models\Revista::orderBy('titulo')->get();
});

Route::get('/columnistas-list', function () {
    return \App\Models\Columnista::orderBy('nombre')->get();
});

// Dashboard Stats
Route::get('stats', function () {
    return response()->json([
        'articulos' => [
            'total' => \App\Models\Articulo::count(),
            'recientes' => \App\Models\Articulo::with(['columnista', 'revista'])
                ->where('estado', '!=', 'borrador')
                ->latest()
                ->limit(5)
                ->get()
        ],
        'editoriales' => [
            'total' => \App\Models\Editorial::count(),
            'recientes' => \App\Models\Editorial::with(['revista'])
                ->latest()
                ->limit(5)
                ->get()
        ],
        'noticias' => [
            'total' => \App\Models\Noticia::count(),
            'recientes' => \App\Models\Noticia::latest('fecha_publicacion')
                ->limit(5)
                ->get()
        ],
        'entrevistas' => [
            'total' => \App\Models\Entrevista::count(),
            'recientes' => \App\Models\Entrevista::latest('fecha_publicacion')
                ->limit(5)
                ->get()
        ],
        'cable_a_tierra' => [
            'total' => \App\Models\CableATierra::count(),
            'recientes' => \App\Models\CableATierra::latest('fecha_publicacion')
                ->limit(5)
                ->get()
        ],
        'revistas' => [
            'total' => \App\Models\Revista::count(),
            'recientes' => \App\Models\Revista::withCount('articulos')
                ->latest()
                ->limit(5)
                ->get()
        ],
        'por_revisar' => \App\Models\Articulo::where('estado', 'enviada')->count(),
        'solicitudes_pendientes' => \App\Models\SolicitudColumnista::where('estado', 'pendiente')->count(),
        'columnistas' => [
            'total' => \App\Models\Columnista::count(),
            'recientes' => \App\Models\Columnista::latest()
                ->limit(5)
                ->get()
        ]
    ]);
});

// Rutas para categorías
Route::get('/categorias', function () {
    return \App\Models\Categoria::all();
});
Route::post('/categorias', [CategoriaApiController::class, 'store']);

// Rutas API para Denuncias
Route::prefix('denuncias')->group(function () {
    Route::get('/', [DenunciaApiController::class, 'index']);
    Route::get('/{denuncia}', [DenunciaApiController::class, 'show']);
    Route::post('/', [DenunciaApiController::class, 'store']);
    Route::post('/{denuncia}/aprobar', [DenunciaApiController::class, 'aprobar']);
    Route::post('/{denuncia}/rechazar', [DenunciaApiController::class, 'rechazar']);
    Route::delete('/{denuncia}', [DenunciaApiController::class, 'destroy']);
});

// Solicitudes del botón «Quiero escribir»
Route::prefix('solicitudes-columnista')->group(function () {
    Route::get('/', [SolicitudColumnistaApiController::class, 'index']);
    Route::put('/{solicitud}', [SolicitudColumnistaApiController::class, 'update']);
    Route::post('/{solicitud}/invitar', [SolicitudColumnistaApiController::class, 'invitar']);
    Route::delete('/{solicitud}', [SolicitudColumnistaApiController::class, 'destroy']);
});

});
