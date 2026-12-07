<?php
require_once 'Inicio.php';

if (isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$pdo = conectarBD();
$error = '';

if (!isset($_SESSION['csrf_login'])) {
    $_SESSION['csrf_login'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_login'], $token)) {
        $error = 'Solicitud no válida. Recarga la página.';
    } else {

        $usuario = trim($_POST['usuario'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare(
            "SELECT * FROM usuarios WHERE usuario = ? LIMIT 1"
        );

        $stmt->execute([$usuario]);
        $datos = $stmt->fetch();

        if ($datos && password_verify($password, $datos['password'])) {

            session_regenerate_id(true);

            $_SESSION['usuario_id'] = $datos['id'];
            $_SESSION['nombre'] = $datos['nombre'];
            $_SESSION['rol'] = $datos['rol'];

            unset($_SESSION['csrf_login']);

            header('Location: index.php');
            exit;

        } else {
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Iniciar sesión | Comercio Local Digital</title>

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

    <h1>Comercio Local Digital</h1>

    <p class="subtitle">
        Ingresa tus credenciales para continuar
    </p>

    <?php if (isset($_GET['registrado'])): ?>
        <div class="ok">Cuenta creada. Ya puedes iniciar sesión.</div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_login']) ?>">

        <label>Nombre de usuario</label>

        <input
        type="text"
        name="usuario"
        placeholder="Ingresa tu usuario"
        autocomplete="username"
        required>

        <label>Contraseña</label>

        <input
        type="password"
        name="password"
        placeholder="Ingresa tu contraseña"
        autocomplete="current-password"
        required>

        <button type="submit">
            Iniciar sesión →
        </button>

    </form>

    <div class="link">¿No tienes cuenta? <a href="registro.php">Crear cuenta</a></div>

    <div class="footer">
        Sistema de administración comercial<br>
        © 2026 Comercio Local Digital
    </div>

</div>

</body>
</html>
