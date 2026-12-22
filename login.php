<?php
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['usuario_id'])) {
    header('Location: /dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf_token'] ?? '')) {
        $error = 'Sesión de formulario inválida. Intenta de nuevo.';
    } else {
        $correo = trim($_POST['correo'] ?? '');
        $clave  = $_POST['contrasena'] ?? '';

        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM usuarios WHERE correo = ? AND activo = 1');
        $stmt->execute([$correo]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($clave, $usuario['contrasena'])) {
            session_regenerate_id(true);
            $_SESSION['usuario_id']     = $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];
            $_SESSION['usuario_rol']    = $usuario['rol'];
            header('Location: /dashboard.php');
            exit;
        }
        $error = 'Correo o contraseña incorrectos.';
    }
}
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Iniciar sesión · Seguimiento Académico</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="/assets/css/estilos.css" rel="stylesheet">
</head>
<body class="login-wrap">
  <div class="card login-card shadow-lg p-4">
    <div class="card-body">
      <h4 class="text-center fw-bold mb-1">Seguimiento Académico</h4>
      <p class="text-center text-muted mb-4">Panel de Tutores</p>
      <?php if ($error): ?>
        <div class="alert alert-danger py-2"><?= h($error) ?></div>
      <?php endif; ?>
      <form method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
        <div class="mb-3">
          <label class="form-label">Correo</label>
          <input type="email" name="correo" class="form-control" required autofocus>
        </div>
        <div class="mb-3">
          <label class="form-label">Contraseña</label>
          <input type="password" name="contrasena" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Iniciar sesión</button>
      </form>
      <p class="text-muted small mt-3 mb-0 text-center">
        Demo: admin@tutorias.edu / tutor@tutorias.edu · contraseña <code>admin123</code>
      </p>
    </div>
  </div>
</body>
</html>
