<?php
// admin_edit_dilema.php - crear/editar dilema
session_start(); include('conexion.php'); if (!isset($_SESSION['usuario'])) { header('Location:index.php'); exit(); }
$id = intval($_GET['id'] ?? 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = $_POST['titulo'];
    $descripcion = $_POST['descripcion'];
    $juicio_id = intval($_POST['juicio_id']);
    $etapa_id = intval($_POST['etapa_id']);
    if ($id) {
        $stmt = $conexion->prepare("UPDATE dilemas SET titulo = ?, descripcion = ?, juicio_id = ?, etapa_id = ? WHERE id = ?");
        $stmt->bind_param('ssiii', $titulo, $descripcion, $juicio_id, $etapa_id, $id);
        $stmt->execute(); $stmt->close();
    } else {
        $stmt = $conexion->prepare("INSERT INTO dilemas (juicio_id, etapa_id, titulo, descripcion) VALUES (?,?,?,?)");
        $stmt->bind_param('iiss', $juicio_id, $etapa_id, $titulo, $descripcion);
        $stmt->execute(); $id = $conexion->insert_id; $stmt->close();
    }
    header('Location: admin_dilemas.php'); exit();
}

// Si id existe, cargar
$dilema = null;
if ($id) {
    $stmt = $conexion->prepare("SELECT * FROM dilemas WHERE id = ?"); $stmt->bind_param('i',$id); $stmt->execute(); $dilema = $stmt->get_result()->fetch_assoc(); $stmt->close();
}

// Obtener juicios y etapas
// Obtener juicios (prepared)
$stmtJ = $conexion->prepare("SELECT id_juicio, titulo FROM juicios ORDER BY id_juicio DESC");
$stmtJ->execute();
$juicios = $stmtJ->get_result();
$stmtJ->close();

// Obtener etapas (prepared)
$stmtE = $conexion->prepare("SELECT id, juicio_id, titulo, orden FROM etapas_juicio ORDER BY juicio_id, orden");
$stmtE->execute();
$etapas = $stmtE->get_result();
$stmtE->close();
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Editar Dilema</title><link rel="stylesheet" href="css/dashboard.css"></head>
<body class="dashboard">
<div class="navbar glass"><h1><?php echo $id? 'Editar Dilema':'Nuevo Dilema'; ?></h1><div><a href="admin_dilemas.php" class="btn">Volver</a></div></div>
<div class="container"><div class="card glass">
  <form method="post">
    <label>Juicio</label>
    <select name="juicio_id" required>
      <option value="">Seleccione</option>
      <?php while($j=$juicios->fetch_assoc()): ?>
        <option value="<?php echo intval($j['id_juicio']); ?>" <?php if(($dilema['juicio_id']??0)==$j['id_juicio']) echo 'selected'; ?>><?php echo htmlspecialchars($j['titulo']); ?></option>
      <?php endwhile; ?>
    </select>
    <label>Etapa</label>
    <select name="etapa_id" required>
      <option value="">Seleccione etapa</option>
      <?php while($e=$etapas->fetch_assoc()): ?>
        <option value="<?php echo intval($e['id']); ?>" <?php if(($dilema['etapa_id']??0)==$e['id']) echo 'selected'; ?>><?php echo htmlspecialchars($e['titulo']); ?> (Juicio <?php echo intval($e['juicio_id']); ?>)</option>
      <?php endwhile; ?>
    </select>
    <label>Título</label>
    <input type="text" name="titulo" required value="<?php echo htmlspecialchars($dilema['titulo'] ?? ''); ?>">
    <label>Descripción</label>
    <textarea name="descripcion"><?php echo htmlspecialchars($dilema['descripcion'] ?? ''); ?></textarea>
    <button class="btn">Guardar</button>
  </form>
</div></div>
</body></html>