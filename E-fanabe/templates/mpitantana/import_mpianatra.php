<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/audit.php';

if (isset($_GET['template'])) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="modele_import_mpianatra.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['anarana', 'fanampiny', 'daty_nahaterahana', 'lahy_vavy', 'kilasy', 'solonanarana', 'tenimiafina', 'mailaka_ray', 'finday_ray'], ';');
    fputcsv($out, ['Rakoto', 'Jean', '2010-05-14', 'lahy', '3eme', 'rjean', '123456', 'ray@example.mg', '0340000000'], ';');
    fclose($out);
    exit;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    verify_csrf();
    $file = $_FILES['csv_file']['tmp_name'] ?? '';
    if ($file && is_uploaded_file($file)) {
        $handle = fopen($file, 'r');
        $firstLine = fgets($handle);
        $delim = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $header = fgetcsv($handle, 0, $delim);
        if ($header) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            $header = array_map('trim', $header);
        }

        $imported = 0;
        $skipped = 0;
        $stmt = $pdo->prepare(
            "INSERT INTO mpianatra (anarana, fanampiny, daty_nahaterahana, lahy_vavy, kilasy, solonanarana, tenimiafina, mailaka_ray, finday_ray)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        while (($row = fgetcsv($handle, 0, $delim)) !== false) {
            if (count($row) < 6) {
                $skipped++;
                continue;
            }
            $data = array_combine($header, array_pad($row, count($header), ''));
            $anarana = trim($data['anarana'] ?? '');
            $fanampiny = trim($data['fanampiny'] ?? '');
            $dob = trim($data['daty_nahaterahana'] ?? '2010-01-01');
            $sexe = in_array(strtolower(trim($data['lahy_vavy'] ?? 'lahy')), ['lahy', 'vavy'], true)
                ? strtolower(trim($data['lahy_vavy']))
                : 'lahy';
            $kilasy = trim($data['kilasy'] ?? '');
            $username = trim($data['solonanarana'] ?? '');
            $rawPass = trim($data['tenimiafina'] ?? '123456');
            $mailRay = trim($data['mailaka_ray'] ?? '') ?: null;
            $telRay = trim($data['finday_ray'] ?? '') ?: null;

            if (!$anarana || !$fanampiny || !$username) {
                $skipped++;
                continue;
            }

            try {
                $stmt->execute([
                    $anarana,
                    $fanampiny,
                    $dob,
                    $sexe,
                    $kilasy,
                    $username,
                    password_hash($rawPass ?: '123456', PASSWORD_DEFAULT),
                    $mailRay,
                    $telRay,
                ]);
                $imported++;
            } catch (PDOException $e) {
                $skipped++;
            }
        }
        fclose($handle);
        log_action($pdo, 'IMPORT_CSV', "Import mpianatra: {$imported} nampidirina, {$skipped} tsy tafiditra");
        $message = "<div class='alert alert-success'>Vita ny fanafarana : <strong>{$imported}</strong> mpianatra tafiditra ({$skipped} tsy voaray na efa misy).</div>";
    } else {
        $message = "<div class='alert alert-danger'>Misy olana ny rakitra CSV nalefa.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="mg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hanafatra Mpianatra (Import CSV)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include __DIR__ . '/../loha.php'; ?>
<?php include __DIR__ . '/../sisiny_mpitantana.php'; ?>
<main class="votoaty" id="votoaty">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-file-import me-2"></i> Hanafatra Mpianatra (CSV)</h2>
        <a href="?template=1" class="btn btn-outline-primary"><i class="fas fa-download me-1"></i> Haka modely CSV</a>
    </div>
    <?= $message ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Rakitra CSV (misaraka amin'ny <code>;</code> na <code>,</code>)</label>
                    <input type="file" name="csv_file" accept=".csv,text/csv" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-success"><i class="fas fa-upload me-1"></i> Hanafatra</button>
                <a href="lisitra_mpianatra.php" class="btn btn-secondary">Hiverina</a>
            </form>
        </div>
    </div>
</div>
</main>
<?php include __DIR__ . '/../tongony.php'; ?>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
