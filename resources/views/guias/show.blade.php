@extends('layouts.app')

@section('title', $guia['titulo'])
@section('description', $guia['resumen'])

@section('content')
    <div class="contenedor max-w-3xl">
        <nav class="flex flex-wrap items-center gap-2 text-cap text-ash" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <span class="text-lavender" aria-hidden="true">/</span>
            <a href="{{ route('guias') }}">Guides</a>
            <span class="text-lavender" aria-hidden="true">/</span>
            <span class="text-ink" aria-current="page">{{ $guia['nombre'] }}</span>
        </nav>

        <header class="mt-5">
            <h1 class="font-display text-[34px] leading-[1.08] sm:text-head">{{ $guia['titulo'] }}</h1>
            <p class="mt-3.5 text-sub">{{ $guia['resumen'] }}</p>
        </header>

        {{-- 1. Formato resumido, con un ejemplo completo --}}
        <section class="card mt-6">
            <h2 class="font-display text-head-sm">Format at a glance</h2>
            <pre class="mt-2.5 whitespace-pre-wrap text-body text-ink">{{ implode("\n", $guia['formato']) }}</pre>
            @if (! empty($guia['ejemplo']))
                <p class="mt-4 text-cap text-ash">Example</p>
                <pre class="mt-1 whitespace-pre-wrap text-body text-ink">{{ implode("\n", $guia['ejemplo']) }}</pre>
            @endif
        </section>

        {{-- 2. Elementos en orden --}}
        @if (! empty($guia['elementos']))
            <section class="card mt-6">
                <h2 class="font-display text-head-sm">The elements, in order</h2>
                <ol class="mt-2.5 list-decimal space-y-2 pl-5 text-body text-ash">
                    @foreach ($guia['elementos'] as [$nombre, $detalle, $obligatorio])
                        <li>
                            <strong class="text-ink">{{ $nombre }}</strong>
                            ({{ $obligatorio ? 'required' : 'optional' }}) — {{ $detalle }}
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        {{-- 3. Código postal --}}
        @if (! empty($guia['codigo_postal']))
            @php($cp = $guia['codigo_postal'])
            <section class="card mt-6">
                <h2 class="font-display text-head-sm">Postal code</h2>
                <p class="mt-2.5 text-body text-ash">
                    Structure: <strong class="text-ink">{{ $cp['estructura'] }}</strong>.
                    Example: <strong class="text-ink">{{ $cp['ejemplo'] }}</strong>.
                </p>
                @if (! empty($cp['partes']))
                    <ul class="mt-2.5 list-disc space-y-2 pl-5 text-body text-ash">
                        @foreach ($cp['partes'] as [$parte, $significado])
                            <li><strong class="text-ink">{{ $parte }}</strong> — {{ $significado }}</li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        {{-- 4. Abreviaturas --}}
        @if (! empty($guia['abreviaturas']))
            <section class="card mt-6">
                <h2 class="font-display text-head-sm">Common abbreviations</h2>
                <ul class="mt-2.5 list-disc space-y-1 pl-5 text-body text-ash">
                    @foreach ($guia['abreviaturas'] as [$abreviatura, $significado])
                        <li><strong class="text-ink">{{ $abreviatura }}</strong> — {{ $significado }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- 5. Casos especiales --}}
        @if (! empty($guia['casos']))
            <section class="card mt-6">
                <h2 class="font-display text-head-sm">Special cases</h2>
                <dl class="mt-2.5 space-y-3 text-body text-ash">
                    @foreach ($guia['casos'] as [$titulo, $texto])
                        <div>
                            <dt class="font-semibold text-ink">{{ $titulo }}</dt>
                            <dd>{{ $texto }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        {{-- 6. Envíos internacionales --}}
        @if (! empty($guia['internacional']))
            <section class="card mt-6">
                <h2 class="font-display text-head-sm">Writing it for international mail</h2>
                <ul class="mt-2.5 list-disc space-y-2 pl-5 text-body text-ash">
                    @foreach ($guia['internacional'] as $linea)
                        <li>{{ $linea }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- 7. Errores frecuentes --}}
        @if (! empty($guia['errores']))
            <section class="card mt-6">
                <h2 class="font-display text-head-sm">Common mistakes</h2>
                <ul class="mt-2.5 list-disc space-y-2 pl-5 text-body text-ash">
                    @foreach ($guia['errores'] as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- 8. El buscador del sitio, en ese país --}}
        @if ($pais)
            <section class="card mt-6">
                <h2 class="font-display text-head-sm">Find an address in {{ $guia['nombre'] }}</h2>
                <p class="mt-2.5 text-body text-ash">
                    Pick a city and type a street on the map:
                    <a href="{{ route('pais', $pais->url) }}">{{ $pais->nombre }} — cities and streets</a>.
                </p>
            </section>
        @endif

        {{-- Fuentes y revisión: lo que hace creíble a la página --}}
        <section class="card mt-6">
            <h2 class="font-display text-head-sm">Sources</h2>
            <ul class="mt-2.5 list-disc space-y-1 pl-5 text-body text-ash">
                @foreach ($guia['fuentes'] as [$nombre, $url])
                    <li><a href="{{ $url }}" rel="noopener">{{ $nombre }}</a></li>
                @endforeach
            </ul>
            <p class="mt-3 text-cap text-ash">
                Reviewed against these sources by {{ $guia['revisada_por'] }} on
                {{ \Illuminate\Support\Carbon::parse($guia['revisada_el'])->format('j F Y') }}.
            </p>
        </section>
    </div>
@endsection
