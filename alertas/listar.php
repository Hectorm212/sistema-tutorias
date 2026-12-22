<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
exigirLogin();
$tituloPagina = 'Alertas académicas';
$db = getDB();
$u  = usuarioActual();

if (($_GET['accion'] ?? '') === 'atender' && !empty($_GET['id'])) {
    $stmt = $db->prepare('UPDATE alertas SET atendida = 1 WHERE id = ?');
    $stmt->execute([(int)$_GET['id']]);
    header('Location: /alertas/listar.php');
    exit;
}

$filtro = esTutor() ? 'WHERE e.tutor_id = ?' : '';
$params = esTutor() ? [$u['id']] : [];

$stmt = $db->prepare("SELECT al.*, e.nombre AS alumno, e.id AS estudiante_id FROM alertas al
                       JOIN estudiantes e ON e.id = al.estudiante_id
                       $filtro ORDER BY al.atendida ASC, al.fecha DESC LIMIT 150");
$stmt->execute($params);
$alertas = $stmt->fetchAll();

$iconos = [
    'asistencia' => 'bi-calendar-x text-danger',
    'calificacion' => 'bi-graph-down-arrow text-danger',
    'reprobacion' => 'bi-x-octagon text-danger',
    'inactividad' => 'bi-clock-history text-warning',
];

require_once __DIR__ . '/../includes/header.php';
?>
<h3 class="fw-bold mb-3">Alertas automáticas</h3>
<div class="card-metrica bg-white p-0">
  <div class="table-responsive">
    <table class="table table-hover tabla-hover-sombra mb-0">
      <thead class="table-light"><tr><th>Tipo</th><th>Alumno</th><th>Mensaje</th><th>Fecha</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
      <tbody>
        <?php if (!$alertas): ?><tr><td colspan="6" class="text-center text-muted py-4">No hay alertas registradas.</td></tr><?php endif; ?>
        <?php foreach ($alertas as $a): ?>
          <tr class="<?= $a['atendida'] ? 'text-muted' : '' ?>">
            <td><i class="bi <?= $iconos[$a['tipo']] ?? 'bi-info-circle' ?>"></i> <?= h(ucfirst($a['tipo'])) ?></td>
            <td><a href="/estudiantes/ficha.php?id=<?= $a['estudiante_id'] ?>"><?= h($a['alumno']) ?></a></td>
            <td><?= h($a['mensaje']) ?></td>
            <td><?= h(date('d/m/Y H:i', strtotime($a['fecha']))) ?></td>
            <td><?= $a['atendida'] ? '<span class="badge bg-secondary">Atendida</span>' : '<span class="badge bg-warning text-dark">Pendiente</span>' ?></td>
            <td class="text-end">
              <?php if (!$a['atendida']): ?>
                <a href="?accion=atender&id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-check2"></i> Marcar atendida</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
