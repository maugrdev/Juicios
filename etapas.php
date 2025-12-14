<?php
include("conexion.php");
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

$id_juicio = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Si no viene id de juicio, mostramos un selector de juicios
if ($id_juicio <= 0) {
    $stmtJ = $conexion->prepare("SELECT id_juicio, titulo, tipo FROM juicios ORDER BY id_juicio DESC");
    $stmtJ->execute();
    $juicios = $stmtJ->get_result();
    $stmtJ->close();
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
      <meta charset="UTF-8">
      <title>Seleccionar juicio</title>
      <link rel="stylesheet" href="css/dashboard.css">
    </head>
    <body class="dashboard">
      <div class="navbar glass">
        <h1>Etapas del Juicio</h1>
        <div>
          <a href="dashboard.php" class="btn">Volver al Dashboard</a>
          <a href="decisiones.php?id_etapa=<?php echo intval($et['id']); ?>">Ver decisiones</a>
        </div>
      </div>
      <div class="container">
        <div class="card glass">
          <h2>Selecciona un juicio</h2>
          <?php if ($juicios && $juicios->num_rows > 0): ?>
            <?php while ($j = $juicios->fetch_assoc()): ?>
              <div class="fila-participante" style="justify-content:space-between;">
                <div>
                  <strong><?php echo h($j['titulo']); ?></strong>
                  <span class="rol" style="margin-left:8px;"><?php echo h($j['tipo']); ?></span>
                </div>
                <a class="btn" href="etapas.php?id=<?php echo intval($j['id_juicio']); ?>">Ver etapas</a>
              </div>
            <?php endwhile; ?>
          <?php else: ?>
            <p>No hay juicios registrados aún.</p>
            <a class="btn" href="nuevo_juicio.php">Crear juicio</a>
          <?php endif; ?>
        </div>
      </div>
    </body>
    </html>
    <?php
    exit();
}

// Validar que el juicio exista
$stmtJ = $conexion->prepare("SELECT id_juicio, titulo, tipo, descripcion FROM juicios WHERE id_juicio = ?");
$stmtJ->bind_param("i", $id_juicio);
$stmtJ->execute();
$resJ = $stmtJ->get_result();
$juicio = $resJ->fetch_assoc();
$stmtJ->close();

if (!$juicio) {
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
      <meta charset="UTF-8">
      <title>Juicio no encontrado</title>
      <link rel="stylesheet" href="css/dashboard.css">
    </head>
    <body class="dashboard">
      <div class="navbar glass">
        <h1>Etapas del Juicio</h1>
        <a href="etapas.php" class="btn">Seleccionar otro juicio</a>
      </div>
      <div class="container">
        <div class="card glass">
          <div class="error">Juicio no encontrado.</div>
          <p>El juicio con ID <?php echo intval($id_juicio); ?> no existe.</p>
          <a class="btn" href="juicios.php">Ver juicios</a>
        </div>
      </div>
    </body>
    </html>
    <?php
    exit();
}

// Obtener etapas del juicio usando juicio_id (según tu tabla)
$stmtE = $conexion->prepare("SELECT id, juicio_id, tipo, titulo, descripcion, orden, activa FROM etapas_juicio WHERE juicio_id = ? ORDER BY orden ASC");
$stmtE->bind_param("i", $id_juicio);
$stmtE->execute();
$etapas = $stmtE->get_result();
$stmtE->close();

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Etapas del Juicio</title>
  <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="dashboard">

  <div class="navbar glass">
    <h1>Etapas del Juicio: <?php echo h($juicio['titulo']); ?></h1>
    <div>
      <a href="juicios.php" class="btn">Volver a Juicios</a>
      <a href="dashboard.php" class="btn">Dashboard</a>
    </div>
  </div>

  <div class="container">
    <div class="card glass">
      <h2>Resumen del caso</h2>
      <p><strong>Tipo:</strong> <?php echo h($juicio['tipo']); ?></p>
      <p><strong>Descripción:</strong> <?php echo nl2br(h($juicio['descripcion'])); ?></p>
      <div style="margin-top:12px;">
        <a class="btn" href="nuevo_juicio.php?editar=<?php echo intval($juicio['id_juicio']); ?>">Editar juicio</a>
        <a class="btn" href="generar_etapas.php?id=<?php echo intval($juicio['id_juicio']); ?>">Generar etapas por defecto</a>
      </div>
    </div>

    <?php if ($etapas && $etapas->num_rows > 0): ?>
      <?php while ($et = $etapas->fetch_assoc()): ?>
        <div class="card glass">
          <h2>#<?php echo intval($et['orden']); ?> — <?php echo h($et['titulo']); ?></h2>
          <p><strong>Tipo de etapa:</strong> <?php echo h($et['tipo']); ?></p>
          <p><strong>Activa:</strong> <?php echo $et['activa'] ? 'Sí' : 'No'; ?></p>
          <p><?php echo nl2br(h($et['descripcion'])); ?></p>
          <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:10px;">
            <a class="btn" href="decisiones.php?id_etapa=<?php echo intval($et['id']); ?>">Ver decisiones</a>
            <a class="btn" href="crear_decision.php?id=<?php echo intval($juicio['id_juicio']); ?>&etapa=<?php echo intval($et['id']); ?>">Agregar dilema</a>
            <a class="btn" href="editar_etapa.php?id=<?php echo intval($et['id']); ?>">Editar etapa</a>
          </div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <div class="card glass">
        <h2>Sin etapas registradas</h2>
        <p>Este juicio aún no tiene etapas configuradas.</p>
        <a class="btn" href="generar_etapas.php?id=<?php echo intval($juicio['id_juicio']); ?>">Generar etapas automáticamente</a>
      </div>
    <?php endif; ?>
  </div>

</body>
</html>