<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
exigirRol(['administrador']);
$tituloPagina = 'Nuevo usuario';
$db = getDB();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf_token'] ?? '')) {
        $error = 'Formulario inválido.';
    } else {
        $nombre = trim($_POST['nombre']);
        $correo = trim($_POST['correo']);
        $rol = $_POST['rol'];
        $clave = $_POST['contrasena'];

        if ($nombre === '' || $correo === '' || strlen($clave) < 6) {
            $error = 'Verifica los campos; la contraseña debe tener al menos 6 caracteres.';
        } else {
            try {
                $hash = password_hash($clave, PASSWORD_DEFAULT);
                $stmt = $db->prepare('INSERT INTO usuarios (nombre, correo, contrasena, rol) VALUES (?,?,?,?)');
                $stmt->execute([$nombre, $correo, $hash, $rol]);
                $_SESSION['flash'] = ['tipo' => 'success', 'texto' => 'Usuario creado correctamente.'];
                header('Location: /usuarios/listar.php');
                exit;
            } catch (PDOException $e) {
                $error = str_contains($e->getMessage(), 'Duplicate') ? 'Ese correo ya está registrado.' : 'Error: ' . $e->getMessage();
            }
        }
    }
}
require_once __DIR__ . '/../includes/header.php';
?>
<h3 class="fw-bold mb-3">Nuevo usuario</h3>
<div class="card-metrica bg-white" style="max-width: 520px;">
  <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
    <div class="mb-3"><label class="form-label">Nombre *</label><input type="text" name="nombre" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">Correo *</label><input type="email" name="correo" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">Rol *</label>
      <select name="rol" class="form-select" required>
        <option value="tutor">Tutor</option>
        <option value="coordinador">Coordinador</option>
        <option value="administrador">Administrador</option>
      </select>
    </div>
    <div class="mb-3"><label class="form-label">Contraseña *</label><input type="password" name="contrasena" class="form-control" required minlength="6"></div>
    <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Crear usuario</button>
    <a href="/usuarios/listar.php" class="btn btn-outline-secondary">Cancelar</a>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
