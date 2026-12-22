<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
exigirRol(['administrador', 'coordinador', 'tutor']);
$tituloPagina = 'Nuevo estudiante';
$db = getDB();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf_token'] ?? '')) {
        $error = 'Formulario inválido, intenta de nuevo.';
    } else {
        $nombre    = trim($_POST['nombre'] ?? '');
        $matricula = trim($_POST['matricula'] ?? '');
        $carreraId = (int)($_POST['carrera_id'] ?? 0);
        $semestre  = (int)($_POST['semestre'] ?? 0);
        $grupoId   = (int)($_POST['grupo_id'] ?? 0);
        $correo    = trim($_POST['correo'] ?? '');
        $telefono  = trim($_POST['telefono'] ?? '');
        $tutorId   = (int)($_POST['tutor_id'] ?? 0);

        if ($nombre === '' || $matricula === '' || !$carreraId || !$grupoId || !$tutorId) {
            $error = 'Completa todos los campos obligatorios.';
        } else {
            try {
                $stmt = $db->prepare('INSERT INTO estudiantes (nombre, matricula, carrera_id, semestre, grupo_id, correo, telefono, tutor_id)
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$nombre, $matricula, $carreraId, $semestre, $grupoId, $correo, $telefono, $tutorId]);
                $_SESSION['flash'] = ['tipo' => 'success', 'texto' => 'Estudiante registrado correctamente.'];
                header('Location: /estudiantes/listar.php');
                exit;
            } catch (PDOException $e) {
                $error = str_contains($e->getMessage(), 'Duplicate') ? 'Ya existe un estudiante con esa matrícula.' : 'Error al guardar: ' . $e->getMessage();
            }
        }
    }
}

$carreras = $db->query('SELECT * FROM carreras ORDER BY nombre')->fetchAll();
$grupos   = $db->query('SELECT * FROM grupos ORDER BY nombre')->fetchAll();
$tutores  = $db->query("SELECT * FROM usuarios WHERE rol = 'tutor' AND activo = 1 ORDER BY nombre")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h3 class="fw-bold mb-3">Nuevo estudiante</h3>
<div class="card-metrica bg-white" style="max-width: 720px;">
  <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
    <div class="row g-3">
      <div class="col-md-8">
        <label class="form-label">Nombre completo *</label>
        <input type="text" name="nombre" class="form-control" required value="<?= h($_POST['nombre'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Matrícula *</label>
        <input type="text" name="matricula" class="form-control" required value="<?= h($_POST['matricula'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Carrera *</label>
        <select name="carrera_id" class="form-select" required>
          <option value="">Selecciona...</option>
          <?php foreach ($carreras as $c): ?>
            <option value="<?= $c['id'] ?>"><?= h($c['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Semestre *</label>
        <input type="number" name="semestre" min="1" max="12" class="form-control" required value="<?= h($_POST['semestre'] ?? '') ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Grupo *</label>
        <select name="grupo_id" class="form-select" required>
          <option value="">Selecciona...</option>
          <?php foreach ($grupos as $g): ?>
            <option value="<?= $g['id'] ?>"><?= h($g['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Correo</label>
        <input type="email" name="correo" class="form-control" value="<?= h($_POST['correo'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Teléfono</label>
        <input type="text" name="telefono" class="form-control" value="<?= h($_POST['telefono'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Tutor asignado *</label>
        <select name="tutor_id" class="form-select" required>
          <option value="">Selecciona...</option>
          <?php foreach ($tutores as $t): ?>
            <option value="<?= $t['id'] ?>"><?= h($t['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="mt-4">
      <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Guardar</button>
      <a href="/estudiantes/listar.php" class="btn btn-outline-secondary">Cancelar</a>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
