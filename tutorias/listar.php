<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
exigirLogin();
$tituloPagina = 'Tutorías';
$db = getDB();
$u  = usuarioActual();

$filtro = esTutor() ? 'WHERE t.tutor_id = ?' : '';
$params = esTutor() ? [$u['id']] : [];

$stmt = $db->prepare("SELECT t.*, e.nombre AS alumno, ut.nombre AS tutor
                       FROM tutorias t
                       JOIN estudiantes e ON e.id = t.estudiante_id
                       JOIN usuarios ut ON ut.id = t.tutor_id
                       $filtro ORDER BY t.fecha DESC LIMIT 100");
$stmt->execute($params);
$tutorias = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="fw-bold mb-0">Registro de Tutorías</h3>
  <a href="/tutorias/agregar.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nueva tutoría</a>
</div>
<div class="card-metrica bg-white p-0">
  <div class="table-responsive">
    <table class="table table-hover tabla-hover-sombra mb-0">
      <thead class="table-light"><tr><th>Fecha</th><th>Alumno</th><th>Tutor</th><th>Motivo</th><th>Acuerdos</th><th>Compromisos</th></tr></thead>
      <tbody>
        <?php if (!$tutorias): ?><tr><td colspan="6" class="text-center text-muted py-4">Aún no hay tutorías registradas.</td></tr><?php endif; ?>
        <?php foreach ($tutorias as $t): ?>
          <tr>
            <td><?= h(date('d/m/Y H:i', strtotime($t['fecha']))) ?></td>
            <td><?= h($t['alumno']) ?></td>
            <td><?= h($t['tutor']) ?></td>
            <td><?= h($t['motivo']) ?></td>
            <td><?= h($t['acuerdos']) ?></td>
            <td><?= h($t['compromisos']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
