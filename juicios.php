<?php
session_start();
include("conexion.php");

if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

// Filtros
$buscar = $_GET['buscar'] ?? '';
$estado = $_GET['estado'] ?? '';

// Consulta principal con JOIN a jueces (prepared statement)
$likeBusca = "%$buscar%";
$baseSql = "SELECT j.*, q.nombre AS nombre_juez, q.especialidad FROM juicios j LEFT JOIN jueces q ON j.juez_id = q.id_juez WHERE (j.titulo LIKE ? OR j.expediente LIKE ?)";
if ($estado) {
  $baseSql .= " AND j.estado = ?";
  $stmt = $conexion->prepare($baseSql . " ORDER BY j.fecha DESC");
  $stmt->bind_param('sss', $likeBusca, $likeBusca, $estado);
} else {
  $stmt = $conexion->prepare($baseSql . " ORDER BY j.fecha DESC");
  $stmt->bind_param('ss', $likeBusca, $likeBusca);
}
$stmt->execute();
$juicios = $stmt->get_result();
$stmt->close();

// Estadísticas (prepared)
$total = 0; $pendientes = 0; $en_proceso = 0; $finalizados = 0;
$stmtTotal = $conexion->prepare("SELECT COUNT(*) AS total FROM juicios");
if ($stmtTotal) {
  $stmtTotal->execute();
  $resT = $stmtTotal->get_result();
  if ($r = $resT->fetch_assoc()) $total = intval($r['total']);
  $stmtTotal->close();
}

$stmtS = $conexion->prepare("SELECT COUNT(*) AS total FROM juicios WHERE estado = ?");
if ($stmtS) {
  $estadoVal = 'pendiente'; $stmtS->bind_param('s', $estadoVal); $stmtS->execute(); $pendientes = $stmtS->get_result()->fetch_assoc()['total'];
  $estadoVal = 'en_proceso'; $stmtS->bind_param('s', $estadoVal); $stmtS->execute(); $en_proceso = $stmtS->get_result()->fetch_assoc()['total'];
  $estadoVal = 'finalizado'; $stmtS->bind_param('s', $estadoVal); $stmtS->execute(); $finalizados = $stmtS->get_result()->fetch_assoc()['total'];
  $stmtS->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Juicios Registrados</title>
  <link rel="stylesheet" href="css/dashboard.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="dashboard">

  <!-- Encabezado -->
  <div class="navbar glass fade-in-top">
    <h1><i class="fas fa-scale-balanced"></i> Juicios Registrados</h1>
    <div>
      <a href="dashboard.php" class="btn">Volver al panel</a>
      <a href="nuevo_juicio.php" class="btn-glow">➕ Nuevo juicio</a>
    </div>
  </div>

  <!-- Estadísticas -->
  <div class="stats glass fade-in delay-1">
    <p>Total juicios: <?php echo $total; ?></p>
    <p>Pendientes: <?php echo $pendientes; ?></p>
    <p>En proceso: <?php echo $en_proceso; ?></p>
    <p>Finalizados: <?php echo $finalizados; ?></p>
  </div>

  <!-- Buscador -->
  <form class="glass buscador fade-in delay-2" method="GET" action="juicios.php">
    <input type="text" name="buscar" placeholder="Buscar por título o expediente" value="<?php echo htmlspecialchars($buscar); ?>">
    <select name="estado">
      <option value="">Todos los estados</option>
      <option value="pendiente" <?php if ($estado == 'pendiente') echo 'selected'; ?>>Pendiente</option>
      <option value="en_proceso" <?php if ($estado == 'en_proceso') echo 'selected'; ?>>En proceso</option>
      <option value="finalizado" <?php if ($estado == 'finalizado') echo 'selected'; ?>>Finalizado</option>
    </select>
    <button type="submit"><i class="fas fa-search"></i> Filtrar</button>
  </form>

  <!-- Tarjetas de juicio -->
  <div class="container">
    <?php while ($j = $juicios->fetch_assoc()): ?>
      <div class="card glass fade-in">
        <h2><i class="fas fa-gavel"></i> <?php echo $j['titulo']; ?></h2>
        <p><?php echo $j['descripcion']; ?></p>
        <p>📅 Fecha: <?php echo date("d/m/Y", strtotime($j['fecha'])); ?></p>
        <p>📌 Estado: <?php echo ucfirst($j['estado']); ?></p>
        <p>📁 Expediente: <?php echo $j['expediente']; ?></p>
        <p>⚖️ Juez: <?php echo $j['nombre_juez'] ?? 'Sin asignar'; ?> (<?php echo $j['especialidad'] ?? 'General'; ?>)</p>
        <p>🚦 Prioridad: <?php echo $j['prioridad']; ?></p>
        <div style="margin-top: 10px;">
          <a href="ver_juicio.php?id=<?php echo $j['id_juicio']; ?>" class="btn-glow">Ver detalles</a>
        </div>
      </div>
    <?php endwhile; ?>
  </div>

</body>
</html>
