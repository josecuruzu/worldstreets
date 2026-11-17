<?php

/*
|--------------------------------------------------------------------------
| GUÍAS DE DIRECCIONES POR PAÍS
|--------------------------------------------------------------------------
|
| Una entrada por país: cómo se escribe y se lee una dirección allí. Ver
| `consejos-contenido.md` §1. La clave es el slug de la URL
| (`/guias/{clave}`).
|
| UNA GUÍA NO SE PUBLICA SOLA. `App\Support\Guias::publicada()` exige las
| cuatro cosas a la vez:
|
|     'publicada'    => true
|     'fuentes'      => al menos una (UPU u operador postal nacional), con URL
|     'revisada_por' => quién comprobó ejemplos y formatos contra la fuente
|     'revisada_el'  => fecha de esa revisión (Y-m-d)
|
| Mientras falte alguna, la ruta responde 404 y la guía no entra al sitemap.
| La regla existe porque el sitio ya fue castigado por publicar contenido en
| masa sin que nadie lo mirara: un borrador de IA no pasa por acá sin una
| persona que lo firme.
|
| Todas las secciones son opcionales salvo `titulo`, `resumen` y `formato`;
| la vista omite las que no están. Si un país no tiene una norma clara, no se
| escribe la sección: es mejor una guía corta y cierta que una larga y dudosa.
|
| Campos:
|
|   pais            slug del país en `paises.url`, para enlazar su ficha
|   nombre          nombre del país
|   titulo          <title> y h1
|   resumen         descripción meta y entradilla (una o dos frases)
|   formato         líneas del formato resumido, en orden
|   ejemplo         líneas de un ejemplo completo
|   elementos       [[nombre, detalle, obligatorio(bool)], ...]
|   codigo_postal   ['estructura' => '', 'ejemplo' => '', 'partes' => [[parte, significado], ...]]
|   abreviaturas    [[abreviatura, significado], ...]
|   casos           [[titulo, texto], ...]   apartados, zonas rurales, bilingüe...
|   internacional   líneas: cómo escribirla en un sobre que sale del país
|   errores         [texto, ...]
|   fuentes         [[nombre, url], ...]
|
*/

return [

    'canada-formato-direccion' => [
        // BORRADOR COMPLETO, PENDIENTE DE FIRMA. Redactado el 2026-11-13 a partir
        // de las páginas de Canada Post citadas en `fuentes`. Los ejemplos de
        // Canada Post son imágenes y no se pudieron copiar: los de abajo son
        // propios, con un código postal de forma válida. Falta que una persona
        // los compare con la fuente, rellene `revisada_por` / `revisada_el` y
        // ponga `publicada => true`.
        'publicada' => false,
        'revisada_por' => null,
        'revisada_el' => null,

        'pais' => 'canada',
        'nombre' => 'Canada',
        'titulo' => 'How to write an address in Canada: format, postal code and examples',
        'resumen' => 'The order of the elements of a Canadian address, how the postal code is built, where the unit number goes, common abbreviations and how to write it on international mail.',

        'formato' => [
            'Recipient',
            'Unit-Civic number STREET NAME STREET TYPE DIRECTION',
            'MUNICIPALITY PROVINCE  A1A 1A1',
        ],
        'ejemplo' => [
            'JANE SMITH',
            '4-123 MAIN ST NW',
            'CALGARY AB  T2P 1J9',
        ],

        'elementos' => [
            ['Unit number', 'If a unit has been assigned, it must be included. It goes before the civic number with a hyphen (4-123), after the street type with an identifier (123 MAIN ST UNIT 4), or on the line above the street.', false],
            ['Civic number', 'A letter suffix follows the number with no space (123A); a fraction suffix takes one space.', true],
            ['Street name', 'The official municipal name, not translated: Main cannot become Principale.', true],
            ['Street type', 'Abbreviated and placed after the street name (ST, AVE, RD, BLVD).', true],
            ['Street direction', 'Abbreviated and always the last element of the street line (E, N, NE, NW, S, SE, SW, W).', false],
            ['Municipality', 'On the last line, with the province and the postal code. Official abbreviations are allowed; translating the name is not.', true],
            ['Province or territory', 'Its two-letter abbreviation, one space after the municipality.', true],
            ['Postal code', 'Two spaces after the province, in capitals.', true],
        ],

        'codigo_postal' => [
            'estructura' => 'A1A 1A1 — letter, digit, letter, one space, digit, letter, digit',
            'ejemplo' => 'T2P 1J9',
            'partes' => [
                ['First three characters (FSA)', 'The first character identifies one of 18 major geographic areas, provinces or districts: V is British Columbia and Y is Yukon, for example.'],
                ['Second character', 'A numeral from 1 to 9 for urban areas; 0 (zero) marks a rural postal code, as in A0A.'],
                ['Last three characters (LDU)', 'A final sort within the FSA: in a city it can point to a block, a single building or a large-volume mail receiver; in rural areas, with the FSA, a specific community.'],
                ['Spacing', 'One space between the two halves. A hyphen is not accepted (T0L-1K0 is wrong).'],
            ],
        ],

        'abreviaturas' => [
            ['AB', 'Alberta'],
            ['BC', 'British Columbia'],
            ['MB', 'Manitoba'],
            ['NB', 'New Brunswick'],
            ['NL', 'Newfoundland and Labrador'],
            ['NS', 'Nova Scotia'],
            ['NT', 'Northwest Territories'],
            ['NU', 'Nunavut'],
            ['ON', 'Ontario'],
            ['PE', 'Prince Edward Island'],
            ['QC', 'Quebec'],
            ['SK', 'Saskatchewan'],
            ['YT', 'Yukon'],
            ['ST / AVE / BLVD', 'Street / Avenue / Boulevard'],
            ['RD / DR / CRES', 'Road / Drive / Crescent'],
            ['APT / SUITE / UNIT', 'The unit identifiers Canada Post accepts after the street type'],
        ],

        'casos' => [
            ['Post office boxes', 'The box goes on its own line above the municipality line, with no # and no punctuation.'],
            ['Rural routes', 'RR, one space and the route number, on the line above the municipality line.'],
            ['General delivery', 'Written GD, with no punctuation.'],
            ['Stations and retail outlets', 'STN (station) or RPO (retail postal outlet), placed after the box number, rural route or general delivery indicator.'],
            ['Numeric street names', 'Use one space and no hyphen between the civic number and the street name.'],
            ['French addresses', 'Street names are never translated, but the street type may be: ST becomes RUE, AVE becomes AV and BLVD becomes BOUL. A French street type goes before a non-ordinal name and after an ordinal one.'],
            ['Little room on the line', 'The postal code may go alone on the last line, but the province must stay on the municipality line.'],
        ],

        'internacional' => [
            'Use up to six lines: recipient, street address, municipality with province or state and postal code, and the country.',
            'Write the country name in full and spelled correctly, not abbreviated.',
            'The country is always the last line, below the municipality and the postal code.',
            "For the format of the sender's own country, check the Universal Postal Union's addressing tool.",
        ],

        'errores' => [
            'Writing the postal code with a hyphen (T0L-1K0) instead of a space.',
            'Using the # symbol for a unit, a post office box or a rural route.',
            'Translating a street name; only ST, AVE and BLVD may be translated.',
            'Leaving out the unit number when one has been assigned.',
            'Abbreviating the country name on international mail.',
            'Putting the province on a different line from the municipality.',
        ],

        'fuentes' => [
            ['Canada Post — civic address', 'https://www.canadapost-postescanada.ca/cpc/en/support/articles/addressing-guidelines/civic-address.page'],
            ['Canada Post — postal codes', 'https://www.canadapost-postescanada.ca/cpc/en/support/articles/addressing-guidelines/postal-codes.page'],
            ['Canada Post — symbols and abbreviations', 'https://www.canadapost-postescanada.ca/cpc/en/support/articles/addressing-guidelines/symbols-and-abbreviations.page'],
            ['Canada Post — international addresses', 'https://www.canadapost-postescanada.ca/cpc/en/support/articles/addressing-guidelines/international-addresses.page'],
            ['Canada Post — how to address mail and parcels', 'https://www.canadapost-postescanada.ca/cpc/en/support/kb/sending/sending-faq/how-to-address-mail-and-parcels.page'],
            ['Universal Postal Union — addressing solutions', 'https://www.upu.int/en/postal-solutions/programmes-services/addressing-solutions'],
        ],
    ],

];
