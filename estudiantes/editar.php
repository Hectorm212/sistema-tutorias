<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
exigirRol(['administrador', 'coordinador', 'tutor']);
$tituloPagina = 'Editar estudiante';
$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare('SELECT * FROM estudiantes WHERE id = ?');
$stmt->execute([$id]);
$estudiante = $stmt->fetch();
if (!$estudiante) { http_response_code(404); die('Estudiante no encontrado.'); }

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

        try {
            $stmt = $db->prepare('UPDATE estudiantes SET nombre=?, matricula=?, carrera_id=?, semestre=?, grupo_id=?, correo=?, telefono=?, tutor_id=? WHERE id=?');
            $stmt->execute([$nombre, $matricula, $carreraId, $semestre, $grupoId, $correo, $telefono, $tutorId, $id]);
            $_SESSION['flash'] = ['tipo' => 'success', 'texto' => 'Estudiante actualizado.'];
            header('Location: /estudiantes/ficha.php?id=' . $id);
            exit;
        } catch (PDOException $e) {
            $error = 'Error al actualizar: ' . $e->getMessage();
        }
    }
} else {
    $_POST = $estudiante;
}

$carreras = $db->query('SELECT * FROM carreras ORDER BY nombre')->fetchAll();
$grupos   = $db->query('SELECT * FROM grupos ORDER BY nombre')->fetchAll();
$tutores  = $db->query("SELECT * FROM usuarios WHERE rol = 'tutor' AND activo = 1 ORDER BY nombre")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h3 class="fw-bold mb-3">Editar estudiante</h3>
<div class="card-metrica bg-white" style="max-width: 720px;">
  <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
    <div class="row g-3">
      <div class="col-md-8">
        <label class="form-label">Nombre completo *</label>
        <input type="text" name="nombre" class="form-control" required value="<?= h($_POST['nombre']) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Matrícula *</label>
        <input type="text" name="matricula" class="form-control" required value="<?= h($_POST['matricula']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Carrera *</label>
        <select name="carrera_id" class="form-select" required>
          <?php foreach ($carreras as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $c['id']==$_POST['carrera_id']?'selected':'' ?>><?= h($c['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Semestre *</label>
        <input type="number" name="semestre" min="1" max="12" class="form-control" required value="<?= h($_POST['semestre']) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Grupo *</label>
        <select name="grupo_id" class="form-select" required>
          <?php foreach ($grupos as $g): ?>
            <option value="<?= $g['id'] ?>" <?= $g['id']==$_POST['grupo_id']?'selected':'' ?>><?= h($g['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Correo</label>
        <input type="email" name="correo" class="form-control" value="<?= h($_POST['correo']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Teléfono</label>
        <input type="text" name="telefono" class="form-control" value="<?= h($_POST['telefono']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Tutor asignado *</label>
        <select name="tutor_id" class="form-select" required>
          <?php foreach ($tutores as $t): ?>
            <option value="<?= $t['id'] ?>" <?= $t['id']==$_POST['tutor_id']?'selected':'' ?>><?= h($t['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="mt-4">
      <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Guardar cambios</button>
      <a href="/estudiantes/ficha.php?id=<?= $id ?>" class="btn btn-outline-secondary">Cancelar</a>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
