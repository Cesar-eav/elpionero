{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($paginas as $pagina)
    <url>
        <loc>{{ $pagina['enlace'] }}</loc>
@if ($pagina['fecha'])
        <lastmod>{{ $pagina['fecha']->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
</urlset>
