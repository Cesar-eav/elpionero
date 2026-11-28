{{--
  Barra superior común a todas las páginas del Paseo.
  @include('paseo.partials.topbar', ['actual' => 'documentos', 'secciones' => [['resumen', 'En 1 minuto'], ...]])
  - Las páginas del Paseo van siempre a la vista (en el teléfono, dentro del menú).
  - Las secciones de la página van en un desplegable «En esta página»; su botón muestra la sección que se está leyendo.
--}}
@php
    $paginas = [
        'index' => ['Inicio', route('paseo.index')],
        'manifiesto' => ['Manifiesto', route('paseo.manifiesto')],
        'galeria' => ['Galería', route('paseo.galeria')],
        'documentos' => ['Documentos', route('paseo.documentos')],
        'propuesta' => ['Propuesta', route('paseo.propuesta')],
        'mapa' => ['Mapa', route('paseo.mapa')],
    ];
    $secciones = $secciones ?? [];
@endphp
<style>
.topbar {
  position: sticky; top: 0; z-index: 55;
  margin-inline: calc(-1 * max(16px, env(safe-area-inset-left, 0px)));
  padding-inline: max(16px, env(safe-area-inset-left, 0px));
  /* Fondo opaco: con transparencia el contenido y el degradado del cielo se veían deslizarse por detrás */
  background: color-mix(in srgb, var(--sky-4) 45%, var(--card-solid));
  border-bottom: 1px solid var(--line);
  box-shadow: 0 6px 18px -14px rgba(4, 20, 38, .55);
}
.topbar .wrap { position: relative; display: flex; align-items: center; gap: 12px; min-height: 60px; }
.brand {
  flex: none; display: flex; align-items: center; gap: 10px;
  font-family: var(--f-display); font-weight: 800; font-stretch: 105%; font-size: 1.05rem;
  color: var(--ink); text-decoration: none; line-height: 1.1;
}
.brand img { display: block; width: 44px; height: 44px; border-radius: 50%; }
.sitenav { display: flex; gap: 2px; margin-left: auto; }
.sitenav a, .tb-panel a {
  padding: 6px 11px; border-radius: 999px; font-weight: 600; font-size: .93rem;
  color: var(--ink-2); text-decoration: none; white-space: nowrap;
}
.sitenav a:hover, .tb-panel a:hover { color: var(--ink); background: var(--card-solid); }
.sitenav a[aria-current="page"] { color: var(--ink); box-shadow: inset 0 -3px 0 var(--yellow); border-radius: 6px 6px 0 0; }
.tb-btn {
  /* Ancho fijo: si cambiara con el nombre de la sección, los enlaces de la izquierda saltarían al hacer scroll */
  flex: none; display: inline-flex; align-items: center; gap: 8px; width: 280px;
  padding: 7px 12px; border-radius: 10px; border: 1px solid var(--line); cursor: pointer;
  background: var(--card-solid); color: var(--ink); font: 600 .93rem var(--f-body);
}
.tb-btn:hover { border-color: var(--ink-2); }
.tb-btn .pre { font: 500 .7rem var(--f-mono); letter-spacing: .06em; text-transform: uppercase; color: var(--ink-2); white-space: nowrap; }
.tb-btn .actual { flex: 1; min-width: 0; text-align: left; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.tb-btn svg { flex: none; width: 16px; height: 16px; transition: transform .15s; }
.tb-btn[aria-expanded="true"] svg.chev { transform: rotate(180deg); }
.tb-btn .ham { display: none; }
.tb-panel {
  position: absolute; right: 0; top: calc(100% + 6px); width: min(330px, calc(100vw - 24px));
  max-height: calc(100dvh - 90px); overflow: auto; padding: 10px;
  background: var(--card-solid); border: 1px solid var(--line); border-radius: 14px;
  box-shadow: 0 18px 44px -14px rgba(4, 20, 38, .5);
}
.tb-panel[hidden] { display: none; }
.tb-panel h2 { margin: 6px 10px 6px; font: 500 .72rem var(--f-mono); letter-spacing: .08em; text-transform: uppercase; color: var(--ink-2); }
.tb-panel ul { list-style: none; margin: 0; padding: 0; display: grid; gap: 2px; }
.tb-panel a { display: block; border-radius: 8px; font-size: 1rem; white-space: normal; }
.tb-panel a[aria-current="true"], .tb-panel a[aria-current="page"] { background: var(--btn-bg); color: var(--btn-fg); }
.tb-panel .grupo-paginas { display: none; margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--line); }
/* El nombre se oculta solo donde no cabe junto a los enlaces (escritorio angosto) o en teléfonos muy chicos */
@media (max-width: 1120px) and (min-width: 901px), (max-width: 420px) { .brand .full { display: none; } }
@media (max-width: 900px) {
  .sitenav { display: none; }
  .tb-btn { flex: 0 1 auto; min-width: 0; margin-left: auto; width: auto; }
  .tb-btn .pre, .tb-btn svg.chev { display: none; }
  .tb-btn .ham { display: block; }
  .tb-panel { left: 0; right: 0; width: auto; }
  .tb-panel .grupo-paginas { display: block; }
}
@media (prefers-reduced-motion: reduce) { .tb-btn svg { transition: none; } }
</style>

<div class="topbar">
  <div class="wrap">
    <a class="brand" href="{{ $actual === 'index' ? '#top' : route('paseo.index') }}"><img src="{{ asset('logo_cuidemoselpaseo.jpeg') }}" alt="Movimiento Cuidemos el Paseo Wheelwright" width="44" height="44"><span class="full">Cuidemos el Paseo</span></a>

    <nav class="sitenav" aria-label="Páginas del Paseo">
@foreach ($paginas as $clave => [$texto, $url])
      <a href="{{ $url }}"@if ($clave === $actual) aria-current="page"@endif>{{ $texto }}</a>
@endforeach
    </nav>

    <button type="button" class="tb-btn" id="tb-btn" aria-expanded="false" aria-controls="tb-panel">
      <svg class="ham" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
      <span class="pre">En esta página</span>
      <span class="actual" data-tb-actual>{{ $secciones ? 'Secciones' : 'Menú' }}</span>
      <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
    </button>

    <div class="tb-panel" id="tb-panel" hidden>
@if ($secciones)
      <nav aria-label="En esta página">
        <h2>En esta página</h2>
        <ul>
@foreach ($secciones as [$id, $texto])
          <li><a href="#{{ $id }}" data-tb-sec>{{ $texto }}</a></li>
@endforeach
        </ul>
      </nav>
@endif
      <nav class="grupo-paginas" aria-label="Páginas del Paseo">
        <h2>Páginas del Paseo</h2>
        <ul>
@foreach ($paginas as $clave => [$texto, $url])
          <li><a href="{{ $url }}"@if ($clave === $actual) aria-current="page"@endif>{{ $texto }}</a></li>
@endforeach
        </ul>
      </nav>
    </div>
  </div>
</div>

<script>
(function () {
  var btn = document.getElementById('tb-btn');
  var panel = document.getElementById('tb-panel');
  var actual = btn.querySelector('[data-tb-actual]');
  var links = panel.querySelectorAll('a[data-tb-sec]');

  function abrir(enfocar) {
    panel.hidden = false;
    btn.setAttribute('aria-expanded', 'true');
    if (enfocar) {
      var a = panel.querySelector('a[aria-current="true"]') || panel.querySelector('a');
      if (a) a.focus();
    }
  }
  function cerrar(volver) {
    if (panel.hidden) return;
    panel.hidden = true;
    btn.setAttribute('aria-expanded', 'false');
    if (volver) btn.focus();
  }
  btn.addEventListener('click', function (e) {
    if (panel.hidden) abrir(e.detail === 0); else cerrar(false); // e.detail 0 = teclado
  });
  panel.addEventListener('click', function (e) { if (e.target.closest('a')) cerrar(false); });
  document.addEventListener('click', function (e) {
    if (!panel.hidden && !panel.contains(e.target) && !btn.contains(e.target)) cerrar(false);
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) cerrar(true); });
  panel.addEventListener('focusout', function (e) {
    if (e.relatedTarget && !panel.contains(e.relatedTarget) && e.relatedTarget !== btn) cerrar(false);
  });

  // Marca la sección visible y la muestra en el botón; sobre la portada (#top) vuelve a «Secciones»
  if (!links.length || !('IntersectionObserver' in window)) return;
  var inicial = actual.textContent;
  var obs = new IntersectionObserver(function (entries) {
    entries.forEach(function (e) {
      if (!e.isIntersecting) return;
      var hay = false;
      links.forEach(function (a) {
        var on = a.getAttribute('href') === '#' + e.target.id;
        a.setAttribute('aria-current', on ? 'true' : 'false');
        if (on) { actual.textContent = a.textContent; hay = true; }
      });
      if (!hay) actual.textContent = inicial;
    });
  }, { rootMargin: '-45% 0px -50% 0px' });
  links.forEach(function (a) {
    var s = document.getElementById(a.getAttribute('href').slice(1));
    if (s) obs.observe(s);
  });
  var portada = document.getElementById('top');
  if (portada && !panel.querySelector('a[href="#top"]')) obs.observe(portada);
})();
</script>
