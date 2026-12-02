<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';

$hafatra = "";
$taom_courant = get_taom_pianarana($pdo);
$taom_pianarana_ankehitriny = $taom_courant;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $anarana           = htmlspecialchars($_POST['anarana']);
    $fanampiny         = htmlspecialchars($_POST['fanampiny']);
    $daty_nahaterahana = $_POST['daty_nahaterahana'];
    $lahy_vavy         = $_POST['lahy_vavy'];
    $ray               = htmlspecialchars($_POST['ray'] ?? '');
    $reny              = htmlspecialchars($_POST['reny'] ?? '');
    $finday_ray        = htmlspecialchars($_POST['finday_ray'] ?? '');
    $finday_reny       = htmlspecialchars($_POST['finday_reny'] ?? '');
    $mailaka_ray       = trim($_POST['mailaka_ray'] ?? '');
    $mailaka_reny      = trim($_POST['mailaka_reny'] ?? '');
    $adiresy           = htmlspecialchars($_POST['adiresy'] ?? '');
    $kilasy            = htmlspecialchars($_POST['kilasy']);
    $taom_pianarana    = htmlspecialchars($_POST['taom_pianarana'] ?? $taom_courant);
    $solonanarana      = trim($_POST['solonanarana']);
    $tenimiafina       = password_hash($_POST['tenimiafina'], PASSWORD_DEFAULT);

    // Photo
    $anarana_sary = null;
    if (isset($_FILES['sary']) && $_FILES['sary']['error'] === UPLOAD_ERR_OK) {
        $fanitarana = strtolower(pathinfo($_FILES['sary']['name'], PATHINFO_EXTENSION));
        if (in_array($fanitarana, ['jpg','jpeg','png','gif','webp'])) {
            if (!is_dir('rakitra_sary/mpianatra')) mkdir('rakitra_sary/mpianatra', 0777, true);
            $anarana_sary = uniqid('mpianatra_').'.'.$fanitarana;
            move_uploaded_file($_FILES['sary']['tmp_name'], 'rakitra_sary/mpianatra/'.$anarana_sary);
        }
    }

    $fanamarinana = $pdo->prepare("SELECT id FROM mpianatra WHERE solonanarana = ?");
    $fanamarinana->execute([$solonanarana]);
    if ($fanamarinana->fetch()) {
        $hafatra = '<div class="alert alert-danger">' . htmlspecialchars(tr("Efa misy mampiasa io solon'anarana io.", "Ce nom d'utilisateur existe déjà.")) . '</div>';
    } else {
        $fanoratra = $pdo->prepare("INSERT INTO mpianatra
            (anarana, fanampiny, daty_nahaterahana, lahy_vavy, ray, reny, finday_ray, finday_reny, mailaka_ray, mailaka_reny, adiresy, kilasy, taom_pianarana, solonanarana, tenimiafina, sary)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $ok = $fanoratra->execute([
            $anarana, $fanampiny, $daty_nahaterahana, $lahy_vavy,
            $ray, $reny, $finday_ray, $finday_reny,
            $mailaka_ray ?: null, $mailaka_reny ?: null,
            $adiresy, $kilasy, $taom_pianarana, $solonanarana, $tenimiafina, $anarana_sary
        ]);
        if ($ok) {
            $hafatra = '<div class="alert alert-success"><i class="fas fa-check-circle me-1"></i>' . htmlspecialchars(tr("Mpianatra voasoratra soa aman-tsara!", "Élève inscrit avec succès !")) . '</div>';
        } else {
            $hafatra = '<div class="alert alert-danger">' . htmlspecialchars(tr("Nisy olana tamin'ny fisoratana anarana.", "Erreur lors de l'inscription.")) . '</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(tr('Fisoratana anarana mpianatra', 'Inscription élève')) ?></title>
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
        <h2><i class="fas fa-user-plus me-2"></i><?= htmlspecialchars(tr('Fisoratana anarana mpianatra', 'Inscription élève')) ?></h2>
        <?php if ($hafatra) echo $hafatra; ?>
        <form class="row g-3 mt-2" method="post" enctype="multipart/form-data" autocomplete="off">
            <?= csrf_field() ?>
            <div class="col-md-6">
                <label class="form-label"><?= htmlspecialchars(tr('Anarana', 'Nom')) ?></label>
                <input type="text" class="form-control" name="anarana" required>
            </div>
            <div class="col-md-6">
                <label class="form-label"><?= htmlspecialchars(tr('Fanampiny', 'Prénom')) ?></label>
                <input type="text" class="form-control" name="fanampiny" required>
            </div>
            <div class="col-md-6">
                <label class="form-label"><?= htmlspecialchars(tr('Daty nahaterahana', 'Date de naissance')) ?></label>
                <input type="date" class="form-control" name="daty_nahaterahana" required>
            </div>
            <div class="col-md-6">
                <label class="form-label"><?= htmlspecialchars(tr('Lahy/Vavy', 'Sexe')) ?></label>
                <select class="form-select" name="lahy_vavy" required>
                    <option value="lahy"><?= htmlspecialchars(tr('Lahy', 'Garçon')) ?></option>
                    <option value="vavy"><?= htmlspecialchars(tr('Vavy', 'Fille')) ?></option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label"><?= htmlspecialchars(tr('Anarana kilasy', 'Classe')) ?> <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="kilasy" placeholder="Ex: 4ème, L1, Terminale..." required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold"><i class="fas fa-calendar me-1"></i><?= htmlspecialchars(t('school_year')) ?> <span class="text-danger">*</span></label>
                <?= select_taom_pianarana('taom_pianarana', $taom_courant, 'form-select') ?>
                <small class="text-muted"><?= htmlspecialchars(tr('Taom-pianarana ankehitriny :', 'Année scolaire en cours :')) ?> <strong><?= htmlspecialchars($taom_courant) ?></strong></small>
            </div>
            <div class="col-md-6">
                <label class="form-label"><?= htmlspecialchars(tr('Anarana ray', 'Nom du père')) ?></label>
                <input type="text" class="form-control" name="ray">
            </div>
            <div class="col-md-6">
                <label class="form-label"><?= htmlspecialchars(tr('Anarana reny', 'Nom de la mère')) ?></label>
                <input type="text" class="form-control" name="reny">
            </div>
            <div class="col-md-6">
                <label class="form-label"><?= htmlspecialchars(tr('Nomeraon-telefaonina ray', 'Téléphone du père')) ?></label>
                <input type="tel" class="form-control" name="finday_ray">
            </div>
            <div class="col-md-6">
                <label class="form-label"><?= htmlspecialchars(tr('Mailaka ray', 'Email du père')) ?></label>
                <input type="email" class="form-control" name="mailaka_ray" placeholder="pere@email.mg">
            </div>
            <div class="col-md-6">
                <label class="form-label"><?= htmlspecialchars(tr('Nomeraon-telefaonina reny', 'Téléphone de la mère')) ?></label>
                <input type="tel" class="form-control" name="finday_reny">
            </div>
            <div class="col-md-6">
                <label class="form-label"><?= htmlspecialchars(tr('Mailaka reny', 'Email de la mère')) ?></label>
                <input type="email" class="form-control" name="mailaka_reny" placeholder="mere@email.mg">
            </div>
            <div class="col-md-6">
                <label class="form-label"><?= htmlspecialchars(tr('Adiresy', 'Adresse')) ?></label>
                <input type="text" class="form-control" name="adiresy">
            </div>
            <div class="col-md-6">
                <label class="form-label"><span class="text-danger">*</span> <?= htmlspecialchars(t('username')) ?></label>
                <input type="text" class="form-control" name="solonanarana" required>
            </div>
            <div class="col-md-6">
                <label class="form-label"><span class="text-danger">*</span> <?= htmlspecialchars(t('password')) ?></label>
                <input type="password" class="form-control" name="tenimiafina" required>
            </div>
            <div class="col-md-6">
                <label class="form-label"><?= htmlspecialchars(tr('Sary (tsy voatery)', 'Photo de profil (optionnel)')) ?></label>
                <input type="file" class="form-control" name="sary" accept="image/*">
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
