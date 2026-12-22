<?php
require_once __DIR__ . '/../includes/auth.php';
exigirRol(['administrador', 'coordinador']);
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare('DELETE FROM estudiantes WHERE id = ?');
$stmt->execute([$id]);
$_SESSION['flash'] = ['tipo' => 'success', 'texto' => 'Estudiante eliminado.'];
header('Location: /estudiantes/listar.php');
exit;
