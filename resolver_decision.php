<?php
include("conexion.php");
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

$id_etapa = intval($_GET['etapa_id'] ?? 0);

// Resolver el id del usuario: si en la sesión no hay `usuario_id`, buscamos
// por el nombre de usuario en la tabla `usuarios`. Si no existe, intentamos
// crear un registro mínimo en `usuarios` para mantener la integridad referencial.
$session_user = $_SESSION['usuario'] ?? null;
$usuario_id = null;
if (!empty($_SESSION['usuario_id'])) {
  $usuario_id = intval($_SESSION['usuario_id']);
} elseif ($session_user) {
  $stmtU = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE nombre = ? LIMIT 1");
  $stmtU->bind_param("s", $session_user);
  $stmtU->execute();
  $resU = $stmtU->get_result();
  if ($rowU = $resU->fetch_assoc()) {
    $usuario_id = intval($rowU['id_usuario']);
  }
  $stmtU->close();

  if (empty($usuario_id)) {
    // Intentar insertar un usuario mínimo; si falla, dejaremos usuario_id en null
    $stmtI = $conexion->prepare("INSERT INTO usuarios (nombre) VALUES (?)");
    if ($stmtI) {
      $stmtI->bind_param("s", $session_user);
      if ($stmtI->execute()) {
        $usuario_id = intval($conexion->insert_id);
      }
      $stmtI->close();
    }
  }
}

// Si no se pudo resolver un usuario válido, establecer 0 para forzar fallo controlado
// o mostrar un mensaje más claro al usuario en lugar del error de MySQL.
if (empty($usuario_id)) {
  $usuario_id = 0;
}

// Validar etapa
$stmt = $conexion->prepare("SELECT * FROM etapas_juicio WHERE id = ?");
$stmt->bind_param("i", $id_etapa);
$stmt->execute();
$res = $stmt->get_result();
$etapa = $res->fetch_assoc();
$stmt->close();

if (!$etapa) {
    echo "<div class='error'>Etapa no encontrada.</div>";
    exit();
}

// Procesar respuesta
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $opcion_id = intval($_POST['opcion'] ?? 0);

    // Aquí deberías validar contra una tabla de opciones/dilemas
    // Ejemplo simple: opción 1 es correcta
    $es_correcta = ($opcion_id == 1) ? 1 : 0;
    $puntos = $es_correcta ? 10 : 0;

    // Validar que tengamos un usuario válido (clave foránea)
    if (empty($usuario_id) || $usuario_id <= 0) {
      echo "<div class='error'>No se pudo identificar al usuario. Asegúrate de haber iniciado sesión correctamente.</div>";
      exit();
    }

    $stmt = $conexion->prepare("INSERT INTO decisiones (usuario_id, juicio_id, etapa_id, opcion_id, es_correcta, puntos_ganados) VALUES (?,?,?,?,?,?)");
    $stmt->bind_param("iiiiii", $usuario_id, $etapa['juicio_id'], $id_etapa, $opcion_id, $es_correcta, $puntos);
    $stmt->execute();
    $stmt->close();

    echo "<div class='card glass'><h2>Respuesta guardada</h2><p>Correcta: ".($es_correcta?'Sí':'No')."</p><p>Puntos ganados: $puntos</p><a href='decisiones.php?id_etapa=$id_etapa' class='btn'>Volver a decisiones</a></div>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Resolver dilema</title>
  <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="dashboard">

  <div class="navbar glass">
    <h1>Resolver dilema en etapa: <?php echo h($etapa['titulo']); ?></h1>
    <a href="decisiones.php?id_etapa=<?php echo $id_etapa; ?>" class="btn">Volver</a>
  </div>

  <div class="container">
    <div class="card glass">
      <h2>Planteamiento del dilema</h2>
      <p>Ejemplo: ¿Aceptar o rechazar la prueba presentada?</p>

      <form method="POST">
        <label><input type="radio" name="opcion" value="1" required> Aceptar prueba</label><br>
        <label><input type="radio" name="opcion" value="2"> Rechazar prueba</label><br><br>
        <button type="submit" class="btn">Enviar decisión</button>
      </form>
    </div>
  </div>

</body>
</html>