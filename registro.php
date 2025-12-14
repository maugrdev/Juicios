<?php
include("conexion.php");
session_start();

$mensaje = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['usuario']);
    $pass = $_POST['contrasena'];
    $pass_hash = password_hash($pass, PASSWORD_DEFAULT);

    // Verificar si ya existe
    $sql = "SELECT * FROM login WHERE usuario = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
      $mensaje = "El usuario ya existe.";
    } else {
      $sql = "INSERT INTO login (usuario, contrasena) VALUES (?, ?)";
      $stmt = $conexion->prepare($sql);
      $stmt->bind_param("ss", $user, $pass_hash);
      if ($stmt->execute()) {
        // Asegurar registro en tabla `usuarios` para mantener integridad con el resto del sistema
        $stmtU = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE nombre = ? LIMIT 1");
        $stmtU->bind_param("s", $user);
        $stmtU->execute();
        $resU = $stmtU->get_result();
        if (!$resU->fetch_assoc()) {
          $stmtI = $conexion->prepare("INSERT INTO usuarios (nombre) VALUES (?)");
          if ($stmtI) {
            $stmtI->bind_param("s", $user);
            $stmtI->execute();
            $stmtI->close();
          }
        }
        $stmtU->close();

        $mensaje = "Usuario registrado correctamente. Ahora puedes iniciar sesión.";
      } else {
        $mensaje = "Error al registrar usuario.";
      }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Registro</title>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="login">

  <video autoplay muted loop id="video-fondo">
    <source src="images/lf.mp4" type="video/mp4">
    Tu navegador no soporta video HTML5.
  </video>

  <form class="glass-container" method="POST">
    <h2>Registrar usuario</h2>

    <?php if (!empty($mensaje)): ?>
      <div class="error"><?php echo $mensaje; ?></div>
    <?php endif; ?>

    <div class="input-group">
      <input type="text" name="usuario" required placeholder="Usuario">
      <i class="fas fa-user-plus"></i>
    </div>

    <div class="input-group">
      <input type="password" name="contrasena" required placeholder="Contraseña">
      <i class="fas fa-key"></i>
    </div>

    <button type="submit" name="registro">Registrar</button>
    <div class="options">
      <a href="index.php" class="forgot">Volver al login</a>
    </div>
  </form>

</body>
</html>