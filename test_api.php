<?php
// test_api.php - Script para probar la API sin necesidad de sesión de usuario
session_start();

// Simular que el usuario tiene un rol
if (!isset($_SESSION['rol'])) {
    $_SESSION['rol'] = 'juez';  // Simular un rol para la prueba
}

echo "Sesión iniciada. Rol simulado: " . htmlspecialchars($_SESSION['rol']) . "<br>";
echo "Intentando llamar a api/get_stage.php...<br>";
echo "<hr>";
echo "<pre>";

// Llamar a la API usando file_get_contents o curl
$url = "http://localhost/simulador/api/get_stage.php?case_id=1&order=1";
$response = @file_get_contents($url);

if ($response === false) {
    echo "Error: No se pudo obtener respuesta de la API\n";
} else {
    echo $response;
}

echo "</pre>";
echo "<hr>";

// Intentar decodificar JSON
$json = @json_decode($response, true);
if ($json) {
    echo "<h3>JSON Decodificado:</h3>";
    echo "<pre>";
    print_r($json);
    echo "</pre>";
} else {
    echo "<h3>No se pudo decodificar JSON</h3>";
    echo "Primeros 500 caracteres de respuesta: <br>";
    echo htmlspecialchars(substr($response, 0, 500));
}
?>
