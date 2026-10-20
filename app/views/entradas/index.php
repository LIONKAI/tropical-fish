<div class="card">
    <div class="card-head">
        <h2>Entradas de mercadería</h2>
        <a class="btn btn-primary btn-sm" href="<?= $url('entradas/crear') ?>">+ Nueva entrada</a>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead>
            <tr><th>Nro</th><th>Fecha</th><th>Proveedor</th><th>Documento</th><th class="num">Líneas</th><th class="num">Total (Bs)</th><th>Registrado por</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (empty($entradas)): ?>
            <tr><td colspan="8" class="vacio">No hay entradas registradas.</td></tr>
        <?php endif; ?>
        <?php foreach ($entradas as $e): ?>
            <tr>
                <td>#<?= $e['id'] ?></td>
                <td><?= date('d/m/Y H:i', strtotime($e['fecha'])) ?></td>
                <td><?= htmlspecialchars($e['proveedor']) ?></td>
                <td><?= htmlspecialchars($e['nro_documento'] ?? '—') ?></td>
                <td class="num"><?= $e['lineas'] ?></td>
                <td class="num"><?= number_format($e['total'], 2) ?></td>
                <td><?= htmlspecialchars($e['usuario']) ?></td>
                <td><a class="btn btn-sm" href="<?= $url("entradas/ver/{$e['id']}") ?>">Ver</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
