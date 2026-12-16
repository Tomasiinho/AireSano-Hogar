<?php
$host    = "localhost";
$usuario = "root";
$clave   = "";
$base    = "airesano";

$conn = new mysqli($host, $usuario, $clave, $base);
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(["ok" => false, "error" => "Conexión fallida"]));
}
$conn->set_charset("utf8mb4");
?>