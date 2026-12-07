<?php
require_once 'Inicio.php';

$pdo = conectarBD();

$total = (int)$pdo->query(
    "SELECT COUNT(*) FROM usuarios"
)->fetchColumn();

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $total === 0) {

    $nombre = trim($_POST['nombre'] ?? '');
    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($nombre === '' || $usuario === '' || strlen($password) < 8) {
        $mensaje = 'Completa los campos. La contraseña debe tener al menos 8 caracteres.';
    } else {

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            "INSERT INTO usuarios (nombre, usuario, password, rol)
             VALUES (?, ?, ?, 'Administrador')"
        );

        $stmt->execute([$nombre, $usuario, $hash]);

        $mensaje = 'Administrador creado correctamente.';
        $total = 1;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Crear administrador</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #eef2ff;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    margin: 0;
}
.contenedor {
    background: white;
    width: 350px;
    padding: 30px;
    border-radius: 18px;
    box-shadow: 0 10px 30px #0001;
}
h2 { text-align: center; color: #244bd0; }
input {
    width: 100%;
    padding: 12px;
    margin: 9px 0;
    border: 1px solid #ddd;
    border-radius: 8px;
    box-sizing: border-box;
}
button {
    width: 100%;
    padding: 12px;
    background: #3867f4;
    color: white;
    border: 0;
    border-radius: 8px;
    cursor: pointer;
}
.mensaje {
    text-align: center;
    color: #3867f4;
    font-size: 14px;
}
</style>
</head>

<body>
<div class="contenedor">

<h2>Crear administrador</h2>

<?php if ($total === 0): ?>

<form method="POST">

<input type="text" name="nombre"
placeholder="Nombre completo" required>

<input type="text" name="usuario"
placeholder="Nombre de usuario" required>

<input type="password" name="password"
placeholder="Contraseña (mínimo 8 caracteres)"
minlength="8" required>

<button type="submit">Crear administrador</button>

</form>

<?php else: ?>

<p class="mensaje">
Ya existe un usuario. No es posible crear otro administrador desde esta página.
</p>

<a href="login.php">Ir al inicio de sesión</a>

<?php endif; ?>

<p class="mensaje">
<?= htmlspecialchars($mensaje) ?>
</p>

</div>
</body>
</html>