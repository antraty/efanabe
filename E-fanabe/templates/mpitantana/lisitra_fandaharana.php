<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';

$taom_courant = get_taom_pianarana($pdo);
$taom = $_GET['taom_pianarana'] ?? $taom_courant;
$kilasy_filtre = $_GET['kilasy'] ?? '';
$prof_filtre = $_GET['mpampianatra_id'] ?? '';

$classes_dispo = $pdo->query("SELECT DISTINCT kilasy FROM fandaharana WHERE kilasy IS NOT NULL AND kilasy != '' ORDER BY kilasy")->fetchAll(PDO::FETCH_COLUMN);
$profs_dispo = $pdo->query("SELECT id, anarana, fanampiny FROM mpampianatra ORDER BY anarana")->fetchAll(PDO::FETCH_ASSOC);

$where = ["(taom_pianarana = ? OR taom_pianarana IS NULL OR taom_pianarana = '')"];
$params = [$taom];
if ($kilasy_filtre !== '') {
    $where[] = "kilasy = ?";
    $params[] = $kilasy_filtre;
}
if ($prof_filtre !== '') {
    $where[] = "FIND_IN_SET(?, IFNULL(mpampianatra_ids,''))";
    $params[] = $prof_filtre;
}

$stmt = $pdo->prepare("SELECT * FROM fandaharana WHERE " . implode(' AND ', $where) . " ORDER BY daty ASC, ora_manomboka ASC");
$stmt->execute($params);
$agenda_events = $stmt->fetchAll(PDO::FETCH_ASSOC);

$agenda_role = 'admin';
$agenda_title = tr('Fandaharam-potoana (Admin)', 'Emploi du temps (Admin)');
$agenda_add_url = 'fampidirana_fandaharana.php';

ob_start();
?>
<form method="get" class="row g-2 mb-3 align-items-end">
    <div class="col-auto">
        <label class="form-label mb-1 small fw-bold"><i class="fas fa-calendar me-1"></i><?= htmlspecialchars(t('school_year')) ?></label>
        <?= select_taom_pianarana('taom_pianarana', $taom, 'form-select form-select-sm') ?>
    </div>
    <div class="col-auto">
        <label class="form-label mb-1 small fw-bold"><i class="fas fa-users me-1"></i><?= htmlspecialchars(t('class')) ?></label>
        <select name="kilasy" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value=""><?= htmlspecialchars(tr('Kilasy rehetra', 'Toutes les classes')) ?></option>
            <?php foreach ($classes_dispo as $c): ?>
                <option value="<?= htmlspecialchars($c) ?>" <?= $kilasy_filtre === $c ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <label class="form-label mb-1 small fw-bold"><i class="fas fa-chalkboard-teacher me-1"></i><?= htmlspecialchars(t('role_prof')) ?></label>
        <select name="mpampianatra_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value=""><?= htmlspecialchars(tr('Mpampianatra rehetra', 'Tous les professeurs')) ?></option>
            <?php foreach ($profs_dispo as $p): ?>
                <option value="<?= $p['id'] ?>" <?= (string)$prof_filtre === (string)$p['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($p['anarana'] . ' ' . $p['fanampiny']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter me-1"></i><?= htmlspecialchars(t('filter')) ?></button>
        <a href="lisitra_fandaharana.php" class="btn btn-sm btn-outline-secondary ms-1"><?= htmlspecialchars(tr('Reset', 'Réinitialiser')) ?></a>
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
    <title><?= htmlspecialchars(tr('Lisitra fandaharam-potoana', 'Emploi du temps')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include("../loha.php"); ?>
<?php include("../sisiny_mpitantana.php"); ?>
<main class="votoaty" id="votoaty">
    <?php include __DIR__ . '/../agenda_shared.php'; ?>
</main>
<?php include("../tongony.php"); ?>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
