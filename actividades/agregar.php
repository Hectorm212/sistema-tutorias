<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
exigirRol(['administrador', 'coordinador', 'tutor']);
$tituloPagina = 'Nueva actividad';
$db = getDB();
$u  = usuarioActual();
$estudianteIdPre = (int)($_GET['estudiante_id'] ?? 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf_token'] ?? '')) {
        $error = 'Formulario inválido.';
    } else {
        $estudianteId = (int)$_POST['estudiante_id'];
        $tipo = $_POST['tipo'];
        $descripcion = trim($_POST['descripcion']);
        $fechaLimite = $_POST['fecha_limite'];

        if (!$estudianteId || $descripcion === '' || !$fechaLimite) {
            $error = 'Completa todos los campos.';
        } else {
            $stmt = $db->prepare('INSERT INTO actividades (estudiante_id, tutor_id, tipo, descripcion, fecha_limite) VALUES (?,?,?,?,?)');
            $stmt->execute([$estudianteId, $u['id'], $tipo, $descripcion, $fechaLimite]);
            $_SESSION['flash'] = ['tipo' => 'success', 'texto' => 'Actividad registrada.'];
            header('Location: /actividades/listar.php');
            exit;
        }
    }
}

$condicionTutor = esTutor() ? 'WHERE tutor_id = ' . (int)$u['id'] : '';
$estudiantes = $db->query("SELECT id, nombre, matricula FROM estudiantes $condicionTutor ORDER BY nombre")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h3 class="fw-bold mb-3">Nueva actividad</h3>
<div class="card-metrica bg-white" style="max-width: 600px;">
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
      <label class="form-label">Tipo *</label>
      <select name="tipo" class="form-select" required>
        <option value="asesoria">Asesoría</option>
        <option value="tarea">Tarea</option>
        <option value="reunion">Reunión</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Descripción *</label>
      <input type="text" name="descripcion" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Fecha límite *</label>
      <input type="date" name="fecha_limite" class="form-control" required value="<?= date('Y-m-d') ?>">
    </div>
    <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Guardar</button>
    <a href="/actividades/listar.php" class="btn btn-outline-secondary">Cancelar</a>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
