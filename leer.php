<?php
header("Content-Type: application/json");
require_once "config.php";

$res = $conn->query(
    "SELECT m.id_dispositivo, m.id_sensor, s.modelo, s.variable,
            m.valor, m.valido, s.unidad, m.estado, m.estado_general, m.fecha_hora
     FROM mediciones m
     JOIN sensores s ON m.id_sensor = s.id_sensor
     ORDER BY m.fecha_hora DESC
     LIMIT 50"
);

if (!$res) {
    http_response_code(500);
    die(json_encode(["ok" => false, "error" => $conn->error]));
}

echo json_encode($res->fetch_all(MYSQLI_ASSOC));
?>