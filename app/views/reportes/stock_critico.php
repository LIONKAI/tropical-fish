<div class="card">
    <div class="card-head">
        <h2>Productos en stock crítico</h2>
        <div>
            <a class="btn btn-sm" href="<?= $url('reportes/stock-critico') ?>?exportar=csv">Exportar CSV</a>
            <button class="btn btn-sm" onclick="window.print()">Imprimir</button>
            <a class="btn btn-sm" href="<?= $url('reportes') ?>">← Reportes</a>
        </div>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Código</th><th>Producto</th><th>Categoría</th><th class="num">Stock</th><th class="num">Mínimo</th><th>Proveedor</th><th>Teléfono</th></tr></thead>
        <tbody>
        <?php if (empty($datos)): ?>
            <tr><td colspan="7" class="vacio">Ningún producto está en su stock mínimo. Todo en orden.</td></tr>
        <?php endif; ?>
        <?php foreach ($datos as $r): ?>
            <tr class="fila-alerta">
                <td><?= htmlspecialchars($r['codigo']) ?></td>
                <td><?= htmlspecialchars($r['nombre']) ?></td>
                <td><?= htmlspecialchars($r['categoria']) ?></td>
                <td class="num"><span class="badge badge-error"><?= $r['stock'] ?></span></td>
                <td class="num"><?= $r['stock_minimo'] ?></td>
                <td><?= htmlspecialchars($r['proveedor'] ?? '—') ?></td>
                <td><?= htmlspecialchars($r['telefono_proveedor'] ?? '—') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
