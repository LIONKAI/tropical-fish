{{--
    Mensajes generales. Si en la página está el formulario que se envió,
    app.js los mueve justo encima de ese formulario; los errores de cada
    dato se muestran debajo de su propio campo.
--}}
@if(session('exito'))
    <div class="alerta alerta-exito" role="status">{{ session('exito') }}</div>
@endif
@if(session('error'))
    <div class="alerta alerta-error" role="alert" data-alerta-form>{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alerta alerta-error" role="alert" data-alerta-form data-resumen-errores>
        {{ $errors->count() === 1 ? 'Hay 1 dato por corregir.' : 'Hay '.$errors->count().' datos por corregir.' }}
        Revisa los mensajes en rojo debajo de cada campo.
        <noscript>
            <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </noscript>
    </div>
@endif
