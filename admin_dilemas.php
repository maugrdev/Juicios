<?php
// admin_dilemas.php - listado y CRUD mínimo de dilemas
session_start();
include('conexion.php');
if (!isset($_SESSION['usuario'])) { header('Location: index.php'); exit(); }

// Listar dilemas
// Comprobar existencia de la tabla `dilemas` para evitar fatal errors si no se han corrido migraciones
$dilemas = [];
$missing_tables = [];
$check = $conexion->query("SHOW TABLES LIKE 'dilemas'");
if (!$check || $check->num_rows === 0) {
  $missing_tables[] = 'dilemas';
} else {
  $stmt = $conexion->prepare("SELECT d.id, d.juicio_id, d.etapa_id, d.titulo, d.descripcion, j.titulo AS juicio_titulo FROM dilemas d LEFT JOIN juicios j ON d.juicio_id = j.id_juicio ORDER BY d.id DESC");
  if ($stmt) {
    $stmt->execute();
    $res = $stmt->get_result();
    $dilemas = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
  }
}
?>
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><title>Admin - Dilemas</title>
<link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="dashboard">
<div class="navbar glass"><h1>Administrar Dilemas</h1><div><a href="dashboard.php" class="btn">Volver</a><a href="admin_edit_dilema.php" class="btn-glow">➕ Nuevo dilema</a></div></div>
<div class="container">
  <div class="card glass">
    <h2>Dilemas</h2>
    <?php if (!empty($missing_tables)): ?>
      <div style="background:#2b2b2b; color:#fff; padding:12px; border-radius:6px;">
        <strong>Tablas faltantes:</strong> <?php echo htmlspecialchars(implode(', ', $missing_tables)); ?>.
        Ejecuta las migraciones o importa <code>db_migrations/003_sample_dilema.sql</code> y crea la tabla <code>dilemas</code> para usar el administrador.
      </div>
    <?php elseif (count($dilemas) === 0): ?>
      <p>No hay dilemas registrados.</p>
    <?php else: ?>
      <table style="width:100%; border-collapse:collapse;">
        <thead><tr><th>ID</th><th>Juicio</th><th>Título</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php foreach($dilemas as $d): ?>
          <tr>
            <td><?php echo intval($d['id']); ?></td>
            <td><?php echo htmlspecialchars($d['juicio_titulo'] ?? $d['juicio_id']); ?></td>
            <td><?php echo htmlspecialchars($d['titulo']); ?></td>
            <td>
              <a href="admin_edit_dilema.php?id=<?php echo intval($d['id']); ?>" class="btn">Editar</a>
              <a href="admin_edit_opcion.php?dilema_id=<?php echo intval($d['id']); ?>" class="btn-glow">Opciones</a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
</body>
</html>