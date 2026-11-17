<?php

namespace App\Http\Controllers;

use App\Models\Pais;
use App\Support\Guias;
use Illuminate\Contracts\View\View;

class GuiasController extends Controller
{
    /** El índice. Sin guías publicadas no hay índice: 404, no una página vacía. */
    public function index(): View
    {
        $guias = Guias::publicadas();

        abort_if($guias === [], 404);

        return view('guias.index', ['guias' => $guias]);
    }

    public function show(string $slug): View
    {
        $guia = Guias::buscar($slug);

        abort_if($guia === null, 404);

        // La ficha del país solo se enlaza si existe en la base.
        $pais = isset($guia['pais'])
            ? Pais::byUrl($guia['pais'])->first(['id', 'url', 'nombre'])
            : null;

        return view('guias.show', ['guia' => $guia, 'slug' => $slug, 'pais' => $pais]);
    }
}
