<?php
require_once 'Inicio.php';

if (isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$pdo = conectarBD();
$error = '';

if (!isset($_SESSION['csrf_registro'])) {
    $_SESSION['csrf_registro'] = bin2hex(random_bytes(32));
}

$nombre = '';
$usuario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_registro'], $token)) {
        $error = 'Solicitud no válida. Recarga la página.';
    } else {
        $nombre   = trim($_POST['nombre'] ?? '');
        $usuario  = trim($_POST['usuario'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmar = $_POST['confirmar'] ?? '';

        if ($nombre === '' || $usuario === '') {
            $error = 'Completa todos los campos.';
        } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $usuario)) {
            $error = 'El usuario debe tener de 3 a 50 caracteres (letras, números, punto, guion o guion bajo).';
        } elseif (strlen($password) < 8) {
            $error = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif ($password !== $confirmar) {
            $error = 'Las contraseñas no coinciden.';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = ? LIMIT 1");
            $stmt->execute([$usuario]);

            if ($stmt->fetch()) {
                $error = 'Ese nombre de usuario ya está en uso.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare(
                    "INSERT INTO usuarios (nombre, usuario, password, rol) VALUES (?, ?, ?, 'Empleado')"
                );
                $stmt->execute([$nombre, $usuario, $hash]);

                unset($_SESSION['csrf_registro']);
                header('Location: login.php?registrado=1');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Crear cuenta | Comercio Local Digital</title>
<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    font-family: 'Segoe UI', Arial, sans-serif;
    background: linear-gradient(135deg, #172f78, #3867f4, #8ba9ff);
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.login-container {
    background: white;
    width: 100%;
    max-width: 420px;
    padding: 40px 35px;
    border-radius: 22px;
    box-shadow: 0 20px 60px #101e503d;
}

.logo {
    width: 65px;
    height: 65px;
    margin: auto;
    background: #edf2ff;
    color: #3867f4;
    border-radius: 18px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 35px;
}

h1 {
    text-align: center;
    font-size: 24px;
    margin: 20px 0 8px;
    color: #172033;
}

.subtitle {
    text-align: center;
    color: #8994a7;
    font-size: 13px;
    margin-bottom: 30px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin: 16px 0 7px;
    color: #465269;
}

input {
    width: 100%;
    padding: 14px;
    border: 1px solid #dfe5ef;
    border-radius: 10px;
    outline: none;
    font-size: 14px;
}

input:focus {
    border-color: #3867f4;
    box-shadow: 0 0 0 3px #3867f41c;
}

button {
    width: 100%;
    margin-top: 25px;
    padding: 14px;
    background: #3867f4;
    border: none;
    border-radius: 10px;
    color: white;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
    transition: .2s;
}

button:hover {
    background: #244bd0;
}

.error {
    background: #fff0f1;
    color: #d54a5a;
    padding: 12px;
    border-radius: 9px;
    text-align: center;
    font-size: 12px;
    margin-bottom: 15px;
}

.footer {
    text-align: center;
    color: #a0aabc;
    font-size: 11px;
    margin-top: 25px;
}

.ok{background:#edfdf3;color:#1f8a4c;padding:12px;border-radius:9px;text-align:center;font-size:12px;margin-bottom:15px}
.link{text-align:center;font-size:13px;margin-top:18px;color:#8994a7}
.link a{color:#3867f4;text-decoration:none;font-weight:600}
</style>
</head>
<body>
<div class="login-container">

    <div class="logo">⌂</div>
    <h1>Crear cuenta</h1>
    <p class="subtitle">Registra un nuevo usuario para ingresar al sistema</p>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_registro']) ?>">

        <label>Nombre completo</label>
        <input type="text" name="nombre" value="<?= htmlspecialchars($nombre) ?>" maxlength="100" required>

        <label>Nombre de usuario</label>
        <input type="text" name="usuario" value="<?= htmlspecialchars($usuario) ?>" autocomplete="username" maxlength="50" required>

        <label>Contraseña (mínimo 8 caracteres)</label>
        <input type="password" name="password" autocomplete="new-password" minlength="8" required>

        <label>Confirmar contraseña</label>
        <input type="password" name="confirmar" autocomplete="new-password" minlength="8" required>

        <button type="submit">Crear cuenta →</button>
    </form>

    <div class="link">¿Ya tienes cuenta? <a href="login.php">Iniciar sesión</a></div>
</div>
</body>
</html>
