<?php
session_start();
include("conexion.php");

// Aceptar tanto 'id' como 'id_juicio' como parámetro de URL
$id_juicio = intval($_GET['id'] ?? $_GET['id_juicio'] ?? $_POST['id_juicio'] ?? 0);

// Obtener usuarios disponibles (prepared)
$stmtU = $conexion->prepare("SELECT id_usuario, nombre FROM usuarios ORDER BY nombre ASC");
$stmtU->execute();
$usuarios = $stmtU->get_result();
$stmtU->close();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_usuario = intval($_POST['id_usuario']);
    $rol = $_POST['rol_en_juicio'];

    $stmt = $conexion->prepare("INSERT INTO participantes_juicio (id_juicio, id_usuario, rol_en_juicio) VALUES (?,?,?)");
    if ($stmt) {
      $stmt->bind_param('iis', $id_juicio, $id_usuario, $rol);
      $stmt->execute();
      $stmt->close();
    }

    header("Location: ver_juicio.php?id=$id_juicio");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Agregar participante</title>
  <link rel="stylesheet" href="css/dashboard.css">
  <link rel="stylesheet" href="css/participante.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="dashboard">

  <div class="form-participante glass">
    <h2><i class="fas fa-user-plus"></i> Agregar participante</h2>
    <form method="POST">
      <label><i class="fas fa-user"></i> Usuario</label>
      <select name="id_usuario" required>
        <option value="">Seleccione usuario</option>
        <?php while ($u = $usuarios->fetch_assoc()): ?>
          <option value="<?php echo $u['id_usuario']; ?>">
            <?php echo $u['nombre']; ?>
          </option>
        <?php endwhile; ?>
      </select>

      <label><i class="fas fa-user-tag"></i> Rol en juicio</label>
      <select name="rol_en_juicio" required>
        <option value="">Seleccione rol</option>
        <option value="juez">Juez</option>
        <option value="abogado_defensor">Abogado defensor</option>
        <option value="abogado_acusador">Abogado acusador</option>
        <option value="testigo">Testigo</option>
        <option value="acusado">Acusado</option>
      </select>

      <label><i class="fas fa-align-left"></i> Descripción</label>
      <textarea name="descripcion" placeholder="Detalles adicionales del participante..."></textarea>

      <button type="submit"><i class="fas fa-save"></i> Guardar</button>
    </form>
  </div>

</body>
</html>