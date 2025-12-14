<?php
// admin_edit_opcion.php - crear/editar opciones para un dilema
session_start(); include('conexion.php'); if (!isset($_SESSION['usuario'])) { header('Location:index.php'); exit(); }
$dilema_id = intval($_GET['dilema_id'] ?? $_POST['dilema_id'] ?? 0);
$id = intval($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $texto = $_POST['texto'];
    $es_correcta = isset($_POST['es_correcta']) ? 1 : 0;
    $justificacion = $_POST['justificacion'];
    $cita_legal = $_POST['cita_legal'];
    $puntos = intval($_POST['puntos'] ?? 0);
    $roles_allowed = trim($_POST['roles_allowed'] ?? '');

    if ($id) {
        $stmt = $conexion->prepare("UPDATE opciones SET texto = ?, es_correcta = ?, justificacion = ?, cita_legal = ?, puntos = ?, roles_allowed = ? WHERE id = ?");
        $stmt->bind_param('sissisi', $texto, $es_correcta, $justificacion, $cita_legal, $puntos, $roles_allowed, $id);
        $stmt->execute(); $stmt->close();
    } else {
        $stmt = $conexion->prepare("INSERT INTO opciones (dilema_id, texto, es_correcta, justificacion, cita_legal, puntos, roles_allowed) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param('isissis', $dilema_id, $texto, $es_correcta, $justificacion, $cita_legal, $puntos, $roles_allowed);
        $stmt->execute(); $stmt->close();
    }
    header('Location: admin_edit_opcion.php?dilema_id=' . $dilema_id);
    exit();
}

// cargar dilema
$stmtD = $conexion->prepare("SELECT id, titulo FROM dilemas WHERE id = ? LIMIT 1"); $stmtD->bind_param('i',$dilema_id); $stmtD->execute(); $dilema = $stmtD->get_result()->fetch_assoc(); $stmtD->close();

$opcion = null; if ($id) { $stmtO = $conexion->prepare("SELECT * FROM opciones WHERE id = ?"); $stmtO->bind_param('i',$id); $stmtO->execute(); $opcion = $stmtO->get_result()->fetch_assoc(); $stmtO->close(); }

// listar opciones existentes
$stmtList = $conexion->prepare("SELECT id, texto, es_correcta, puntos, roles_allowed FROM opciones WHERE dilema_id = ? ORDER BY id ASC"); $stmtList->bind_param('i',$dilema_id); $stmtList->execute(); $opts = $stmtList->get_result()->fetch_all(MYSQLI_ASSOC); $stmtList->close();

?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Opciones - Dilema</title><link rel="stylesheet" href="css/dashboard.css"></head>
<body class="dashboard">
<div class="navbar glass"><h1>Opciones para: <?php echo htmlspecialchars($dilema['titulo'] ?? ''); ?></h1><div><a href="admin_dilemas.php" class="btn">Volver</a></div></div>
<div class="container"><div class="card glass">
  <h2><?php echo $id? 'Editar opción':'Nueva opción'; ?></h2>
  <form method="post">
    <input type="hidden" name="dilema_id" value="<?php echo $dilema_id; ?>">
    <label>Texto</label>
    <textarea name="texto" required><?php echo htmlspecialchars($opcion['texto'] ?? ''); ?></textarea>
    <label><input type="checkbox" name="es_correcta" <?php if(!empty($opcion['es_correcta'])) echo 'checked'; ?>> Es correcta?</label>
    <label>Puntos</label>
    <input type="number" name="puntos" value="<?php echo intval($opcion['puntos'] ?? 0); ?>">
    <label>Justificación</label>
    <textarea name="justificacion"><?php echo htmlspecialchars($opcion['justificacion'] ?? ''); ?></textarea>
    <label>Cita legal</label>
    <input type="text" name="cita_legal" value="<?php echo htmlspecialchars($opcion['cita_legal'] ?? ''); ?>">
    <label>Roles permitidos (coma-separados, vacío = todos)</label>
    <input type="text" name="roles_allowed" value="<?php echo htmlspecialchars($opcion['roles_allowed'] ?? ''); ?>">
    <button class="btn">Guardar</button>
  </form>

  <h3>Opciones existentes</h3>
  <?php if(empty($opts)): ?><p>No hay opciones.</p><?php else: ?>
    <ul>
    <?php foreach($opts as $o): ?>
      <li><?php echo htmlspecialchars(substr($o['texto'],0,80)); ?> - Puntos: <?php echo intval($o['puntos']); ?> - Roles: <?php echo htmlspecialchars($o['roles_allowed']); ?> <a href="admin_edit_opcion.php?dilema_id=<?php echo $dilema_id; ?>&id=<?php echo intval($o['id']); ?>">Editar</a></li>
    <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div></div>
</body></html>