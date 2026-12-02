<div class="campo">
    <label for="nombre">Nombre *</label>
    <input type="text" id="nombre" name="nombre" minlength="3" maxlength="100" data-msg-required="Escribe el nombre de la categoría." value="{{ old('nombre', $categoria?->nombre) }}" placeholder="Ej: Peces" maxlength="100" required>
</div>
<div class="campo">
    <label for="descripcion">Descripción</label>
    <input type="text" id="descripcion" name="descripcion" maxlength="500" value="{{ old('descripcion', $categoria?->descripcion) }}" placeholder="Opcional" maxlength="500">
</div>
<div class="campo">
    <label style="display:flex; gap:8px; align-items:center; font-weight:500;">
        <input type="checkbox" name="maneja_lotes" value="1" @checked(old('maneja_lotes', $categoria?->maneja_lotes))>
        Se maneja por lotes (peces vivos)
    </label>
</div>
