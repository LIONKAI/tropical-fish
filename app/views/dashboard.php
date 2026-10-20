<?php
/** Panel principal: resumen + alerta de stock crítico + vencimientos próximos. */
$hoy = date('d/m/Y');
?>
<div class="grid-cards">
    <div class="card card-stat">
        <div class="stat-num"><?= number_format($totalHoy, 2) ?> <small>Bs</small></div>
        <div class="stat-label">Ventas de hoy</div>
    </div>
    <div class="card card-stat">
        <div class="stat-num"><?= (int) $mes['numero'] ?></div>
        <div class="stat-label">Ventas del mes — <?= number_format($mes['monto'], 2) ?> Bs</div>
    </div>
    <div class="card card-stat">
        <div class="stat-num"><?= $numProductos ?></div>
        <div class="stat-label">Productos activos</div>
    </div>
    <div class="card card-stat <?= $numCritico > 0 ? 'stat-alerta' : '' ?>">
        <div class="stat-num"><?= $numCritico ?></div>
        <div class="stat-label">Productos en stock crítico</div>
    </div>
</div>

<?php if ($numCritico > 0): ?>
<div class="card">
    <div class="card-head">
        <h2>Alerta de stock mínimo</h2>
        <a class="btn btn-sm" href="<?= $url('reportes/stock-critico') ?>">Ver reporte</a>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Producto</th><th>Stock</th><th>Mínimo</th><th>Proveedor</th><th>Teléfono</th></tr></thead>
        <tbody>
        <?php foreach (array_slice($stockCritico, 0, 8) as $r): ?>
            <tr class="fila-alerta">
                <td><?= htmlspecialchars($r['nombre']) ?></td>
                <td><strong><?= $r['stock'] ?></strong></td>
                <td><?= $r['stock_minimo'] ?></td>
                <td><?= htmlspecialchars($r['proveedor'] ?? '—') ?></td>
                <td><?= htmlspecialchars($r['telefono_proveedor'] ?? '—') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><h2>Accesos rápidos</h2></div>
        <div class="acciones-rapidas">
            <a class="btn btn-primary" href="<?= $url('ventas/crear') ?>">Nueva venta</a>
            <a class="btn" href="<?= $url('lotes/crear') ?>">Recibir lote de peces</a>
            <a class="btn" href="<?= $url('entradas/crear') ?>">Entrada de mercadería</a>
            <a class="btn" href="<?= $url('productos/crear') ?>">Nuevo producto</a>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h2>Productos con control especial</h2>
            <a class="btn btn-sm" href="<?= $url('reportes/control-especial') ?>">Ver todos</a>
        </div>
        <?php if (empty($vencimientos)): ?>
            <p class="vacio">No hay productos marcados con control especial.</p>
        <?php else: ?>
            <ul class="lista-simple">
            <?php foreach (array_slice($vencimientos, 0, 6) as $v): ?>
                <li>
                    <?= htmlspecialchars($v['nombre']) ?>
                    <span class="badge badge-aviso"><?= htmlspecialchars($v['fecha_vencimiento'] ?? 'sin venc.') ?></span>
                </li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
