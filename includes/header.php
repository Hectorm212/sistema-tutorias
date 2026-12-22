<?php
require_once __DIR__ . '/auth.php';
exigirLogin();
$u = usuarioActual();
$paginaActual = basename($_SERVER['SCRIPT_NAME']);
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($tituloPagina) ? h($tituloPagina) . ' · ' : '' ?>Seguimiento Académico</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="/assets/css/estilos.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primario">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="/dashboard.php"><i class="bi bi-mortarboard-fill me-2"></i>Seguimiento Tutorías</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link <?= $paginaActual==='dashboard.php'?'active':'' ?>" href="/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="/estudiantes/listar.php"><i class="bi bi-people"></i> Estudiantes</a></li>
        <li class="nav-item"><a class="nav-link" href="/tutorias/listar.php"><i class="bi bi-chat-dots"></i> Tutorías</a></li>
        <li class="nav-item"><a class="nav-link" href="/actividades/listar.php"><i class="bi bi-list-check"></i> Actividades</a></li>
        <li class="nav-item"><a class="nav-link" href="/alertas/listar.php"><i class="bi bi-exclamation-triangle"></i> Alertas</a></li>
        <li class="nav-item"><a class="nav-link" href="/reportes/index.php"><i class="bi bi-file-earmark-bar-graph"></i> Reportes</a></li>
        <?php if (esAdministrador() || esCoordinador()): ?>
        <li class="nav-item"><a class="nav-link" href="/usuarios/listar.php"><i class="bi bi-person-gear"></i> Usuarios</a></li>
        <?php endif; ?>
      </ul>
      <span class="navbar-text text-white-50 me-3">
        <?= h($u['nombre']) ?> · <span class="badge bg-light text-dark text-capitalize"><?= h($u['rol']) ?></span>
      </span>
      <a href="/logout.php" class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-right"></i> Salir</a>
    </div>
  </div>
</nav>
<main class="container-fluid py-4 px-4">
<?php if (!empty($_SESSION['flash'])): ?>
  <div class="alert alert-<?= h($_SESSION['flash']['tipo']) ?> alert-dismissible fade show">
    <?= h($_SESSION['flash']['texto']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
