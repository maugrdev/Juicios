<?php
// api/render_template.php - devuelve HTML renderizado para preview (no guarda)
header('Content-Type: application/json; charset=utf-8');
include(__DIR__ . '/../conexion.php');
session_start();
ini_set('display_errors', 0);
error_reporting(E_ALL);

$template = basename($_POST['template'] ?? '');
$case_id = intval($_POST['case_id'] ?? 0);
$body = $_POST['body'] ?? '';

$tplDir = __DIR__ . '/../templates';
$tplFile = $tplDir . '/' . $template;
if (!$template || !file_exists($tplFile)) {
    echo json_encode(['error' => 'Plantilla no encontrada']);
    exit();
}

$content = file_get_contents($tplFile);
$juicioTitulo = '';
if ($case_id) {
    $s = $conexion->prepare('SELECT titulo FROM juicios WHERE id_juicio = ? LIMIT 1');
    if ($s) { $s->bind_param('i', $case_id); $s->execute(); $r = $s->get_result()->fetch_assoc(); $juicioTitulo = $r['titulo'] ?? ''; $s->close(); }
}

$replacements = [
    '{{USUARIO}}' => htmlspecialchars($_SESSION['usuario'] ?? ''),
    '{{FECHA}}' => date('d/m/Y'),
    '{{JUICIO_TITULO}}' => htmlspecialchars($juicioTitulo),
    '{{BODY}}' => nl2br(htmlspecialchars($body))
];

$out = strtr($content, $replacements);
echo json_encode(['html' => $out], JSON_UNESCAPED_UNICODE);
exit();

?>
