@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head">
        <h2>Importar productos desde CSV</h2>
        <a class="btn btn-sm" href="{{ url('importar/plantilla') }}">Descargar plantilla</a>
    </div>
    <p class="texto-gris">
        Carga masiva del inventario. Las categorías y proveedores que no existan se crean automáticamente.
        La categoría llamada <strong>Peces</strong> se marca sola como "maneja lotes".
    </p>

    <form method="post" action="{{ url('importar') }}" enctype="multipart/form-data" class="zona-subida">
        @csrf
        <label for="archivo" class="drop-area">
            <strong>Seleccione o arrastre su archivo .csv aquí</strong>
            <span class="texto-gris">Columnas: codigo; nombre; categoria; proveedor; unidad; precio_compra; precio_venta; stock_minimo; descripcion</span>
        </label>
        <input type="file" id="archivo" name="archivo" accept=".csv" required>
        <div class="check-linea mt">
            <input type="checkbox" id="actualizar" name="actualizar" value="1" checked>
            <label for="actualizar">Actualizar los productos que ya existen (mismo código o nombre)</label>
        </div>
        <div class="form-acciones">
            <button class="btn btn-primary" type="submit">Procesar archivo</button>
            <a class="btn" href="{{ url('productos') }}">Volver al inventario</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-head"><h2>Historial de importaciones</h2></div>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Código</th><th>Fecha</th><th>Archivo</th><th>Usuario</th><th class="num">Filas</th><th class="num">Insertadas</th><th class="num">Actualizadas</th><th class="num">Errores</th></tr></thead>
        <tbody>
        @forelse ($historial as $h)
            <tr>
                <td>{{ $h->codigo }}</td>
                <td>{{ date('d/m/Y H:i', strtotime($h->fecha)) }}</td>
                <td>{{ $h->nombre_archivo }}</td>
                <td>{{ $h->usuario ?? '—' }}</td>
                <td class="num">{{ $h->filas_procesadas }}</td>
                <td class="num">{{ $h->filas_insertadas }}</td>
                <td class="num">{{ $h->filas_actualizadas }}</td>
                <td class="num">
                    @if ($h->filas_con_error > 0)
                        <span class="badge badge-error" title="{{ $h->detalle_errores }}">{{ $h->filas_con_error }}</span>
                    @else
                        <span class="badge badge-ok">0</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="vacio">Aún no se hicieron importaciones.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
