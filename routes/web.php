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
use App\Http\Controllers\PaseoContactoController;
use App\Http\Controllers\SolicitudColumnistaController;
use App\Http\Controllers\InvitacionController;
use App\Http\Controllers\EscribirController;






Route::get('/',[InicioController::class, 'inicio'])->name('inicio');
Route::get('/proximos-numeros',[InicioController::class, 'proximosNumeros'])->name('proximos-numeros');

Route::get('/apoyanos', function () {
    return view('aportes');
})->name('aportes');

Route::get('/gracias-aporte', function () {
    return view('gracias-aporte');
})->name('gracias.aporte');

Route::get('/nosotros', [InicioController::class, 'nosotros'])->name('nosotros');

Route::get('/buscar', [BusquedaController::class, 'buscar'])->name('buscar');

// Sección especial Paseo
Route::get('/cuidemoselpaseo', function () {
    return view('paseo.index');
})->name('paseo.index');

// Formulario "Únete / pide información" del Paseo: llega por Telegram
Route::post('/cuidemoselpaseo/contacto', [PaseoContactoController::class, 'store'])
    ->middleware('throttle:5,10')
    ->name('paseo.contacto');

// Manifiesto del Paseo: los principios están en resources/data/paseo-manifiesto.php
Route::get('/cuidemoselpaseo/manifiesto', function () {
    return view('paseo.manifiesto');
})->name('paseo.manifiesto');

// Documentos del Paseo y del Parque Barón, explicados: textos en resources/data/paseo-documentos.php y
// paseo-glosario.php; los PDF están en public/cuidemos_el_paseo/documentos/ (se suben por FTP)
Route::get('/cuidemoselpaseo/documentos', function () {
    return view('paseo.documentos', ['carpetas' => \App\Support\PaseoDocumentos::carpetas()]);
})->name('paseo.documentos');

// Propuesta: que la institución del Parque Barón se haga cargo del Paseo (puntos en resources/data/paseo-propuesta.php)
Route::get('/cuidemoselpaseo/propuesta', function () {
    return view('paseo.propuesta', ['puntos' => require resource_path('data/paseo-propuesta.php')]);
})->name('paseo.propuesta');

// Mapa de quién es dueño y quién administra cada tramo del borde: fichas en resources/data/paseo-mapa.php y
// geometrías en paseo-mapa.geojson (se incrustan en la página, sin archivos que subir por FTP)
Route::get('/cuidemoselpaseo/mapa', function () {
    return view('paseo.mapa', [
        'mapa' => require resource_path('data/paseo-mapa.php'),
        'geojson' => json_decode(file_get_contents(resource_path('data/paseo-mapa.geojson')), true),
    ]);
})->name('paseo.mapa');

// Galería del Paseo: los textos están en resources/data/paseo-galeria.php y la fecha sale del nombre de cada foto
Route::get('/cuidemoselpaseo/galeria', function () {
    $salas = require resource_path('data/paseo-galeria.php');
    $web = 'cuidemos_el_paseo/galeria/web/';

    $todas = collect($salas)->flatMap(function ($sala) use ($web) {
        return array_map(function ($foto) use ($sala, $web) {
            $nombre = pathinfo($foto['f'], PATHINFO_FILENAME);
            // AAAAMMDD_HHMMSS, con o sin prefijo IMG_
            preg_match('/(\d{8})_(\d{6})/', $nombre, $m);
            [$w, $h] = @getimagesize(public_path($web . $nombre . '-800.webp')) ?: [800, 600];

            return $foto + [
                'fecha' => \Carbon\Carbon::createFromFormat('YmdHis', $m[1] . $m[2])->locale('es'),
                'src' => asset($web . $nombre . '-800.webp'),
                'src2' => asset($web . $nombre . '-1800.webp'),
                'w' => $w,
                'h' => $h,
                'sn' => $sala['num'],
                'sala' => $sala['titulo'],
                // Videos: los webp son el póster y el video va en web/<nombre>.mp4
                'video' => str_ends_with($foto['f'], '.mp4') ? asset($web . $nombre . '.mp4') : null,
            ];
        }, $sala['fotos']);
    })
        // Numeración global en orden cronológico, la que recorre el visor
        ->sortBy('fecha')->values()
        ->map(fn ($foto, $i) => $foto + ['i' => $i])
        ->keyBy('f');

    foreach ($salas as $s => $sala) {
        $salas[$s]['fotos'] = array_map(fn ($foto) => $todas[$foto['f']], $sala['fotos']);
        // Fecha de apertura de la etapa: la de su primera foto
        $salas[$s]['apertura'] = collect($salas[$s]['fotos'])->min('fecha');
        if (isset($sala['diptico'])) {
            $salas[$s]['diptico']['a'] = $todas[$sala['diptico']['a']];
            $salas[$s]['diptico']['b'] = $todas[$sala['diptico']['b']];
        }
    }
    $todas = $todas->values();

    return view('paseo.galeria', ['salas' => $salas, 'todas' => $todas]);
})->name('paseo.galeria');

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


Route::get('/contacto', [ContactoController::class, 'mostrarFormulario'])->name('contacto.formulario');
Route::post('/contacto', [ContactoController::class, 'enviarFormulario'])->name('contacto.enviar');


Route::get('articulo/{slug}',[ArticuloController::class, 'showArticulo'])->name('inicio.articulo');
Route::get('/columnas',[ArticuloController::class, 'showColumnas'])->name('inicio.columnas');
Route::get('/columnista/{id}',[ArticuloController::class, 'showColumnista'])->name('columnista.show');

Route::get('/revistas/{revista}/pdf', [RevistaController::class, 'generarPDF'])->name('revistas.generar-pdf');
Route::get('/previsualizar-revista/pdf', [RevistaController::class, 'previsualizarPDF'])->name('previsualizar.pdf');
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

