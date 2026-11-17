<?php

namespace App\Support;

/*
 * Las guías de direcciones por país (config/guias.php).
 *
 * Una guía solo existe de cara al público si pasa `publicada()`: no basta con
 * marcarla, tiene que traer fuente y la firma de quien la revisó. Así un
 * borrador no sale a producción por un descuido, que es el error que costó el
 * posicionamiento del sitio.
 */
class Guias
{
    /**
     * Todas las guías publicadas, por slug.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function publicadas(): array
    {
        return array_filter(
            (array) config('guias', []),
            fn (array $guia) => self::publicada($guia)
        );
    }

    /**
     * Una guía publicada, o null si no existe o sigue en borrador.
     *
     * @return array<string, mixed>|null
     */
    public static function buscar(string $slug): ?array
    {
        return self::publicadas()[$slug] ?? null;
    }

    /**
     * @param  array<string, mixed>  $guia
     */
    public static function publicada(array $guia): bool
    {
        $fuentesConUrl = array_filter(
            (array) ($guia['fuentes'] ?? []),
            fn ($fuente) => is_array($fuente) && ! empty($fuente[0]) && ! empty($fuente[1])
        );

        return ($guia['publicada'] ?? false) === true
            && $fuentesConUrl !== []
            && filled($guia['revisada_por'] ?? null)
            && filled($guia['revisada_el'] ?? null)
            && filled($guia['titulo'] ?? null)
            && filled($guia['resumen'] ?? null)
            && ! empty($guia['formato']);
    }
}
