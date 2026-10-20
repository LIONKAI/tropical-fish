<?php $editar = $pr !== null; ?>
<div class="card">
    <div class="card-head"><h2><?= $editar ? 'Editar proveedor' : 'Registrar proveedor' ?></h2></div>
    <form method="post" action="<?= $url($editar ? "proveedores/actualizar/{$pr['id']}" : 'proveedores/guardar') ?>">
        <div class="fila">
            <div>
                <label for="nombre">Nombre *</label>
                <input type="text" id="nombre" name="nombre" required
                       value="<?= htmlspecialchars($pr['nombre'] ?? '') ?>">
            </div>
            <div>
                <label for="telefono">Teléfono</label>
                <input type="tel" id="telefono" name="telefono"
                       value="<?= htmlspecialchars($pr['telefono'] ?? '') ?>">
            </div>
            <div>
                <label for="tipo">Tipo *</label>
                <select id="tipo" name="tipo">
                    <option value="fijo"     <?= ($pr['tipo'] ?? '') === 'fijo' ? 'selected' : '' ?>>Fijo</option>
                    <option value="eventual" <?= ($pr['tipo'] ?? 'eventual') === 'eventual' ? 'selected' : '' ?>>Eventual</option>
                </select>
            </div>
        </div>
        <div class="fila">
            <div>
                <label for="correo">Correo electrónico</label>
                <input type="email" id="correo" name="correo"
                       value="<?= htmlspecialchars($pr['correo'] ?? '') ?>">
            </div>
            <div>
                <label for="direccion">Dirección</label>
                <input type="text" id="direccion" name="direccion"
                       value="<?= htmlspecialchars($pr['direccion'] ?? '') ?>">
            </div>
        </div>
        <div class="form-acciones">
            <button class="btn btn-primary" type="submit">Guardar</button>
            <a class="btn" href="<?= $url('proveedores') ?>">Cancelar</a>
        </div>
    </form>
</div>
