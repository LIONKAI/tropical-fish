<div class="card">
    <div class="card-head">
        <h2>Proveedores</h2>
        <a class="btn btn-primary btn-sm" href="<?= $url('proveedores/crear') ?>">+ Nuevo proveedor</a>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead>
            <tr><th>Nombre</th><th>Teléfono</th><th>Tipo</th><th class="num">Productos</th><th class="num">Lotes</th><th>Estado</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (empty($proveedores)): ?>
            <tr><td colspan="7" class="vacio">No hay proveedores registrados.</td></tr>
        <?php endif; ?>
        <?php foreach ($proveedores as $pr): ?>
            <tr class="<?= $pr['activo'] ? '' : 'inactivo' ?>">
                <td><?= htmlspecialchars($pr['nombre']) ?></td>
                <td><?= htmlspecialchars($pr['telefono'] ?? '—') ?></td>
                <td><span class="badge <?= $pr['tipo'] === 'fijo' ? 'badge-info' : 'badge-ok' ?>"><?= ucfirst($pr['tipo']) ?></span></td>
                <td class="num"><?= $pr['num_productos'] ?></td>
                <td class="num"><?= $pr['num_lotes'] ?></td>
                <td><span class="badge <?= $pr['activo'] ? 'badge-ok' : 'badge-error' ?>"><?= $pr['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="num">
                    <a class="btn btn-sm" href="<?= $url("proveedores/ver/{$pr['id']}") ?>">Ver</a>
                    <a class="btn btn-sm" href="<?= $url("proveedores/editar/{$pr['id']}") ?>">Editar</a>
                    <form method="post" action="<?= $url("proveedores/estado/{$pr['id']}") ?>" style="display:inline"
                          data-confirmar="¿Cambiar el estado de este proveedor?">
                        <button class="btn btn-sm btn-peligro"><?= $pr['activo'] ? 'Desactivar' : 'Activar' ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
