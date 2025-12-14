<?php
// set_role.php - maneja la selección y cambio de rol para el simulador
session_start();
include("conexion.php");

$case_id = intval($_POST['case_id'] ?? $_GET['case_id'] ?? 0);

if (isset($_GET['clear']) && $_GET['clear'] == '1') {
    unset($_SESSION['rol']);
    header("Location: simulador.php?id=$case_id");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? '';
    // Roles permitidos deben coincidir con los valores usados en opciones.roles_allowed
    $validRoles = ['juez','abogado_acusador','abogado_defensor','testigo','acusado'];
    if (!in_array($role, $validRoles)) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(400);
            echo json_encode(['error' => 'Rol inválido']);
        }
        header("Location: simulador.php?id=$case_id");
        exit();
    }

    $_SESSION['rol'] = $role;

    // Si el usuario está logueado, registrar como participante en el juicio (si no existe)
    if (!empty($_SESSION['usuario_id']) && $case_id > 0) {
        $uid = intval($_SESSION['usuario_id']);
        $stmt = $conexion->prepare("SELECT id_usuario FROM participantes_juicio WHERE id_juicio = ? AND id_usuario = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("ii", $case_id, $uid);
            $stmt->execute();
            $res = $stmt->get_result();
            if (!$res->fetch_assoc()) {
                $stmt->close();
                $ins = $conexion->prepare("INSERT INTO participantes_juicio (id_juicio, id_usuario, rol_en_juicio) VALUES (?,?,?)");
                if ($ins) {
                    $ins->bind_param("iis", $case_id, $uid, $role);
                    $ins->execute();
                    $ins->close();
                }
            } else {
                $stmt->close();
            }
        }
    }

    // Verificar si es AJAX ANTES de enviar el redirect
    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true, 'role' => $role, 'case_id' => $case_id]);
        exit();
    }

    // No es AJAX, hacer redirect normal
    header("Location: simulador.php?id=$case_id");
    exit();
}

// Fallback
header("Location: simulador.php?id=$case_id");
exit();
