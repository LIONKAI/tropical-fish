<?php $esAdmin = Session::esAdmin(); ?>
<div class="card">
    <div class="card-head">
        <h2>Lotes de peces recibidos</h2>
        <?php if ($esAdmin): ?>
            <a class="btn btn-primary btn-sm" href="<?= $url('lotes/crear') ?>">+ Recibir lote</a>
        <?php endif; ?>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead>
            <tr>
                <th>Código</th><th>Producto</th><th>Proveedor</th><th>Recepción</th>
                <th class="num">Inicial</th><th class="num">Retirados</th><th class="num">Disponibles</th>
                <th>pH</th><th>Temp.</th><th></th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($lotes)): ?>
            <tr><td colspan="10" class="vacio">No hay lotes registrados.</td></tr>
        <?php endif; ?>
        <?php foreach ($lotes as $l): ?>
            <tr>
                <td><strong><?= htmlspecialchars($l['codigo_lote']) ?></strong></td>
                <td><?= htmlspecialchars($l['producto']) ?></td>
                <td><?= htmlspecialchars($l['proveedor']) ?></td>
                <td><?= date('d/m/Y', strtotime($l['fecha_recepcion'])) ?></td>
                <td class="num"><?= $l['cantidad_inicial'] ?></td>
                <td class="num"><?= $l['total_retirado'] ?></td>
                <td class="num">
                    <?php if ($l['disponibles'] <= 0): ?>
                        <span class="badge badge-error">0</span>
                    <?php else: ?>
                        <strong><?= $l['disponibles'] ?></strong>
                    <?php endif; ?>
                </td>
                <td><?= $l['ph'] !== null ? number_format($l['ph'], 2) : '—' ?></td>
                <td><?= $l['temperatura'] !== null ? number_format($l['temperatura'], 1) . ' °C' : '—' ?></td>
                <td><a class="btn btn-sm" href="<?= $url("lotes/ver/{$l['id']}") ?>">Ver</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
