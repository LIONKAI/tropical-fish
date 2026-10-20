<div class="card">
    <div class="card-head">
        <h2>Bitácora de importaciones</h2>
        <a class="btn btn-sm" href="<?= $url('productos/importar') ?>">← Importar</a>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead>
            <tr><th>Fecha</th><th>Archivo</th><th>Usuario</th><th class="num">Insertadas</th><th class="num">Actualizadas</th><th class="num">Con error</th></tr>
        </thead>
        <tbody>
        <?php if (empty($items)): ?>
            <tr><td colspan="6" class="vacio">Aún no se realizaron importaciones.</td></tr>
        <?php endif; ?>
        <?php foreach ($items as $i): ?>
            <tr>
                <td><?= date('d/m/Y H:i', strtotime($i['fecha'])) ?></td>
                <td><?= htmlspecialchars($i['nombre_archivo']) ?></td>
                <td><?= htmlspecialchars($i['usuario']) ?></td>
                <td class="num"><span class="badge badge-ok"><?= $i['filas_insertadas'] ?></span></td>
                <td class="num"><span class="badge badge-info"><?= $i['filas_actualizadas'] ?></span></td>
                <td class="num"><span class="badge <?= $i['filas_error'] ? 'badge-error' : 'badge-ok' ?>"><?= $i['filas_error'] ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
