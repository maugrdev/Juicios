<?php
include("conexion.php");
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

$id_etapa = intval($_GET['id_etapa'] ?? 0);

// Validar que la etapa exista
$stmt = $conexion->prepare("SELECT * FROM etapas_juicio WHERE id = ?");
$stmt->bind_param("i", $id_etapa);
$stmt->execute();
$res = $stmt->get_result();
$etapa = $res->fetch_assoc();
$stmt->close();

if (!$etapa) {
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
      <meta charset="UTF-8">
      <title>Etapa no encontrada</title>
      <link rel="stylesheet" href="css/dashboard.css">
    </head>
    <body class="dashboard">
      <div class="navbar glass">
        <h1>Decisiones</h1>
        <a href="dashboard.php" class="btn">Volver al Dashboard</a>
      </div>
      <div class="container">
        <div class="card glass">
          <div class="error">Etapa no encontrada o ID inválido.</div>
          <a href="etapas.php?id=<?php echo intval($_GET['juicio_id'] ?? 0); ?>" class="btn">Volver a etapas</a>
        </div>
      </div>
    </body>
    </html>
    <?php
    exit();
}

// Obtener decisiones de la tabla decisiones usando etapa_id
$stmtD = $conexion->prepare("SELECT * FROM decisiones WHERE etapa_id = ?");
$stmtD->bind_param("i", $id_etapa);
$stmtD->execute();
$decisiones = $stmtD->get_result();
$stmtD->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Decisiones legales</title>
  <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="dashboard">

  <div class="navbar glass">
    <h1>Decisiones en etapa: <?php echo h($etapa['titulo']); ?></h1>
    <a href="etapas.php?id=<?php echo intval($etapa['juicio_id']); ?>" class="btn">Volver a etapas</a>
  </div>

  <div class="container">
    <?php if ($decisiones && $decisiones->num_rows > 0): ?>
      <?php while ($d = $decisiones->fetch_assoc()): ?>
        <div class="card glass">
          <h2>Decisión #<?php echo intval($d['id']); ?></h2>
          <p><strong>Usuario ID:</strong> <?php echo intval($d['usuario_id']); ?></p>
          <p><strong>Opción elegida:</strong> <?php echo intval($d['opcion_id']); ?></p>
          <p><strong>Correcta:</strong> <?php echo $d['es_correcta'] ? 'Sí' : 'No'; ?></p>
          <p><strong>Puntos ganados:</strong> <?php echo intval($d['puntos_ganados']); ?></p>
          <p><strong>Fecha:</strong> <?php echo h($d['fecha']); ?></p>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <div class="card glass">
        <h2>No hay decisiones registradas en esta etapa.</h2>
        <p>Haz clic en el botón para resolver un dilema.</p>
        <a href="resolver_decision.php?etapa_id=<?php echo $id_etapa; ?>" class="btn">Resolver dilema</a>
      </div>
    <?php endif; ?>
  </div>

</body>
</html>