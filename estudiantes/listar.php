<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
exigirLogin();
$tituloPagina = 'Estudiantes';
$db = getDB();
$u  = usuarioActual();

$busqueda = trim($_GET['q'] ?? '');
$condiciones = [];
$params = [];

if (esTutor()) {
    $condiciones[] = 'e.tutor_id = ?';
    $params[] = $u['id'];
}
if ($busqueda !== '') {
    $condiciones[] = '(e.nombre LIKE ? OR e.matricula LIKE ?)';
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
}
$where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';

$stmt = $db->prepare("SELECT e.*, c.nombre AS carrera, g.nombre AS grupo, ut.nombre AS tutor
                       FROM estudiantes e
                       JOIN carreras c ON c.id = e.carrera_id
                       JOIN grupos g ON g.id = e.grupo_id
                       JOIN usuarios ut ON ut.id = e.tutor_id
                       $where
                       ORDER BY e.nombre");
$stmt->execute($params);
$estudiantes = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="fw-bold mb-0">Gestión de Estudiantes</h3>
  <a href="/estudiantes/agregar.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo estudiante</a>
</div>

<form method="get" class="row g-2 mb-3">
  <div class="col-md-4">
    <input type="text" name="q" class="form-control" placeholder="Buscar por nombre o matrícula..." value="<?= h($busqueda) ?>">
  </div>
  <div class="col-auto">
    <button class="btn btn-outline-secondary"><i class="bi bi-search"></i> Buscar</button>
  </div>
</form>

<div class="card-metrica bg-white p-0">
  <div class="table-responsive">
    <table class="table table-hover tabla-hover-sombra mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th>Matrícula</th><th>Nombre</th><th>Carrera</th><th>Semestre</th><th>Grupo</th>
          <th>Tutor</th><th>Riesgo</th><th class="text-end">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$estudiantes): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">No se encontraron estudiantes.</td></tr>
        <?php endif; ?>
        <?php foreach ($estudiantes as $e): ?>
          <tr>
            <td><?= h($e['matricula']) ?></td>
            <td><a href="/estudiantes/ficha.php?id=<?= (int)$e['id'] ?>"><?= h($e['nombre']) ?></a></td>
            <td><?= h($e['carrera']) ?></td>
            <td><?= (int)$e['semestre'] ?></td>
            <td><?= h($e['grupo']) ?></td>
            <td><?= h($e['tutor']) ?></td>
            <td><span class="badge <?= claseSemaforo($e['indice_riesgo']) ?>"><?= etiquetaSemaforo($e['indice_riesgo']) ?></span></td>
            <td class="text-end">
              <a href="/estudiantes/ficha.php?id=<?= (int)$e['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
              <a href="/estudiantes/editar.php?id=<?= (int)$e['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
              <a href="/estudiantes/eliminar.php?id=<?= (int)$e['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Eliminar este estudiante y todos sus registros asociados?');"><i class="bi bi-trash"></i></a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
