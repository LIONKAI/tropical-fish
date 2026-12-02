<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $query = Cliente::withCount('ventas');

        if ($buscar = $request->input('buscar')) {
            $query->where(fn ($q) => $q->where('nombre', 'like', "%{$buscar}%")->orWhere('ci', 'like', "%{$buscar}%")->orWhere('codigo', 'like', "%{$buscar}%"));
        }

        return view('clientes.index', [
            'clientes' => $query->orderBy('nombre')->paginate(10)->withQueryString(),
            'proximoCodigo' => Cliente::proximoCodigo(),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);
        $datos['codigo'] = Cliente::proximoCodigo();
        $datos['estado'] = 'activo';

        Cliente::create($datos);

        return back()->with('exito', 'Cliente registrado.');
    }

    public function edit(Cliente $cliente)
    {
        return view('clientes.edit', compact('cliente'));
    }

    public function update(Request $request, Cliente $cliente)
    {
        $cliente->update($this->validar($request, $cliente));

        return redirect()->route('clientes.index')->with('exito', 'Cliente actualizado.');
    }

    public function cambiarEstado(Cliente $cliente)
    {
        $cliente->update(['estado' => $cliente->estado === 'activo' ? 'inactivo' : 'activo']);

        return back()->with('exito', 'Estado del cliente actualizado.');
    }

    public function destroy(Cliente $cliente)
    {
        if ($cliente->ventas()->exists()) {
            return back()->with('error', "No se puede eliminar al cliente {$cliente->codigo} porque tiene ventas registradas. Puedes desactivarlo.");
        }

        $cliente->delete();

        return back()->with('exito', 'Cliente eliminado.');
    }

    private function validar(Request $request, ?Cliente $cliente = null): array
    {
        $this->normalizar($request, textos: ['nombre'], telefonos: ['telefono'], documentos: ['ci']);

        return $request->validate([
            'ci' => ['nullable', 'string', 'max:20', 'regex:'.self::PATRON_CI, Rule::unique('clientes', 'ci')->ignore($cliente)],
            'nombre' => ['required', 'string', 'min:2', 'max:150', 'regex:'.self::PATRON_TEXTO_NOMBRE],
            'telefono' => ['nullable', 'string', 'regex:'.self::PATRON_TELEFONO],
        ], [
            'ci.regex' => 'El CI/NIT debe tener solo dígitos (5 a 15), con complemento opcional.',
            'ci.unique' => 'Ya existe un cliente con ese CI.',
            'nombre.required' => 'El nombre del cliente es obligatorio.',
            'nombre.regex' => 'El nombre contiene caracteres no permitidos.',
            'telefono.regex' => 'Teléfono no válido: 7 u 8 dígitos (ej. 71234567 o 4251234).',
        ]);
    }
}
