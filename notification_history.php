<?php
session_start(); include('conexion.php'); if (!isset($_SESSION['usuario'])) { header('Location: index.php'); exit(); }
$usuario_id = intval($_SESSION['usuario_id'] ?? 0);
$notifications = [];
$missing_tables = [];

// Verificar existencia de tablas requeridas para no producir fatal errors si no se han corrido las migraciones
$checkUA = $conexion->query("SHOW TABLES LIKE 'user_logros'");
$checkA  = $conexion->query("SHOW TABLES LIKE 'logros'");
if (!$checkUA || !$checkA || $checkUA->num_rows === 0 || $checkA->num_rows === 0) {
  if (!$checkUA || $checkUA->num_rows === 0) $missing_tables[] = 'user_logros';
  if (!$checkA || $checkA->num_rows === 0) $missing_tables[] = 'logros';
} else {
  if ($usuario_id) {
    $stmt = $conexion->prepare("SELECT ul.fecha, l.titulo AS name, l.descripcion FROM user_logros ul JOIN logros l ON ul.logro_id = l.id WHERE ul.usuario_id = ? ORDER BY ul.fecha DESC");
    if ($stmt) {
      $stmt->bind_param('i', $usuario_id);
      $stmt->execute();
      $res = $stmt->get_result();
      while ($r = $res->fetch_assoc()) $notifications[] = $r;
      $stmt->close();
    }
  }
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Historial de logros</title><link rel="stylesheet" href="css/dashboard.css"></head>
<body class="dashboard">
<div class="navbar glass"><h1>Historial de Logros</h1><div><a href="dashboard.php" class="btn">Volver</a></div></div>
<div class="container"><div class="card glass"><h2>Últimos logros</h2>
<?php if(empty($notifications)): ?>
  <?php if(!empty($missing_tables)): ?>
    <p>No hay sistema de logros configurado. Ejecuta <code>seed_logros.php</code> o aplica las migraciones para crear las tablas <strong><?php echo htmlspecialchars(implode(', ', $missing_tables)); ?></strong>.</p>
  <?php else: ?>
    <p>No tienes logros todavía.</p>
  <?php endif; ?>
<?php else: ?>
  <ul>
  <?php foreach($notifications as $n): ?>
    <li><?php echo htmlspecialchars($n['name']); ?> - <?php echo htmlspecialchars($n['fecha']); ?><div style="color:#ccc"><?php echo htmlspecialchars($n['description']); ?></div></li>
  <?php endforeach; ?>
  </ul>
<?php endif; ?></div></div></body></html>