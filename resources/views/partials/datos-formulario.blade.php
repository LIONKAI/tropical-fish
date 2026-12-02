{{--
    Datos para app.js: errores de validación por campo y lo que el usuario
    había escrito (nunca contraseñas), para mostrarlos junto a cada campo.
--}}
@php
    $tfOld = collect(session()->getOldInput())
        ->except(['_token', '_method', 'password', 'password_confirmation', 'current_password'])
        ->all();
@endphp
<script>
    window.TF_ERRORES = @json($errors->getMessages(), JSON_UNESCAPED_UNICODE);
    window.TF_OLD = @json((object) $tfOld, JSON_UNESCAPED_UNICODE);
</script>
