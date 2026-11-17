<?php

namespace App\Http\Controllers;

use App\Models\Ciudad;
use App\Models\Pais;
use App\Models\Provincia;
use App\Support\Guias;
use App\Support\Idioma;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/*
 * Los sitemaps.
 *
 * El sitio viejo publica 21.140 URLs —5 de portada, 30 continentes, 1.255
 * países y 19.850 provincias— y **ninguna ciudad**, que es justo donde está el
 * contenido: 704 fichas de ciudad se llevaron 3.684 de los 6.930 clics de los
 * últimos 16 meses sin estar declaradas en ningún lado.
 *
 * Acá se declara exactamente el espacio de URLs que la regla de
 * ciudad-con-contenido dejó en pie, ni una más:
 *
 *     ciudades con calles   18.359
 *     provincias             1.956
 *     países                   207
 *
 * Solo van las provincias y los países que tienen al menos una ciudad con
 * página. Los demás siguen respondiendo 200 —son navegables— pero declarar en
 * un sitemap una lista vacía es pedirle a un rastreador con 240 peticiones
 * diarias que gaste una en nada.
 *
 * ── Por qué está partido por país y no por provincia ──────────────────────
 *
 * El plan decía por provincia. Medido: 1.956 provincias tienen ciudades con
 * página, así que serían 1.956 archivos, y el mayor tendría 1.839 URLs. Por
 * país son 207 archivos y el mayor —Canadá, 4.045— sigue estando dos órdenes
 * de magnitud por debajo del límite de 50.000 por sitemap. Menos archivos que
 * descubrir, y ninguno cerca del techo.
 */
class SitemapController extends Controller
{
    /** Doce horas: la lista se mueve cuando alguien busca una calle nueva. */
    private const HORAS_DE_CACHE = 12;

    /** @var list<string>|null */
    private ?array $slugsEnEspanol = null;

    /**
     * El índice: un archivo de lugares y uno de ciudades por país.
     */
    public function index(): Response
    {
        $paises = Cache::remember('sitemap.paises.v3', now()->addHours(self::HORAS_DE_CACHE), fn () => $this->paisesConCiudades());

        $mapas = $paises
            ->map(fn (string $url) => route('sitemap.pais', $url))
            ->prepend(route('sitemap.lugares'));

        // Solo si hay guías publicadas: un sitemap vacío es una petición perdida.
        if (Guias::publicadas() !== []) {
            $mapas->push(route('sitemap.guias'));
        }

        return $this->xml(view('sitemaps.indice', ['mapas' => $mapas]));
    }

    /**
     * Países y provincias. Van juntos porque son 2.163 URLs en total: partirlos
     * sería un archivo más que descubrir para nada.
     */
    public function lugares(): Response
    {
        $urls = Cache::remember('sitemap.lugares.v3', now()->addHours(self::HORAS_DE_CACHE), function () {
            $paises = $this->paisesConCiudades();

            $provincias = Provincia::query()
                ->whereIn('id', $this->provinciasConCiudades())
                ->with('pais:id,url')
                ->get(['id', 'nombre', 'pais_id'])
                ->filter(fn (Provincia $provincia) => $provincia->pais?->url !== null)
                ->flatMap(fn (Provincia $provincia) => $this->enLosDosIdiomas(
                    'provincia',
                    [$provincia->pais->url, $provincia->slug],
                    $provincia->pais->url
                ));

            /*
             * `unknown-region` no es una fila de `provincias`: es el cajón de
             * las 56.761 ciudades cuyo admin1 es el centinela `XX.00` de
             * GeoNames. Tiene página propia y ciudades adentro, así que si
             * quedara fuera sus ciudades no tendrían quién las enlace desde acá.
             */
            return $paises
                ->flatMap(fn (string $url) => $this->enLosDosIdiomas('pais', [$url], $url))
                ->merge($provincias)
                ->merge($this->regionesDesconocidas())
                ->values();
        });

        return $this->xml(view('sitemaps.urls', ['urls' => $urls]));
    }

    /**
     * Las guías de direcciones publicadas, más su índice.
     */
    public function guias(): Response
    {
        $slugs = array_keys(Guias::publicadas());

        abort_if($slugs === [], 404);

        $urls = collect($slugs)
            ->map(fn (string $slug) => route('guia', $slug))
            ->prepend(route('guias'));

        return $this->xml(view('sitemaps.urls', ['urls' => $urls]));
    }

    /**
     * Las ciudades con página de un país.
     */
    public function pais(string $pais): Response
    {
        $modelo = Pais::byUrl($pais)->firstOrFail(['id', 'url']);

        $urls = Cache::remember(
            "sitemap.ciudades.{$modelo->id}.v3",
            now()->addHours(self::HORAS_DE_CACHE),
            fn () => Ciudad::query()
                ->where('pais_id', $modelo->id)
                ->paraSitemap()
                ->with('provincia:id,nombre')
                ->orderByDesc('population')
                ->get(['id', 'nombre', 'alias', 'pais_id', 'provincia_id'])
                ->flatMap(fn (Ciudad $ciudad) => $this->enLosDosIdiomas(
                    'ciudad',
                    [$modelo->url, $ciudad->provincia_slug, $ciudad->segmento],
                    $modelo->url
                ))
                ->values()
        );

        abort_if($urls->isEmpty(), 404);

        return $this->xml(view('sitemaps.urls', ['urls' => $urls]));
    }

    /**
     * Los países que tienen al menos una ciudad con página, por su slug.
     *
     * @return Collection<int, string>
     */
    private function paisesConCiudades(): Collection
    {
        $ids = Ciudad::query()->paraSitemap(general: true)->distinct()->pluck('pais_id');

        return Pais::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->pluck('url')
            ->filter()
            ->values();
    }

    /**
     * Los ids de provincia que tienen al menos una ciudad con página.
     *
     * @return Collection<int, string>
     */
    private function provinciasConCiudades(): Collection
    {
        return Ciudad::query()->paraSitemap(general: true)->distinct()->pluck('provincia_id');
    }

    /**
     * Las URLs de `unknown-region` que tienen ciudades con página.
     *
     * @return Collection<int, string>
     */
    private function regionesDesconocidas(): Collection
    {
        $paises = Ciudad::query()
            ->paraSitemap(general: true)
            ->whereRaw("provincia_id LIKE '%.00'")
            ->distinct()
            ->pluck('pais_id');

        return Pais::query()
            ->whereIn('id', $paises)
            ->pluck('url')
            ->filter()
            ->flatMap(fn (string $url) => $this->enLosDosIdiomas(
                'provincia',
                [$url, Ciudad::PROVINCIA_DESCONOCIDA],
                $url
            ))
            ->values();
    }

    /**
     * Una URL, o las dos cuando el país también se publica en español.
     *
     * Las dos versiones van en el mismo sitemap y no en uno aparte. Un
     * `sitemap-es.xml` sería un archivo más que descubrir para un rastreador
     * que hace 240 peticiones diarias, y no aporta nada: lo que empareja las
     * dos versiones es el `hreflang` de cada página, no el archivo donde se
     * declaran.
     *
     * Son ~2.381 URLs más sobre las 20.495 que ya había.
     *
     * @param  array<int, string>  $parametros
     * @return list<string>
     */
    private function enLosDosIdiomas(string $ruta, array $parametros, string $slugDelPais): array
    {
        $urls = [route($ruta, $parametros)];

        if (in_array($slugDelPais, $this->slugsEnEspanol(), true)) {
            $urls[] = route(Idioma::PREFIJO.'.'.$ruta, $parametros);
        }

        return $urls;
    }

    /**
     * Los slugs de los países que se publican en español.
     *
     * Se resuelven una vez por petición: la lista es de 21 ids y el sitemap
     * de Canadá la consultaría 4.045 veces.
     *
     * @return list<string>
     */
    private function slugsEnEspanol(): array
    {
        return $this->slugsEnEspanol ??= Pais::query()
            ->whereIn('id', Idioma::PAISES)
            ->pluck('url')
            ->filter()
            ->values()
            ->all();
    }

    private function xml(mixed $vista): Response
    {
        return response($vista->render(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
