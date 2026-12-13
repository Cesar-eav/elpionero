<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RevistaController;
use App\Http\Controllers\ArticuloController;
use App\Http\Controllers\ContactoController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\ColumnistaController;
use App\Http\Controllers\NoticiaController;
use App\Http\Controllers\BusquedaController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TriviaReportController;
use App\Http\Controllers\PdfTrackingController;

use App\Http\Controllers\AtractivoController;
use App\Http\Controllers\DenunciaController;
use App\Http\Controllers\SolicitudColumnistaController;
use App\Http\Controllers\InvitacionController;
use App\Http\Controllers\EscribirController;
use App\Http\Controllers\ImagenController;






Route::get('/',[InicioController::class, 'inicio'])->name('inicio');

// Versiones livianas de las fotos subidas (App\Support\Imagen); una vez creadas se sirven desde /storage/derivadas
Route::get('/img/{tamano}/{ruta}', ImagenController::class)
    ->where(['tamano' => '160|480|960|1600|social', 'ruta' => '.+'])
    ->name('imagen');

Route::redirect('/proximos-numeros', '/revistas-lista', 301)->name('proximos-numeros');

Route::get('/apoyanos', function () {
    return view('aportes');
})->name('aportes');

Route::get('/gracias-aporte', function () {
    return view('gracias-aporte');
})->name('gracias.aporte');

Route::get('/nosotros', [InicioController::class, 'nosotros'])->name('nosotros');

Route::get('/buscar', [BusquedaController::class, 'buscar'])->name('buscar');

// Cuidemos el Paseo pasó a ser un sitio propio (config('services.paseo.url'), repo cuidemoselpaseo en Netlify):
// las páginas viejas redirigen con 301 a la misma página allá. Los nombres de ruta se mantienen.
Route::get('/cuidemoselpaseo', fn () => redirect()->away(config('services.paseo.url') . '/', 301))->name('paseo.index');
Route::get('/cuidemoselpaseo/{pagina}', fn (string $pagina) => redirect()->away(config('services.paseo.url') . '/' . $pagina, 301))
    ->whereIn('pagina', ['manifiesto', 'documentos', 'propuesta', 'mapa', 'galeria'])
    ->name('paseo.pagina');

// Archivos del Paseo (PDF, fotos, banners): cada enlace viejo redirige a su copia en el sitio nuevo.
// Las solicitudes de Transparencia y el ORD 4614 original traen datos personales: no se publican en ninguna parte.
Route::get('/cuidemos_el_paseo/{ruta}', function (string $ruta) {
    if (preg_match('/(^|\/)Solicitud_|(^|\/)ORD_4614\.pdf$/i', $ruta)) {
        abort(404);
    }
    $destino = match (true) {
        str_starts_with($ruta, 'documentos/') => 'archivos/' . $ruta,
        str_starts_with($ruta, 'galeria/web/') => 'archivos/galeria/' . substr($ruta, strlen('galeria/web/')),
        str_starts_with($ruta, 'drone/banner/') => 'archivos/banner/' . substr($ruta, strlen('drone/banner/')),
        default => '',
    };
    $destino = implode('/', array_map('rawurlencode', explode('/', $destino)));

    return redirect()->away(config('services.paseo.url') . '/' . $destino, 301);
})->where('ruta', '.*')->name('paseo.archivo');
Route::get('/logo_cuidemoselpaseo.jpeg', fn () => redirect()->away(config('services.paseo.url') . '/logo-cuidemoselpaseo.png', 301));

// Rutas de Juegos
Route::get('/juegos', function () {
    return view('juegos.index');
})->name('juegos.index');

Route::get('/juegos/sopa-letras', function () {
    return view('juegos.crucigrama');
})->name('juegos.sopa-letras');

Route::get('/juegos/trivia', function () {
    return view('juegos.trivia');
})->name('juegos.trivia');

// La Brújula pasó a ser Pindoor: las URLs viejas redirigen con 301 a su equivalente allá, para que
// Google traspase la autoridad acumulada y no haya contenido duplicado compitiendo con Pindoor.
// Pindoor resuelve los slugs viejos sin el sufijo «-{id}» (PuntoInteresController::show).
Route::get('/labrujula', fn () => redirect()->away(config('services.pindoor.url') . '/', 301))->name('atractivos.index');
Route::get('/atractivos/categoria/{categoria}', fn (string $categoria) => redirect()->away(config('services.pindoor.url') . '/atractivos/categoria/' . rawurlencode($categoria), 301))->name('atractivos.categoria');
Route::get('/atractivos/ciudad/{ciudad}', fn (string $ciudad) => redirect()->away(config('services.pindoor.url') . '/atractivos/ciudad/' . rawurlencode($ciudad), 301))->name('atractivos.ciudad');
Route::get('/atractivos/{atractivo}', fn (string $atractivo) => redirect()->away(config('services.pindoor.url') . '/lugar/' . rawurlencode($atractivo), 301))->name('atractivos.show');
Route::get('/panoramas', fn () => redirect()->away(config('services.pindoor.url') . '/panoramas', 301))->name('atractivos.panoramas');

Route::get('/juegos/portle', function () {
    return view('juegos.wordle');
})->name('juegos.portle');

Route::post('/trivia/reportar', [TriviaReportController::class, 'store'])->name('trivia.reportar');

// Rutas de tracking de PDFs
Route::get('/pdf/{pdfName}/{action}', [PdfTrackingController::class, 'track'])->name('pdf.track');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/sitemap-noticias.xml', [SitemapController::class, 'noticias'])->name('sitemap.noticias');

Route::get('/noticias',[NoticiaController::class, 'noticiasIndex'])->name('noticias.index');
Route::get('/noticia/{slug}', [NoticiaController::class, 'showBySlug'])->name('noticia.show');
Route::get('/editoriales', [InicioController::class, 'editoriales'])->name('editoriales.index');
Route::get('/editorial/{slug}', [InicioController::class, 'showEditorial'])->name('editorial.show');
Route::get('/entrevistas', [InicioController::class, 'entrevistas'])->name('entrevistas.index');
Route::get('/entrevista/{slug}', [InicioController::class, 'showEntrevista'])->name('entrevista.show');
Route::get('/cable-a-tierra', [InicioController::class, 'cableATierra'])->name('cable-a-tierra.index');
Route::get('/cable-a-tierra/{slug}', [InicioController::class, 'showCableATierra'])->name('cable-a-tierra.show');
Route::get('/revistas-lista', [InicioController::class, 'revistas'])->name('revistas.lista');
Route::get('/revista/{slug}', [InicioController::class, 'showRevista'])->name('revista.show');
    

Route::post('/newsletter', [NewsletterController::class, 'subscribe'])->name('newsletter.subscribe');

// Rutas de Denuncia
Route::get('/denuncias', [DenunciaController::class, 'index'])->name('denuncia.index');
Route::get('/denuncias/{denuncia}', [DenunciaController::class, 'show'])->name('denuncia.show');
Route::get('/denuncia', [DenunciaController::class, 'formulario'])->name('denuncia.formulario');
Route::post('/denuncia', [DenunciaController::class, 'store'])->name('denuncia.store');
Route::get('/denuncia/gracias', [DenunciaController::class, 'gracias'])->name('denuncia.gracias');


Route::redirect('/contacto', '/nosotros#contacto', 301)->name('contacto.formulario');


Route::get('articulo/{slug}',[ArticuloController::class, 'showArticulo'])->name('inicio.articulo');
Route::get('/columnas', [InicioController::class, 'columnas'])->name('inicio.columnas');
Route::get('/temas', [InicioController::class, 'temas'])->name('temas.index');
Route::get('/tema/{slug}', [InicioController::class, 'showTema'])->name('tema.show');
Route::get('/firmas', [InicioController::class, 'firmas'])->name('firmas'); // /columnistas es del panel
Route::get('/columnista/{id}',[ArticuloController::class, 'showColumnista'])->name('columnista.show');

Route::get('/revistas/{revista}/pdf', [RevistaController::class, 'generarPDF'])->name('revistas.generar-pdf');
Route::redirect('/previsualizar-revista/pdf', '/revistas-lista', 301)->name('previsualizar.pdf');
Route::get('/gps-buscar', [AtractivoController::class, 'gpsBuscar'])->name('gps-buscar');

// Dashboard Blade deshabilitado - se usa dashboard Vue
// Route::get('/dashboard', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');





// «Quiero escribir»: formulario corto (botón en /columnas y en el footer); llega al panel y por Telegram
Route::post('/quiero-escribir', [SolicitudColumnistaController::class, 'store'])
    ->middleware('throttle:5,10')
    ->name('quiero-escribir');

// Enlace de bienvenida que llega por correo al crear la cuenta de columnista: define su contraseña
Route::middleware('guest')->group(function () {
    Route::get('/bienvenida/{token}', [InvitacionController::class, 'create'])->name('bienvenida');
    Route::post('/bienvenida', [InvitacionController::class, 'store'])->middleware('throttle:10,1')->name('bienvenida.store');
});

// Área del columnista: escribe sus columnas y las envía a revisión
Route::middleware(['auth', 'columnista'])->prefix('escribir')->name('escribir.')->group(function () {
    Route::get('/', [EscribirController::class, 'index'])->name('index');
    Route::get('/perfil', [EscribirController::class, 'perfil'])->name('perfil');
    Route::put('/perfil', [EscribirController::class, 'actualizarPerfil'])->name('perfil.update');
    Route::get('/nueva', [EscribirController::class, 'create'])->name('create');
    Route::post('/', [EscribirController::class, 'store'])->name('store');
    Route::get('/{articulo}', [EscribirController::class, 'show'])->name('show');
    Route::get('/{articulo}/editar', [EscribirController::class, 'edit'])->name('edit');
    Route::put('/{articulo}', [EscribirController::class, 'update'])->name('update');
    Route::post('/{articulo}/enviar', [EscribirController::class, 'enviar'])->name('enviar');
    Route::delete('/{articulo}', [EscribirController::class, 'destroy'])->name('destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Los formularios con editor la consultan cada 10 minutos: mantiene la sesión y entrega el token vigente
Route::get('/pulso', fn () => response()->json(['token' => csrf_token()]))->middleware('auth')->name('pulso');

// Panel nuevo, en Blade (docs/PANEL-BLADE.md)
Route::middleware(['auth', 'admin'])->prefix('panel')->name('panel.')->group(base_path('routes/panel.php'));

// Panel del equipo: solo rol admin
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/limpiador-correos', function () {
        return view('limpiador-correos');
    })->name('limpiador.correos');
    Route::get('/suscriptores', [ContactoController::class, 'listarContactos'])->name('contactos.listar');
    Route::get('/admin/suscriptores', [NewsletterController::class, 'index'])->name('newsletter.index');
    Route::resource('articulos', ArticuloController::class);
    Route::resource('revistas', RevistaController::class);
    Route::resource('columnistas', ColumnistaController::class);
    Route::resource('admin/noticias', NoticiaController::class)->names('admin.noticias');

    // API para estadísticas de PDFs
    Route::get('/api/pdf-stats', [PdfTrackingController::class, 'stats'])->name('pdf.stats');

    // Ruta principal del Dashboard Vue con Router (catch-all para Vue Router)
    Route::get('/dashboard-vue/{any?}', function () {
        return view('dashboard-vue');
    })->where('any', '.*')->name('dashboard.vue');
});

require __DIR__.'/auth.php';

