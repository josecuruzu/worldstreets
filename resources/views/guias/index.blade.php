@extends('layouts.app')

@section('title', 'Address format guides by country')
@section('description', 'How an address is written in each country: order of the elements, postal code, abbreviations and international mail.')

@section('content')
    <div class="contenedor max-w-3xl">
        <nav class="flex flex-wrap items-center gap-2 text-cap text-ash" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <span class="text-lavender" aria-hidden="true">/</span>
            <span class="text-ink" aria-current="page">Guides</span>
        </nav>

        <header class="mt-5">
            <h1 class="font-display text-[34px] leading-[1.08] sm:text-head">Address format guides</h1>
            <p class="mt-3.5 text-sub">How an address is written in each country.</p>
        </header>

        <ul class="mt-6 space-y-3">
            @foreach ($guias as $slug => $guia)
                <li class="card">
                    <a class="font-display text-head-sm" href="{{ route('guia', $slug) }}">{{ $guia['titulo'] }}</a>
                    <p class="mt-2 text-body text-ash">{{ $guia['resumen'] }}</p>
                </li>
            @endforeach
        </ul>
    </div>
@endsection
