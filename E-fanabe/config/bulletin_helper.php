<?php
require_once __DIR__ . '/lang.php';

/**
 * Calcul du bulletin scolaire (moyennes pondérées par matière, moyenne générale,
 * et récapitulatif des absences/retards) pour un élève donné.
 */
function build_student_bulletin(PDO $pdo, int $studentId, int $trimester = 1, string $schoolYear = '2025-2026'): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM mpianatra WHERE id = ?");
    $stmt->execute([$studentId]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$student) {
        return null;
    }

    $stmt = $pdo->prepare(
        "SELECT matiere,
                AVG(note) AS avg_simple,
                SUM(note * COALESCE(coefficient, 1)) / NULLIF(SUM(COALESCE(coefficient, 1)), 0) AS avg_weighted,
                MAX(COALESCE(coefficient, 1)) AS coef,
                COUNT(*) AS nb_notes
         FROM notes
         WHERE id_mpianatra = ?
           AND COALESCE(telovolana, 1) = ?
           AND COALESCE(taom_pianarana, '2025-2026') = ?
         GROUP BY matiere
         ORDER BY matiere ASC"
    );
    $stmt->execute([$studentId, $trimester, $schoolYear]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalWeighted = 0.0;
    $totalCoef = 0.0;
    foreach ($subjects as &$sub) {
        $avg = (float) ($sub['avg_weighted'] ?? $sub['avg_simple'] ?? 0);
        $coef = (float) ($sub['coef'] ?? 1);
        $sub['moyenne'] = round($avg, 2);
        $sub['appreciation'] = bulletin_appreciation($avg);
        $totalWeighted += $avg * $coef;
        $totalCoef += $coef;
    }
    unset($sub);

    $generalAvg = $totalCoef > 0 ? round($totalWeighted / $totalCoef, 2) : null;

    // Absences et retards
    $stmtAtt = $pdo->prepare(
        "SELECT
            SUM(CASE WHEN karazana = 'Absence' THEN 1 ELSE 0 END) AS absences,
            SUM(CASE WHEN karazana = 'Retard' THEN 1 ELSE 0 END) AS retards
         FROM fahatarana_tsy_fahatongavana
         WHERE sokajy = 'mpianatra' AND id_persona = ?"
    );
    $stmtAtt->execute([$studentId]);
    $att = $stmtAtt->fetch(PDO::FETCH_ASSOC) ?: ['absences' => 0, 'retards' => 0];

    return [
        'student' => $student,
        'subjects' => $subjects,
        'general_avg' => $generalAvg,
        'general_appreciation' => $generalAvg !== null ? bulletin_appreciation($generalAvg) : tr('Tsy mbola misy naoty', 'Aucune note pour le moment'),
        'absences' => (int) ($att['absences'] ?? 0),
        'retards' => (int) ($att['retards'] ?? 0),
    ];
}

function bulletin_appreciation(float $avg): string
{
    if ($avg >= 16) return tr('Tsara indrindra', 'Très bien');
    if ($avg >= 14) return tr('Tsara', 'Bien');
    if ($avg >= 12) return tr('Antonony tsara', 'Assez bien');
    if ($avg >= 10) return tr('Antonony', 'Passable');
    return tr('Tokony hiezaka', 'À améliorer');
}
