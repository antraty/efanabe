<?php
/**
 * Migration v3 — Multi-matières professeur + config école (année scolaire)
 * Idempotente : peut être relancée sans risque
 */
require_once __DIR__ . '/../config/db.php';

// 1. Table multi-matières professeur
$pdo->exec("
CREATE TABLE IF NOT EXISTS mpampianatra_taranja (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mpampianatra_id INT NOT NULL,
    taranja VARCHAR(100) NOT NULL,
    UNIQUE KEY uk_prof_taranja (mpampianatra_id, taranja),
    FOREIGN KEY (mpampianatra_id) REFERENCES mpampianatra(id) ON DELETE CASCADE
)");

// 2. Migrer les données existantes de mpampianatra.taranja → mpampianatra_taranja
$pdo->exec("
INSERT IGNORE INTO mpampianatra_taranja (mpampianatra_id, taranja)
SELECT id, TRIM(taranja) FROM mpampianatra
WHERE taranja IS NOT NULL AND TRIM(taranja) != ''
");

// 3. Table de configuration globale de l'école
$pdo->exec("
CREATE TABLE IF NOT EXISTS config_sekoly (
    cle VARCHAR(50) PRIMARY KEY,
    valeur VARCHAR(100) NOT NULL
)");

// 4. Valeur par défaut : année scolaire courante
$pdo->exec("
INSERT IGNORE INTO config_sekoly (cle, valeur)
VALUES ('taom_pianarana_ankehitriny', '2025-2026')
");

// 5. Ajouter colonne taom_pianarana dans les tables qui ne l'ont pas encore
$cols = $pdo->query("SHOW COLUMNS FROM fandaharana")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('taom_pianarana', $cols)) {
    $pdo->exec("ALTER TABLE fandaharana ADD COLUMN taom_pianarana VARCHAR(20) DEFAULT '2025-2026'");
}

$cols2 = $pdo->query("SHOW COLUMNS FROM devoirs")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('taom_pianarana', $cols2)) {
    $pdo->exec("ALTER TABLE devoirs ADD COLUMN taom_pianarana VARCHAR(20) DEFAULT '2025-2026'");
}

if (PHP_SAPI === 'cli') {
    echo "Migration v3 OK\n";
    echo "  - Table mpampianatra_taranja créée\n";
    echo "  - Données migrées depuis mpampianatra.taranja\n";
    echo "  - Table config_sekoly créée\n";
    echo "  - Colonnes taom_pianarana ajoutées si manquantes\n";
}
