@use('App\Support\PaseoGlosario', 'G')
@use('App\Support\PaseoDocumentos', 'D')
@php
    $zonas = $mapa['zonas'];
    $total = count($zonas);
    $grupos = [
        'epv' => 'Empresa Portuaria (EPV)',
        'fisco' => 'Fisco',
        'nadie' => 'No sabemos',
        'referencia' => 'Punto de referencia',
    ];
    $certezas = [
        'documento' => 'Lo dice un documento oficial',
        'deduccion' => 'Lo deducimos de los documentos',
        'sin_info' => 'No hay documentos',
    ];
    // Nombres cortos de los documentos para las fuentes
    $cortos = [
        'ord-4614' => 'Ord. N° 4614 de Bienes Nacionales',
        'convenio' => 'Convenio del Parque Barón (2019)',
        'acta-entrega' => 'Acta de entrega del parque (2021)',
        'acta-13' => 'Acta 13 del Comité de Gestión',
        'acta-16' => 'Acta 16 del Comité de Gestión',
        'acta-2026' => 'Acta del Comité de Gestión, junio de 2026',
        'as-built' => 'Planos as built del Paseo',
    ];
    // Enlaces de una fuente: el PDF (en la página citada) y la ficha explicada en /documentos
    $enlaces = function (array $f) use ($cortos) {
        if (isset($f['url'])) {
            return ['nombre' => null, 'pdf' => $f['url'], 'ficha' => null, 'externa' => true];
        }
        $doc = D::porId($f['doc']);
        $archivo = $f['archivo'] ?? (isset($f['pagina']) ? $doc['archivo'] : null);

        return [
            'nombre' => ($cortos[$f['doc']] ?? $doc['titulo']) . (isset($f['pagina']) && ! isset($f['archivo']) ? ', pág. ' . $f['pagina'] : ''),
            'pdf' => D::url($archivo, isset($f['archivo']) ? null : ($f['pagina'] ?? null)),
            'ficha' => route('paseo.documentos') . '#doc-' . $f['doc'],
            'externa' => false,
        ];
    };
    $capa = $mapa['capa_oficial'];
    $capaUrl = is_file(public_path(D::CARPETA . $capa['archivo'])) ? asset(D::CARPETA . $capa['archivo']) : null;
    $datos = [
        'zonas' => array_map(fn ($z, $i) => [
            'id' => $z['id'], 'n' => $i + 1, 'nombre' => $z['nombre'], 'grupo' => $z['grupo'],
            'certeza' => $z['certeza'], 'punto' => $z['punto'],
        ], $zonas, array_keys($zonas)),
        'geojson' => $geojson,
        'oficial' => $capaUrl ? ['url' => $capaUrl, 'limites' => $capa['limites']] : null,
        'vista' => $mapa['vista'],
    ];
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <title>¿De quién es el borde? · Cuidemos el Paseo Wheelwright</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('logo_cuidemoselpaseo.jpeg') }}">
    <meta name="description" content="Mapa interactivo del borde costero entre el Muelle Barón y Caleta Portales: quién es dueño de cada tramo, quién decide su uso y quién lo cuida, con la fuente oficial de cada dato.">
    <meta property="og:type" content="article">
    <meta property="og:title" content="¿De quién es el borde? · Cuidemos el Paseo Wheelwright">
    <meta property="og:description" content="Del Muelle Barón a Caleta Portales, tramo por tramo: dueño, administración y cuidado, con documentos oficiales.">
    <meta property="og:url" content="{{ route('paseo.mapa') }}">
    <meta property="og:site_name" content="Cuidemos el Paseo Wheelwright">
    <meta property="og:image" content="{{ asset('cuidemos_el_paseo/drone/banner/fondo-2.webp') }}">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">

@include('paseo.partials.base-head')
@include('paseo.partials.lectura')
<style>
/* Concept: una caminata por el borde. El mapa queda fijo mientras se leen las paradas, del Muelle Barón a
   Caleta Portales; cada parada lleva al mapa a su tramo. Color = dueño del terreno; trazo = qué tan seguro es. */
.hero.corta { min-height: clamp(340px, 52vh, 520px); min-height: clamp(340px, 52svh, 520px); }
.sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }

/* Colores del mapa: sobre la foto satelital van claros; sobre el mapa de calles, oscuros */
.mapa-marco {
  --m-epv: #3CE0D6; --m-fisco: #6CB6FF; --m-nadie: #E8ECEF; --m-ref: #FFD34D; --m-halo: rgba(4, 20, 38, .85);
}
.mapa-marco.base-calles { --m-epv: #0B7A74; --m-fisco: #1F5FB0; --m-nadie: #5E6B78; --m-ref: #B07A00; --m-halo: #fff; }
/* Colores de las fichas (fuera del mapa) */
.parada { --c-epv: var(--teal); --c-fisco: var(--blue); --c-nadie: var(--ink-2); --c-referencia: #B07A00; }
@media (prefers-color-scheme: dark) { :root:not([data-theme="light"]) .parada { --c-referencia: #FFD34D; } }
:root[data-theme="dark"] .parada { --c-referencia: #FFD34D; }

.mapa-sec { padding-top: clamp(28px, 5vw, 56px); }
.mapa-app {
  max-width: 1320px; margin: 26px auto 0;
  display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(320px, 1fr); gap: 22px; align-items: start;
}
.mapa-col { position: sticky; top: 74px; z-index: 5; }
.mapa-marco {
  position: relative; height: calc(100vh - 160px); height: calc(100dvh - 160px); min-height: 420px;
  border-radius: 16px; overflow: hidden; border: 1px solid var(--line); background: #0A2540;
  box-shadow: 0 18px 44px -26px rgba(4, 20, 38, .7);
}
.mapa-leaflet { position: absolute; inset: 0; isolation: isolate; z-index: 0; background: #0A2540; }
.mapa-aviso { position: absolute; inset: 0; display: grid; place-items: center; padding: 24px; text-align: center; color: #fff; }
.mapa-aviso p { max-width: 36ch; }

/* Controles sobre el mapa */
.m-panel {
  position: absolute; z-index: 2; background: var(--card-solid); color: var(--ink);
  border: 1px solid var(--line); border-radius: 12px; box-shadow: 0 10px 26px -14px rgba(4, 20, 38, .6);
  font-size: .9rem; line-height: 1.3;
}
.m-capas { top: 12px; right: 12px; padding: 10px 12px; width: 220px; }
.m-capas fieldset { border: 0; margin: 0; padding: 0; }
.m-capas legend, .m-leyenda summary, .m-capas .titulo {
  font: 500 .68rem var(--f-mono); letter-spacing: .08em; text-transform: uppercase; color: var(--ink-2); padding: 0;
}
.m-seg { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; margin-top: 6px; padding: 3px; border-radius: 9px; background: color-mix(in srgb, var(--ink) 8%, transparent); }
.m-seg label { position: relative; text-align: center; padding: 5px 6px; border-radius: 7px; cursor: pointer; font-weight: 600; }
.m-seg input { position: absolute; opacity: 0; inset: 0; cursor: pointer; }
.m-seg label:has(input:checked) { background: var(--card-solid); box-shadow: 0 1px 4px rgba(4, 20, 38, .3); }
.m-seg label:has(input:focus-visible) { outline: 3px solid var(--yellow); outline-offset: 1px; }
.m-oficial { margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--line); }
.m-oficial label.chk { display: flex; gap: 8px; align-items: flex-start; cursor: pointer; font-weight: 600; }
.m-oficial input[type="checkbox"] { margin-top: 2px; accent-color: var(--btn-bg); width: 16px; height: 16px; flex: none; }
.m-oficial .op { display: grid; gap: 2px; margin-top: 8px; font-size: .8rem; color: var(--ink-2); }
.m-oficial .op[hidden] { display: none; }
.m-oficial input[type="range"] { width: 100%; accent-color: var(--btn-bg); }
.m-oficial .corto { display: none; }
.m-oficial small { display: block; margin-top: 4px; color: var(--ink-2); font-size: .76rem; }

.m-leyenda { bottom: 12px; left: 12px; padding: 8px 12px; max-width: 250px; }
.m-leyenda summary { cursor: pointer; list-style: none; display: flex; align-items: center; gap: 6px; }
.m-leyenda summary::-webkit-details-marker { display: none; }
.m-leyenda summary::after { content: "▾"; font-size: .8rem; }
.m-leyenda details[open] summary::after { content: "▴"; }
.m-leyenda ul { list-style: none; margin: 8px 0 0; padding: 0; display: grid; gap: 5px; }
.m-leyenda li { display: flex; align-items: center; gap: 8px; }
.m-leyenda .sw { flex: none; width: 26px; height: 14px; border-radius: 3px; border: 2.5px solid currentColor; background: color-mix(in srgb, currentColor 30%, transparent); }
.m-leyenda .sw.linea { height: 0; border-width: 2.5px 0 0; background: none; border-radius: 0; }
.m-leyenda .sw.punt { border-style: dashed; }
.m-leyenda .sw.pto { border-style: dotted; }
.m-leyenda .sep { margin-top: 6px; padding-top: 6px; border-top: 1px solid var(--line); }
.m-leyenda .k-epv { color: var(--teal); } .m-leyenda .k-fisco { color: var(--blue); }
.m-leyenda .k-nadie { color: var(--ink-2); } .m-leyenda .k-ref { color: #B07A00; } .m-leyenda .k-neutro { color: var(--ink); }

/* Recorrido: anterior / siguiente */
.m-recorrido {
  display: flex; align-items: center; gap: 8px; margin-top: 10px; padding: 8px;
  background: var(--card-solid); border: 1px solid var(--line); border-radius: 12px;
}
.m-recorrido button {
  flex: none; display: inline-grid; place-items: center; min-width: 44px; height: 40px; padding: 0 12px; border-radius: 9px; border: 0; cursor: pointer;
  background: var(--btn-bg); color: var(--btn-fg); font: 700 .92rem var(--f-body);
}
.m-recorrido button.sec { background: transparent; color: var(--ink); box-shadow: inset 0 0 0 2px var(--line); }
.m-recorrido button:disabled { opacity: .35; cursor: default; }
.m-recorrido .donde { flex: 1; min-width: 0; text-align: center; line-height: 1.2; }
.m-recorrido .donde b { display: block; font-family: var(--f-display); font-weight: 800; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.m-recorrido .donde span { font: 500 .7rem var(--f-mono); letter-spacing: .06em; text-transform: uppercase; color: var(--ink-2); }

/* Elementos de Leaflet */
.mapa-leaflet .leaflet-control-attribution { font-size: .66rem; max-width: 70%; }
.mapa-leaflet .leaflet-bar a { color: #0A2540; }
.z { stroke-width: 3; fill-opacity: .2; transition: fill-opacity .2s, stroke-width .2s, opacity .2s; cursor: pointer; }
.z-epv { stroke: var(--m-epv); fill: var(--m-epv); }
.z-fisco { stroke: var(--m-fisco); fill: var(--m-fisco); }
.z-nadie { stroke: var(--m-nadie); fill: var(--m-nadie); fill-opacity: .32; }
.z-referencia { stroke: var(--m-ref); fill: var(--m-ref); fill-opacity: .3; }
.z.c-deduccion { stroke-dasharray: 9 6; }
.z.c-sin_info { stroke-dasharray: 2 7; stroke-linecap: round; }
.z.linea { fill: none; stroke-width: 6; }
.z.activa { stroke-width: 5; fill-opacity: .42; }
.z.linea.activa { stroke-width: 9; }
.z.atenuada { opacity: .5; }
@media (prefers-reduced-motion: reduce) { .z { transition: none; } }
.m-num {
  display: grid; place-items: center; border-radius: 50%; border: 2px solid #fff;
  background: #0B3A66; color: #fff; font: 800 .9rem var(--f-display); box-shadow: 0 2px 8px rgba(0, 0, 0, .5);
}
.m-num.activa { background: #F5C518; color: #0A2540; transform-origin: center; outline: 3px solid #0A2540; }
.leaflet-tooltip.m-tip { font: 600 .85rem var(--f-body); color: #0A2540; border-radius: 8px; }

/* Paradas */
.paradas { list-style: none; margin: 0; padding: 0; display: grid; gap: 16px; counter-reset: parada; }
.parada { --c: var(--c-nadie); position: relative; scroll-margin-top: 90px; border-left: 6px solid var(--c); transition: box-shadow .2s, transform .2s; }
.parada[data-grupo="epv"] { --c: var(--c-epv); }
.parada[data-grupo="fisco"] { --c: var(--c-fisco); }
.parada[data-grupo="referencia"] { --c: var(--c-referencia); }
.parada.activa { box-shadow: 0 0 0 3px var(--c), 0 18px 40px -24px rgba(4, 20, 38, .7); }
.p-head { display: flex; gap: 12px; align-items: flex-start; }
.p-num {
  flex: none; display: grid; place-items: center; width: 34px; height: 34px; border-radius: 50%;
  background: var(--btn-bg); color: var(--btn-fg); font: 800 1rem var(--f-display);
}
.parada.activa .p-num { background: var(--yellow); color: var(--on-yellow); }
.parada h3 { font-size: clamp(1.15rem, 2.3vw, 1.35rem); font-weight: 800; line-height: 1.15; }
.p-corto { color: var(--ink-2); font-size: .95rem; margin-top: 3px; }
.p-etq { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 12px; }
.p-etq span {
  display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px;
  font: 500 .72rem var(--f-mono); letter-spacing: .04em; text-transform: uppercase;
  background: color-mix(in srgb, var(--c) 14%, transparent); color: var(--ink); box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--c) 45%, transparent);
}
.p-etq .cert::before { content: ""; width: 16px; height: 0; border-top: 2.5px solid var(--c); }
.p-etq .cert.c-deduccion::before { border-top-style: dashed; }
.p-etq .cert.c-sin_info::before { border-top-style: dotted; }
.p-datos { margin: 14px 0 0; display: grid; gap: 10px; }
.p-datos div { display: grid; gap: 2px; }
.p-datos dt { font: 500 .7rem var(--f-mono); letter-spacing: .08em; text-transform: uppercase; color: var(--ink-2); }
.p-datos dd { margin: 0; }
.p-datos .falta { padding: 10px 12px; border-radius: 10px; background: color-mix(in srgb, var(--yellow) 22%, transparent); }
.p-texto { margin-top: 12px; }
.p-fuentes { margin-top: 12px; }
.p-fuentes summary { cursor: pointer; font-weight: 700; color: var(--blue); }
.p-fuentes ul { list-style: none; margin: 10px 0 0; padding: 0; display: grid; gap: 12px; }
.p-fuentes blockquote { margin: 0 0 4px; padding-left: 12px; border-left: 3px solid var(--line); font-style: italic; }
.p-pie { display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: center; justify-content: space-between; margin-top: 14px; }
.p-pie .src { flex: 1 1 200px; }
.p-ver { padding: 8px 14px; font-size: .92rem; }

/* Lo que falta y método */
.falta-lista { margin: 16px 0 0; padding-left: 1.3em; display: grid; gap: 12px; max-width: 72ch; }
.metodo ul { margin: 14px 0 0; padding-left: 1.2em; display: grid; gap: 8px; max-width: 75ch; }

@media (max-width: 959px) {
  .mapa-app { grid-template-columns: minmax(0, 1fr); gap: 14px; margin-top: 18px; }
  .mapa-col {
    top: 61px; margin-inline: calc(-1 * max(16px, env(safe-area-inset-left, 0px)));
    padding: 8px max(16px, env(safe-area-inset-left, 0px)) 10px;
    background: color-mix(in srgb, var(--sky-4) 45%, var(--card-solid)); border-bottom: 1px solid var(--line);
  }
  .mapa-marco { height: 44vh; height: 44svh; min-height: 260px; border-radius: 12px; }
  .m-recorrido { margin-top: 8px; padding: 6px; }
  .m-capas { top: 8px; right: 8px; width: 168px; padding: 6px 8px; font-size: .84rem; }
  .m-capas legend { display: none; }
  .m-seg { margin-top: 0; }
  .m-seg label { padding: 4px; }
  .m-oficial { margin-top: 6px; padding-top: 6px; }
  .m-capas .op small, .m-capas .largo { display: none; }
  .m-oficial .corto { display: inline; }
  .m-leyenda { bottom: 8px; left: 8px; max-width: calc(100% - 16px); }
  .parada { scroll-margin-top: calc(61px + 44svh + 90px); }
}
@media (max-width: 959px) and (max-height: 560px) { .mapa-col { position: static; } }
</style>
</head>

<body>
@include('paseo.partials.topbar', ['actual' => 'mapa', 'secciones' => [['mapa', 'El mapa'], ['falta', 'Lo que falta saber'], ['metodo', 'Cómo lo hicimos'], ['glosario', 'Glosario']]])

<header class="hero corta" id="top" style="--hero: url('{{ asset('cuidemos_el_paseo/drone/banner/fondo-2.webp') }}'); --hero-m: url('{{ asset('cuidemos_el_paseo/drone/banner/fondo-2-movil.webp') }}')">
  <div class="wrap">
    <p class="eyebrow"><b>Mapa</b> · Cuidemos el Paseo Wheelwright</p>
    <h1>¿De quién es el borde?</h1>
    <p class="lead">Del Muelle Barón a Caleta Portales, tramo por tramo: quién es dueño del terreno, quién decide su uso y quién lo cuida. Cada dato trae su documento.</p>
    <ol class="indice">
      <li><a href="#mapa">1 · Recorrer el mapa</a></li>
      <li><a href="#falta">2 · Lo que falta saber</a></li>
      <li><a href="#metodo">3 · Cómo lo hicimos</a></li>
    </ol>
  </div>
</header>

<main>
<div class="wrap guia-wrap">
  <div class="card">
    <p class="eyebrow">En corto</p>
    <p style="margin-top:8px">El borde tiene <b>dos dueños conocidos</b>: el Parque Barón es de la <x-paseo.termino id="epv">Empresa Portuaria</x-paseo.termino> y lo cuida el <x-paseo.termino id="serviu">SERVIU</x-paseo.termino>; el Paseo Wheelwright es <x-paseo.termino id="terreno-playa">terreno de playa</x-paseo.termino> del <x-paseo.termino id="fisco">Fisco</x-paseo.termino>, cuyo uso entrega la <x-paseo.termino id="subsecretaria-ffaa">Subsecretaría para las Fuerzas Armadas</x-paseo.termino>. Entre los dos hay un tramo que <b>ningún documento asigna</b>.</p>
    <p class="src" style="margin-top:10px">Baja por las paradas y el mapa te acompaña, o toca una zona del mapa. Los colores dicen quién es el dueño; el trazo, qué tan seguro es el dato.</p>
  </div>
</div>

<section id="mapa" class="mapa-sec">
  <div class="wrap">
    <p class="eyebrow">1 · El recorrido</p>
    <h2>Ocho paradas, del Muelle Barón a Caleta Portales</h2>
  </div>

  <div class="mapa-app">
    <div class="mapa-col">
      <div class="mapa-marco" id="mapa-marco">
        <div class="mapa-leaflet" id="mapa-leaflet" role="region" aria-label="Mapa interactivo del borde entre el Muelle Barón y Caleta Portales. La misma información está en la lista de paradas.">
          <div class="mapa-aviso" id="mapa-aviso"><p>El mapa necesita JavaScript. La misma información está en la lista de paradas, tramo por tramo.</p></div>
        </div>

        <div class="m-panel m-capas" id="m-capas" hidden>
          <fieldset>
            <legend>Fondo</legend>
            <div class="m-seg">
              <label><input type="radio" name="m-fondo" value="satelite" checked>Satélite</label>
              <label><input type="radio" name="m-fondo" value="calles">Calles</label>
            </div>
          </fieldset>
@if ($capaUrl)
          <div class="m-oficial">
            <label class="chk"><input type="checkbox" id="m-oficial"><span>Mapa <span class="largo">de Bienes Nacionales</span><span class="corto">oficial</span></span></label>
            <div class="op" id="m-op" hidden>
              <label for="m-opacidad">Transparencia</label>
              <input type="range" id="m-opacidad" min="15" max="100" value="75">
              <small>El mapa del Ord. N° 4614, encima de la foto. Calza con un error de unos 7 metros.</small>
            </div>
          </div>
@endif
        </div>

        <div class="m-panel m-leyenda" id="m-leyenda" hidden>
          <details id="m-leyenda-d">
            <summary>Leyenda</summary>
            <ul>
              <li class="k-epv"><span class="sw"></span><span>Empresa Portuaria (EPV)</span></li>
              <li class="k-fisco"><span class="sw"></span><span>Fisco: terreno de playa</span></li>
              <li class="k-nadie"><span class="sw pto"></span><span>No sabemos de quién es</span></li>
              <li class="k-ref"><span class="sw pto"></span><span>Punto de referencia</span></li>
              <li class="k-neutro sep"><span class="sw linea"></span><span>Lo dice un documento</span></li>
              <li class="k-neutro"><span class="sw linea punt"></span><span>Lo deducimos</span></li>
            </ul>
          </details>
        </div>
      </div>

      <div class="m-recorrido" id="m-recorrido" hidden>
        <button type="button" id="m-ant" aria-label="Parada anterior">←</button>
        <p class="donde" aria-live="polite"><span id="m-paso">Todo el borde</span><b id="m-nombre">Del Muelle Barón a Caleta Portales</b></p>
        <button type="button" id="m-sig" aria-label="Parada siguiente">→</button>
        <button type="button" class="sec" id="m-todo">Ver todo</button>
      </div>
    </div>

    <ol class="paradas" aria-label="Paradas del recorrido">
@foreach ($zonas as $i => $z)
      <li class="card parada" id="zona-{{ $z['id'] }}" data-zona="{{ $z['id'] }}" data-grupo="{{ $z['grupo'] }}">
        <div class="p-head">
          <span class="p-num" aria-hidden="true">{{ $i + 1 }}</span>
          <div>
            <h3><span class="sr-only">Parada {{ $i + 1 }} de {{ $total }}: </span>{{ $z['nombre'] }}</h3>
            <p class="p-corto">{{ $z['corto'] }}</p>
          </div>
        </div>
        <p class="p-etq"><span>{{ $grupos[$z['grupo']] }}</span><span class="cert c-{{ $z['certeza'] }}">{{ $certezas[$z['certeza']] }}</span></p>
        <dl class="p-datos">
          <div><dt>Dueño del terreno</dt><dd>{{ G::marcar($z['dueno']) }}</dd></div>
@if ($z['decide'])
          <div><dt>Quién decide su uso</dt><dd>{{ G::marcar($z['decide']) }}</dd></div>
@endif
@if ($z['cuida'])
          <div><dt>Quién lo cuida hoy</dt><dd>{{ G::marcar($z['cuida']) }}</dd></div>
@endif
@if ($z['no_sabemos'])
          <div class="falta"><dt>Lo que no sabemos</dt><dd>{{ G::marcar($z['no_sabemos']) }}</dd></div>
@endif
        </dl>
        <p class="p-texto">{{ G::marcar($z['texto']) }}</p>
        <details class="p-fuentes">
          <summary>Fuentes ({{ count($z['fuentes']) }})</summary>
          <ul>
@foreach ($z['fuentes'] as $f)
@php $e = $enlaces($f); @endphp
            <li>
@isset ($f['cita'])
              <blockquote>«{{ $f['cita'] }}»</blockquote>
@endisset
              <p class="src">
@if ($e['externa'])
                <a href="{{ $e['pdf'] }}" target="_blank" rel="noopener noreferrer">{{ $f['nota'] }}</a>
@else
                @isset ($f['nota']){{ $f['nota'] }} · @endisset{{ $e['nombre'] }}@if ($e['pdf']) · <a href="{{ $e['pdf'] }}" target="_blank" rel="noopener noreferrer">abrir el PDF</a>@endif · <a href="{{ $e['ficha'] }}">ficha explicada</a>
@endif
              </p>
            </li>
@endforeach
          </ul>
        </details>
        <div class="p-pie">
          <p class="src">Trazado: {{ $z['trazado'] }}</p>
          <button type="button" class="btn sec p-ver" data-ver="{{ $z['id'] }}" hidden>Ver en el mapa</button>
        </div>
      </li>
@endforeach
    </ol>
  </div>
</section>

<div class="wrap"><div class="lane" role="presentation"></div></div>

<section id="falta">
  <div class="wrap">
    <p class="eyebrow">2 · Lo que falta saber</p>
    <h2>Tres preguntas abiertas</h2>
    <p class="sec-intro">Las vamos a hacer por la <x-paseo.termino id="ley-transparencia">Ley de Transparencia</x-paseo.termino> y publicaremos las respuestas aquí y en <a href="{{ route('paseo.documentos') }}">Lo que dicen los documentos</a>.</p>
    <ol class="falta-lista">
      <li><b>¿A nombre de quién está la concesión de la franja del Paseo, desde cuándo y por cuánto tiempo?</b> El mapa de Bienes Nacionales la marca como <x-paseo.termino id="concesion-maritima">concesión marítima</x-paseo.termino>, pero su carta no dice el titular. Lo sabe la Subsecretaría para las Fuerzas Armadas.</li>
      <li><b>¿De quién es el tramo entre la Rotonda y la Tornamesa?</b> Queda fuera del mapa de Bienes Nacionales y fuera del convenio del parque. Se lo preguntaremos a Bienes Nacionales.</li>
      <li><b>¿Sigue vigente la concesión de 1965 al Club de Pesca y Caza, y la EPV obtuvo el comodato que pidió en 2004?</b> Son las dos únicas pistas de un titular que encontramos.</li>
    </ol>
  </div>
</section>

<div class="wrap"><div class="lane" role="presentation"></div></div>

<section id="metodo" class="metodo">
  <div class="wrap">
    <p class="eyebrow">3 · Cómo lo hicimos</p>
    <h2>De dónde sale cada línea</h2>
    <ul>
      <li><b>Las zonas del parque, la Rotonda, la Tornamesa y el tramo sin dueño</b> vienen de <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> (© sus colaboradores, licencia ODbL). Son aproximadas: el polígono oficial del parque está en el Anexo 1 del convenio.</li>
      <li><b>La franja del Paseo y los terrenos de Caleta Portales</b> están calcados del mapa del <a href="{{ route('paseo.documentos') }}#doc-ord-4614">Ord. N° 4614</a>. Para ponerlo sobre la foto lo ubicamos con cinco puntos conocidos (la Tornamesa y los dos muelles de Portales); calza con un error de unos 7 metros.</li>
      <li><b>Las superficies</b> que citamos son las de las inscripciones del Conservador. La de la franja, medida sobre el mapa (unos 21.600 m²), es parecida a la de la inscripción N° 1453 de 1963 (23.733 m²).</li>
      <li><b>No es un plano oficial.</b> Para límites exactos valen los planos y las inscripciones. Si ves un error, <a href="{{ route('paseo.index') }}#contacto">escríbenos</a>.</li>
    </ul>
  </div>
</section>

@include('paseo.partials.glosario')
</main>

<footer>
  <div class="wrap">
    <div class="lane" role="presentation"></div>
    <p><span class="name">Cuidemos el Paseo Wheelwright</span> · Valparaíso · <a href="https://www.instagram.com/cuidemospaseowheelwright/" target="_blank" rel="noopener noreferrer">Instagram @cuidemospaseowheelwright</a></p>
    <p>Mapa del movimiento Cuidemos el Paseo Wheelwright, versión de noviembre de 2026. Foto satelital de Esri; zonas de OpenStreetMap y del Ord. N° 4614 de Bienes Nacionales.</p>
  </div>
</footer>

<script type="application/json" id="mapa-datos">@json($datos)</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function () {
  var aviso = document.getElementById('mapa-aviso');
  if (typeof L === 'undefined') {
    aviso.querySelector('p').textContent = 'No se pudo cargar el mapa. La misma información está en la lista de paradas, tramo por tramo.';
    return;
  }
  aviso.remove();
  ['m-capas', 'm-leyenda', 'm-recorrido'].forEach(function (id) { document.getElementById(id).hidden = false; });
  document.querySelectorAll('.p-ver').forEach(function (b) { b.hidden = false; });

  var D = JSON.parse(document.getElementById('mapa-datos').textContent);
  var marco = document.getElementById('mapa-marco');
  var quieto = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var angosto = window.matchMedia('(max-width: 959px)');

  var map = L.map('mapa-leaflet', { zoomSnap: 0.25, scrollWheelZoom: false, tap: true });
  map.attributionControl.setPrefix('<a href="https://leafletjs.com" target="_blank" rel="noopener">Leaflet</a>');
  map.attributionControl.addAttribution('Zonas: <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">© OpenStreetMap</a> y Ord. N° 4614');
  var vista = L.latLngBounds(D.vista);
  map.fitBounds(vista);
  // La rueda del ratón solo hace zoom después de tocar el mapa (si no, atrapa el scroll de la página)
  map.on('focus click', function () { map.scrollWheelZoom.enable(); });
  map.on('blur mouseout', function () { map.scrollWheelZoom.disable(); });

  var fondos = {
    satelite: L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
      maxZoom: 19, attribution: 'Foto: Esri, Maxar, Earthstar Geographics'
    }),
    calles: L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19, attribution: 'Calles: <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">© OpenStreetMap</a>'
    })
  };
  var fondo = fondos.satelite.addTo(map);
  document.querySelectorAll('input[name="m-fondo"]').forEach(function (r) {
    r.addEventListener('change', function () {
      map.removeLayer(fondo);
      fondo = fondos[r.value].addTo(map);
      marco.classList.toggle('base-calles', r.value === 'calles');
    });
  });

  // Mapa oficial del Ord. 4614, bajo las zonas
  if (D.oficial) {
    map.createPane('oficial').style.zIndex = 350;
    var oficial = L.imageOverlay(D.oficial.url, D.oficial.limites, { pane: 'oficial', opacity: .75, alt: 'Mapa de concesiones marítimas del Ord. N° 4614' });
    var chk = document.getElementById('m-oficial'), op = document.getElementById('m-op'), rango = document.getElementById('m-opacidad');
    chk.addEventListener('change', function () {
      if (chk.checked) oficial.addTo(map); else map.removeLayer(oficial);
      op.hidden = !chk.checked;
    });
    rango.addEventListener('input', function () { oficial.setOpacity(rango.value / 100); });
  }

  // Zonas y números de las paradas
  var zonas = {}, orden = [];
  D.zonas.forEach(function (z) { zonas[z.id] = z; orden.push(z.id); });
  L.geoJSON(D.geojson, {
    style: function (f) {
      var z = zonas[f.properties.id];
      return { className: 'z z-' + z.grupo + ' c-' + z.certeza + (f.geometry.type === 'LineString' ? ' linea' : ''), weight: 3 };
    },
    onEachFeature: function (f, capa) {
      var z = zonas[f.properties.id];
      z.capa = capa;
      capa.bindTooltip(z.n + ' · ' + z.nombre, { sticky: true, className: 'm-tip', direction: 'top' });
      capa.on('click', function () { activar(z.id, { volar: true, bajar: true }); });
    }
  }).addTo(map);
  D.zonas.forEach(function (z) {
    z.num = L.marker(z.punto, {
      icon: L.divIcon({ className: 'm-num', html: String(z.n), iconSize: [30, 30] }),
      title: 'Parada ' + z.n + ': ' + z.nombre, alt: 'Parada ' + z.n, riseOnHover: true, keyboard: true
    }).addTo(map);
    z.num.on('click', function () { activar(z.id, { volar: true, bajar: true }); });
  });

  // Leyenda abierta en pantallas grandes
  if (!angosto.matches) document.getElementById('m-leyenda-d').open = true;

  var actual = null;
  var pasoEl = document.getElementById('m-paso'), nombreEl = document.getElementById('m-nombre');
  var ant = document.getElementById('m-ant'), sig = document.getElementById('m-sig');
  // Si la persona mueve o acerca el mapa, el scroll deja de moverlo por 5 segundos
  var ultimoGesto = 0, bajandoHasta = 0, volando = false, listo = false;
  setTimeout(function () { listo = true; }, 600);
  map.on('dragstart zoomstart', function () { if (listo && !volando) ultimoGesto = Date.now(); });

  function volarA(b, maxZoom) {
    var pad = angosto.matches ? [24, 24] : [60, 60];
    volando = true;
    map.once('moveend', function () { volando = false; });
    if (quieto) map.fitBounds(b, { padding: pad, maxZoom: maxZoom, animate: false });
    else map.flyToBounds(b, { padding: pad, maxZoom: maxZoom, duration: 0.9 });
  }
  function volarAZona(z) {
    var b = z.capa.getBounds();
    volarA(b, b.getNorthEast().distanceTo(b.getSouthWest()) < 250 ? 18 : 17.5);
  }

  function marcar(id) {
    D.zonas.forEach(function (z) {
      var el = z.capa.getElement(), on = z.id === id;
      if (el) { el.classList.toggle('activa', on); el.classList.toggle('atenuada', !!id && !on); }
      var ic = z.num.getElement();
      if (ic) ic.classList.toggle('activa', on);
      if (on) z.num.setZIndexOffset(1000); else z.num.setZIndexOffset(0);
      document.getElementById('zona-' + z.id).classList.toggle('activa', on);
    });
  }

  function activar(id, o) {
    o = o || {};
    if (id === actual && !o.forzar) return;
    actual = id;
    marcar(id);
    var i = id ? orden.indexOf(id) : -1;
    if (id) {
      var z = zonas[id];
      pasoEl.textContent = 'Parada ' + z.n + ' de ' + orden.length;
      nombreEl.textContent = z.nombre;
      if (o.volar) volarAZona(z);
      if (history.replaceState) history.replaceState(null, '', '#zona-' + id);
    } else {
      pasoEl.textContent = 'Todo el borde';
      nombreEl.textContent = 'Del Muelle Barón a Caleta Portales';
      volarA(vista, 17);
      if (history.replaceState) history.replaceState(null, '', location.pathname + location.search);
    }
    ant.disabled = i <= 0;
    sig.disabled = i === orden.length - 1;
    if (o.bajar) bajarA(id);
  }

  // Lleva la ficha a la vista: bajo el mapa en el teléfono; en el centro en pantallas grandes
  function bajarA(id) {
    var card = document.getElementById('zona-' + id);
    var top;
    if (angosto.matches) {
      var bajo = document.querySelector('.mapa-col').getBoundingClientRect().bottom;
      top = card.getBoundingClientRect().top + window.scrollY - bajo - 12;
    } else {
      top = card.getBoundingClientRect().top + window.scrollY - Math.max(90, (window.innerHeight - card.offsetHeight) / 2);
    }
    bajandoHasta = Date.now() + 1200;
    window.scrollTo({ top: top, behavior: quieto ? 'auto' : 'smooth' });
  }

  ant.addEventListener('click', function () { var i = orden.indexOf(actual); activar(orden[Math.max(0, i - 1)], { volar: true, bajar: true }); });
  sig.addEventListener('click', function () { var i = orden.indexOf(actual); activar(orden[Math.min(orden.length - 1, i + 1)], { volar: true, bajar: true }); });
  document.getElementById('m-todo').addEventListener('click', function () { activar(null); });
  document.querySelectorAll('.p-ver').forEach(function (b) {
    b.addEventListener('click', function () { activar(b.dataset.ver, { volar: true, forzar: true, bajar: angosto.matches }); });
  });
  ant.disabled = true;

  // Al leer las paradas, el mapa va a la que está a la vista (salvo que la persona esté moviendo el mapa)
  var obs;
  function observar() {
    if (obs) obs.disconnect();
    if (!('IntersectionObserver' in window)) return;
    var margen;
    if (angosto.matches) {
      var bajo = Math.round(document.querySelector('.mapa-col').getBoundingClientRect().height + 61);
      margen = '-' + bajo + 'px 0px -' + Math.max(0, window.innerHeight - bajo - 140) + 'px 0px';
    } else {
      margen = '-40% 0px -50% 0px';
    }
    obs = new IntersectionObserver(function (entries) {
      if (Date.now() < bajandoHasta) return;
      entries.forEach(function (e) {
        if (!e.isIntersecting) return;
        activar(e.target.dataset.zona, { volar: Date.now() - ultimoGesto > 5000 });
      });
    }, { rootMargin: margen });
    document.querySelectorAll('.parada').forEach(function (c) { obs.observe(c); });
  }
  observar();
  var t;
  window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(function () { map.invalidateSize(); observar(); }, 200); });

  // Enlace directo a una parada: /cuidemoselpaseo/mapa#zona-rotonda
  var m = location.hash.match(/^#zona-(.+)$/);
  if (m && zonas[m[1]]) setTimeout(function () { activar(m[1], { volar: true, bajar: true, forzar: true }); }, 300);
})();
</script>

@include('paseo.partials.lectura-scripts')
@include('paseo.partials.contacto-flotante')

</body>

</html>
