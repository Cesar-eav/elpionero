<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Versiones livianas de las fotos subidas (las originales llegan a 6000 px de ancho). Se generan la
 * primera vez que alguien las pide (ruta `imagen`) y quedan en storage/app/public/derivadas, desde
 * donde el servidor web las entrega directo.
 */
class Imagen
{
    public const ANCHOS = [160, 480, 960, 1600];

    /** Tarjeta para compartir: 1200×630 en JPG, que es lo que leen WhatsApp, Facebook y X */
    public const SOCIAL = 'social';

    private const CARPETA = 'derivadas';

    private const EXTENSIONES = ['jpg', 'jpeg', 'png', 'webp'];

    /** Dirección de la foto con ese ancho (o la tarjeta social) */
    public static function url(?string $ruta, int|string $tamano): ?string
    {
        if (! $ruta) {
            return null;
        }
        if (! self::admite($ruta, $tamano)) {
            return asset('storage/' . $ruta);
        }

        $derivada = self::rutaDerivada($ruta, $tamano);

        return Storage::disk('public')->exists($derivada)
            ? asset('storage/' . self::codificar($derivada))
            : route('imagen', ['tamano' => $tamano, 'ruta' => $ruta]);
    }

    /** Lista para el atributo srcset hasta el ancho indicado */
    public static function srcset(?string $ruta, int $hasta = 1600): string
    {
        return collect(self::ANCHOS)->filter(fn ($a) => $a <= $hasta)
            ->map(fn ($a) => self::url($ruta, $a) . " {$a}w")->implode(', ');
    }

    /**
     * Genera la versión pedida si falta y devuelve su ruta en el disco público. Si no se puede
     * (formato, memoria, GD), devuelve la original para que la página nunca quede sin foto.
     */
    public static function generar(string $ruta, int|string $tamano): string
    {
        $disco = Storage::disk('public');
        $derivada = self::rutaDerivada($ruta, $tamano);

        if ($disco->exists($derivada)) {
            return $derivada;
        }

        try {
            $binario = self::procesar($disco->path($ruta), $tamano);
        } catch (\Throwable $e) {
            Log::warning("Imagen: no se pudo reducir {$ruta}: {$e->getMessage()}");
            $binario = null;
        }

        if (! $binario) {
            return $ruta;
        }

        $disco->put($derivada, $binario);

        return $derivada;
    }

    /**
     * La foto recién subida pasada a WebP: derecha (según el EXIF), recortada al centro en 16:9 y con
     * a lo más ese ancho.
     * Null si no se puede leer o no alcanza la memoria.
     */
    public static function aWebp(string $archivo, int $ancho = 1920): ?string
    {
        try {
            return self::procesar($archivo, $ancho, apaisada: true);
        } catch (\Throwable $e) {
            Log::warning("Imagen: no se pudo convertir a WebP: {$e->getMessage()}");

            return null;
        }
    }

    /** Solo fotos del disco público, en los tamaños previstos */
    public static function admite(string $ruta, int|string $tamano): bool
    {
        return ($tamano === self::SOCIAL || in_array((int) $tamano, self::ANCHOS, true))
            && ! str_contains($ruta, '..')
            && ! str_starts_with($ruta, self::CARPETA . '/')
            && in_array(strtolower(pathinfo($ruta, PATHINFO_EXTENSION)), self::EXTENSIONES, true);
    }

    private static function rutaDerivada(string $ruta, int|string $tamano): string
    {
        return self::CARPETA . "/{$tamano}/{$ruta}." . ($tamano === self::SOCIAL ? 'jpg' : 'webp');
    }

    private static function codificar(string $ruta): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $ruta)));
    }

    private static function procesar(string $archivo, int|string $tamano, bool $apaisada = false): ?string
    {
        $info = function_exists('imagewebp') ? @getimagesize($archivo) : false;
        if (! $info || ! self::alcanzaMemoria($info[0], $info[1])) {
            return null;
        }

        $original = @imagecreatefromstring(file_get_contents($archivo));
        if (! $original) {
            return null;
        }

        [$ancho, $alto] = [imagesx($original), imagesy($original)];
        $giro = $info[2] === IMAGETYPE_JPEG ? self::giro($archivo) : 0;

        if ($tamano === self::SOCIAL) {
            $imagen = self::rotar(self::escalar($original, min(1600, $ancho)), $giro);
            $imagen = self::recortar($imagen, 1200, 630);
        } else {
            // Con la foto girada 90°, el ancho que se verá es el alto del archivo
            $visible = abs($giro) === 90 ? $alto : $ancho;
            $imagen = self::rotar(self::escalar($original, (int) round($ancho * min(1, $tamano / $visible))), $giro);
        }

        if ($apaisada) {
            $util = min(imagesx($imagen), intdiv(imagesy($imagen) * 16, 9));
            $imagen = self::recortar($imagen, $util, (int) round($util * 9 / 16));
        }

        ob_start();
        $tamano === self::SOCIAL ? imagejpeg($imagen, null, 82) : imagewebp($imagen, null, 80);

        return ob_get_clean() ?: null;
    }

    private static function escalar(\GdImage $imagen, int $ancho): \GdImage
    {
        $alto = max(1, (int) round(imagesy($imagen) * $ancho / imagesx($imagen)));

        return self::copiar($imagen, $ancho, $alto, 0, 0, imagesx($imagen), imagesy($imagen));
    }

    /** Recorte centrado, un poco hacia arriba para no cortar caras */
    private static function recortar(\GdImage $imagen, int $ancho, int $alto): \GdImage
    {
        [$w, $h] = [imagesx($imagen), imagesy($imagen)];
        $escala = min($w / $ancho, $h / $alto);
        [$rw, $rh] = [(int) ($ancho * $escala), (int) ($alto * $escala)];

        return self::copiar($imagen, $ancho, $alto, intdiv($w - $rw, 2), (int) (($h - $rh) * 0.3), $rw, $rh);
    }

    private static function copiar(\GdImage $origen, int $ancho, int $alto, int $x, int $y, int $rw, int $rh): \GdImage
    {
        $destino = imagecreatetruecolor($ancho, $alto);
        imagealphablending($destino, false);
        imagesavealpha($destino, true);
        imagefill($destino, 0, 0, imagecolorallocatealpha($destino, 255, 255, 255, 127));
        imagecopyresampled($destino, $origen, 0, 0, $x, $y, $ancho, $alto, $rw, $rh);

        return $destino;
    }

    private static function rotar(\GdImage $imagen, int $grados): \GdImage
    {
        return $grados ? imagerotate($imagen, $grados, 0) : $imagen;
    }

    /** Giro que anotó la cámara en el EXIF */
    private static function giro(string $archivo): int
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($archivo) : false;

        return match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
    }

    private static function alcanzaMemoria(int $ancho, int $alto): bool
    {
        $limite = ini_parse_quantity((string) ini_get('memory_limit'));
        $necesaria = memory_get_usage() + $ancho * $alto * 5 + 32 * 1024 * 1024;

        if ($limite > 0 && $necesaria > $limite) {
            @ini_set('memory_limit', '512M');
            $limite = ini_parse_quantity((string) ini_get('memory_limit'));
        }

        return $limite <= 0 || $necesaria <= $limite;
    }
}
