<?php
session_start();
include("conexion.php");

if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

// Obtener lista de jueces desde la tabla jueces (prepared)
$stmtJ = $conexion->prepare("SELECT id_juez, nombre, especialidad FROM jueces ORDER BY nombre ASC");
$stmtJ->execute();
$jueces = $stmtJ->get_result();
$stmtJ->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $titulo = $_POST['titulo'];
    $descripcion = $_POST['descripcion'];
    $fecha = $_POST['fecha'];
    $estado = $_POST['estado'];
    $tipo = $_POST['tipo'];
    $expediente = $_POST['expediente'];
    $prioridad = $_POST['prioridad'];
    $juez_id = $_POST['juez'];

    $stmt = $conexion->prepare("INSERT INTO juicios (titulo, descripcion, fecha, estado, tipo, expediente, prioridad, juez_id) VALUES (?,?,?,?,?,?,?,?)");
    if ($stmt) {
      $stmt->bind_param('sssssssi', $titulo, $descripcion, $fecha, $estado, $tipo, $expediente, $prioridad, $juez_id);
      if ($stmt->execute()) {
        $stmt->close();
        header("Location: juicios.php");
        exit();
      } else {
        $error = "Error al registrar el juicio: " . $conexion->error;
        $stmt->close();
      }
    } else {
      $error = "Error al preparar la consulta: " . $conexion->error;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Nuevo Juicio</title>
  <link rel="stylesheet" href="css/dashboard.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="dashboard">
  <div class="navbar glass fade-in-top">
    <h1><i class="fas fa-balance-scale"></i> Crear Nuevo Juicio</h1>
    <div>
      <a href="dashboard.php" class="btn">Volver al panel</a>
    </div>
  </div>

  <div class="container">
    <?php if (isset($error)): ?>
      <div class="card glass fade-in" style="color:red;"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Wizard -->
    <form class="form-glass fade-in" method="POST" action="nuevo_juicio.php" id="wizardForm">
      <!-- Paso 1 -->
      <div class="wizard-step active" data-step="1">
        <h2 class="form-title">Datos generales</h2>
        <label>Título del juicio</label>
        <input type="text" name="titulo" required>

        <label>Descripción</label>
        <textarea name="descripcion" required></textarea>

        <label>Fecha de inicio</label>
        <input type="date" name="fecha" required>

        <label>Estado inicial</label>
        <select name="estado" required>
          <option>Pendiente</option>
          <option>En proceso</option>
          <option>Finalizado</option>
        </select>

        <label>Tipo de juicio</label>
        <select name="tipo" required>
          <option>Civil</option>
          <option>Penal</option>
          <option>Laboral</option>
          <option>Administrativo</option>
        </select>

        <button type="button" class="btn-glow next">Siguiente ➡️</button>
      </div>

      <!-- Paso 2 -->
      <div class="wizard-step" data-step="2">
        <h2 class="form-title">Detalles administrativos</h2>
        <label>Número de expediente</label>
        <input type="text" name="expediente" required>

        <label>Prioridad</label>
        <select name="prioridad" required>
          <option>Alta</option>
          <option>Media</option>
          <option>Baja</option>
        </select>

        <div class="wizard-nav">
          <button type="button" class="btn-glow prev">⬅️ Atrás</button>
          <button type="button" class="btn-glow next">Siguiente ➡️</button>
        </div>
      </div>

      <!-- Paso 3 -->
      <div class="wizard-step" data-step="3">
        <h2 class="form-title">Asignación de juez</h2>
        <label>Juez asignado</label>
<select name="juez" required>
  <option value="">Seleccione juez</option>
  <?php while ($j = $jueces->fetch_assoc()): ?>
    <option value="<?php echo $j['id_juez']; ?>">
      <?php echo $j['nombre']; ?> (<?php echo $j['especialidad']; ?>)
    </option>
  <?php endwhile; ?>
</select>

        <div class="wizard-nav">
          <button type="button" class="btn-glow prev">⬅️ Atrás</button>
          <button type="button" class="btn-glow next">Siguiente ➡️</button>
        </div>
      </div>

      <!-- Paso 4 -->
      <div class="wizard-step" data-step="4">
        <h2 class="form-title">Confirmación</h2>
        <p>Revisa los datos antes de registrar el juicio.</p>
        <!-- Aquí se puede mostrar un resumen dinámico con JS -->
        <div class="wizard-nav">
          <button type="button" class="btn-glow prev">⬅️ Atrás</button>
          <button type="submit" class="btn-glow">Registrar juicio ✅</button>
        </div>
      </div>
    </form>
  </div>

  <!-- JS para navegación -->
  <script>
  document.addEventListener("DOMContentLoaded", () => {
    const steps = document.querySelectorAll(".wizard-step");
    let currentStep = 0;

    function showStep(index) {
      steps.forEach((step, i) => {
        step.classList.toggle("active", i === index);
      });
    }

    document.querySelectorAll(".next").forEach(btn => {
      btn.addEventListener("click", () => {
        if (currentStep < steps.length - 1) {
          currentStep++;
          showStep(currentStep);
        }
      });
    });

    document.querySelectorAll(".prev").forEach(btn => {
      btn.addEventListener("click", () => {
        if (currentStep > 0) {
          currentStep--;
          showStep(currentStep);
        }
      });
    });

    showStep(currentStep);
  });
  </script>
</body>
</html>