<div class="card">
    <div class="card-head">
        <h2><?= htmlspecialchars($pr['nombre']) ?></h2>
        <a class="btn btn-sm" href="<?= $url('proveedores') ?>">← Proveedores</a>
    </div>
    <div class="detalle-cab">
        <div class="dato"><small>Teléfono</small><strong><?= htmlspecialchars($pr['telefono'] ?? '—') ?></strong></div>
        <div class="dato"><small>Tipo</small><strong><?= ucfirst($pr['tipo']) ?></strong></div>
        <div class="dato"><small>Correo</small><strong><?= htmlspecialchars($pr['correo'] ?? '—') ?></strong></div>
        <div class="dato"><small>Dirección</small><strong><?= htmlspecialchars($pr['direccion'] ?? '—') ?></strong></div>
        <div class="dato"><small>Estado</small>
            <strong><span class="badge <?= $pr['activo'] ? 'badge-ok' : 'badge-error' ?>"><?= $pr['activo'] ? 'Activo' : 'Inactivo' ?></span></strong>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><h2>Productos de este proveedor</h2></div>
        <div class="tabla-responsive">
        <table>
            <thead><tr><th>Código</th><th>Producto</th><th>Categoría</th><th class="num">Stock</th></tr></thead>
            <tbody>
            <?php if (empty($productos)): ?>
                <tr><td colspan="4" class="vacio">Sin productos asociados.</td></tr>
            <?php endif; ?>
            <?php foreach ($productos as $p): ?>
                <tr>
                    <td><?= htmlspecialchars($p['codigo']) ?></td>
                    <td><?= htmlspecialchars($p['nombre']) ?></td>
                    <td><?= htmlspecialchars($p['categoria']) ?></td>
                    <td class="num"><?= $p['stock'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h2>Lotes recibidos</h2></div>
        <div class="tabla-responsive">
        <table>
            <thead><tr><th>Lote</th><th>Producto</th><th>Fecha</th><th class="num">Inicial</th><th class="num">Retirados</th></tr></thead>
            <tbody>
            <?php if (empty($lotes)): ?>
                <tr><td colspan="5" class="vacio">Sin lotes registrados.</td></tr>
            <?php endif; ?>
            <?php foreach ($lotes as $l): ?>
                <tr>
                    <td><?= htmlspecialchars($l['codigo_lote']) ?></td>
                    <td><?= htmlspecialchars($l['producto']) ?></td>
                    <td><?= date('d/m/Y', strtotime($l['fecha_recepcion'])) ?></td>
                    <td class="num"><?= $l['cantidad_inicial'] ?></td>
                    <td class="num"><?= $l['total_retirado'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
