<?php
// logout.php
session_start();
require_once 'config.php';

if (isset($_SESSION['usuario_nombre'])) {
    $usuario_actual = $_SESSION['usuario_nombre'] . " (" . $_SESSION['usuario_rol'] . ")";
    $sql_log = "INSERT INTO logs (usuario, evento) VALUES (?, 'Cerró sesión de forma segura.')";
    $stmt = $conn->prepare($sql_log);
    $stmt->execute([$usuario_actual]);
}

session_unset();
session_destroy();
header("Location: index.php");
exit;
?>