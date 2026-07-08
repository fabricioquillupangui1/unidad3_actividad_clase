<?php
// index.php - Login adaptado a la nube
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.cookie_secure', 0); 
session_start();

header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");

require_once 'config.php';

function registrar_log($conexion, $usuario_correo, $evento_mensaje) {
    $sql_log = "INSERT INTO logs (usuario, evento) VALUES (?, ?)";
    if ($stmt_log = $conexion->prepare($sql_log)) {
        $stmt_log->execute([$usuario_correo, $evento_mensaje]);
    }
}

$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Error de Seguridad (CSRF).");
    }

    $email_raw = trim($_POST['email']);
    $password_raw = $_POST['password'];

    if (!filter_var($email_raw, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Formato de correo inválido.";
    } else {
        $email = filter_var($email_raw, FILTER_SANITIZE_EMAIL);
        
        $sql = "SELECT id, nombre, password, rol FROM usuarios WHERE correo = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$email]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usuario) {
            if ($password_raw === $usuario['password']) {
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nombre'] = $usuario['nombre'];
                $_SESSION['usuario_rol'] = $usuario['rol'];
                $_SESSION['ultimo_acceso'] = time();

                registrar_log($conn, $email, "Inicio de sesión exitoso.");
                header("Location: panel.php");
                exit; 
            } else {
                registrar_log($conn, $email, "Intento fallido: Contraseña incorrecta.");
                $error_msg = "Credenciales incorrectas.";
            }
        } else {
            registrar_log($conn, $email, "Intento fallido: Correo no registrado.");
            $error_msg = "Credenciales incorrectas.";
        }
    }
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login Seguro - ITECSUR</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f6f9; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .box { background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 360px; text-align: center; }
        .campo { margin-bottom: 15px; text-align: left; }
        .campo label { display: block; margin-bottom: 5px; font-weight: 600; }
        .campo input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .btn { width: 100%; padding: 11px; background: #0275d8; color: white; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; }
        .error { color: #d9534f; font-weight: bold; margin-bottom: 15px; }
    </style>
</head>
<body>
    <div class="box">
        <h2>Ingreso al Sistema</h2>
        <?php if(!empty($error_msg)): ?>
            <div class="error"><?php echo $error_msg; ?></div>
        <?php endif; ?>
        <form action="index.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <div class="campo">
                <label>Correo Electrónico:</label>
                <input type="text" name="email" required placeholder="admin@test.com">
            </div>
            <div class="campo">
                <label>Contraseña:</label>
                <input type="password" name="password" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn">Iniciar Sesión Seguro</button>
        </form>
    </div>
</body>
</html>