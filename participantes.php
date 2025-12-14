<?php
// participantes.php - lista todos los participantes en todos los juicios
session_start(); include('conexion.php'); if (!isset($_SESSION['usuario'])) { header('Location:index.php'); exit(); }

$sql = "SELECT p.id_participacion, p.id_juicio, p.id_usuario, p.rol_en_juicio, u.nombre AS usuario_nombre, j.titulo AS juicio_titulo FROM participantes_juicio p LEFT JOIN usuarios u ON p.id_usuario = u.id_usuario LEFT JOIN juicios j ON p.id_juicio = j.id_juicio ORDER BY j.id_juicio DESC, p.rol_en_juicio";
$stmt = $conexion->prepare($sql);
$stmt->execute();
$res = $stmt->get_result();
$rows = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Participantes</title><link rel="stylesheet" href="css/dashboard.css"></head>
<body class="dashboard">
<div class="navbar glass"><h1>Participantes registrados</h1><div><a href="dashboard.php" class="btn">Volver</a><a href="agregar_participante.php" class="btn-glow">➕ Agregar participante</a></div></div>
<div class="container"><div class="card glass">
  <?php if(empty($rows)): ?><p>No hay participantes registrados.</p><?php else: ?>
    <table style="width:100%; border-collapse:collapse;"><thead><tr><th>Juicio</th><th>Usuario</th><th>Rol</th></tr></thead><tbody>
    <?php foreach($rows as $r): ?>
      <tr>
        <td><?php echo htmlspecialchars($r['juicio_titulo'] ?? $r['id_juicio']); ?></td>
        <td><?php echo htmlspecialchars($r['usuario_nombre'] ?? $r['id_usuario']); ?></td>
        <td><?php echo htmlspecialchars($r['rol_en_juicio']); ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table>
  <?php endif; ?>
</div></div>
</body></html>