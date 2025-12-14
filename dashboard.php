<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}
include("conexion.php");

// Obtener puntos totales y logros del usuario
$usuario_id = $_SESSION['usuario_id'] ?? 0;
$user_total_points = 0;
$user_achievements = [];
if ($usuario_id) {
  // Calcular puntos (si existe la tabla decisiones)
  $hasDecisions = ($conexion->query("SHOW TABLES LIKE 'decisiones'") && $conexion->query("SHOW TABLES LIKE 'decisiones'")->num_rows > 0);
  if ($hasDecisions) {
    $stmtTP = $conexion->prepare("SELECT COALESCE(SUM(puntos_ganados),0) AS total FROM decisiones WHERE usuario_id = ?");
    if ($stmtTP) {
      $stmtTP->bind_param('i', $usuario_id);
      $stmtTP->execute();
      $resTP = $stmtTP->get_result();
      if ($r = $resTP->fetch_assoc()) { $user_total_points = intval($r['total']); }
      $stmtTP->close();
    }
  }

  // Obtener logros del usuario solo si las tablas existen
  $hasAchievements = ($conexion->query("SHOW TABLES LIKE 'achievements'") && $conexion->query("SHOW TABLES LIKE 'achievements'")->num_rows > 0);
  $hasUserAchievements = ($conexion->query("SHOW TABLES LIKE 'user_achievements'") && $conexion->query("SHOW TABLES LIKE 'user_achievements'")->num_rows > 0);

  if ($hasAchievements && $hasUserAchievements) {
    $stmtUA = $conexion->prepare("SELECT ua.achievement_id, a.name, a.description, a.icon, ua.fecha FROM user_achievements ua JOIN achievements a ON ua.achievement_id = a.id WHERE ua.usuario_id = ? ORDER BY ua.fecha DESC");
    if ($stmtUA) {
      $stmtUA->bind_param('i', $usuario_id);
      $stmtUA->execute();
      $resUA = $stmtUA->get_result();
      while ($aa = $resUA->fetch_assoc()) {
        $user_achievements[] = $aa;
      }
      $stmtUA->close();
    }
  }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Simulador de Juicios - Dashboard</title>
  <link rel="stylesheet" href="css/dashboard.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="dashboard">

  <!-- Barra superior -->
  <div class="navbar glass fade-in-top">
    <h1><i class="fas fa-scale-balanced"></i> Simulador de Juicios</h1>
    <div>
      <span>Bienvenido, <?php echo $_SESSION['usuario']; ?> 🎉</span>
      <a href="logout.php" class="btn">Cerrar sesión</a>
    </div>
  </div>

  <!-- Contenido principal -->
  <div class="container">

    <!-- Juicios disponibles -->
    <div class="card glass fade-in">
      <h2><i class="fas fa-gavel"></i> Juicios disponibles</h2>
      <p>Aquí podrás ver los juicios registrados en el sistema.</p>
      <a href="juicios.php" class="btn">Ver juicios</a>
    </div>

    <!-- Puntuación y logros del usuario -->
    <div class="card glass fade-in delay-1">
      <h2><i class="fas fa-star"></i> Tu puntuación</h2>
      <p><strong>Puntos totales:</strong> <?php echo $user_total_points; ?></p>
      <?php if (count($user_achievements) > 0): ?>
        <h3>Logros obtenidos</h3>
        <ul>
          <?php foreach ($user_achievements as $ach): ?>
            <li>
              <?php if (!empty($ach['icon'])): ?><img src="<?php echo htmlspecialchars($ach['icon']); ?>" alt="icon" style="width:24px; vertical-align:middle;"> <?php endif; ?>
              <strong><?php echo htmlspecialchars($ach['name']); ?></strong>
              <em style="color:#aaa; margin-left:6px; font-size:0.9em;">(<?php echo htmlspecialchars($ach['fecha']); ?>)</em>
              <div style="font-size:0.95em; color:#ddd"><?php echo htmlspecialchars($ach['description']); ?></div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p>Aún no tienes logros. Resuelve dilemas para ganar puntos y desbloquear logros.</p>
      <?php endif; ?>
    </div>

    <!-- Nuevo juicio -->
    <div class="card glass fade-in delay-1">
      <h2><i class="fas fa-balance-scale"></i> Nuevo juicio</h2>
      <p>Registra un nuevo caso para simular.</p>
      <a href="nuevo_juicio.php" class="btn">Crear juicio</a>
    </div>

    <!-- Participantes -->
    <div class="card glass fade-in delay-2">
      <h2><i class="fas fa-users"></i> Participantes</h2>
      <p>Gestiona jueces, abogados, testigos y acusados.</p>
      <a href="participantes.php" class="btn">Ver participantes</a>
    </div>

    <!-- Etapas del juicio -->
    <div class="card glass fade-in delay-3">
      <h2><i class="fas fa-layer-group"></i> Etapas del juicio</h2>
      <p>Consulta y gestiona las fases procesales de cada caso.</p>
      <a href="etapas.php" class="btn">Ver etapas</a>
    </div>

    <!-- Decisiones legales -->
    <div class="card glass fade-in delay-4">
      <h2><i class="fas fa-comments"></i> Decisiones legales</h2>
      <p>Resuelve dilemas jurídicos interactivos por etapa.</p>
      <a href="decisiones.php" class="btn">Simular audiencia</a>
    </div>

      <!-- Dilemas recientes -->
      <div class="card glass fade-in delay-4">
        <h2><i class="fas fa-lightbulb"></i> Dilemas recientes</h2>
        <?php
          // Mostrar últimos dilemas si la tabla existe
          $dilemas_list = [];
          $checkD = $conexion->query("SHOW TABLES LIKE 'dilemas'");
          $checkO = $conexion->query("SHOW TABLES LIKE 'opciones'");
          if ($checkD && $checkD->num_rows > 0 && $checkO && $checkO->num_rows > 0) {
            $stmtD = $conexion->prepare("SELECT d.id, d.titulo AS dilema_titulo, j.titulo AS juicio_titulo, e.titulo AS etapa_titulo FROM dilemas d LEFT JOIN juicios j ON d.juicio_id = j.id_juicio LEFT JOIN etapas_juicio e ON d.etapa_id = e.id ORDER BY d.id DESC LIMIT 6");
            if ($stmtD) {
              $stmtD->execute();
              $dilemas_list = $stmtD->get_result()->fetch_all(MYSQLI_ASSOC);
              $stmtD->close();
            }
          }
        ?>
        <?php if (empty($dilemas_list)): ?>
          <p>No hay dilemas configurados todavía. Puedes crear uno desde el administrador.</p>
          <a href="admin_dilemas.php" class="btn">Administrar dilemas</a>
        <?php else: ?>
          <ul>
            <?php foreach ($dilemas_list as $dd): ?>
              <li style="margin-bottom:8px;">
                <strong><?php echo htmlspecialchars($dd['dilema_titulo']); ?></strong>
                <div style="color:#bbb; font-size:0.95em;">Juicio: <?php echo htmlspecialchars($dd['juicio_titulo'] ?? '—'); ?> · Etapa: <?php echo htmlspecialchars($dd['etapa_titulo'] ?? '—'); ?></div>
                <div style="margin-top:6px;"><a href="admin_edit_dilema.php?id=<?php echo intval($dd['id']); ?>" class="btn">Editar</a> <a href="admin_edit_opcion.php?dilema_id=<?php echo intval($dd['id']); ?>" class="btn-glow">Opciones</a></div>
              </li>
            <?php endforeach; ?>
          </ul>
          <a href="admin_dilemas.php" class="btn">Ver todos los dilemas</a>
        <?php endif; ?>
      </div>

    <!-- Documentos generados -->
    <div class="card glass fade-in delay-5">
      <h2><i class="fas fa-file-alt"></i> Documentos generados</h2>
      <p>Consulta demandas, escritos y fallos simulados.</p>
      <a href="generate_document.php" class="btn">Generador de documentos</a>
    </div>

    <!-- Puntuación y logros (historial) -->
    <div class="card glass fade-in delay-6">
      <h2><i class="fas fa-star"></i> Historial de logros</h2>
      <p>Revisa los logros que has obtenido y su justificación.</p>
      <a href="notification_history.php" class="btn">Ver historial</a>
    </div>

    <!-- Crear participante directo -->
    <div class="card glass fade-in delay-7">
      <h2><i class="fas fa-user-plus"></i> Crear participante</h2>
      <p>Registra un nuevo usuario con rol legal asignado.</p>
      <a href="registro.php" class="btn">Registrar usuario</a>
    </div>

  </div>
</body>
</html>