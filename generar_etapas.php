<?php
include("conexion.php");
session_start();

$id_juicio = intval($_GET['id'] ?? 0);
if ($id_juicio <= 0) { die("Juicio inválido"); }

// Etapas por defecto
$etapas = [
  ["tipo"=>"apertura","titulo"=>"Apertura","descripcion"=>"Inicio del juicio","orden"=>1],
  ["tipo"=>"pruebas","titulo"=>"Presentación de pruebas","descripcion"=>"Se presentan pruebas","orden"=>2],
  ["tipo"=>"alegatos","titulo"=>"Alegatos finales","descripcion"=>"Conclusiones de las partes","orden"=>3],
  ["tipo"=>"sentencia","titulo"=>"Sentencia","descripcion"=>"Decisión final del juez","orden"=>4],
];

foreach ($etapas as $et) {
  $stmt = $conexion->prepare("INSERT INTO etapas_juicio (juicio_id,tipo,titulo,descripcion,orden,activa) VALUES (?,?,?,?,?,1)");
  $stmt->bind_param("isssi",$id_juicio,$et['tipo'],$et['titulo'],$et['descripcion'],$et['orden']);
  $stmt->execute();
}

header("Location: etapas.php?id=$id_juicio");
exit();