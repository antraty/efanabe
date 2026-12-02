<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';

$mpampianatra_liste = $pdo->query("SELECT id, anarana, fanampiny, taranja FROM mpampianatra ORDER BY anarana")->fetchAll(PDO::FETCH_ASSOC);
$anarana_admin = $_SESSION['anarana'] ?? 'AdminDemo';
$taom_courant = get_taom_pianarana($pdo);

// Pré-remplissage depuis clic dans l'agenda
$prefill_daty = $_GET['daty'] ?? date('Y-m-d');
$prefill_ora_start = $_GET['ora'] ?? '08:00';
$prefill_ora_end = date('H:i', strtotime($prefill_ora_start . ' +1 hour'));

$hafatra = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $lohateny       = trim($_POST['lohateny'] ?? '');
    $karazana       = $_POST['karazana'] ?? 'Fampianarana';
    $daty           = $_POST['daty'] ?? '';
    $ora_manomboka  = $_POST['ora_manomboka'] ?? '';
    $ora_mifarana   = $_POST['ora_mifarana'] ?? '';
    $efitrano       = trim($_POST['efitrano'] ?? '');
    $kilasy         = trim($_POST['kilasy'] ?? '');
    $taom_pianarana = $_POST['taom_pianarana'] ?? $taom_courant;
    $fanamarihana   = trim($_POST['fanamarihana'] ?? '');
    $anarana_admin  = $_POST['anarana_admin'] ?? $anarana_admin;

    $mpampianatra_ids = isset($_POST['mpampianatra_ids']) && is_array($_POST['mpampianatra_ids'])
        ? array_map('intval', $_POST['mpampianatra_ids']) : [];
    $mpampianatra_ids_str = implode(',', $mpampianatra_ids);

    // Résoudre les noms pour la colonne texte `mpampianatra`
    $noms = [];
    foreach ($mpampianatra_liste as $mp) {
        if (in_array((int)$mp['id'], $mpampianatra_ids, true)) {
            $noms[] = trim($mp['anarana'] . ' ' . $mp['fanampiny']);
        }
    }
    $mpampianatra_str = implode(', ', $noms);

    $stmt = $pdo->prepare("INSERT INTO fandaharana
        (lohateny, karazana, daty, ora_manomboka, ora_mifarana, efitrano, mpampianatra, kilasy, fanamarihana, anarana_admin, mpampianatra_ids, taom_pianarana)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$lohateny, $karazana, $daty, $ora_manomboka, $ora_mifarana, $efitrano, $mpampianatra_str, $kilasy, $fanamarihana, $anarana_admin, $mpampianatra_ids_str, $taom_pianarana]);
    $hafatra = '<div class="alert alert-success"><i class="fas fa-check-circle me-1"></i>' . htmlspecialchars(tr('Agenda voatahiry soa aman-tsara!', 'Événement enregistré avec succès !')) . ' <a href="lisitra_fandaharana.php" class="alert-link ms-2">' . htmlspecialchars(tr('Hijery ny Agenda', 'Voir l\'agenda')) . '</a></div>';
}
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(tr('Hanampy fandaharam-potoana', 'Ajouter un événement')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include("../loha.php"); ?>
<?php include("../sisiny_mpitantana.php"); ?>
<main class="votoaty" id="votoaty">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0"><i class="fas fa-calendar-plus me-2"></i><?= htmlspecialchars(tr('Hanampy fandaharam-potoana', 'Ajouter à l\'emploi du temps')) ?></h2>
        <a href="lisitra_fandaharana.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-calendar-alt me-1"></i><?= htmlspecialchars(tr('Agenda', 'Agenda')) ?></a>
    </div>
    <?php if ($hafatra) echo $hafatra; ?>
    <form class="row g-3" method="post" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="anarana_admin" value="<?= htmlspecialchars($anarana_admin) ?>">
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(tr('Lohateny (Taranja / Hetsika)', 'Titre (Matière / Événement)')) ?></label>
            <input type="text" class="form-control" name="lohateny" placeholder="Ex: Matematika, Fanadinana Fizika..." required>
        </div>
        <div class="col-md-3">
            <label class="form-label"><?= htmlspecialchars(tr('Karazana', 'Type')) ?></label>
            <select class="form-select" name="karazana">
                <option value="Fampianarana"><?= htmlspecialchars(tr('Fampianarana', 'Cours')) ?></option>
                <option value="Fanadinana"><?= htmlspecialchars(tr('Fanadinana', 'Examen')) ?></option>
                <option value="Fihaonana"><?= htmlspecialchars(tr('Fihaonana', 'Réunion')) ?></option>
                <option value="Hetsika manokana"><?= htmlspecialchars(tr('Hetsika manokana', 'Événement spécial')) ?></option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label"><?= htmlspecialchars(t('school_year')) ?></label>
            <?= select_taom_pianarana('taom_pianarana', $taom_courant) ?>
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(tr('Daty', 'Date')) ?></label>
            <input type="date" class="form-control" name="daty" value="<?= htmlspecialchars($prefill_daty) ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label"><?= htmlspecialchars(tr('Ora manomboka', 'Heure début')) ?></label>
            <input type="time" class="form-control" name="ora_manomboka" value="<?= htmlspecialchars($prefill_ora_start) ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label"><?= htmlspecialchars(tr('Ora mifarana', 'Heure fin')) ?></label>
            <input type="time" class="form-control" name="ora_mifarana" value="<?= htmlspecialchars($prefill_ora_end) ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(tr('Laharana efitrano', 'Salle')) ?></label>
            <input type="text" class="form-control" name="efitrano" placeholder="Ex: Salle 101">
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(t('class')) ?></label>
            <input type="text" class="form-control" name="kilasy" placeholder="Ex: 4ème, L1...">
        </div>
        <div class="col-md-12">
            <label class="form-label"><?= htmlspecialchars(tr('Mpampianatra (misafidiana, Ctrl na Cmd raha maromaro)', 'Professeur(s) (Ctrl ou Cmd pour sélection multiple)')) ?></label>
            <select class="form-select" name="mpampianatra_ids[]" multiple required size="5">
                <?php foreach ($mpampianatra_liste as $mp): ?>
                    <option value="<?= $mp['id'] ?>">
                        <?= htmlspecialchars($mp['anarana'].' '.$mp['fanampiny']) ?>
                        <?= !empty($mp['taranja']) ? ' (' . htmlspecialchars($mp['taranja']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-12">
            <label class="form-label"><?= htmlspecialchars(tr('Fanamarihana (tsy voatery)', 'Remarque (optionnel)')) ?></label>
            <textarea class="form-control" rows="2" name="fanamarihana"></textarea>
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i><?= htmlspecialchars(t('save')) ?></button>
        </div>
    </form>
</div>
</main>
<?php include("../tongony.php"); ?>
</body>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</html>
