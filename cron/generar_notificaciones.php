<?php
/**
 * Ejecutar diariamente vía cron, por ejemplo:
 *   0 7 * * * php /ruta/al/proyecto/cron/generar_notificaciones.php
 *
 * Genera notificaciones internas (tabla `notificaciones`) para cada tutor:
 *  - Recordatorio de tutorías programadas para mañana.
 *  - Recordatorio de actividades (asesorías/tareas/reuniones) próximas a vencer.
 *  - Aviso de alertas académicas pendientes sin atender.
 */
require_once __DIR__ . '/../config/db.php';
$db = getDB();

function notificar(PDO $db, int $usuarioId, string $mensaje): void {
    $stmt = $db->prepare('SELECT id FROM notificaciones WHERE usuario_id = ? AND mensaje = ? AND DATE(fecha) = CURDATE()');
    $stmt->execute([$usuarioId, $mensaje]);
    if ($stmt->fetch()) return; // evita duplicados el mismo día
    $stmt = $db->prepare('INSERT INTO notificaciones (usuario_id, mensaje) VALUES (?, ?)');
    $stmt->execute([$usuarioId, $mensaje]);
}

// 1) Tutorías programadas para mañana
$stmt = $db->query("SELECT t.tutor_id, e.nombre AS alumno, t.fecha FROM tutorias t
                     JOIN estudiantes e ON e.id = t.estudiante_id
                     WHERE DATE(t.fecha) = CURDATE() + INTERVAL 1 DAY");
foreach ($stmt->fetchAll() as $t) {
    notificar($db, (int)$t['tutor_id'], "Recordatorio: tutoría mañana con {$t['alumno']} a las " . date('H:i', strtotime($t['fecha'])));
}

// 2) Actividades próximas a vencer (en los próximos 2 días)
$stmt = $db->query("SELECT ac.tutor_id, ac.descripcion, e.nombre AS alumno, ac.fecha_limite FROM actividades ac
                     JOIN estudiantes e ON e.id = ac.estudiante_id
                     WHERE ac.estado = 'pendiente' AND ac.fecha_limite BETWEEN CURDATE() AND (CURDATE() + INTERVAL 2 DAY)");
foreach ($stmt->fetchAll() as $a) {
    notificar($db, (int)$a['tutor_id'], "Actividad próxima a vencer ({$a['fecha_limite']}): {$a['descripcion']} - {$a['alumno']}");
}

// 3) Alertas académicas sin atender, agrupadas por tutor del estudiante
$stmt = $db->query("SELECT e.tutor_id, e.nombre AS alumno, al.mensaje FROM alertas al
                     JOIN estudiantes e ON e.id = al.estudiante_id
                     WHERE al.atendida = 0");
foreach ($stmt->fetchAll() as $al) {
    notificar($db, (int)$al['tutor_id'], "Alerta pendiente de {$al['alumno']}: {$al['mensaje']}");
}

echo "Notificaciones generadas: " . date('Y-m-d H:i:s') . PHP_EOL;
