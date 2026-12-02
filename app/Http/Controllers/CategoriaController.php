<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\LotePeces;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoriaController extends Controller
{
    public function index(Request $request)
    {
        $query = Categoria::withCount('productos');

        if ($buscar = $request->input('buscar')) {
            $query->where('nombre', 'like', "%{$buscar}%");
        }

        return view('categorias.index', [
            'categorias' => $query->orderBy('nombre')->paginate(10)->withQueryString(),
        ]);
    }

    public function store(Request $request)
    {
        Categoria::create($this->validar($request));

        return back()->with('exito', 'Categoría registrada.');
    }

    public function edit(Categoria $categoria)
    {
        return view('categorias.edit', compact('categoria'));
    }

    public function update(Request $request, Categoria $categoria)
    {
        $datos = $this->validar($request, $categoria);

        // No se puede quitar el manejo por lotes si ya hay lotes de productos de esta categoría
        if ($categoria->maneja_lotes && ! $datos['maneja_lotes']
            && LotePeces::whereHas('producto', fn ($q) => $q->where('categoria_id', $categoria->id))->exists()) {
            return back()->withInput()->with('error', 'Esta categoría tiene lotes registrados; no se puede quitar el manejo por lotes.');
        }

        $categoria->update($datos);

        return redirect()->route('categorias.index')->with('exito', 'Categoría actualizada.');
    }

    public function destroy(Categoria $categoria)
    {
        if ($categoria->productos()->exists()) {
            return back()->with('error', "No se puede eliminar la categoría {$categoria->nombre} porque tiene productos asociados.");
        }

        $categoria->delete();

        return back()->with('exito', 'Categoría eliminada.');
    }

    private function validar(Request $request, ?Categoria $categoria = null): array
    {
        $this->normalizar($request, textos: ['nombre']);
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'min:3', 'max:100', Rule::unique('categorias', 'nombre')->ignore($categoria)],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ], [
            'nombre.required' => 'El nombre de la categoría es obligatorio.',
            'nombre.unique' => 'Ya existe una categoría con ese nombre.',
        ]);
        $datos['maneja_lotes'] = $request->boolean('maneja_lotes');

        return $datos;
    }
}
