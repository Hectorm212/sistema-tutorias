<?php
require_once __DIR__ . '/../includes/auth.php';
exigirLogin();
$tituloPagina = 'Reportes';
$db = getDB();

$estudiantes = $db->query('SELECT id, nombre, matricula FROM estudiantes ORDER BY nombre')->fetchAll();
$grupos      = $db->query('SELECT * FROM grupos ORDER BY nombre')->fetchAll();
$carreras    = $db->query('SELECT * FROM carreras ORDER BY nombre')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h3 class="fw-bold mb-4">Reportes</h3>

<div class="row g-3">
  <div class="col-md-4">
    <div class="card-metrica bg-white h-100">
      <h6 class="fw-bold"><i class="bi bi-person-lines-fill"></i> Reporte por estudiante</h6>
      <p class="text-muted small">Expediente académico completo, listo para imprimir o exportar a PDF.</p>
      <form method="get" action="/reportes/estudiante.php" target="_blank">
        <select name="id" class="form-select mb-2" required>
          <option value="">Selecciona estudiante...</option>
          <?php foreach ($estudiantes as $e): ?><option value="<?= $e['id'] ?>"><?= h($e['nombre']) ?> (<?= h($e['matricula']) ?>)</option><?php endforeach; ?>
        </select>
        <button class="btn btn-outline-primary w-100"><i class="bi bi-file-earmark-pdf"></i> Generar (PDF/imprimir)</button>
      </form>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card-metrica bg-white h-100">
      <h6 class="fw-bold"><i class="bi bi-people-fill"></i> Reporte por grupo</h6>
      <p class="text-muted small">Resumen de riesgo, promedio y asistencia de todo el grupo, exportable a Excel (CSV).</p>
      <form method="get" action="/reportes/exportar_excel.php">
        <input type="hidden" name="tipo" value="grupo">
        <select name="grupo_id" class="form-select mb-2" required>
          <option value="">Selecciona grupo...</option>
          <?php foreach ($grupos as $g): ?><option value="<?= $g['id'] ?>"><?= h($g['nombre']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-outline-success w-100"><i class="bi bi-file-earmark-excel"></i> Exportar a Excel (CSV)</button>
      </form>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card-metrica bg-white h-100">
      <h6 class="fw-bold"><i class="bi bi-mortarboard-fill"></i> Reporte por carrera</h6>
      <p class="text-muted small">Estadísticas generales y materias con mayor reprobación por carrera.</p>
      <form method="get" action="/reportes/exportar_excel.php">
        <input type="hidden" name="tipo" value="carrera">
        <select name="carrera_id" class="form-select mb-2" required>
          <option value="">Selecciona carrera...</option>
          <?php foreach ($carreras as $c): ?><option value="<?= $c['id'] ?>"><?= h($c['nombre']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-outline-success w-100"><i class="bi bi-file-earmark-excel"></i> Exportar a Excel (CSV)</button>
      </form>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
