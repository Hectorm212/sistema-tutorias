<?php
require_once __DIR__ . '/../includes/auth.php';
exigirLogin();
$tituloPagina = 'Notificaciones';
$db = getDB();
$u  = usuarioActual();

if (($_GET['accion'] ?? '') === 'leer' && !empty($_GET['id'])) {
    $stmt = $db->prepare('UPDATE notificaciones SET leida = 1 WHERE id = ? AND usuario_id = ?');
    $stmt->execute([(int)$_GET['id'], $u['id']]);
    header('Location: /notificaciones/listar.php');
    exit;
}

$stmt = $db->prepare('SELECT * FROM notificaciones WHERE usuario_id = ? ORDER BY leida ASC, fecha DESC LIMIT 100');
$stmt->execute([$u['id']]);
$notificaciones = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h3 class="fw-bold mb-3">Notificaciones</h3>
<div class="card-metrica bg-white p-0">
  <ul class="list-group list-group-flush">
    <?php if (!$notificaciones): ?>
      <li class="list-group-item text-muted text-center py-4">No tienes notificaciones.</li>
    <?php endif; ?>
    <?php foreach ($notificaciones as $n): ?>
      <li class="list-group-item d-flex justify-content-between align-items-center <?= $n['leida'] ? 'text-muted' : 'fw-semibold' ?>">
        <span><?= h($n['mensaje']) ?> <small class="text-muted d-block"><?= h(date('d/m/Y H:i', strtotime($n['fecha']))) ?></small></span>
        <?php if (!$n['leida']): ?>
          <a href="?accion=leer&id=<?= $n['id'] ?>" class="btn btn-sm btn-outline-secondary">Marcar leída</a>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
