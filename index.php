<?php
include("conexion.php");
session_start();

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['usuario']);
    $pass = $_POST['contrasena'];

    $sql = "SELECT * FROM login WHERE usuario = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
      $row = $resultado->fetch_assoc();

      $authenticated = false;
      // Primero intentar password_verify (para hashes nuevos)
      if (password_verify($pass, $row['contrasena'])) {
        $authenticated = true;
      } else {
        // Compatibilidad con hashes antiguos SHA-256
        if (hash('sha256', $pass) === $row['contrasena']) {
          $authenticated = true;
          // Actualizar al hash fuerte
          $newHash = password_hash($pass, PASSWORD_DEFAULT);
          $up = $conexion->prepare("UPDATE login SET contrasena = ? WHERE usuario = ?");
          if ($up) {
            $up->bind_param("ss", $newHash, $user);
            $up->execute();
            $up->close();
          }
        }
      }

      if ($authenticated) {
        $_SESSION['usuario'] = $user;

        // Asegurar que exista un registro en `usuarios` y guardar su id en la sesión
        $stmtU = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE nombre = ? LIMIT 1");
        $stmtU->bind_param("s", $user);
        $stmtU->execute();
        $resU = $stmtU->get_result();
        if ($rowU = $resU->fetch_assoc()) {
          $_SESSION['usuario_id'] = intval($rowU['id_usuario']);
        } else {
          // Insertar registro mínimo en usuarios
          $stmtI = $conexion->prepare("INSERT INTO usuarios (nombre) VALUES (?)");
          if ($stmtI) {
            $stmtI->bind_param("s", $user);
            if ($stmtI->execute()) {
              $_SESSION['usuario_id'] = intval($conexion->insert_id);
            }
            $stmtI->close();
          }
        }
        $stmtU->close();

        header("Location: dashboard.php");
        exit();
      } else {
        $error = "Usuario o contraseña incorrectos.";
      }
    } else {
      $error = "Usuario o contraseña incorrectos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Login</title>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="login">

  <video autoplay muted loop id="video-fondo">
    <source src="images/lf.mp4" type="video/mp4">
    Tu navegador no soporta video HTML5.
  </video>

  <form class="glass-container" method="POST">
    <h2>Iniciar sesión</h2>

    <?php if (!empty($error)): ?>
      <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="input-group">
      <input type="text" name="usuario" required placeholder="Usuario">
      <i class="fas fa-user"></i>
    </div>

    <div class="input-group">
      <input type="password" name="contrasena" required placeholder="Contraseña">
      <i class="fas fa-lock"></i>
    </div>

    <div class="options">
      <label class="checkbox">
        <input type="checkbox" name="recordarme">
        <span>Recordarme</span>
      </label>
      <!-- Aquí cambiamos el enlace -->
      <a href="registro.php" class="register">Registrar usuario</a>
    </div>

    <button type="submit" name="login">Entrar</button>
  </form>

</body>
</html>