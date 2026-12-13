<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/** Secciones del panel (/panel) y menú de cada rol */
class Panel
{
    /**
     * clave => [texto, dirección antigua]. La clave es la de sus rutas: `panel.{clave}.index`.
     * Mientras esa ruta no existe, el enlace va a la dirección antigua.
     */
    private const SECCIONES = [
        'columnas' => ['Columnas', '/dashboard-vue/articulos'],
        'revistas' => ['Revistas', '/dashboard-vue/revistas'],
        'temas' => ['Temas', '/dashboard-vue/temas'],
        'cable-a-tierra' => ['Cable a Tierra', '/dashboard-vue/cable'],
        'editoriales' => ['Editoriales', '/dashboard-vue/editoriales'],
        'entrevistas' => ['Entrevistas', '/dashboard-vue/entrevistas'],
        'noticias' => ['Noticias', '/dashboard-vue/noticias'],
        'columnistas' => ['Columnistas', '/dashboard-vue/columnistas'],
        'solicitudes' => ['Quieren escribir', '/dashboard-vue/solicitudes'],
        'denuncias' => ['Denuncias', '/dashboard-vue/denuncias'],
        'suscriptores' => ['Suscriptores', '/suscriptores'],
        'limpiador' => ['Limpiador', '/limpiador-correos'],
    ];

    /** Dirección del listado de una sección, con sus filtros */
    public static function enlace(string $seccion, array $filtros = []): string
    {
        if (Route::has("panel.{$seccion}.index")) {
            return route("panel.{$seccion}.index", $filtros);
        }

        return url(self::SECCIONES[$seccion][1]) . ($filtros ? '?' . http_build_query($filtros) : '');
    }

    /** @return array<int, array{texto: string, enlace: string, activo: bool}> */
    public static function menu(User $user): array
    {
        if (! $user->esAdmin()) {
            return [
                self::item('Mis columnas', route('escribir.index'), request()->routeIs('escribir.*') && ! request()->routeIs('escribir.perfil*')),
                self::item('Mi perfil', route('escribir.perfil'), request()->routeIs('escribir.perfil*')),
            ];
        }

        $menu = [self::item('Inicio', route('panel.inicio'), request()->routeIs('panel.inicio'))];

        foreach (self::SECCIONES as $clave => [$texto]) {
            $menu[] = self::item($texto, self::enlace($clave), request()->routeIs("panel.{$clave}.*"));
        }

        return $menu;
    }

    private static function item(string $texto, string $enlace, bool $activo): array
    {
        return compact('texto', 'enlace', 'activo');
    }
}
