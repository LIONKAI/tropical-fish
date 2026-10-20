<div class="card">
    <div class="card-head">
        <h2>Sesiones activas registradas</h2>
        <a class="btn btn-sm" href="<?= $url('usuarios') ?>">← Usuarios</a>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Usuario</th><th>Nombre</th><th>IP</th><th>Inicio</th><th>Última actividad</th></tr></thead>
        <tbody>
        <?php if (empty($sesiones)): ?>
            <tr><td colspan="5" class="vacio">No hay sesiones registradas.</td></tr>
        <?php endif; ?>
        <?php foreach ($sesiones as $s): ?>
            <tr>
                <td><?= htmlspecialchars($s['usuario']) ?></td>
                <td><?= htmlspecialchars($s['nombre']) ?></td>
                <td><?= htmlspecialchars($s['ip'] ?? '—') ?></td>
                <td><?= date('d/m/Y H:i', strtotime($s['creado_en'])) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($s['ultima_actividad'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
