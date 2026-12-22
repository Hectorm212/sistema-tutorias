<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
exigirRol(['administrador', 'coordinador', 'tutor']);
$tituloPagina = 'Registrar calificación';
$db = getDB();

$estudianteId = (int)($_GET['estudiante_id'] ?? $_POST['estudiante_id'] ?? 0);
$stmt = $db->prepare('SELECT * FROM estudiantes WHERE id = ?');
$stmt->execute([$estudianteId]);
$estudiante = $stmt->fetch();
if (!$estudiante) { http_response_code(404); die('Estudiante no encontrado.'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf_token'] ?? '')) {
        $error = 'Formulario inválido.';
    } else {
        $materiaId = (int)$_POST['materia_id'];
        $periodoId = (int)$_POST['periodo_id'];
        $calif     = (float)$_POST['calificacion'];
        $fecha     = $_POST['fecha'] ?: date('Y-m-d');

        if ($calif < 0 || $calif > 10) {
            $error = 'La calificación debe estar entre 0 y 10.';
        } else {
            $stmt = $db->prepare('INSERT INTO calificaciones (estudiante_id, materia_id, periodo_id, calificacion, fecha) VALUES (?,?,?,?,?)');
            $stmt->execute([$estudianteId, $materiaId, $periodoId, $calif, $fecha]);

            // Regla de negocio: recalcular índice de riesgo y generar alertas automáticas
            actualizarRiesgoYAlertas($db, $estudianteId);

            $_SESSION['flash'] = ['tipo' => 'success', 'texto' => 'Calificación registrada. Índice de riesgo actualizado.'];
            header('Location: /estudiantes/ficha.php?id=' . $estudianteId);
            exit;
        }
    }
}

$materias = $db->query("SELECT * FROM materias WHERE carrera_id = {$estudiante['carrera_id']} ORDER BY nombre")->fetchAll();
$periodos = $db->query('SELECT * FROM periodos ORDER BY id DESC')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h3 class="fw-bold mb-3">Registrar calificación · <?= h($estudiante['nombre']) ?></h3>
<div class="card-metrica bg-white" style="max-width: 560px;">
  <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
    <input type="hidden" name="estudiante_id" value="<?= $estudianteId ?>">
    <div class="mb-3">
      <label class="form-label">Materia *</label>
      <select name="materia_id" class="form-select" required>
        <?php foreach ($materias as $m): ?><option value="<?= $m['id'] ?>"><?= h($m['nombre']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Periodo *</label>
      <select name="periodo_id" class="form-select" required>
        <?php foreach ($periodos as $p): ?><option value="<?= $p['id'] ?>"><?= h($p['nombre']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Calificación (0-10) *</label>
      <input type="number" step="0.1" min="0" max="10" name="calificacion" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Fecha</label>
      <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>">
    </div>
    <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Guardar</button>
    <a href="/estudiantes/ficha.php?id=<?= $estudianteId ?>" class="btn btn-outline-secondary">Cancelar</a>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
