{{-- Scripts comunes de las páginas de lectura: compartir (la sección visible la marca paseo/partials/topbar) --}}
<script>
// Compartir: menú nativo del teléfono o, si no existe, copia el enlace
(function () {
  document.querySelectorAll('[data-compartir]').forEach(function (b) {
    var texto = b.textContent;
    b.addEventListener('click', function () {
      var url = location.href.split('#')[0];
      if (navigator.share) {
        navigator.share({ title: document.title, url: url }).catch(function () {});
      } else if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(function () {
          b.textContent = 'Enlace copiado';
          setTimeout(function () { b.textContent = texto; }, 2500);
        });
      }
    });
  });
})();

</script>
