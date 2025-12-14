<?php
session_start();
include("conexion.php");

$id_juicio = $_GET['id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $titulo = $_POST['titulo'];
    $descripcion = $_POST['descripcion'];

    // Carpeta de destino
    $carpeta = "uploads/";
    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0777, true);
    }

    $nombreOriginal = basename($_FILES["archivo"]["name"]);
    $extension = pathinfo($nombreOriginal, PATHINFO_EXTENSION);
    $nombreFinal = time() . "_" . preg_replace("/[^a-zA-Z0-9_\.-]/", "", $nombreOriginal);
    $ruta = $carpeta . $nombreFinal;

    if (move_uploaded_file($_FILES["archivo"]["tmp_name"], $ruta)) {
        $mime = mime_content_type($ruta);
        $tipo = (strpos($mime, "image") !== false) ? "imagen" : "documento";

      $stmt = $conexion->prepare("INSERT INTO evidencias (id_juicio, titulo, descripcion, archivo, tipo) VALUES (?,?,?,?,?)");
      if ($stmt) {
        $stmt->bind_param('issss', $id_juicio, $titulo, $descripcion, $ruta, $tipo);
        $stmt->execute();
        $stmt->close();
      }

        header("Location: ver_juicio.php?id=$id_juicio");
        exit();
    } else {
        $error = "Error al subir el archivo.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Subir evidencia</title>
  <link rel="stylesheet" href="css/dashboard.css">
  <link rel="stylesheet" href="css/evidencia.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="dashboard">

  <div class="form-evidencia glass">
    <h2><i class="fas fa-folder-open"></i> Subir evidencia</h2>
    <?php if (isset($error)): ?>
      <p style="color: red;"><?php echo $error; ?></p>
    <?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
      <label><i class="fas fa-heading"></i> Título</label>
      <input type="text" name="titulo" required>

      <label><i class="fas fa-align-left"></i> Descripción</label>
      <textarea name="descripcion" placeholder="Describe brevemente la evidencia..."></textarea>

      <label><i class="fas fa-file-upload"></i> Archivo (imagen o documento)</label>
      <input type="file" name="archivo" required>

      <button type="submit"><i class="fas fa-upload"></i> Subir</button>
    </form>
  </div>

</body>
</html>