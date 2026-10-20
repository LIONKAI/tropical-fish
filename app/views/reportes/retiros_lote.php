<div class="card">
    <div class="card-head">
        <h2>Unidades retiradas por lote</h2>
        <div>
            <a class="btn btn-sm" href="<?= $url('reportes/retiros-lote') ?>?exportar=csv">Exportar CSV</a>
            <button class="btn btn-sm" onclick="window.print()">Imprimir</button>
            <a class="btn btn-sm" href="<?= $url('reportes') ?>">← Reportes</a>
        </div>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Lote</th><th>Producto</th><th>Proveedor</th><th>Recepción</th><th class="num">Inicial</th><th class="num">Retirados</th><th class="num">% retirado</th><th class="num">Nro retiros</th></tr></thead>
        <tbody>
        <?php if (empty($datos)): ?>
            <tr><td colspan="8" class="vacio">No hay lotes registrados aún.</td></tr>
        <?php endif; ?>
        <?php foreach ($datos as $r): ?>
            <tr>
                <td><a href="<?= $url("lotes/ver/{$r['id']}") ?>"><?= htmlspecialchars($r['codigo_lote']) ?></a></td>
                <td><?= htmlspecialchars($r['producto']) ?></td>
                <td><?= htmlspecialchars($r['proveedor']) ?></td>
                <td><?= date('d/m/Y', strtotime($r['fecha_recepcion'])) ?></td>
                <td class="num"><?= $r['cantidad_inicial'] ?></td>
                <td class="num"><?= $r['total_retirado'] ?></td>
                <td class="num">
                    <span class="badge <?= $r['porcentaje_retirado'] >= 30 ? 'badge-error' : 'badge-ok' ?>">
                        <?= $r['porcentaje_retirado'] ?>%
                    </span>
                </td>
                <td class="num"><?= $r['numero_retiros'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
