<?php
require_once __DIR__ . '/../includes/auth.php';
exigirRol(['administrador', 'coordinador', 'tutor']);
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("UPDATE actividades SET estado = 'completada' WHERE id = ?");
$stmt->execute([$id]);
$_SESSION['flash'] = ['tipo' => 'success', 'texto' => 'Actividad marcada como completada.'];
header('Location: /actividades/listar.php');
exit;
