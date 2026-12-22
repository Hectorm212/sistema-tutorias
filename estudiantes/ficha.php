<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
exigirLogin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare('SELECT e.*, c.nombre AS carrera, g.nombre AS grupo, ut.nombre AS tutor
                       FROM estudiantes e
                       JOIN carreras c ON c.id = e.carrera_id
                       JOIN grupos g ON g.id = e.grupo_id
                       JOIN usuarios ut ON ut.id = e.tutor_id
                       WHERE e.id = ?');
$stmt->execute([$id]);
$estudiante = $stmt->fetch();
if (!$estudiante) { http_response_code(404); die('Estudiante no encontrado.'); }

// Recalcular riesgo al abrir la ficha (mantiene el semáforo actualizado)
actualizarRiesgoYAlertas($db, $id);
$estudiante['indice_riesgo'] = calcularIndiceRiesgo($db, $id);

$tituloPagina = $estudiante['nombre'];

$stmt = $db->prepare('SELECT c.*, m.nombre AS materia, p.nombre AS periodo
                       FROM calificaciones c JOIN materias m ON m.id = c.materia_id
                       JOIN periodos p ON p.id = c.periodo_id
                       WHERE c.estudiante_id = ? ORDER BY c.fecha DESC');
$stmt->execute([$id]);
$calificaciones = $stmt->fetchAll();

$asistenciaPct = porcentajeAsistencia($db, $id);
$promedio      = promedioGeneral($db, $id);
$reprobadas    = materiasReprobadas($db, $id);

$stmt = $db->prepare('SELECT * FROM tutorias WHERE estudiante_id = ? ORDER BY fecha DESC LIMIT 10');
$stmt->execute([$id]);
$tutorias = $stmt->fetchAll();

$stmt = $db->prepare("SELECT * FROM actividades WHERE estudiante_id = ? ORDER BY fecha_limite ASC LIMIT 10");
$stmt->execute([$id]);
$actividades = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
  <div>
    <h3 class="fw-bold mb-1"><?= h($estudiante['nombre']) ?>
      <span class="badge <?= claseSemaforo($estudiante['indice_riesgo']) ?> align-middle"><?= etiquetaSemaforo($estudiante['indice_riesgo']) ?></span>
    </h3>
    <p class="text-muted mb-0">
      Matrícula <?= h($estudiante['matricula']) ?> · <?= h($estudiante['carrera']) ?> ·
      Semestre <?= (int)$estudiante['semestre'] ?> · Grupo <?= h($estudiante['grupo']) ?> · Tutor: <?= h($estudiante['tutor']) ?>
    </p>
  </div>
  <div>
    <a href="/estudiantes/editar.php?id=<?= $id ?>" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Editar</a>
    <a href="/tutorias/agregar.php?estudiante_id=<?= $id ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Registrar tutoría</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="card-metrica bg-white"><div class="etiqueta">Promedio general</div><div class="valor"><?= $promedio ?></div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card-metrica bg-white"><div class="etiqueta">Asistencia</div><div class="valor"><?= $asistenciaPct ?>%</div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card-metrica bg-white"><div class="etiqueta">Materias reprobadas</div><div class="valor text-danger"><?= $reprobadas ?></div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card-metrica bg-white"><div class="etiqueta">Correo / Tel.</div><div class="small mt-2"><?= h($estudiante['correo']) ?><br><?= h($estudiante['telefono']) ?></div></div>
  </div>
</div>

<ul class="nav nav-tabs" id="fichaTabs">
  <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-calif">Calificaciones</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-tutorias">Tutorías</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-actividades">Actividades</button></li>
</ul>
<div class="tab-content bg-white p-3 border border-top-0 rounded-bottom mb-4">
  <div class="tab-pane fade show active" id="tab-calif">
    <div class="d-flex justify-content-end mb-2">
      <a href="/calificaciones/agregar.php?estudiante_id=<?= $id ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Registrar calificación</a>
    </div>
    <table class="table table-sm mb-0">
      <thead><tr><th>Materia</th><th>Periodo</th><th>Calificación</th><th>Fecha</th></tr></thead>
      <tbody>
        <?php if (!$calificaciones): ?><tr><td colspan="4" class="text-muted text-center py-3">Sin calificaciones registradas.</td></tr><?php endif; ?>
        <?php foreach ($calificaciones as $c): ?>
          <tr class="<?= $c['calificacion'] < 6 ? 'table-danger' : '' ?>">
            <td><?= h($c['materia']) ?></td>
            <td><?= h($c['periodo']) ?></td>
            <td><?= h((string)$c['calificacion']) ?></td>
            <td><?= h($c['fecha']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="tab-pane fade" id="tab-tutorias">
    <table class="table table-sm mb-0">
      <thead><tr><th>Fecha</th><th>Motivo</th><th>Acuerdos</th><th>Compromisos</th></tr></thead>
      <tbody>
        <?php if (!$tutorias): ?><tr><td colspan="4" class="text-muted text-center py-3">Sin tutorías registradas.</td></tr><?php endif; ?>
        <?php foreach ($tutorias as $t): ?>
          <tr>
            <td><?= h(date('d/m/Y H:i', strtotime($t['fecha']))) ?></td>
            <td><?= h($t['motivo']) ?></td>
            <td><?= h($t['acuerdos']) ?></td>
            <td><?= h($t['compromisos']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="tab-pane fade" id="tab-actividades">
    <div class="d-flex justify-content-end mb-2">
      <a href="/actividades/agregar.php?estudiante_id=<?= $id ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Nueva actividad</a>
    </div>
    <table class="table table-sm mb-0">
      <thead><tr><th>Tipo</th><th>Descripción</th><th>Fecha límite</th><th>Estado</th></tr></thead>
      <tbody>
        <?php if (!$actividades): ?><tr><td colspan="4" class="text-muted text-center py-3">Sin actividades registradas.</td></tr><?php endif; ?>
        <?php foreach ($actividades as $a): ?>
          <tr>
            <td class="text-capitalize"><?= h($a['tipo']) ?></td>
            <td><?= h($a['descripcion']) ?></td>
            <td><?= h($a['fecha_limite']) ?></td>
            <td><span class="badge bg-<?= $a['estado']==='completada'?'success':($a['estado']==='vencida'?'danger':'secondary') ?>"><?= h($a['estado']) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
