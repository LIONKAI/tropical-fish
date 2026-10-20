<?php $editar = $p !== null; ?>
<div class="card">
    <div class="card-head"><h2><?= $editar ? 'Editar producto' : 'Registrar producto' ?></h2></div>
    <form method="post" action="<?= $url($editar ? "productos/actualizar/{$p['id']}" : 'productos/guardar') ?>">
        <div class="fila">
            <div>
                <label for="codigo">Código *</label>
                <input type="text" id="codigo" name="codigo" required
                       value="<?= htmlspecialchars($p['codigo'] ?? '') ?>" placeholder="Ej. P-001">
            </div>
            <div>
                <label for="nombre">Nombre *</label>
                <input type="text" id="nombre" name="nombre" required
                       value="<?= htmlspecialchars($p['nombre'] ?? '') ?>">
            </div>
            <div>
                <label for="categoria_id">Categoría *</label>
                <select id="categoria_id" name="categoria_id" required>
                    <option value="">— Seleccione —</option>
                    <?php foreach ($categorias as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($p['categoria_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nombre']) ?><?= $c['maneja_lotes'] ? ' (por lotes)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="proveedor_id">Proveedor</label>
                <select id="proveedor_id" name="proveedor_id">
                    <option value="">— Sin asignar —</option>
                    <?php foreach ($proveedores as $pr): ?>
                        <option value="<?= $pr['id'] ?>" <?= ($p['proveedor_id'] ?? '') == $pr['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($pr['nombre']) ?> (<?= ucfirst($pr['tipo']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="fila">
            <div>
                <label for="unidad">Unidad de medida</label>
                <input type="text" id="unidad" name="unidad"
                       value="<?= htmlspecialchars($p['unidad'] ?? 'unidad') ?>" placeholder="unidad, frasco, bolsa, par...">
            </div>
            <div>
                <label for="precio_compra">Precio de compra (Bs)</label>
                <input type="number" id="precio_compra" name="precio_compra" min="0" step="0.01"
                       value="<?= htmlspecialchars($p['precio_compra'] ?? '0') ?>">
            </div>
            <div>
                <label for="precio_venta">Precio de venta (Bs)</label>
                <input type="number" id="precio_venta" name="precio_venta" min="0" step="0.01"
                       value="<?= htmlspecialchars($p['precio_venta'] ?? '0') ?>">
            </div>
            <div>
                <label for="stock_minimo">Stock mínimo</label>
                <input type="number" id="stock_minimo" name="stock_minimo" min="0"
                       value="<?= htmlspecialchars($p['stock_minimo'] ?? '0') ?>">
            </div>
        </div>

        <div class="check-linea">
            <input type="checkbox" id="control_especial" name="control_especial" value="1"
                   <?= !empty($p['control_especial']) ? 'checked' : '' ?>>
            <label for="control_especial">Producto con control especial (reactivos, medidores u otros regulados por normativa)</label>
        </div>
        <div class="fila mt">
            <div>
                <label for="nota_control">Nota de control</label>
                <input type="text" id="nota_control" name="nota_control"
                       value="<?= htmlspecialchars($p['nota_control'] ?? '') ?>" placeholder="Ej. Registro SENASAG Nro. ...">
            </div>
            <div>
                <label for="fecha_vencimiento">Fecha de vencimiento</label>
                <input type="date" id="fecha_vencimiento" name="fecha_vencimiento"
                       value="<?= htmlspecialchars($p['fecha_vencimiento'] ?? '') ?>">
            </div>
        </div>

        <?php if ($editar): ?>
            <p class="texto-gris mt">Stock actual: <strong><?= $p['stock'] ?></strong> <?= htmlspecialchars($p['unidad']) ?>.
                El stock solo cambia mediante entradas de mercadería, lotes, ventas o retiros.</p>
        <?php endif; ?>

        <div class="form-acciones">
            <button class="btn btn-primary" type="submit">Guardar</button>
            <a class="btn" href="<?= $url('productos') ?>">Cancelar</a>
        </div>
    </form>
</div>
