<div class="card">
    <div class="card-head">
        <h2>Entrada de mercadería #<?= $e['id'] ?></h2>
        <a class="btn btn-sm" href="<?= $url('entradas') ?>">← Entradas</a>
    </div>
    <div class="detalle-cab">
        <div class="dato"><small>Fecha</small><strong><?= date('d/m/Y H:i', strtotime($e['fecha'])) ?></strong></div>
        <div class="dato"><small>Proveedor</small><strong><?= htmlspecialchars($e['proveedor']) ?></strong></div>
        <div class="dato"><small>Documento</small><strong><?= htmlspecialchars($e['nro_documento'] ?? '—') ?></strong></div>
        <div class="dato"><small>Registrado por</small><strong><?= htmlspecialchars($e['usuario']) ?></strong></div>
        <div class="dato"><small>Observación</small><strong><?= htmlspecialchars($e['observacion'] ?? '—') ?></strong></div>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Código</th><th>Producto</th><th class="num">Cantidad</th><th class="num">P. compra</th><th class="num">Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($detalle as $d): ?>
            <tr>
                <td><?= htmlspecialchars($d['codigo']) ?></td>
                <td><?= htmlspecialchars($d['nombre']) ?></td>
                <td class="num"><?= $d['cantidad'] ?> <?= htmlspecialchars($d['unidad']) ?></td>
                <td class="num"><?= number_format($d['precio_compra'], 2) ?></td>
                <td class="num"><?= number_format($d['subtotal'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div class="total-linea">Total: <?= number_format($e['total'], 2) ?> Bs</div>
</div>
