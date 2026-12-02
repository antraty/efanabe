<?php
/**
 * Fonctions helper — configuration globale de l'école
 * Inclure avec : require_once __DIR__ . '/../config/sekoly.php';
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
 * Normalise une liste de matières (découpe les virgules éventuelles, trim, déduplique).
 * @param array<int, string> $items
 * @return array<int, string>
 */
function normalize_taranja_list(array $items): array {
    $result = [];
    foreach ($items as $item) {
        foreach (explode(',', (string)$item) as $part) {
            $part = trim($part);
            if ($part !== '' && !in_array($part, $result, true)) {
                $result[] = $part;
            }
        }
    }
    return $result;
}

/**
 * Renvoie toutes les matières d'un prof depuis mpampianatra_taranja (avec fallback mpampianatra.taranja).
 */
function get_taranja_mpampianatra(PDO $pdo, int $profId): array {
    $rows = [];
    try {
        $stmt = $pdo->prepare("SELECT taranja FROM mpampianatra_taranja WHERE mpampianatra_id=? ORDER BY taranja");
        $stmt->execute([$profId]);
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    } catch (Exception $e) {
        $rows = [];
    }
    if (empty($rows)) {
        try {
            $stmt2 = $pdo->prepare("SELECT taranja FROM mpampianatra WHERE id=?");
            $stmt2->execute([$profId]);
            $legacy = $stmt2->fetchColumn();
            if ($legacy) {
                $rows = [$legacy];
            }
        } catch (Exception $e) {}
    }
    return normalize_taranja_list($rows);
}

/**
 * Remplace les matières d'un prof (DELETE + INSERT).
 * @param array $tarianja Liste de noms de matières
 */
function set_taranja_mpampianatra(PDO $pdo, int $profId, array $tarianja): void {
    $clean = normalize_taranja_list($tarianja);
    $pdo->prepare("DELETE FROM mpampianatra_taranja WHERE mpampianatra_id=?")->execute([$profId]);
    $ins = $pdo->prepare("INSERT IGNORE INTO mpampianatra_taranja (mpampianatra_id, taranja) VALUES (?, ?)");
    foreach ($clean as $t) {
        $ins->execute([$profId, $t]);
    }
}

/**
 * Génère un <select> HTML pour choisir l'année scolaire.
 */
function select_taom_pianarana(string $name, string $selected, string $class = 'form-select'): string {
    $liste = liste_taom_pianarana();
    if (!in_array($selected, $liste, true)) $liste[] = $selected;
    sort($liste);
    $html = "<select name=\"" . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "\" class=\"" . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . "\">";
    foreach ($liste as $t) {
        $sel = ($t === $selected) ? ' selected' : '';
        $html .= "<option value=\"" . htmlspecialchars($t, ENT_QUOTES, 'UTF-8') . "\"$sel>" . htmlspecialchars($t, ENT_QUOTES, 'UTF-8') . "</option>";
    }
    $html .= "</select>";
    return $html;
}

/**
 * Résout un chemin de fichier uploadé (devoirs, devoirs_rendus, rakitra) vers une URL valide
 * avec encodage propre des espaces/caractères spéciaux.
 */
function resolve_upload_url(?string $path): string {
    $path = trim((string)$path);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $path) || $path[0] === '/') {
        return $path;
    }

    $clean = ltrim(str_replace('\\', '/', $path), '/');
    // Nettoyer d'éventuels préfixes ../mpampianatra/
    $clean = preg_replace('#^(?:\.\./)+#', '', $clean);

    $rootDir = realpath(__DIR__ . '/..');
    $subPath = $clean;
    if (strpos($clean, 'templates/') === 0) {
        $urlPath = '/' . $clean;
    } else {
        $profCandidate = $rootDir . '/templates/mpampianatra/' . $clean;
        $eleveCandidate = $rootDir . '/templates/mpianatra/' . $clean;
        if (is_file($profCandidate)) {
            $urlPath = '/templates/mpampianatra/' . $clean;
        } elseif (is_file($eleveCandidate)) {
            $urlPath = '/templates/mpianatra/' . $clean;
        } else {
            $urlPath = '/templates/mpampianatra/' . $clean;
        }
    }

    $segments = explode('/', ltrim($urlPath, '/'));
    $encoded = array_map('rawurlencode', $segments);
    return '/' . implode('/', $encoded);
}
