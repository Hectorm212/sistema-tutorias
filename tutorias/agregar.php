<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
exigirRol(['administrador', 'coordinador', 'tutor']);
$tituloPagina = 'Registrar tutoría';
$db = getDB();
$u  = usuarioActual();

$estudianteIdPre = (int)($_GET['estudiante_id'] ?? 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf_token'] ?? '')) {
        $error = 'Formulario inválido.';
    } else {
        $estudianteId = (int)$_POST['estudiante_id'];
        $fecha = $_POST['fecha'];
        $motivo = trim($_POST['motivo']);
        $observaciones = trim($_POST['observaciones']);
        $acuerdos = trim($_POST['acuerdos']);
        $compromisos = trim($_POST['compromisos']);

        if (!$estudianteId || $motivo === '') {
            $error = 'Selecciona al estudiante y describe el motivo.';
        } else {
            $stmt = $db->prepare('INSERT INTO tutorias (estudiante_id, tutor_id, fecha, motivo, observaciones, acuerdos, compromisos)
                                   VALUES (?,?,?,?,?,?,?)');
            $stmt->execute([$estudianteId, $u['id'], $fecha, $motivo, $observaciones, $acuerdos, $compromisos]);
            actualizarRiesgoYAlertas($db, $estudianteId);
            $_SESSION['flash'] = ['tipo' => 'success', 'texto' => 'Tutoría registrada correctamente.'];
            header('Location: /estudiantes/ficha.php?id=' . $estudianteId);
            exit;
        }
    }
}

$condicionTutor = esTutor() ? 'WHERE tutor_id = ' . (int)$u['id'] : '';
$estudiantes = $db->query("SELECT id, nombre, matricula FROM estudiantes $condicionTutor ORDER BY nombre")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h3 class="fw-bold mb-3">Registrar tutoría</h3>
<div class="card-metrica bg-white" style="max-width: 680px;">
  <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
    <div class="mb-3">
      <label class="form-label">Estudiante *</label>
      <select name="estudiante_id" class="form-select" required>
        <option value="">Selecciona...</option>
        <?php foreach ($estudiantes as $e): ?>
          <option value="<?= $e['id'] ?>" <?= $e['id']==$estudianteIdPre?'selected':'' ?>><?= h($e['nombre']) ?> (<?= h($e['matricula']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Fecha y hora *</label>
      <input type="datetime-local" name="fecha" class="form-control" required value="<?= date('Y-m-d\TH:i') ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Motivo *</label>
      <input type="text" name="motivo" class="form-control" required placeholder="Ej. Seguimiento por bajo rendimiento en Redes">
    </div>
    <div class="mb-3">
      <label class="form-label">Observaciones</label>
      <textarea name="observaciones" class="form-control" rows="2"></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">Acuerdos</label>
      <textarea name="acuerdos" class="form-control" rows="2"></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">Compromisos del estudiante</label>
      <textarea name="compromisos" class="form-control" rows="2"></textarea>
    </div>
    <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Guardar tutoría</button>
    <a href="/tutorias/listar.php" class="btn btn-outline-secondary">Cancelar</a>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
