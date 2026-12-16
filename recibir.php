<?php
header("Content-Type: application/json");
require_once "config.php";

$entrada = json_decode(file_get_contents("php://input"), true);
if (!$entrada || !isset($entrada["mediciones"], $entrada["dispositivo"])) {
    http_response_code(400);
    die(json_encode(["ok" => false, "error" => "JSON inválido"]));
}

$dispositivo   = $entrada["dispositivo"];
$estadoGeneral = $entrada["estado_general"] ?? "Desconocido";

// Registrar el dispositivo si no existe
$stmtDisp = $conn->prepare("INSERT IGNORE INTO dispositivos (id_dispositivo) VALUES (?)");
$stmtDisp->bind_param("s", $dispositivo);
$stmtDisp->execute();
$stmtDisp->close();

$stmtSen = $conn->prepare("SELECT id_sensor FROM sensores WHERE variable = ?");

$stmt = $conn->prepare(
    "INSERT INTO mediciones
       (id_dispositivo, id_sensor, valor, valido, estado, estado_general)
     VALUES (?, ?, ?, ?, ?, ?)"
);

$guardadas = 0;
foreach ($entrada["mediciones"] as $m) {
    $stmtSen->bind_param("s", $m["variable"]);
    $stmtSen->execute();
    $fila = $stmtSen->get_result()->fetch_assoc();
    if (!$fila) continue;   // variable no registrada en la BD

    $idSensor = (int)$fila["id_sensor"];
    $valido   = $m["valido"] ? 1 : 0;
    $valor    = $m["valido"] ? (float)$m["valor"] : null;
    $estado   = $m["estado"];

    $stmt->bind_param("sidiss", $dispositivo, $idSensor, $valor, $valido, $estado, $estadoGeneral);
    $stmt->execute();
    $guardadas++;

    // Registrar alerta sólo si el estado es Alerta o Crítico
    if ($estado === "Alerta" || $estado === "Crítico") {
        $stmtAl = $conn->prepare(
            "INSERT INTO alertas (id_dispositivo, id_sensor, valor, nivel)
             VALUES (?, ?, ?, ?)"
        );
        $stmtAl->bind_param("sids", $dispositivo, $idSensor, $valor, $estado);
        $stmtAl->execute();
        $stmtAl->close();
    }
}

$stmt->close();
$stmtSen->close();

echo json_encode(["ok" => true, "guardadas" => $guardadas]);
?>