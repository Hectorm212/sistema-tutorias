<?php
require_once __DIR__ . '/../config/db.php';

/**
 * Calcula el % de asistencia de un estudiante.
 */
function porcentajeAsistencia(PDO $db, int $estudianteId): float {
    $stmt = $db->prepare(
        'SELECT
            SUM(asistio = 1) AS presentes,
            COUNT(*) AS total
         FROM asistencias WHERE estudiante_id = ?'
    );
    $stmt->execute([$estudianteId]);
    $row = $stmt->fetch();
    if (!$row || (int)$row['total'] === 0) return 100.0; // sin registros aún
    return round(((int)$row['presentes'] / (int)$row['total']) * 100, 1);
}

/**
 * Calcula el promedio general de calificaciones de un estudiante.
 */
function promedioGeneral(PDO $db, int $estudianteId): float {
    $stmt = $db->prepare('SELECT AVG(calificacion) AS promedio FROM calificaciones WHERE estudiante_id = ?');
    $stmt->execute([$estudianteId]);
    $row = $stmt->fetch();
    return $row && $row['promedio'] !== null ? round((float)$row['promedio'], 1) : 0.0;
}

/**
 * Cuenta materias reprobadas (calificación < 6.0) en el período activo.
 */
function materiasReprobadas(PDO $db, int $estudianteId): int {
    $stmt = $db->prepare('SELECT COUNT(*) AS n FROM calificaciones WHERE estudiante_id = ? AND calificacion < 6.0');
    $stmt->execute([$estudianteId]);
    return (int)$stmt->fetch()['n'];
}

/**
 * Reglas de negocio del índice de riesgo (semáforo):
 *   ROJO    -> asistencia < 70% OR promedio < 6.0 OR >=2 materias reprobadas
 *   AMARILLO-> asistencia < 85% OR promedio < 7.0 OR 1 materia reprobada
 *   VERDE   -> en cualquier otro caso
 * Ajustable según los criterios institucionales.
 */
function calcularIndiceRiesgo(PDO $db, int $estudianteId): string {
    $asistencia = porcentajeAsistencia($db, $estudianteId);
    $promedio   = promedioGeneral($db, $estudianteId);
    $reprobadas = materiasReprobadas($db, $estudianteId);

    if ($asistencia < 70 || $promedio < 6.0 || $reprobadas >= 2) {
        return 'rojo';
    }
    if ($asistencia < 85 || $promedio < 7.0 || $reprobadas === 1) {
        return 'amarillo';
    }
    return 'verde';
}

/**
 * Recalcula y guarda el índice de riesgo de un estudiante,
 * y genera alertas automáticas si corresponde.
 */
function actualizarRiesgoYAlertas(PDO $db, int $estudianteId): string {
    $nivel = calcularIndiceRiesgo($db, $estudianteId);

    $stmt = $db->prepare('UPDATE estudiantes SET indice_riesgo = ? WHERE id = ?');
    $stmt->execute([$nivel, $estudianteId]);

    $asistencia = porcentajeAsistencia($db, $estudianteId);
    $promedio   = promedioGeneral($db, $estudianteId);
    $reprobadas = materiasReprobadas($db, $estudianteId);

    if ($asistencia < 70) {
        crearAlerta($db, $estudianteId, 'asistencia', "Asistencia baja: {$asistencia}%");
    }
    if ($promedio > 0 && $promedio < 6.0) {
        crearAlerta($db, $estudianteId, 'calificacion', "Promedio general bajo: {$promedio}");
    }
    if ($reprobadas >= 2) {
        crearAlerta($db, $estudianteId, 'reprobacion', "Múltiples materias reprobadas: {$reprobadas}");
    }

    // Inactividad: sin tutorías registradas en los últimos 30 días
    $stmt = $db->prepare(
        'SELECT MAX(fecha) AS ultima FROM tutorias WHERE estudiante_id = ?'
    );
    $stmt->execute([$estudianteId]);
    $ultima = $stmt->fetch()['ultima'];
    if ($ultima === null || strtotime($ultima) < strtotime('-30 days')) {
        crearAlerta($db, $estudianteId, 'inactividad', 'Sin actividades ni tutorías en los últimos 30 días');
    }

    return $nivel;
}

/**
 * Crea una alerta evitando duplicados del mismo tipo aún no atendidos
 * generados en las últimas 24 horas (para no saturar el listado).
 */
function crearAlerta(PDO $db, int $estudianteId, string $tipo, string $mensaje): void {
    $stmt = $db->prepare(
        'SELECT id FROM alertas
         WHERE estudiante_id = ? AND tipo = ? AND atendida = 0
           AND fecha >= (NOW() - INTERVAL 1 DAY)'
    );
    $stmt->execute([$estudianteId, $tipo]);
    if ($stmt->fetch()) return; // ya existe una alerta reciente equivalente

    $stmt = $db->prepare('INSERT INTO alertas (estudiante_id, tipo, mensaje) VALUES (?, ?, ?)');
    $stmt->execute([$estudianteId, $tipo, $mensaje]);
}

/** Clase CSS de Bootstrap para cada nivel de riesgo. */
function claseSemaforo(string $nivel): string {
    return match ($nivel) {
        'rojo'     => 'bg-danger',
        'amarillo' => 'bg-warning text-dark',
        default    => 'bg-success',
    };
}

function etiquetaSemaforo(string $nivel): string {
    return match ($nivel) {
        'rojo'     => 'Riesgo alto',
        'amarillo' => 'Riesgo medio',
        default    => 'Riesgo bajo',
    };
}

/** Sanitiza salida para HTML. */
function h(?string $texto): string {
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}
