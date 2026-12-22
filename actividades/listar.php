<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
exigirLogin();
$tituloPagina = 'Actividades';
$db = getDB();
$u  = usuarioActual();

// Marcar como vencidas las actividades pendientes cuya fecha límite ya pasó
$db->exec("UPDATE actividades SET estado = 'vencida' WHERE estado = 'pendiente' AND fecha_limite < CURDATE()");

$filtro = esTutor() ? 'WHERE ac.tutor_id = ?' : '';
$params = esTutor() ? [$u['id']] : [];

$stmt = $db->prepare("SELECT ac.*, e.nombre AS alumno FROM actividades ac
                       JOIN estudiantes e ON e.id = ac.estudiante_id
                       $filtro ORDER BY ac.fecha_limite ASC LIMIT 150");
$stmt->execute($params);
$actividades = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="fw-bold mb-0">Seguimiento de Actividades</h3>
  <a href="/actividades/agregar.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nueva actividad</a>
</div>
<div class="card-metrica bg-white p-0">
  <div class="table-responsive">
    <table class="table table-hover tabla-hover-sombra mb-0">
      <thead class="table-light"><tr><th>Tipo</th><th>Alumno</th><th>Descripción</th><th>Fecha límite</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
      <tbody>
        <?php if (!$actividades): ?><tr><td colspan="6" class="text-center text-muted py-4">Sin actividades registradas.</td></tr><?php endif; ?>
        <?php foreach ($actividades as $a): ?>
          <tr>
            <td class="text-capitalize"><?= h($a['tipo']) ?></td>
            <td><?= h($a['alumno']) ?></td>
            <td><?= h($a['descripcion']) ?></td>
            <td><?= h($a['fecha_limite']) ?></td>
            <td><span class="badge bg-<?= $a['estado']==='completada'?'success':($a['estado']==='vencida'?'danger':'secondary') ?>"><?= h($a['estado']) ?></span></td>
            <td class="text-end">
              <?php if ($a['estado'] !== 'completada'): ?>
                <a href="/actividades/completar.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-check2"></i> Completar</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
