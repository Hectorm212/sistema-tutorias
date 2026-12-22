<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
exigirLogin();
$tituloPagina = 'Dashboard';
$db = getDB();
$u  = usuarioActual();

// Filtro: un tutor solo ve a sus alumnos asignados; admin/coordinador ven todo
$filtroTutor = '';
$params = [];
if (esTutor()) {
    $filtroTutor = 'WHERE tutor_id = ?';
    $params[] = $u['id'];
}

$stmt = $db->prepare("SELECT COUNT(*) AS n FROM estudiantes $filtroTutor");
$stmt->execute($params);
$totalAlumnos = (int)$stmt->fetch()['n'];

$stmt = $db->prepare("SELECT COUNT(*) AS n FROM estudiantes " . ($filtroTutor ? "$filtroTutor AND" : "WHERE") . " indice_riesgo = 'rojo'");
$stmt->execute($params);
$alumnosRiesgo = (int)$stmt->fetch()['n'];

$stmt = $db->prepare("SELECT AVG(c.calificacion) AS prom FROM calificaciones c
                       JOIN estudiantes e ON e.id = c.estudiante_id $filtroTutor");
$stmt->execute($params);
$promedioGral = round((float)($stmt->fetch()['prom'] ?? 0), 1);

$stmt = $db->prepare("SELECT AVG(a.asistio)*100 AS asis FROM asistencias a
                       JOIN estudiantes e ON e.id = a.estudiante_id $filtroTutor");
$stmt->execute($params);
$asistenciaProm = round((float)($stmt->fetch()['asis'] ?? 0), 1);

$stmt = $db->prepare("SELECT COUNT(*) AS n FROM actividades ac
                       JOIN estudiantes e ON e.id = ac.estudiante_id
                       " . ($filtroTutor ? str_replace('tutor_id','e.tutor_id',$filtroTutor) . " AND" : "WHERE") . " ac.estado = 'pendiente' AND ac.fecha_limite >= CURDATE()");
$stmt->execute($params);
$proximasActividades = (int)$stmt->fetch()['n'];

$stmt = $db->prepare("SELECT COUNT(*) AS n FROM alertas al
                       JOIN estudiantes e ON e.id = al.estudiante_id
                       " . ($filtroTutor ? "$filtroTutor AND" : "WHERE") . " al.atendida = 0");
$stmt->execute($params);
$alertasActivas = (int)$stmt->fetch()['n'];

// Distribución de semáforo de riesgo
$stmt = $db->prepare("SELECT indice_riesgo, COUNT(*) n FROM estudiantes $filtroTutor GROUP BY indice_riesgo");
$stmt->execute($params);
$distribucionRiesgo = ['verde'=>0,'amarillo'=>0,'rojo'=>0];
foreach ($stmt->fetchAll() as $r) { $distribucionRiesgo[$r['indice_riesgo']] = (int)$r['n']; }

// Materias con mayor índice de reprobación (top 5)
$stmt = $db->prepare("SELECT m.nombre, COUNT(*) reprobados
                       FROM calificaciones c
                       JOIN materias m ON m.id = c.materia_id
                       JOIN estudiantes e ON e.id = c.estudiante_id
                       " . ($filtroTutor ? "$filtroTutor AND" : "WHERE") . " c.calificacion < 6.0
                       GROUP BY m.id ORDER BY reprobados DESC LIMIT 5");
$stmt->execute($params);
$materiasReprobacion = $stmt->fetchAll();

// Próximas tutorías (7 días)
$stmt = $db->prepare("SELECT t.*, e.nombre AS alumno FROM tutorias t
                       JOIN estudiantes e ON e.id = t.estudiante_id
                       " . ($filtroTutor ? str_replace('tutor_id','t.tutor_id',$filtroTutor) . " AND" : "WHERE") . "
                       t.fecha BETWEEN NOW() AND (NOW() + INTERVAL 7 DAY)
                       ORDER BY t.fecha ASC LIMIT 6");
$stmt->execute($params);
$proximasTutorias = $stmt->fetchAll();

// Alertas recientes sin atender
$stmt = $db->prepare("SELECT al.*, e.nombre AS alumno FROM alertas al
                       JOIN estudiantes e ON e.id = al.estudiante_id
                       " . ($filtroTutor ? "$filtroTutor AND" : "WHERE") . " al.atendida = 0
                       ORDER BY al.fecha DESC LIMIT 6");
$stmt->execute($params);
$alertasRecientes = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <h3 class="fw-bold mb-0">Dashboard Principal</h3>
  <span class="text-muted small">Hola, <?= h($u['nombre']) ?></span>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-lg-2">
    <div class="card-metrica bg-white">
      <div class="etiqueta">Alumnos asignados</div>
      <div class="valor text-primary"><?= $totalAlumnos ?></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-lg-2">
    <div class="card-metrica bg-white">
      <div class="etiqueta">Alumnos en riesgo</div>
      <div class="valor text-danger"><?= $alumnosRiesgo ?></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-lg-2">
    <div class="card-metrica bg-white">
      <div class="etiqueta">Promedio general</div>
      <div class="valor"><?= $promedioGral ?></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-lg-2">
    <div class="card-metrica bg-white">
      <div class="etiqueta">Asistencia promedio</div>
      <div class="valor"><?= $asistenciaProm ?>%</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-lg-2">
    <div class="card-metrica bg-white">
      <div class="etiqueta">Próximas tutorías</div>
      <div class="valor text-info"><?= count($proximasTutorias) ?></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-lg-2">
    <div class="card-metrica bg-white">
      <div class="etiqueta">Alertas activas</div>
      <div class="valor text-warning"><?= $alertasActivas ?></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-4">
    <div class="card-metrica bg-white">
      <h6 class="fw-bold mb-3">Semáforo de riesgo</h6>
      <canvas id="graficaRiesgo" height="220"></canvas>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card-metrica bg-white">
      <h6 class="fw-bold mb-3">Materias con mayor índice de reprobación</h6>
      <canvas id="graficaMaterias" height="220"></canvas>
    </div>
  </div>
  <div class="col-lg-3">
    <div class="card-metrica bg-white">
      <h6 class="fw-bold mb-3"><i class="bi bi-exclamation-triangle text-warning"></i> Alertas recientes</h6>
      <?php if (!$alertasRecientes): ?>
        <p class="text-muted small mb-0">Sin alertas pendientes.</p>
      <?php else: ?>
        <ul class="list-unstyled small mb-0">
          <?php foreach ($alertasRecientes as $al): ?>
            <li class="mb-2 pb-2 border-bottom">
              <strong><?= h($al['alumno']) ?></strong><br>
              <span class="text-muted"><?= h($al['mensaje']) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
        <a href="/alertas/listar.php" class="small">Ver todas →</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="card-metrica bg-white">
  <h6 class="fw-bold mb-3"><i class="bi bi-calendar-event text-info"></i> Próximas tutorías (7 días)</h6>
  <?php if (!$proximasTutorias): ?>
    <p class="text-muted small mb-0">No hay tutorías programadas en los próximos 7 días.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-sm tabla-hover-sombra">
        <thead><tr><th>Fecha</th><th>Alumno</th><th>Motivo</th></tr></thead>
        <tbody>
          <?php foreach ($proximasTutorias as $t): ?>
            <tr>
              <td><?= h(date('d/m/Y H:i', strtotime($t['fecha']))) ?></td>
              <td><?= h($t['alumno']) ?></td>
              <td><?= h($t['motivo']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('graficaRiesgo'), {
  type: 'doughnut',
  data: {
    labels: ['Bajo (verde)', 'Medio (amarillo)', 'Alto (rojo)'],
    datasets: [{
      data: [<?= $distribucionRiesgo['verde'] ?>, <?= $distribucionRiesgo['amarillo'] ?>, <?= $distribucionRiesgo['rojo'] ?>],
      backgroundColor: ['#2a9d8f', '#f4a340', '#e63946']
    }]
  },
  options: { plugins: { legend: { position: 'bottom' } } }
});

new Chart(document.getElementById('graficaMaterias'), {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_column($materiasReprobacion, 'nombre'), JSON_UNESCAPED_UNICODE) ?>,
    datasets: [{
      label: 'Alumnos reprobados',
      data: <?= json_encode(array_map('intval', array_column($materiasReprobacion, 'reprobados'))) ?>,
      backgroundColor: '#457b9d'
    }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
