<div class="card">
    <div class="card-head">
        <h2>Lote <?= htmlspecialchars($l['codigo_lote']) ?> — <?= htmlspecialchars($l['producto']) ?></h2>
        <a class="btn btn-sm" href="<?= $url('lotes') ?>">← Lotes</a>
    </div>
    <div class="detalle-cab">
        <div class="dato"><small>Proveedor</small><strong><?= htmlspecialchars($l['proveedor']) ?></strong></div>
        <div class="dato"><small>Recepción</small><strong><?= date('d/m/Y', strtotime($l['fecha_recepcion'])) ?></strong></div>
        <div class="dato"><small>Cantidad inicial</small><strong><?= $l['cantidad_inicial'] ?></strong></div>
        <div class="dato"><small>Retirados</small><strong><?= $l['total_retirado'] ?></strong></div>
        <div class="dato"><small>Disponibles</small>
            <strong><span class="badge <?= $l['disponibles'] > 0 ? 'badge-ok' : 'badge-error' ?>"><?= $l['disponibles'] ?></span></strong>
        </div>
        <div class="dato"><small>Registrado por</small><strong><?= htmlspecialchars($l['usuario']) ?></strong></div>
    </div>
    <div class="detalle-cab">
        <div class="dato"><small>pH</small><strong><?= $l['ph'] !== null ? number_format($l['ph'], 2) : '—' ?></strong></div>
        <div class="dato"><small>Temperatura</small><strong><?= $l['temperatura'] !== null ? number_format($l['temperatura'], 1) . ' °C' : '—' ?></strong></div>
        <div class="dato"><small>Amoníaco</small><strong><?= $l['amoniaco'] !== null ? number_format($l['amoniaco'], 3) . ' mg/L' : '—' ?></strong></div>
        <div class="dato"><small>Nitritos</small><strong><?= $l['nitritos'] !== null ? number_format($l['nitritos'], 3) . ' mg/L' : '—' ?></strong></div>
        <div class="dato"><small>Dureza</small><strong><?= $l['dureza'] !== null ? number_format($l['dureza'], 1) . ' °dGH' : '—' ?></strong></div>
    </div>
    <?php if ($l['observaciones']): ?>
        <p class="texto-gris"><strong>Observaciones:</strong> <?= htmlspecialchars($l['observaciones']) ?></p>
    <?php endif; ?>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><h2>Registrar retiro de unidades</h2></div>
        <?php if ($l['disponibles'] <= 0): ?>
            <p class="vacio">No quedan unidades disponibles en este lote.</p>
        <?php else: ?>
        <form method="post" action="<?= $url("lotes/{$l['id']}/retiro") ?>">
            <div class="fila">
                <div>
                    <label for="cantidad">Cantidad a retirar * (máx. <?= $l['disponibles'] ?>)</label>
                    <input type="number" id="cantidad" name="cantidad" min="1" max="<?= $l['disponibles'] ?>" required>
                </div>
                <div>
                    <label for="observacion">Observación (opcional)</label>
                    <input type="text" id="observacion" name="observacion">
                </div>
            </div>
            <div class="form-acciones">
                <button class="btn btn-primary" type="submit">Registrar retiro</button>
            </div>
        </form>
        <?php endif; ?>

        <h2 class="mt">Historial de retiros</h2>
        <div class="tabla-responsive">
        <table>
            <thead><tr><th>Fecha</th><th class="num">Cantidad</th><th>Observación</th><th>Por</th></tr></thead>
            <tbody>
            <?php if (empty($retiros)): ?>
                <tr><td colspan="4" class="vacio">Sin retiros registrados.</td></tr>
            <?php endif; ?>
            <?php foreach ($retiros as $r): ?>
                <tr>
                    <td><?= date('d/m/Y H:i', strtotime($r['fecha'])) ?></td>
                    <td class="num"><?= $r['cantidad'] ?></td>
                    <td><?= htmlspecialchars($r['observacion'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($r['usuario']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Tratamientos aplicados</h2></div>
        <?php if ($esAdmin): ?>
        <form method="post" action="<?= $url("lotes/{$l['id']}/tratamiento") ?>">
            <div class="fila">
                <div>
                    <label for="fecha_inicio">Fecha inicio *</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio" required value="<?= date('Y-m-d') ?>">
                </div>
                <div>
                    <label for="fecha_fin">Fecha fin</label>
                    <input type="date" id="fecha_fin" name="fecha_fin">
                </div>
            </div>
            <div class="fila">
                <div>
                    <label for="producto_aplicado">Producto aplicado *</label>
                    <input type="text" id="producto_aplicado" name="producto_aplicado" required>
                </div>
                <div>
                    <label for="dosis">Dosis</label>
                    <input type="text" id="dosis" name="dosis" placeholder="Ej. 2 ml por cada 10 L">
                </div>
            </div>
            <div>
                <label for="sintomas">Síntomas observados</label>
                <input type="text" id="sintomas" name="sintomas">
            </div>
            <div class="form-acciones">
                <button class="btn" type="submit">Registrar tratamiento</button>
            </div>
        </form>
        <?php endif; ?>

        <div class="tabla-responsive mt">
        <table>
            <thead><tr><th>Inicio</th><th>Fin</th><th>Síntomas</th><th>Producto</th><th>Dosis</th></tr></thead>
            <tbody>
            <?php if (empty($tratamientos)): ?>
                <tr><td colspan="5" class="vacio">Sin tratamientos registrados.</td></tr>
            <?php endif; ?>
            <?php foreach ($tratamientos as $t): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($t['fecha_inicio'])) ?></td>
                    <td><?= $t['fecha_fin'] ? date('d/m/Y', strtotime($t['fecha_fin'])) : '—' ?></td>
                    <td><?= htmlspecialchars($t['sintomas'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($t['producto_aplicado']) ?></td>
                    <td><?= htmlspecialchars($t['dosis'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
