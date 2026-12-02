<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM fandaharana WHERE id=?");
$stmt->execute([$id]);
$f = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$f) { echo htmlspecialchars(tr('Fandaharana tsy hita.', 'Événement introuvable.')); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $lohateny = $_POST['lohateny'];
    $karazana = $_POST['karazana'];
    $daty = $_POST['daty'];
    $ora_manomboka = $_POST['ora_manomboka'];
    $ora_mifarana = $_POST['ora_mifarana'];
    $efitrano = $_POST['efitrano'];
    $mpampianatra = $_POST['mpampianatra'];
    $kilasy = $_POST['kilasy'];
    $fanamarihana = $_POST['fanamarihana'];
    $anarana_admin = $_SESSION['anarana'] ?? 'AdminDemo';
    $stmt2 = $pdo->prepare("UPDATE fandaharana SET lohateny=?, karazana=?, daty=?, ora_manomboka=?, ora_mifarana=?, efitrano=?, mpampianatra=?, kilasy=?, fanamarihana=?, anarana_admin=? WHERE id=?");
    $stmt2->execute([$lohateny, $karazana, $daty, $ora_manomboka, $ora_mifarana, $efitrano, $mpampianatra, $kilasy, $fanamarihana, $anarana_admin, $id]);
    header('Location: lisitra_fandaharana.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(tr('Ovaina fandaharam-potoana', 'Modifier un événement')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include("../loha.php"); ?>
<?php include("../sisiny_mpitantana.php"); ?>
<main class="votoaty" id="votoaty">
<div class="container py-3">
    <h2 class="mb-4"><i class="fas fa-edit me-2"></i> <?= htmlspecialchars(tr('Ovaina fandaharam-potoana', 'Modifier un événement')) ?></h2>
    <form class="row g-3" method="post" autocomplete="off">
        <?= csrf_field() ?>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(tr('Lohateny', 'Titre')) ?></label>
            <input type="text" class="form-control" name="lohateny" value="<?= htmlspecialchars($f['lohateny']) ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(tr('Karazana', 'Type')) ?></label>
            <select class="form-select" name="karazana">
                <option value="Fampianarana" <?= $f['karazana']=='Fampianarana'?'selected':'' ?>><?= htmlspecialchars(tr('Fampianarana', 'Cours')) ?></option>
                <option value="Fanadinana" <?= $f['karazana']=='Fanadinana'?'selected':'' ?>><?= htmlspecialchars(tr('Fanadinana', 'Examen')) ?></option>
                <option value="Fihaonana" <?= $f['karazana']=='Fihaonana'?'selected':'' ?>><?= htmlspecialchars(tr('Fihaonana', 'Réunion')) ?></option>
                <option value="Hetsika manokana" <?= $f['karazana']=='Hetsika manokana'?'selected':'' ?>><?= htmlspecialchars(tr('Hetsika manokana', 'Événement spécial')) ?></option>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(tr('Daty', 'Date')) ?></label>
            <input type="date" class="form-control" name="daty" value="<?= htmlspecialchars($f['daty']) ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label"><?= htmlspecialchars(tr('Ora manomboka', 'Heure de début')) ?></label>
            <input type="time" class="form-control" name="ora_manomboka" value="<?= htmlspecialchars($f['ora_manomboka']) ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label"><?= htmlspecialchars(tr('Ora mifarana', 'Heure de fin')) ?></label>
            <input type="time" class="form-control" name="ora_mifarana" value="<?= htmlspecialchars($f['ora_mifarana']) ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(tr('Laharana efitrano', 'Salle')) ?></label>
            <input type="text" class="form-control" name="efitrano" value="<?= htmlspecialchars($f['efitrano']) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(t('role_prof')) ?></label>
            <input type="text" class="form-control" name="mpampianatra" value="<?= htmlspecialchars($f['mpampianatra']) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(t('class')) ?></label>
            <input type="text" class="form-control" name="kilasy" value="<?= htmlspecialchars($f['kilasy']) ?>">
        </div>
        <div class="col-md-12">
            <label class="form-label"><?= htmlspecialchars(tr('Fanamarihana (tsy voatery)', 'Remarque (optionnel)')) ?></label>
            <textarea class="form-control" rows="2" name="fanamarihana"><?= htmlspecialchars($f['fanamarihana']) ?></textarea>
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= htmlspecialchars(t('save')) ?></button>
            <a href="lisitra_fandaharana.php" class="btn btn-secondary"><?= htmlspecialchars(t('back')) ?></a>
        </div>
    </form>
</div>
</main>
<?php include("../tongony.php"); ?>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>