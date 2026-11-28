<?php
/**
 * Migration idempotente v2 : ajoute les nouvelles colonnes (emails, coefficients,
 * trimestres, années scolaires) et les tables audit_log / email_logs sans perte de données.
 */
require_once __DIR__ . '/../config/db.php';

function ensure_column(PDO $pdo, string $table, string $column, string $definition): void
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
    );
    $stmt->execute([$table, $column]);
    if ((int) $stmt->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }
}

$columns = [
    ['mpianatra', 'mailaka_ray', "VARCHAR(150) DEFAULT NULL"],
    ['mpianatra', 'mailaka_reny', "VARCHAR(150) DEFAULT NULL"],
    ['mpianatra', 'taom_pianarana', "VARCHAR(20) DEFAULT '2025-2026'"],
    ['mpampianatra', 'mailaka', "VARCHAR(150) DEFAULT NULL"],
    ['notes', 'coefficient', "DECIMAL(3,1) DEFAULT 1.0"],
    ['notes', 'telovolana', "TINYINT DEFAULT 1"],
    ['notes', 'taom_pianarana', "VARCHAR(20) DEFAULT '2025-2026'"],
    ['ecolage', 'taom_pianarana', "VARCHAR(20) DEFAULT '2025-2026'"],
    ['fandaharana', 'taom_pianarana', "VARCHAR(20) DEFAULT '2025-2026'"],
];

foreach ($columns as [$table, $col, $def]) {
    ensure_column($pdo, $table, $col, $def);
}

$pdo->exec("
CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_role VARCHAR(30) NOT NULL,
    user_name VARCHAR(100) NOT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$pdo->exec("
CREATE TABLE IF NOT EXISTS email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    destinataires TEXT NOT NULL,
    sujet VARCHAR(255) NOT NULL,
    statut VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$pdo->exec("
CREATE TABLE IF NOT EXISTS hafatra (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT DEFAULT NULL,
    sender_role ENUM('admin','mpampianatra','mpianatra') NOT NULL,
    sender_id INT NOT NULL,
    sender_name VARCHAR(150) NOT NULL,
    recipient_role ENUM('admin','mpampianatra','mpianatra') NOT NULL,
    recipient_id INT NOT NULL,
    sujet VARCHAR(255) NOT NULL,
    votoaty TEXT NOT NULL,
    voavaky TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_recipient (recipient_role, recipient_id, voavaky),
    INDEX idx_sender (sender_role, sender_id),
    INDEX idx_parent (parent_id)
)");

if (PHP_SAPI === 'cli') {
    echo "Migration v2 OK\n";
}
