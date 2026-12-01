<?php
/**
 * Migration v4 — contraintes d'intégrité et index pour les notes et paiements.
 * Interrompt la migration si des références orphelines existent déjà.
 */
require_once __DIR__ . '/../config/db.php';

function v4_table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $stmt->execute([$table]);
    return (int) $stmt->fetchColumn() > 0;
}

function v4_index_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND SEQ_IN_INDEX = 1'
    );
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

function v4_foreign_key_exists(PDO $pdo, string $table, string $column, string $referencedTable): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME = ?'
    );
    $stmt->execute([$table, $column, $referencedTable]);
    return (int) $stmt->fetchColumn() > 0;
}

function v4_assert_no_orphans(PDO $pdo, string $sql, string $relationship): void
{
    $count = (int) $pdo->query($sql)->fetchColumn();
    if ($count > 0) {
        throw new RuntimeException(
            "$count référence(s) orpheline(s) dans $relationship. Corrigez ces données avant de relancer la migration v4."
        );
    }
}

$tables = ['mpianatra', 'mpampianatra', 'notes', 'ecolage'];
foreach ($tables as $table) {
    if (!v4_table_exists($pdo, $table)) {
        throw new RuntimeException("Table manquante: $table. Importez d'abord database/e_fanabe.sql.");
    }
}

v4_assert_no_orphans(
    $pdo,
    'SELECT COUNT(*) FROM notes n LEFT JOIN mpianatra m ON m.id = n.id_mpianatra WHERE m.id IS NULL',
    'notes.id_mpianatra'
);
v4_assert_no_orphans(
    $pdo,
    'SELECT COUNT(*) FROM notes n LEFT JOIN mpampianatra p ON p.id = n.id_prof WHERE p.id IS NULL',
    'notes.id_prof'
);
v4_assert_no_orphans(
    $pdo,
    'SELECT COUNT(*) FROM ecolage e LEFT JOIN mpianatra m ON m.id = e.id_mpianatra WHERE m.id IS NULL',
    'ecolage.id_mpianatra'
);

$relations = [
    ['notes', 'id_prof', 'mpampianatra', 'fk_notes_prof'],
    ['notes', 'id_mpianatra', 'mpianatra', 'fk_notes_student'],
    ['ecolage', 'id_mpianatra', 'mpianatra', 'fk_ecolage_student'],
];

foreach ($relations as [$table, $column, $referencedTable, $constraint]) {
    if (!v4_index_exists($pdo, $table, $column)) {
        $pdo->exec("ALTER TABLE `$table` ADD INDEX `idx_{$table}_{$column}` (`$column`)");
    }
    if (!v4_foreign_key_exists($pdo, $table, $column, $referencedTable)) {
        $deleteRule = $table === 'notes' && $column === 'id_prof' ? 'RESTRICT' : 'CASCADE';
        $pdo->exec(
            "ALTER TABLE `$table` ADD CONSTRAINT `$constraint` FOREIGN KEY (`$column`) " .
            "REFERENCES `$referencedTable` (`id`) ON DELETE $deleteRule"
        );
    }
}

if (PHP_SAPI === 'cli') {
    echo "Migration v4 OK\n";
    echo "  - Index et clés étrangères ajoutés à notes et ecolage\n";
}