<?php
// api/decide.php
// Recibe: POST { case_id, stage_id (orden), option_id }
header('Content-Type: application/json; charset=utf-8');
include(__DIR__ . '/../conexion.php');
session_start();
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
set_exception_handler(function($e){
    http_response_code(500);
    echo json_encode(['error' => 'Excepción en servidor: ' . $e->getMessage()]);
    exit();
});

$case_id = intval($_POST['case_id'] ?? 0);
$order = intval($_POST['stage_id'] ?? $_POST['stage'] ?? 0);
$option_id = intval($_POST['option_id'] ?? $_POST['option'] ?? 0);

if ($case_id <= 0 || $option_id <= 0) {
    echo json_encode(['error' => 'Parámetros inválidos']);
    exit();
}

// Obtener opción y sus metadatos (justificación, cita, puntos, si es correcta)
$stmt = $conexion->prepare("SELECT o.id AS option_id, o.texto, o.es_correcta, o.justificacion, o.cita_legal, o.puntos, o.roles_allowed, d.id AS dilema_id, d.etapa_id
    FROM opciones o
    JOIN dilemas d ON o.dilema_id = d.id
    WHERE o.id = ? LIMIT 1");
if (!$stmt) {
    echo json_encode(['error' => 'Error en la consulta de opción']);
    exit();
}
$stmt->bind_param('i', $option_id);
$stmt->execute();
$res = $stmt->get_result();
$opt = $res->fetch_assoc();
$stmt->close();

if (!$opt) {
    echo json_encode(['error' => 'Opción no encontrada']);
    exit();
}

// Verificar que la opción esté permitida para el rol actual (si aplica)
$sessionRole = $_SESSION['rol'] ?? null;
$rolesAllowed = trim($opt['roles_allowed'] ?? '');
if ($rolesAllowed !== '' && $sessionRole) {
    $allowedArr = array_map('trim', explode(',', $rolesAllowed));
    if (!in_array($sessionRole, $allowedArr)) {
        echo json_encode(['error' => 'Opción no permitida para el rol actual']);
        exit();
    }
}

// Determinar si la elección es correcta
$is_correct = intval($opt['es_correcta']) ? 1 : 0;
$points = intval($opt['puntos']) ?: ($is_correct ? 10 : 0);

// Usuario actual
$usuario_id = intval($_SESSION['usuario_id'] ?? 0);
if ($usuario_id <= 0) {
    echo json_encode(['error' => 'No autenticado o usuario_id no disponible']);
    exit();
}

// Insertar decisión en la tabla decisiones
$stmtI = $conexion->prepare("INSERT INTO decisiones (usuario_id, juicio_id, etapa_id, opcion_id, es_correcta, puntos_ganados) VALUES (?,?,?,?,?,?)");
if (!$stmtI) {
    echo json_encode(['error' => 'Error preparando inserción de decisión']);
    exit();
}
$etapa_id_db = intval($opt['etapa_id']);
$stmtI->bind_param('iiiiii', $usuario_id, $case_id, $etapa_id_db, $option_id, $is_correct, $points);
$ok = $stmtI->execute();
$stmtI->close();

if (!$ok) {
    echo json_encode(['error' => 'Error al guardar la decisión: ' . $conexion->error]);
    exit();
}

// Calcular total de puntos del usuario en este juicio
$stmtT = $conexion->prepare("SELECT COALESCE(SUM(puntos_ganados),0) AS total FROM decisiones WHERE usuario_id = ? AND juicio_id = ?");
$stmtT->bind_param('ii', $usuario_id, $case_id);
$stmtT->execute();
$resT = $stmtT->get_result();
$totalRow = $resT->fetch_assoc();
$stmtT->close();
$total_points = intval($totalRow['total']);

// Preparar respuesta con feedback
$outcome = $is_correct ? 'Correcto' : 'Incorrecto';
$explanation = $opt['justificacion'] ?? ($is_correct ? 'Buena decisión según el criterio del caso.' : 'Decisión no recomendable en este contexto.');
$citation = $opt['cita_legal'] ?? '';

// Revisar y asignar logros (usando tabla `logros` y `user_logros`)
$awarded = [];
// Asegurar que exista la tabla user_logros
$conexion->query("CREATE TABLE IF NOT EXISTS user_logros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    logro_id INT NOT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY ux_usuario_logro (usuario_id, logro_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Asegurar que la tabla logros tenga columna 'umbral' para comparar puntos
$colCheck = $conexion->query("SHOW COLUMNS FROM logros LIKE 'umbral'");
if ($colCheck && $colCheck->num_rows === 0) {
    $conexion->query("ALTER TABLE logros ADD COLUMN umbral INT DEFAULT 0");
}

// Obtener logros cuyo umbral <= total_points
$stmtL = $conexion->prepare("SELECT id, codigo, titulo, descripcion, umbral FROM logros WHERE umbral <= ? ORDER BY umbral ASC");
if ($stmtL) {
    $stmtL->bind_param('i', $total_points);
    $stmtL->execute();
    $resL = $stmtL->get_result();
    while ($lg = $resL->fetch_assoc()) {
        // Verificar si ya otorgado
        $chk = $conexion->prepare("SELECT id FROM user_logros WHERE usuario_id = ? AND logro_id = ? LIMIT 1");
        if ($chk) {
            $chk->bind_param('ii', $usuario_id, $lg['id']);
            $chk->execute();
            $rchk = $chk->get_result();
            if (!$rchk->fetch_assoc()) {
                $chk->close();
                $ins = $conexion->prepare("INSERT INTO user_logros (usuario_id, logro_id, fecha) VALUES (?,?,NOW())");
                if ($ins) {
                    $ins->bind_param('ii', $usuario_id, $lg['id']);
                    if ($ins->execute()) {
                        $awarded[] = ['id' => intval($lg['id']), 'name' => $lg['titulo'], 'description' => $lg['descripcion'], 'threshold' => intval($lg['umbral'])];
                    }
                    $ins->close();
                }
            } else {
                $chk->close();
            }
        }
    }
    $stmtL->close();
}

$response = [
    'outcome' => $outcome,
    'points' => $points,
    'total_points' => $total_points,
    'explanation' => $explanation,
    'fundamento' => $citation,
    'awarded' => $awarded
];

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit();
