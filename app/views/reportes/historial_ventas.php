<div class="card">
    <div class="card-head">
        <h2>Historial de ventas</h2>
        <div>
            <a class="btn btn-sm" href="<?= $url('reportes/historial-ventas') . '?' . http_build_query(array_filter(array_merge($filtros, ['exportar' => 'csv']))) ?>">Exportar CSV</a>
            <button class="btn btn-sm" onclick="window.print()">Imprimir</button>
            <a class="btn btn-sm" href="<?= $url('reportes') ?>">← Reportes</a>
        </div>
    </div>
    <form class="toolbar" method="get" action="<?= $url('reportes/historial-ventas') ?>">
        <div class="campo"><label>Desde</label><input type="date" name="desde" value="<?= htmlspecialchars($filtros['desde']) ?>"></div>
        <div class="campo"><label>Hasta</label><input type="date" name="hasta" value="<?= htmlspecialchars($filtros['hasta']) ?>"></div>
        <div class="campo">
            <label>Forma de pago</label>
            <select name="forma_pago">
                <option value="">Todas</option>
                <option value="efectivo" <?= $filtros['forma_pago'] === 'efectivo' ? 'selected' : '' ?>>Efectivo</option>
                <option value="qr" <?= $filtros['forma_pago'] === 'qr' ? 'selected' : '' ?>>QR</option>
            </select>
        </div>
        <div class="campo">
            <label>Canal</label>
            <select name="canal">
                <option value="">Todos</option>
                <?php foreach (['presencial','whatsapp','facebook','tiktok','instagram','otro'] as $c): ?>
                    <option value="<?= $c ?>" <?= $filtros['canal'] === $c ? 'selected' : '' ?>><?= ucfirst($c) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn" type="submit">Filtrar</button>
    </form>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Nro</th><th>Fecha</th><th>Día</th><th>Semana</th><th>Mes</th><th>Cliente</th><th>Pago</th><th>Canal</th><th class="num">Total (Bs)</th></tr></thead>
        <tbody>
        <?php if (empty($datos)): ?>
            <tr><td colspan="9" class="vacio">No hay ventas en el periodo seleccionado.</td></tr>
        <?php endif; ?>
        <?php foreach ($datos as $r): ?>
            <tr>
                <td>#<?= $r['id'] ?></td>
                <td><?= date('d/m/Y H:i', strtotime($r['fecha'])) ?></td>
                <td><?= date('d/m', strtotime($r['dia'])) ?></td>
                <td>Sem <?= substr($r['semana'], -2) ?></td>
                <td><?= $r['mes'] ?></td>
                <td><?= htmlspecialchars($r['cliente'] ?? '—') ?></td>
                <td><?= $r['forma_pago'] === 'qr' ? 'QR' : 'Efectivo' ?></td>
                <td><?= ucfirst($r['canal']) ?></td>
                <td class="num"><?= number_format($r['total'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div class="total-linea">Total del periodo: <?= number_format($total, 2) ?> Bs</div>
</div>
