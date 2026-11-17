<?php

namespace Tests\Feature;

use App\Support\Guias;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Las guías de direcciones por país.
 *
 * Lo que importa acá no es el diseño sino la compuerta: un borrador, o una
 * guía sin fuente ni revisor, no puede llegar a la web ni al sitemap.
 */
class GuiasTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function guiaCompleta(array $cambios = []): array
    {
        return array_merge([
            'publicada' => true,
            'revisada_por' => 'Revisor de prueba',
            'revisada_el' => '2026-11-20',
            'pais' => 'atlantis',
            'nombre' => 'Atlantis',
            'titulo' => 'How to write an address in Atlantis',
            'resumen' => 'Order of the elements of an Atlantis address.',
            'formato' => ['Name', 'Street number Street', 'CITY  Postal code'],
            'ejemplo' => ['Jane Roe', '1 Coral Rd', 'POSEIDONIS  A1B 2C3'],
            'elementos' => [['Street number', 'Before the street.', true]],
            'codigo_postal' => ['estructura' => 'A1B 2C3', 'ejemplo' => 'A1B 2C3', 'partes' => [['A1B', 'District']]],
            'abreviaturas' => [['Rd', 'Road']],
            'internacional' => ['Add ATLANTIS in capitals.'],
            'fuentes' => [['Atlantis Post', 'https://post.example.test/']],
        ], $cambios);
    }

    public function test_un_borrador_responde_404_y_no_entra_al_sitemap(): void
    {
        config(['guias' => ['atlantis-formato-direccion' => $this->guiaCompleta(['publicada' => false])]]);

        $this->get('/guias/atlantis-formato-direccion')->assertNotFound();
        $this->get('/guias')->assertNotFound();
        $this->get('/sitemaps/guias.xml')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('/sitemaps/guias.xml', false);
    }

    public function test_la_guia_del_repositorio_sigue_en_borrador(): void
    {
        // Si alguien la publica, que sea a propósito y con revisión.
        $this->assertSame([], Guias::publicadas());
    }

    /**
     * @dataProvider faltantes
     */
    public function test_sin_fuente_revisor_o_fecha_no_se_publica(string $campo, mixed $valor): void
    {
        config(['guias' => ['atlantis-formato-direccion' => $this->guiaCompleta([$campo => $valor])]]);

        $this->get('/guias/atlantis-formato-direccion')->assertNotFound();
    }

    /** @return array<string, array{string, mixed}> */
    public static function faltantes(): array
    {
        return [
            'sin fuentes' => ['fuentes', []],
            'fuente sin url' => ['fuentes', [['Atlantis Post', '']]],
            'sin revisor' => ['revisada_por', null],
            'sin fecha de revision' => ['revisada_el', null],
            'sin formato' => ['formato', []],
        ];
    }

    public function test_una_guia_publicada_se_muestra_completa(): void
    {
        config(['guias' => ['atlantis-formato-direccion' => $this->guiaCompleta()]]);

        $this->get('/guias/atlantis-formato-direccion')
            ->assertOk()
            ->assertSee('How to write an address in Atlantis')
            ->assertSee('POSEIDONIS  A1B 2C3')
            ->assertSee('Postal code')
            ->assertSee('Atlantis Post')
            ->assertSee('Revisor de prueba')
            ->assertSee('20 November 2026')
            ->assertSee('/guias/atlantis-formato-direccion', false);
    }

    public function test_las_secciones_vacias_se_omiten(): void
    {
        config(['guias' => ['atlantis-formato-direccion' => $this->guiaCompleta([
            'casos' => [], 'errores' => [], 'abreviaturas' => [],
        ])]]);

        $this->get('/guias/atlantis-formato-direccion')
            ->assertOk()
            ->assertDontSee('Special cases')
            ->assertDontSee('Common mistakes')
            ->assertDontSee('Common abbreviations');
    }

    public function test_el_indice_y_el_sitemap_listan_las_publicadas(): void
    {
        config(['guias' => [
            'atlantis-formato-direccion' => $this->guiaCompleta(),
            'borrador-formato-direccion' => $this->guiaCompleta(['publicada' => false]),
        ]]);

        $this->get('/guias')->assertOk()->assertSee('/guias/atlantis-formato-direccion', false);

        $mapa = $this->get('/sitemaps/guias.xml')->assertOk();
        $mapa->assertSee('/guias/atlantis-formato-direccion', false);
        $mapa->assertDontSee('borrador-formato-direccion', false);

        $this->get('/sitemap.xml')->assertSee('/sitemaps/guias.xml', false);
    }

    public function test_un_slug_que_no_existe_da_404(): void
    {
        config(['guias' => ['atlantis-formato-direccion' => $this->guiaCompleta()]]);

        $this->get('/guias/no-existe')->assertNotFound();
    }

    public function test_la_ruta_no_es_capturada_por_las_fichas_de_lugar(): void
    {
        config(['guias' => ['atlantis-formato-direccion' => $this->guiaCompleta()]]);

        // Si /{pais}/{provincia} la tomara, el título sería el de una provincia.
        $this->get('/guias/atlantis-formato-direccion')->assertSee('<h1', false)->assertSee('How to write');
    }
}
