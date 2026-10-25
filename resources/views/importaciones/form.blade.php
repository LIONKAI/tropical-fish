@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head">
        <h2>Importar productos desde CSV</h2>
        <div>
            <a class="btn btn-sm" href="{{ url('productos/importaciones') }}">Historial</a>
            <a class="btn btn-sm" href="{{ url('productos/plantilla') }}">Descargar plantilla</a>
        </div>
    </div>
    <p class="texto-gris">
        El archivo debe ser CSV (exportado desde Excel) con las columnas de la plantilla.
        Los productos nuevos se insertan y los existentes se actualizan por su <strong>código</strong>.
        Las categorías válidas son: <em>Peces, Accesorios, Alimentos, Medicamentos, Reactivos</em>.
    </p>
    <form method="post" action="{{ url('productos/importar') }}" enctype="multipart/form-data" class="mt">
        @csrf
        <div class="fila">
            <div>
                <label for="archivo">Archivo CSV *</label>
                <input type="file" id="archivo" name="archivo" accept=".csv,text/csv" required>
            </div>
        </div>
        <div class="form-acciones">
            <button class="btn btn-primary" type="submit">Importar</button>
            <a class="btn" href="{{ url('productos') }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
