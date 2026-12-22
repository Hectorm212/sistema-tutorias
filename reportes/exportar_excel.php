<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
exigirLogin();
$db = getDB();

$tipo = $_GET['tipo'] ?? '';
$filas = [];
$nombreArchivo = 'reporte.csv';

if ($tipo === 'grupo') {
    $grupoId = (int)($_GET['grupo_id'] ?? 0);
    $stmt = $db->prepare('SELECT e.* FROM estudiantes e WHERE grupo_id = ? ORDER BY nombre');
    $stmt->execute([$grupoId]);
    $estudiantes = $stmt->fetchAll();
    $nombreArchivo = 'reporte_grupo_' . $grupoId . '.csv';
    foreach ($estudiantes as $e) {
        $filas[] = [
            $e['matricula'], $e['nombre'], $e['semestre'],
            promedioGeneral($db, $e['id']),
            porcentajeAsistencia($db, $e['id']) . '%',
            materiasReprobadas($db, $e['id']),
            strtoupper(calcularIndiceRiesgo($db, $e['id'])),
        ];
    }
} elseif ($tipo === 'carrera') {
    $carreraId = (int)($_GET['carrera_id'] ?? 0);
    $stmt = $db->prepare('SELECT e.* FROM estudiantes e WHERE carrera_id = ? ORDER BY nombre');
    $stmt->execute([$carreraId]);
    $estudiantes = $stmt->fetchAll();
    $nombreArchivo = 'reporte_carrera_' . $carreraId . '.csv';
    foreach ($estudiantes as $e) {
        $filas[] = [
            $e['matricula'], $e['nombre'], $e['semestre'],
            promedioGeneral($db, $e['id']),
            porcentajeAsistencia($db, $e['id']) . '%',
            materiasReprobadas($db, $e['id']),
            strtoupper(calcularIndiceRiesgo($db, $e['id'])),
        ];
    }
} else {
    die('Tipo de reporte no válido.');
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');

$salida = fopen('php://output', 'w');
fputs($salida, "\xEF\xBB\xBF"); // BOM para acentos correctos en Excel
fputcsv($salida, ['Matrícula', 'Nombre', 'Semestre', 'Promedio', 'Asistencia', 'Materias reprobadas', 'Índice de riesgo']);
foreach ($filas as $fila) {
    fputcsv($salida, $fila);
}
fclose($salida);
exit;
