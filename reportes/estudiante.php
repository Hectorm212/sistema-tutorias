<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
exigirLogin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare('SELECT e.*, c.nombre AS carrera, g.nombre AS grupo, ut.nombre AS tutor
                       FROM estudiantes e JOIN carreras c ON c.id=e.carrera_id
                       JOIN grupos g ON g.id=e.grupo_id JOIN usuarios ut ON ut.id=e.tutor_id
                       WHERE e.id = ?');
$stmt->execute([$id]);
$estudiante = $stmt->fetch();
if (!$estudiante) { http_response_code(404); die('Estudiante no encontrado.'); }

$stmt = $db->prepare('SELECT c.*, m.nombre AS materia, p.nombre AS periodo FROM calificaciones c
                       JOIN materias m ON m.id=c.materia_id JOIN periodos p ON p.id=c.periodo_id
                       WHERE c.estudiante_id=? ORDER BY c.fecha');
$stmt->execute([$id]);
$calificaciones = $stmt->fetchAll();

$stmt = $db->prepare('SELECT * FROM tutorias WHERE estudiante_id=? ORDER BY fecha DESC');
$stmt->execute([$id]);
$tutorias = $stmt->fetchAll();

$asistencia = porcentajeAsistencia($db, $id);
$promedio = promedioGeneral($db, $id);
$reprobadas = materiasReprobadas($db, $id);
$riesgo = calcularIndiceRiesgo($db, $id);
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Reporte · <?= h($estudiante['nombre']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  body { padding: 2rem; }
  @media print { .no-imprimir { display: none; } }
</style>
</head>
<body>
<div class="no-imprimir mb-3 text-end">
  <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir / Guardar como PDF</button>
</div>
<h3 class="fw-bold">Reporte académico individual</h3>
<hr>
<table class="table table-borderless mb-4">
  <tr><th style="width:180px">Nombre</th><td><?= h($estudiante['nombre']) ?></td>
      <th style="width:120px">Matrícula</th><td><?= h($estudiante['matricula']) ?></td></tr>
  <tr><th>Carrera</th><td><?= h($estudiante['carrera']) ?></td>
      <th>Semestre</th><td><?= (int)$estudiante['semestre'] ?></td></tr>
  <tr><th>Grupo</th><td><?= h($estudiante['grupo']) ?></td>
      <th>Tutor</th><td><?= h($estudiante['tutor']) ?></td></tr>
  <tr><th>Promedio general</th><td><?= $promedio ?></td>
      <th>Asistencia</th><td><?= $asistencia ?>%</td></tr>
  <tr><th>Materias reprobadas</th><td><?= $reprobadas ?></td>
      <th>Índice de riesgo</th><td class="text-uppercase fw-bold"><?= h($riesgo) ?></td></tr>
</table>

<h5 class="fw-bold">Calificaciones</h5>
<table class="table table-sm table-bordered mb-4">
  <thead><tr><th>Materia</th><th>Periodo</th><th>Calificación</th><th>Fecha</th></tr></thead>
  <tbody>
    <?php foreach ($calificaciones as $c): ?>
      <tr><td><?= h($c['materia']) ?></td><td><?= h($c['periodo']) ?></td><td><?= h((string)$c['calificacion']) ?></td><td><?= h($c['fecha']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$calificaciones): ?><tr><td colspan="4" class="text-center text-muted">Sin registros</td></tr><?php endif; ?>
  </tbody>
</table>

<h5 class="fw-bold">Historial de tutorías</h5>
<table class="table table-sm table-bordered">
  <thead><tr><th>Fecha</th><th>Motivo</th><th>Acuerdos</th><th>Compromisos</th></tr></thead>
  <tbody>
    <?php foreach ($tutorias as $t): ?>
      <tr><td><?= h(date('d/m/Y', strtotime($t['fecha']))) ?></td><td><?= h($t['motivo']) ?></td><td><?= h($t['acuerdos']) ?></td><td><?= h($t['compromisos']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$tutorias): ?><tr><td colspan="4" class="text-center text-muted">Sin registros</td></tr><?php endif; ?>
  </tbody>
</table>
<p class="text-muted small mt-4">Generado el <?= date('d/m/Y H:i') ?></p>
</body>
</html>
