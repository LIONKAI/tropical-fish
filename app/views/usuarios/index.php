<div class="card">
    <div class="card-head">
        <h2>Usuarios del sistema</h2>
        <div>
            <a class="btn btn-sm" href="<?= $url('usuarios/sesiones') ?>">Sesiones activas</a>
            <a class="btn btn-primary btn-sm" href="<?= $url('usuarios/crear') ?>">+ Nuevo usuario</a>
        </div>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead>
            <tr><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Estado</th><th>Último acceso</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($usuarios as $u): ?>
            <tr class="<?= $u['activo'] ? '' : 'inactivo' ?>">
                <td><?= htmlspecialchars($u['nombre']) ?></td>
                <td><?= htmlspecialchars($u['usuario']) ?></td>
                <td><span class="badge <?= $u['rol'] === 'administrador' ? 'badge-info' : 'badge-ok' ?>"><?= ucfirst($u['rol']) ?></span></td>
                <td><span class="badge <?= $u['activo'] ? 'badge-ok' : 'badge-error' ?>"><?= $u['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td><?= $u['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($u['ultimo_acceso'])) : '—' ?></td>
                <td class="num">
                    <a class="btn btn-sm" href="<?= $url("usuarios/editar/{$u['id']}") ?>">Editar</a>
                    <form method="post" action="<?= $url("usuarios/estado/{$u['id']}") ?>" style="display:inline"
                          data-confirmar="¿Cambiar el estado de este usuario?">
                        <button class="btn btn-sm btn-peligro"><?= $u['activo'] ? 'Desactivar' : 'Activar' ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
