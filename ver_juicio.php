<?php
session_start();
include("conexion.php");

if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

$id = intval($_GET['id'] ?? 0);

// Consulta del juicio con JOIN a jueces (prepared)
$stmtJ = $conexion->prepare("SELECT j.*, q.nombre AS nombre_juez, q.especialidad FROM juicios j LEFT JOIN jueces q ON j.juez_id = q.id_juez WHERE j.id_juicio = ? LIMIT 1");
$stmtJ->bind_param('i', $id);
$stmtJ->execute();
$resJ = $stmtJ->get_result();
$juicio = $resJ->fetch_assoc();
$stmtJ->close();

if (!$juicio) {
  echo "Juicio no encontrado.";
  exit();
}

// Consulta de evidencias (prepared)
$stmtE = $conexion->prepare("SELECT * FROM evidencias WHERE id_juicio = ? ORDER BY fecha_subida DESC");
$stmtE->bind_param('i', $id);
$stmtE->execute();
$evidencias = $stmtE->get_result();
$stmtE->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Detalle del Juicio</title>
  <link rel="stylesheet" href="css/dashboard.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="dashboard">

  <!-- Encabezado -->
  <div class="navbar glass fade-in-top">
    <h1><i class="fas fa-gavel"></i> Detalle del Juicio</h1>
    <div>
      <a href="juicios.php" class="btn">⬅ Volver a juicios</a>
    </div>
  </div>

  <!-- Tarjeta principal -->
  <div class="card glass fade-in">
    <h2><?php echo $juicio['titulo']; ?></h2>
    <p><?php echo $juicio['descripcion']; ?></p>
    <p>📅 Fecha: <?php echo date("d/m/Y", strtotime($juicio['fecha'])); ?></p>
    <p>📌 Estado: <?php echo ucfirst($juicio['estado']); ?></p>
    <p>📁 Expediente: <?php echo $juicio['expediente']; ?></p>
    <p>🚦 Prioridad: <?php echo $juicio['prioridad']; ?></p>
    <p>⚖️ Juez: <?php echo $juicio['nombre_juez'] ?? 'Sin asignar'; ?> (<?php echo $juicio['especialidad'] ?? 'General'; ?>)</p>
    <p>🕒 Registrado: <?php echo $juicio['fecha_registro']; ?></p>
  </div>

  <!-- Sección de desarrollo -->
  <div class="container">

<!-- Participantes -->
<div class="card glass fade-in delay-2">
  <h2><i class="fas fa-users"></i> Participantes</h2>
  <div class="tabla-participantes">
    <?php
    $stmtP = $conexion->prepare("SELECT p.*, u.nombre FROM participantes_juicio p JOIN usuarios u ON p.id_usuario = u.id_usuario WHERE p.id_juicio = ? ORDER BY p.rol_en_juicio");
    $stmtP->bind_param('i', $id);
    $stmtP->execute();
    $participantes = $stmtP->get_result();
    $stmtP->close();
    if ($participantes->num_rows === 0) {
      echo "<p>No hay participantes registrados.</p>";
    } else {
      while ($p = $participantes->fetch_assoc()) {
        ?>
        <div class="fila-participante rol-<?php echo $p['rol_en_juicio']; ?>">
          <i class="fas 
            <?php 
              switch($p['rol_en_juicio']) {
                case 'juez': echo 'fa-gavel'; break;
                case 'abogado_defensor': echo 'fa-user-shield'; break;
                case 'abogado_acusador': echo 'fa-balance-scale'; break;
                case 'testigo': echo 'fa-eye'; break;
                case 'acusado': echo 'fa-user-slash'; break;
                default: echo 'fa-user';
              }
            ?>
          "></i>
          <strong><?php echo htmlspecialchars($p['nombre']); ?></strong>
          <span class="rol"><?php echo ucfirst(str_replace('_',' ', $p['rol_en_juicio'])); ?></span>
        </div>
        <?php
      }
    }
    ?>
  </div>
  <a href="agregar_participante.php?id=<?php echo $juicio['id_juicio']; ?>" class="btn-glow">➕ Agregar participante</a>
</div>

    <!-- Documentos / Evidencias -->
    <div class="card glass fade-in delay-2">
      <h2><i class="fas fa-file-image"></i> Evidencias</h2>
      <?php while ($e = $evidencias->fetch_assoc()): ?>
        <div style="margin-bottom: 15px;">
          <?php
            $archivo = $e['archivo'];
            $esImagen = preg_match('/\.(jpg|jpeg|png|gif)$/i', $archivo);
          ?>
          <?php if ($esImagen): ?>
            <img src="<?php echo $archivo; ?>" alt="Evidencia" style="max-width:200px; border-radius:10px;">
          <?php else: ?>
            <a href="<?php echo $archivo; ?>" target="_blank" class="btn">📄 Ver documento</a>
          <?php endif; ?>
          <p><?php echo $e['descripcion']; ?></p>
          <p>🕒 Subido: <?php echo $e['fecha_subida']; ?></p>
        </div>
      <?php endwhile; ?>
      <a href="agregar_documento.php?id=<?php echo $juicio['id_juicio']; ?>" class="btn-glow">📂 Subir nueva evidencia</a>
    </div>

    <!-- Seguimiento -->
    <div class="card glass fade-in delay-3">
      <h2><i class="fas fa-clipboard-list"></i> Seguimiento</h2>
      <p>Registra audiencias, resoluciones y avances del caso.</p>
      <a href="agregar_seguimiento.php?id=<?php echo $juicio['id_juicio']; ?>" class="btn-glow">📝 Añadir seguimiento</a>
    </div>

  </div>
<!-- botón para iniciar simulador -->
<a href="simulador.php?id=<?php echo $juicio['id_juicio']; ?>" class="btn-glow" style="margin-left:10px;">▶ Iniciar simulación</a>


</body>
</html>