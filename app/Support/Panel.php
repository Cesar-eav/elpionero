<?php

namespace App\Support;

use App\Models\User;

/** Secciones del panel (/panel) y menú de cada rol */
class Panel
{
    /** clave => texto del menú. La clave es la de sus rutas: `panel.{clave}.index` */
    private const SECCIONES = [
        'columnas' => 'Columnas',
        'revistas' => 'Revistas',
        'temas' => 'Temas',
        'cable-a-tierra' => 'Cable a Tierra',
        'editoriales' => 'Editoriales',
        'entrevistas' => 'Entrevistas',
        'noticias' => 'Noticias',
        'columnistas' => 'Columnistas',
        'solicitudes' => 'Quieren escribir',
        'denuncias' => 'Denuncias',
        'suscriptores' => 'Suscriptores',
        'limpiador' => 'Limpiador',
    ];

    /** Dirección del listado de una sección, con sus filtros */
    public static function enlace(string $seccion, array $filtros = []): string
    {
        return route("panel.{$seccion}.index", $filtros);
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

        foreach (self::SECCIONES as $clave => $texto) {
            $menu[] = self::item($texto, self::enlace($clave), request()->routeIs("panel.{$clave}.*"));
        }

        return $menu;
    }

    private static function item(string $texto, string $enlace, bool $activo): array
    {
        return compact('texto', 'enlace', 'activo');
    }
}
