<?php
$host = getenv('MERCADO_DB_HOST') ?: 'localhost';
$db   = getenv('MERCADO_DB_NAME') ?: 'mercado_pdv';
$user = getenv('MERCADO_DB_USER') ?: 'root';
$pass = getenv('MERCADO_DB_PASS') ?: 'nani';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    if ($pass === 'nani') {
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, '');
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        } catch (PDOException $fallbackError) {
            die("Erro na conexão com o banco de dados. Verifique o MySQL e as configurações em conexao.php.");
        }
    } else {
        die("Erro na conexão com o banco de dados. Verifique o MySQL e as configurações em conexao.php.");
    }
}
?>