<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
exigirRol(['administrador', 'coordinador', 'tutor']);
$tituloPagina = 'Control de asistencia';
$db = getDB();
$u  = usuarioActual();

$grupoId  = (int)($_POST['grupo_id'] ?? $_GET['grupo_id'] ?? 0);
$materiaId = (int)($_POST['materia_id'] ?? $_GET['materia_id'] ?? 0);
$fecha = $_POST['fecha'] ?? $_GET['fecha'] ?? date('Y-m-d');

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar'])) {
    if (!csrfValido($_POST['csrf_token'] ?? '')) {
        $mensaje = 'Formulario inválido.';
    } else {
        $asistencias = $_POST['asistio'] ?? []; // [estudiante_id => 1]
        $estudiantesIds = explode(',', $_POST['todos_ids']);
        $stmtDel = $db->prepare('DELETE FROM asistencias WHERE estudiante_id = ? AND materia_id = ? AND fecha = ?');
        $stmtIns = $db->prepare('INSERT INTO asistencias (estudiante_id, materia_id, fecha, asistio) VALUES (?,?,?,?)');
        foreach ($estudiantesIds as $eid) {
            $eid = (int)$eid;
            if (!$eid) continue;
            $stmtDel->execute([$eid, $materiaId, $fecha]);
            $presente = isset($asistencias[$eid]) ? 1 : 0;
            $stmtIns->execute([$eid, $materiaId, $fecha, $presente]);
            actualizarRiesgoYAlertas($db, $eid);
        }
        $mensaje = 'Asistencia guardada y riesgo actualizado para el grupo.';
    }
}

$condicionTutor = esTutor() ? 'AND tutor_id = ' . (int)$u['id'] : '';
$grupos   = $db->query("SELECT * FROM grupos ORDER BY nombre")->fetchAll();
$materias = $db->query("SELECT * FROM materias ORDER BY nombre")->fetchAll();

$estudiantes = [];
if ($grupoId && $materiaId) {
    $stmt = $db->prepare("SELECT e.*, a.asistio FROM estudiantes e
                           LEFT JOIN asistencias a ON a.estudiante_id = e.id AND a.materia_id = ? AND a.fecha = ?
                           WHERE e.grupo_id = ? $condicionTutor ORDER BY e.nombre");
    $stmt->execute([$materiaId, $fecha, $grupoId]);
    $estudiantes = $stmt->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>
<h3 class="fw-bold mb-3">Control de asistencia</h3>

<?php if ($mensaje): ?><div class="alert alert-success"><?= h($mensaje) ?></div><?php endif; ?>

<form method="get" class="row g-2 mb-4">
  <div class="col-md-3">
    <label class="form-label">Grupo</label>
    <select name="grupo_id" class="form-select" onchange="this.form.submit()">
      <option value="">Selecciona...</option>
      <?php foreach ($grupos as $g): ?><option value="<?= $g['id'] ?>" <?= $g['id']==$grupoId?'selected':'' ?>><?= h($g['nombre']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4">
    <label class="form-label">Materia</label>
    <select name="materia_id" class="form-select" onchange="this.form.submit()">
      <option value="">Selecciona...</option>
      <?php foreach ($materias as $m): ?><option value="<?= $m['id'] ?>" <?= $m['id']==$materiaId?'selected':'' ?>><?= h($m['nombre']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3">
    <label class="form-label">Fecha</label>
    <input type="date" name="fecha" class="form-control" value="<?= h($fecha) ?>" onchange="this.form.submit()">
  </div>
</form>

<?php if ($grupoId && $materiaId): ?>
<form method="post">
  <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
  <input type="hidden" name="grupo_id" value="<?= $grupoId ?>">
  <input type="hidden" name="materia_id" value="<?= $materiaId ?>">
  <input type="hidden" name="fecha" value="<?= h($fecha) ?>">
  <input type="hidden" name="todos_ids" value="<?= h(implode(',', array_column($estudiantes, 'id'))) ?>">
  <div class="card-metrica bg-white p-0">
    <table class="table mb-0">
      <thead class="table-light"><tr><th>Matrícula</th><th>Nombre</th><th class="text-center">Presente</th></tr></thead>
      <tbody>
        <?php if (!$estudiantes): ?><tr><td colspan="3" class="text-muted text-center py-3">No hay estudiantes en este grupo.</td></tr><?php endif; ?>
        <?php foreach ($estudiantes as $e): ?>
          <tr>
            <td><?= h($e['matricula']) ?></td>
            <td><?= h($e['nombre']) ?></td>
            <td class="text-center">
              <input type="checkbox" class="form-check-input" name="asistio[<?= $e['id'] ?>]" <?= ($e['asistio'] === null || $e['asistio'] == 1) ? 'checked' : '' ?>>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($estudiantes): ?>
    <button type="submit" name="guardar" value="1" class="btn btn-primary mt-3"><i class="bi bi-check-lg"></i> Guardar asistencia</button>
  <?php endif; ?>
</form>
<?php else: ?>
  <p class="text-muted">Selecciona un grupo, una materia y una fecha para pasar lista.</p>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
