<?php
$conexion = new mysqli("localhost", "root", "alumno", "law");
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
?>