<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function conectarBD(): PDO {

    $host = 'localhost';
    $db = 'comercio_local_digital';
    $user = 'root';
    $pass = '';

    return new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
}

function verificarSesion(): void {

    if (!isset($_SESSION['usuario_id'])) {
        header('Location: login.php');
        exit;
    }
}
