<?php
$db_file = 'clientes_db.json';

$datos_iniciales = [
    "DEMO" => [
        "vence" => "2030-12-31 23:59:59", 
        "horas" => 0,
        "device" => ""
    ],
    "PRUEBA30MIN" => [
        "vence" => "",       // Se calculará sola
        "horas" => 0.5,      // 30 minutos
        "device" => ""
    ],
    "PRUEBA2HORAS" => [
        "vence" => "", 
        "horas" => 2, 
        "device" => ""
    ]
];

file_put_contents($db_file, json_encode($datos_iniciales));
echo "<h1>Base de datos reiniciada</h1>";
echo "Usuarios creados: DEMO, PRUEBA30MIN, PRUEBA2HORAS";
?>