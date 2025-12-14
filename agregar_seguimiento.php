<?php
session_start();
include("conexion.php");

if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

// Aceptar tanto 'id' como 'id_juicio' como parámetro
$id_juicio = intval($_GET['id'] ?? $_GET['id_juicio'] ?? $_POST['id_juicio'] ?? 0);

if ($id_juicio <= 0) {
    echo "Juicio inválido.";
    exit();
}

// Obtener info del juicio
$stmtJ = $conexion->prepare("SELECT titulo FROM juicios WHERE id_juicio = ? LIMIT 1");
$stmtJ->bind_param('i', $id_juicio);
$stmtJ->execute();
$juicio = $stmtJ->get_result()->fetch_assoc();
$stmtJ->close();

if (!$juicio) {
    echo "Juicio no encontrado.";
    exit();
}

// Obtener el siguiente número de orden
$stmtO = $conexion->prepare("SELECT MAX(orden) AS max_orden FROM etapas_juicio WHERE juicio_id = ?");
$stmtO->bind_param('i', $id_juicio);
$stmtO->execute();
$orderRow = $stmtO->get_result()->fetch_assoc();
$stmtO->close();
$nextOrder = intval($orderRow['max_orden'] ?? 0) + 1;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tipo = $_POST['tipo'] ?? 'seguimiento';
    $titulo = $_POST['titulo'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    $activa = isset($_POST['activa']) ? 1 : 0;

    if (empty($titulo)) {
        $error = "El título es requerido.";
    } else {
        $stmt = $conexion->prepare("INSERT INTO etapas_juicio (juicio_id, tipo, titulo, descripcion, orden, activa) VALUES (?,?,?,?,?,?)");
        if ($stmt) {
            $stmt->bind_param('isssii', $id_juicio, $tipo, $titulo, $descripcion, $nextOrder, $activa);
            if ($stmt->execute()) {
                $stmt->close();
                header("Location: ver_juicio.php?id=$id_juicio");
                exit();
            }
            $stmt->close();
        }
        $error = "Error al guardar el seguimiento.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Agregar Seguimiento</title>
  <link rel="stylesheet" href="css/dashboard.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="dashboard">

  <div class="navbar glass">
    <h1><i class="fas fa-clipboard-list"></i> Agregar Seguimiento</h1>
    <div>
      <a href="ver_juicio.php?id=<?php echo $id_juicio; ?>" class="btn">⬅ Volver</a>
    </div>
  </div>

  <div class="container">
    <div class="card glass">
      <h2>Juicio: <?php echo htmlspecialchars($juicio['titulo']); ?></h2>
      
      <?php if (!empty($error)): ?>
        <div style="background:#f44; color:#fff; padding:10px; border-radius:5px; margin-bottom:15px;">
          <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <form method="POST">
        <input type="hidden" name="id_juicio" value="<?php echo $id_juicio; ?>">

        <label><i class="fas fa-tag"></i> Tipo de etapa</label>
        <select name="tipo" required>
          <option value="seguimiento">Seguimiento</option>
          <option value="audiencia">Audiencia</option>
          <option value="resolución">Resolución</option>
          <option value="apelación">Apelación</option>
          <option value="sentencia">Sentencia</option>
          <option value="ejecución">Ejecución</option>
        </select>

        <label><i class="fas fa-heading"></i> Título</label>
        <input type="text" name="titulo" placeholder="Ej: Primera audiencia, Resolución parcial..." required>

        <label><i class="fas fa-align-left"></i> Descripción</label>
        <textarea name="descripcion" rows="5" placeholder="Detalla los hechos, decisiones o cambios en esta etapa..."></textarea>

        <label><input type="checkbox" name="activa"> Marcar como etapa activa</label>

        <div style="margin-top:15px;">
          <button type="submit" class="btn"><i class="fas fa-save"></i> Guardar seguimiento</button>
        </div>
      </form>
    </div>
  </div>

</body>
</html>
