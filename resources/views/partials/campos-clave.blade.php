{{--
    Campos de contraseña con validación en vivo (HU-02).
    $editar = true → la clave es opcional (dejar vacío para conservar).
    autocomplete="new-password": el navegador no rellena aquí la clave
    guardada del administrador que tiene la sesión abierta.
--}}
@php $editar = $editar ?? false; @endphp
<div class="campo">
    <label for="password">{{ $editar ? 'Nueva clave' : 'Clave de acceso *' }}
        @if($editar)<span style="color:var(--texto-suave); font-weight:400;">(dejar vacío para conservar)</span>@endif
    </label>
    <div class="campo-clave">
        <input type="password" id="password" name="password" maxlength="64" @required(! $editar)
               autocomplete="new-password" data-lpignore="true"
               data-politica-clave data-usuario-de="usuario" data-aviso-mayus
               data-msg-required="Escribe una contraseña.">
        <button type="button" class="ver-clave" data-ver-clave="password" aria-label="Mostrar contraseña">Ver</button>
    </div>
    <div class="medidor-clave" data-medidor-de="password" hidden><span></span></div>
    <ul class="reglas-clave" data-reglas-de="password">
        @foreach (\App\Support\PoliticaClave::reglas() as $clave => $texto)
            <li data-regla="{{ $clave }}">{{ $texto }}</li>
        @endforeach
    </ul>
</div>
<div class="campo">
    <label for="password_confirmation">Confirmar clave {{ $editar ? '' : '*' }}</label>
    <div class="campo-clave">
        <input type="password" id="password_confirmation" name="password_confirmation" maxlength="64" @required(! $editar)
               autocomplete="new-password" data-lpignore="true" data-igual-a="password"
               data-msg-igual="Las contraseñas no coinciden." data-msg-required="Repite la contraseña.">
        <button type="button" class="ver-clave" data-ver-clave="password_confirmation" aria-label="Mostrar contraseña">Ver</button>
    </div>
</div>
