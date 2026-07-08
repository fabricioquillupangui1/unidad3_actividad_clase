<?php
// panel.php - Panel CRUD conectado a Supabase
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.cookie_secure', 0);
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

require_once 'config.php';

$usuario_nombre = $_SESSION['usuario_nombre'];

// --- PROCESAR ACCIONES DEL CRUD ---

if (isset($_POST['btn_registrar'])) {
    $nom = trim($_POST['nombre']);
    $corr = trim($_POST['correo']);
    $pass = trim($_POST['password']); 
    $rol = $_POST['rol'];

    $stmt = $conn->prepare("INSERT INTO usuarios (nombre, correo, password, rol) VALUES (?, ?, ?, ?)");
    if($stmt->execute([$nom, $corr, $pass, $rol])){
        $log_msg = "Registró un nuevo usuario: $corr ($rol)";
        $stmt_l = $conn->prepare("INSERT INTO logs (usuario, evento) VALUES (?, ?)");
        $stmt_l->execute([$usuario_nombre, $log_msg]);
    }
    header("Location: panel.php");
    exit;
}

if (isset($_POST['btn_editar'])) {
    $id_edit = $_POST['id_usuario'];
    $nom_edit = trim($_POST['nombre']);
    $rol_edit = $_POST['rol'];

    $stmt = $conn->prepare("UPDATE usuarios SET nombre = ?, rol = ? WHERE id = ?");
    if($stmt->execute([$nom_edit, $rol_edit, $id_edit])){
        $log_msg = "Modificó los datos del usuario ID: $id_edit";
        $stmt_l = $conn->prepare("INSERT INTO logs (usuario, evento) VALUES (?, ?)");
        $stmt_l->execute([$usuario_nombre, $log_msg]);
    }
    header("Location: panel.php");
    exit;
}

if (isset($_GET['eliminar'])) {
    $id_del = $_GET['eliminar'];
    $stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
    if($stmt->execute([$id_del])){
        $log_msg = "Eliminó al usuario con ID: $id_del";
        $stmt_l = $conn->prepare("INSERT INTO logs (usuario, evento) VALUES (?, ?)");
        $stmt_l->execute([$usuario_nombre, $log_msg]);
    }
    header("Location: panel.php");
    exit;
}

$user_editar = null;
if (isset($_GET['editar'])) {
    $id_busc = $_GET['editar'];
    $stmt_b = $conn->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmt_b->execute([$id_busc]);
    $user_editar = $stmt_b->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel CRUD y Auditoría - Servidor Remoto</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f6f9; margin: 30px; }
        .container { max-width: 1000px; margin: auto; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; box-sizing: border-box; }
        .section { margin-bottom: 30px; padding: 15px; border: 1px solid #ddd; border-radius: 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table th, table td { padding: 8px; border: 1px solid #ddd; text-align: left; font-size: 14px; }
        table th { background: #f8f9fa; }
        .btn { padding: 6px 12px; text-decoration: none; border-radius: 4px; font-weight: bold; border: none; cursor: pointer; color: white; }
        .btn-blue { background: #0275d8; } .btn-green { background: #5cb85c; } .btn-red { background: #d9534f; }
        .form-inline input, .form-inline select { padding: 6px; margin-right: 5px; border: 1px solid #ccc; border-radius: 4px; }
    </style>
</head>
<body>
<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Gestión de Usuarios (CRUD) - Producción Cloud</h2>
        <a href="logout.php" class="btn btn-red">Cerrar Sesión</a>
    </div>
    <p>Operando como: <strong><?php echo htmlspecialchars($usuario_nombre); ?></strong></p>

    <div class="section">
        <?php if ($user_editar): ?>
            <h3>📝 Modificar Usuario</h3>
            <form action="panel.php" method="POST" class="form-inline">
                <input type="hidden" name="id_usuario" value="<?php echo $user_editar['id']; ?>">
                <input type="text" name="nombre" value="<?php echo htmlspecialchars($user_editar['nombre']); ?>" required>
                <select name="rol">
                    <option value="Usuario" <?php if($user_editar['rol']=='Usuario') echo 'selected'; ?>>Usuario</option>
                    <option value="Administrador" <?php if($user_editar['rol']=='Administrador') echo 'selected'; ?>>Administrador</option>
                </select>
                <button type="submit" name="btn_editar" class="btn btn-blue">Actualizar</button>
                <a href="panel.php" style="margin-left: 10px; color:#555;">Cancelar</a>
            </form>
        <?php else: ?>
            <h3>➕ Registrar Nuevo Usuario</h3>
            <form action="panel.php" method="POST" class="form-inline">
                <input type="text" name="nombre" placeholder="Nombre completo" required>
                <input type="email" name="correo" placeholder="correo@test.com" required>
                <input type="password" name="password" placeholder="Contraseña" required>
                <select name="rol">
                    <option value="Usuario">Usuario</option>
                    <option value="Administrador">Administrador</option>
                </select>
                <button type="submit" name="btn_registrar" class="btn btn-green">Registrar</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="section">
        <h3>📋 Lista de Usuarios Registrados</h3>
        <table>
            <thead>
                <tr><th>ID</th><th>Nombre</th><th>Correo</th><th>Rol</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                <?php
                $res = $conn->query("SELECT id, nombre, correo, rol FROM usuarios ORDER BY id ASC");
                while($row = $res->fetch(PDO::FETCH_ASSOC)) {
                    echo "<tr>";
                    echo "<td>".$row['id']."</td>";
                    echo "<td>".htmlspecialchars($row['nombre'])."</td>";
                    echo "<td>".htmlspecialchars($row['correo'])."</td>";
                    echo "<td>".$row['rol']."</td>";
                    echo "<td>
                            <a href='panel.php?editar=".$row['id']."' class='btn btn-blue' style='font-size:12px;'>Editar</a> 
                            <a href='panel.php?eliminar=".$row['id']."' class='btn btn-red' style='font-size:12px;' onclick='return confirm(\"¿Eliminar?\")'>Eliminar</a>
                          </td>";
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

    <div class="section" style="background: #fdfdfd;">
        <h3>🔴 Auditoría en Tiempo Real (Logs del Sistema - Cloud)</h3>
        <table>
            <thead>
                <tr><th>ID</th><th>Usuario / Correo</th><th>Acción Registrada</th><th>Fecha / Hora</th></tr>
            </thead>
            <tbody>
                <?php
                $res_l = $conn->query("SELECT * FROM logs ORDER BY id DESC LIMIT 8");
                while($row_l = $res_l->fetch(PDO::FETCH_ASSOC)) {
                    echo "<tr>";
                    echo "<td>".$row_l['id']."</td>";
                    echo "<td>".htmlspecialchars($row_l['usuario'])."</td>";
                    echo "<td>".htmlspecialchars($row_l['evento'])."</td>";
                    echo "<td>".$row_l['fecha']."</td>";
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>