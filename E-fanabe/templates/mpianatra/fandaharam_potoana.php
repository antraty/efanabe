<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpianatra');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';

if (!isset($_SESSION['id']) || $_SESSION['profil'] !== 'mpianatra') {
    header('Location: ../fidirana.php');
    exit;
}

$kilasy = $_SESSION['kilasy'] ?? '';
$taom_courant = get_taom_pianarana($pdo);
$taom = $_GET['taom_pianarana'] ?? $taom_courant;

$stmt = $pdo->prepare("SELECT * FROM fandaharana WHERE kilasy = ? AND (taom_pianarana = ? OR taom_pianarana IS NULL OR taom_pianarana = '') ORDER BY daty, ora_manomboka");
$stmt->execute([$kilasy, $taom]);
$agenda_events = $stmt->fetchAll(PDO::FETCH_ASSOC);

$agenda_role = 'mpianatra';
$agenda_title = tr('Fandaharam-potoana', 'Emploi du temps') . ' (' . t('class') . ' ' . $kilasy . ')';

ob_start();
?>
<form method="get" class="row g-2 mb-3 align-items-end">
    <div class="col-auto">
        <label class="form-label mb-1 small fw-bold"><i class="fas fa-calendar me-1"></i><?= htmlspecialchars(t('school_year')) ?></label>
        <?= select_taom_pianarana('taom_pianarana', $taom, 'form-select form-select-sm') ?>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter me-1"></i><?= htmlspecialchars(t('filter')) ?></button>
    </div>
</form>
<?php
$agenda_filters_html = ob_get_clean();
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(t('schedule')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include("../loha.php"); ?>
<?php include("../sisiny_mpianatra.php"); ?>
<main class="votoaty" id="votoaty">
    <?php include __DIR__ . '/../agenda_shared.php'; ?>
</main>
<?php include("../tongony.php"); ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../script.js"></script>
</body>
</html>
