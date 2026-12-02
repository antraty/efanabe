<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/audit.php';

$type = $_GET['type'] ?? 'mpianatra';

$queries = [
    'mpianatra' => [
        'filename' => 'lisitra_mpianatra.csv',
        'sql' => "SELECT id, anarana, fanampiny, daty_nahaterahana, lahy_vavy, kilasy, taom_pianarana, ray, reny, finday_ray, finday_reny, mailaka_ray, mailaka_reny, solonanarana FROM mpianatra ORDER BY kilasy, anarana",
    ],
    'mpampianatra' => [
        'filename' => 'lisitra_mpampianatra.csv',
        'sql' => "SELECT id, anarana, fanampiny, cin, taranja, diploma, finday, mailaka, solonanarana FROM mpampianatra ORDER BY anarana",
    ],
    'ecolage' => [
        'filename' => 'ecolage_mpianatra.csv',
        'sql' => "SELECT e.id, m.anarana, m.fanampiny, m.kilasy, e.volana, e.taona, e.vola, e.efa_voaloa, e.daty_voaloa FROM ecolage e JOIN mpianatra m ON e.id_mpianatra = m.id ORDER BY e.taona DESC, m.kilasy, m.anarana",
    ],
    'notes' => [
        'filename' => 'naoty_rehetra.csv',
        'sql' => "SELECT n.id, m.anarana, m.fanampiny, n.classe, n.matiere, n.note, n.coefficient, n.telovolana, n.taom_pianarana, n.type_note, n.date_note, n.appreciation FROM notes n JOIN mpianatra m ON n.id_mpianatra = m.id ORDER BY n.classe, n.matiere, m.anarana",
    ],
];

if (!isset($queries[$type])) {
    http_response_code(400);
    die(tr('Karazana fanondranana tsy fantatra.', 'Type d\'export inconnu.'));
}

$rows = $pdo->query($queries[$type]['sql'])->fetchAll(PDO::FETCH_ASSOC);
log_action($pdo, 'EXPORT_CSV', "Fanondranana: {$type} (" . count($rows) . " andalana)");

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $queries[$type]['filename'] . '"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 ho an'ny Excel

if ($rows) {
    fputcsv($out, array_keys($rows[0]), ';');
    foreach ($rows as $row) {
        fputcsv($out, $row, ';');
    }
}
fclose($out);
exit;
