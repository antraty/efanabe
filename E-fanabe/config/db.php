<?php
/**
 * Connexion PDO centralisée à la base de données e_fanabe.
 * Expose $pdo ainsi que l'alias $mpampifandray pour compatibilité.
 */
$host = getenv('EFANABE_DB_HOST') ?: 'localhost';
$dbname = getenv('EFANABE_DB_NAME') ?: 'e_fanabe';
$user = getenv('EFANABE_DB_USER') ?: 'root';
$pass = getenv('EFANABE_DB_PASS');
if ($pass === false) {
    $pass = '';
}

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    $mpampifandray = $pdo;
} catch (PDOException $e) {
    http_response_code(500);
    die('Tsy tafiditra amin\'ny tahiry angona (Erreur base de données) : ' . htmlspecialchars($e->getMessage()));
}
