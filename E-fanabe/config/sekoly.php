<?php
/**
 * Fonctions helper — configuration globale de l'école
 * Inclure avec : require_once __DIR__ . '/../config/sekoly.php';
 * (ou '/../../../config/sekoly.php' selon la profondeur)
 */

/**
 * Renvoie l'année scolaire courante configurée en DB.
 */
function get_taom_pianarana(PDO $pdo): string {
    try {
        $r = $pdo->query("SELECT valeur FROM config_sekoly WHERE cle='taom_pianarana_ankehitriny'")->fetchColumn();
        return $r ?: '2025-2026';
    } catch (Exception $e) {
        return '2025-2026';
    }
}

/**
 * Modifie l'année scolaire courante en DB.
 */
function set_taom_pianarana(PDO $pdo, string $taona): void {
    $pdo->prepare("INSERT INTO config_sekoly (cle, valeur) VALUES ('taom_pianarana_ankehitriny', ?)
        ON DUPLICATE KEY UPDATE valeur=?")->execute([$taona, $taona]);
}

/**
 * Génère une liste d'années scolaires autour de l'année courante.
 * Ex : ['2023-2024','2024-2025','2025-2026','2026-2027','2027-2028']
 */
function liste_taom_pianarana(int $avant = 2, int $apres = 2): array {
    $annee_courante = (int) date('Y');
    $liste = [];
    for ($i = -$avant; $i <= $apres; $i++) {
        $a = $annee_courante + $i;
        $liste[] = $a . '-' . ($a + 1);
    }
    return $liste;
}

/**
 * Renvoie toutes les matières d'un prof depuis mpampianatra_taranja.
 */
function get_taranja_mpampianatra(PDO $pdo, int $profId): array {
    try {
        $stmt = $pdo->prepare("SELECT taranja FROM mpampianatra_taranja WHERE mpampianatra_id=? ORDER BY taranja");
        $stmt->execute([$profId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Remplace les matières d'un prof (DELETE + INSERT).
 * @param array $tarianja Liste de noms de matières
 */
function set_taranja_mpampianatra(PDO $pdo, int $profId, array $tarianja): void {
    $pdo->prepare("DELETE FROM mpampianatra_taranja WHERE mpampianatra_id=?")->execute([$profId]);
    $ins = $pdo->prepare("INSERT IGNORE INTO mpampianatra_taranja (mpampianatra_id, taranja) VALUES (?, ?)");
    foreach ($tarianja as $t) {
        $t = trim($t);
        if ($t !== '') $ins->execute([$profId, $t]);
    }
}

/**
 * Génère un <select> HTML pour choisir l'année scolaire.
 */
function select_taom_pianarana(string $name, string $selected, string $class = 'form-select'): string {
    $liste = liste_taom_pianarana();
    // S'assurer que la valeur sélectionnée est dans la liste
    if (!in_array($selected, $liste)) $liste[] = $selected;
    sort($liste);
    $html = "<select name=\"$name\" class=\"$class\">";
    foreach ($liste as $t) {
        $sel = ($t === $selected) ? ' selected' : '';
        $html .= "<option value=\"" . htmlspecialchars($t) . "\"$sel>" . htmlspecialchars($t) . "</option>";
    }
    $html .= "</select>";
    return $html;
}
