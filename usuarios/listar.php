<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
exigirRol(['administrador', 'coordinador']);
$tituloPagina = 'Usuarios';
$db = getDB();

$usuarios = $db->query('SELECT * FROM usuarios ORDER BY rol, nombre')->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="fw-bold mb-0">Usuarios del sistema</h3>
  <?php if (esAdministrador()): ?>
    <a href="/usuarios/agregar.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo usuario</a>
  <?php endif; ?>
</div>
<div class="card-metrica bg-white p-0">
  <table class="table table-hover tabla-hover-sombra mb-0">
    <thead class="table-light"><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th></tr></thead>
    <tbody>
      <?php foreach ($usuarios as $us): ?>
        <tr>
          <td><?= h($us['nombre']) ?></td>
          <td><?= h($us['correo']) ?></td>
          <td class="text-capitalize"><?= h($us['rol']) ?></td>
          <td><?= $us['activo'] ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-secondary">Inactivo</span>' ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
