<?php
// seed_logros.php - crear logros de ejemplo si no existen
include('conexion.php');

$logros = [
    ['codigo'=>'BRONCE','titulo'=>'Novato en el banquillo','descripcion'=>'Alcanza 10 puntos en un juicio','umbral'=>10],
    ['codigo'=>'PLATA','titulo'=>'Defensor competente','descripcion'=>'Alcanza 30 puntos en un juicio','umbral'=>30],
    ['codigo'=>'ORO','titulo'=>'Maestro litigante','descripcion'=>'Alcanza 60 puntos en un juicio','umbral'=>60]
];

foreach ($logros as $l) {
    $stmt = $conexion->prepare("SELECT id FROM logros WHERE codigo = ? LIMIT 1");
    $stmt->bind_param('s', $l['codigo']);
    $stmt->execute();
    $res = $stmt->get_result();
    if (!$res->fetch_assoc()) {
        // si columna umbral no existe, crearla
        $col = $conexion->query("SHOW COLUMNS FROM logros LIKE 'umbral'");
        if ($col && $col->num_rows === 0) {
            $conexion->query("ALTER TABLE logros ADD COLUMN umbral INT DEFAULT 0");
        }
        $ins = $conexion->prepare("INSERT INTO logros (codigo, titulo, descripcion, umbral) VALUES (?,?,?,?)");
        $ins->bind_param('sssi', $l['codigo'], $l['titulo'], $l['descripcion'], $l['umbral']);
        $ins->execute();
        $ins->close();
        echo "Insertado logro: {$l['codigo']}\n";
    } else {
        echo "Ya existe logro: {$l['codigo']}\n";
    }
    $stmt->close();
}

echo "Seed completado.\n";
?>