<div class="card">
    <div class="card-head">
        <h2>Productos más vendidos</h2>
        <div>
            <a class="btn btn-sm" href="<?= $url('reportes/mas-vendidos') . '?' . http_build_query(array_filter(['desde' => $desde, 'hasta' => $hasta, 'exportar' => 'csv'])) ?>">Exportar CSV</a>
            <button class="btn btn-sm" onclick="window.print()">Imprimir</button>
            <a class="btn btn-sm" href="<?= $url('reportes') ?>">← Reportes</a>
        </div>
    </div>
    <form class="toolbar" method="get" action="<?= $url('reportes/mas-vendidos') ?>">
        <div class="campo"><label>Desde</label><input type="date" name="desde" value="<?= htmlspecialchars($desde ?? '') ?>"></div>
        <div class="campo"><label>Hasta</label><input type="date" name="hasta" value="<?= htmlspecialchars($hasta ?? '') ?>"></div>
        <button class="btn" type="submit">Filtrar</button>
    </form>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>#</th><th>Código</th><th>Producto</th><th>Categoría</th><th class="num">Unidades</th><th class="num">Nro ventas</th><th class="num">Monto (Bs)</th></tr></thead>
        <tbody>
        <?php if (empty($datos)): ?>
            <tr><td colspan="7" class="vacio">No hay datos para el periodo seleccionado.</td></tr>
        <?php endif; ?>
        <?php foreach ($datos as $i => $r): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= htmlspecialchars($r['codigo']) ?></td>
                <td><?= htmlspecialchars($r['nombre']) ?></td>
                <td><?= htmlspecialchars($r['categoria']) ?></td>
                <td class="num"><?= $r['unidades_vendidas'] ?></td>
                <td class="num"><?= $r['numero_ventas'] ?></td>
                <td class="num"><?= number_format($r['monto_total'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
