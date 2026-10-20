<div class="card">
    <div class="card-head">
        <h2>Productos con control especial</h2>
        <div>
            <a class="btn btn-sm" href="<?= $url('reportes/control-especial') ?>?exportar=csv">Exportar CSV</a>
            <button class="btn btn-sm" onclick="window.print()">Imprimir</button>
            <a class="btn btn-sm" href="<?= $url('reportes') ?>">← Reportes</a>
        </div>
    </div>
    <p class="texto-gris">Medicamentos, reactivos y demás productos sujetos a normativa (SENASAG).</p>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Código</th><th>Producto</th><th>Categoría</th><th class="num">Stock</th><th>Nota de control</th><th>Vencimiento</th></tr></thead>
        <tbody>
        <?php if (empty($datos)): ?>
            <tr><td colspan="6" class="vacio">No hay productos marcados con control especial.</td></tr>
        <?php endif; ?>
        <?php foreach ($datos as $r):
            $vencido = $r['fecha_vencimiento'] && $r['fecha_vencimiento'] < date('Y-m-d');
        ?>
            <tr class="<?= $vencido ? 'fila-alerta' : '' ?>">
                <td><?= htmlspecialchars($r['codigo']) ?></td>
                <td><?= htmlspecialchars($r['nombre']) ?></td>
                <td><?= htmlspecialchars($r['categoria']) ?></td>
                <td class="num"><?= $r['stock'] ?></td>
                <td><?= htmlspecialchars($r['nota_control'] ?? '—') ?></td>
                <td>
                    <?php if ($r['fecha_vencimiento']): ?>
                        <span class="badge <?= $vencido ? 'badge-error' : 'badge-aviso' ?>">
                            <?= date('d/m/Y', strtotime($r['fecha_vencimiento'])) ?><?= $vencido ? ' — vencido' : '' ?>
                        </span>
                    <?php else: ?>—<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
