<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM mpianatra WHERE id=?");
$stmt->execute([$id]);
$mpianatra = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$mpianatra) { echo htmlspecialchars(tr('Mpianatra tsy hita.', 'Élève introuvable.')); exit; }

$hafatra = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $anarana           = htmlspecialchars($_POST['anarana']);
    $fanampiny         = htmlspecialchars($_POST['fanampiny']);
    $daty_nahaterahana = $_POST['daty_nahaterahana'];
    $lahy_vavy         = $_POST['lahy_vavy'];
    $kilasy            = htmlspecialchars($_POST['kilasy']);
    $mailaka_ray       = trim($_POST['mailaka_ray'] ?? '');
    $mailaka_reny      = trim($_POST['mailaka_reny'] ?? '');
    $finday_ray        = htmlspecialchars($_POST['finday_ray'] ?? '');
    $solonanarana      = trim($_POST['solonanarana'] ?? '');
    $tenimiafina_vaovao= $_POST['tenimiafina_vaovao'] ?? '';

    $chk = $pdo->prepare("SELECT id FROM mpianatra WHERE solonanarana = ? AND id != ?");
    $chk->execute([$solonanarana, $id]);
    if ($solonanarana === '' || $chk->fetch()) {
        $hafatra = '<div class="alert alert-danger">' . htmlspecialchars(tr("Efa misy mampiasa io solon'anarana io na foana.", "Ce nom d'utilisateur est déjà utilisé ou vide.")) . '</div>';
    } else {
        // Upload photo
        $anarana_sary = $mpianatra['sary'] ?? null;
        if (isset($_FILES['sary']) && $_FILES['sary']['error'] === UPLOAD_ERR_OK) {
            $fanitarana = strtolower(pathinfo($_FILES['sary']['name'], PATHINFO_EXTENSION));
            if (in_array($fanitarana, ['jpg','jpeg','png','gif','webp'])) {
                if (!is_dir('rakitra_sary/mpianatra')) mkdir('rakitra_sary/mpianatra', 0777, true);
                $anarana_sary = uniqid('mpianatra_').'.'.$fanitarana;
                move_uploaded_file($_FILES['sary']['tmp_name'], 'rakitra_sary/mpianatra/'.$anarana_sary);
            }
        }

        if ($tenimiafina_vaovao !== '') {
            $hash = password_hash($tenimiafina_vaovao, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE mpianatra
                SET anarana=?, fanampiny=?, daty_nahaterahana=?, lahy_vavy=?, kilasy=?,
                    mailaka_ray=?, mailaka_reny=?, finday_ray=?, solonanarana=?, tenimiafina=?, sary=?
                WHERE id=?");
            $ok = $stmt->execute([$anarana, $fanampiny, $daty_nahaterahana, $lahy_vavy, $kilasy,
                $mailaka_ray ?: null, $mailaka_reny ?: null, $finday_ray ?: null, $solonanarana, $hash, $anarana_sary, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE mpianatra
                SET anarana=?, fanampiny=?, daty_nahaterahana=?, lahy_vavy=?, kilasy=?,
                    mailaka_ray=?, mailaka_reny=?, finday_ray=?, solonanarana=?, sary=?
                WHERE id=?");
            $ok = $stmt->execute([$anarana, $fanampiny, $daty_nahaterahana, $lahy_vavy, $kilasy,
                $mailaka_ray ?: null, $mailaka_reny ?: null, $finday_ray ?: null, $solonanarana, $anarana_sary, $id]);
        }
        if ($ok) {
            header('Location: lisitra_mpianatra.php?ok=1');
            exit;
        } else {
            $hafatra = '<div class="alert alert-danger">' . htmlspecialchars(tr("Nisy olana tamin'ny fanavaozana.", "Erreur lors de la mise à jour.")) . '</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(tr('Ovaina mpianatra', 'Modifier l\'élève')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include("../loha.php"); ?>
<?php include("../sisiny_mpitantana.php"); ?>
<main class="votoaty" id="votoaty">
<div class="container">
    <h2 class="mb-4"><i class="fas fa-user-edit me-2"></i><?= htmlspecialchars(tr('Ovaina mpianatra', 'Modifier l\'élève')) ?></h2>
    <?php if ($hafatra) echo $hafatra; ?>
    <form class="row g-3" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(tr('Anarana', 'Nom')) ?></label>
            <input type="text" class="form-control" name="anarana" value="<?= htmlspecialchars($mpianatra['anarana']) ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(tr('Fanampiny', 'Prénom')) ?></label>
            <input type="text" class="form-control" name="fanampiny" value="<?= htmlspecialchars($mpianatra['fanampiny']) ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(tr('Daty nahaterahana', 'Date de naissance')) ?></label>
            <input type="date" class="form-control" name="daty_nahaterahana" value="<?= htmlspecialchars($mpianatra['daty_nahaterahana']) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(tr('Lahy/Vavy', 'Sexe')) ?></label>
            <select class="form-select" name="lahy_vavy">
                <option value="lahy" <?= $mpianatra['lahy_vavy']==='lahy'?'selected':'' ?>><?= htmlspecialchars(tr('Lahy', 'Masculin')) ?></option>
                <option value="vavy" <?= $mpianatra['lahy_vavy']==='vavy'?'selected':'' ?>><?= htmlspecialchars(tr('Vavy', 'Féminin')) ?></option>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(t('class')) ?></label>
            <input type="text" class="form-control" name="kilasy" value="<?= htmlspecialchars($mpianatra['kilasy']) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(tr('Finday Ray/Ray Aman-dreny', 'Téléphone du parent')) ?></label>
            <input type="tel" class="form-control" name="finday_ray" value="<?= htmlspecialchars($mpianatra['finday_ray'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(tr('Mailaka Ray', 'Email du père')) ?></label>
            <input type="email" class="form-control" name="mailaka_ray" value="<?= htmlspecialchars($mpianatra['mailaka_ray'] ?? '') ?>" placeholder="ray@email.mg">
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(tr('Mailaka Reny', 'Email de la mère')) ?></label>
            <input type="email" class="form-control" name="mailaka_reny" value="<?= htmlspecialchars($mpianatra['mailaka_reny'] ?? '') ?>" placeholder="reny@email.mg">
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(t('username')) ?></label>
            <input type="text" class="form-control" name="solonanarana" value="<?= htmlspecialchars($mpianatra['solonanarana'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(tr('Tenimiafina vaovao', 'Nouveau mot de passe')) ?> <small class="text-muted">(<?= htmlspecialchars(tr('avelao foana raha tsy ovaina', 'laisser vide pour ne pas modifier')) ?>)</small></label>
            <input type="password" class="form-control" name="tenimiafina_vaovao" autocomplete="new-password" placeholder="••••••••">
        </div>
        <div class="col-md-6">
            <label class="form-label"><?= htmlspecialchars(tr('Sary vaovao (tsy voatery)', 'Nouvelle photo (optionnel)')) ?></label>
            <input type="file" class="form-control" name="sary" accept="image/*">
            <?php if (!empty($mpianatra['sary'])): ?>
                <small class="text-muted"><?= htmlspecialchars(tr('Sary ankehitriny:', 'Photo actuelle :')) ?> <?= htmlspecialchars($mpianatra['sary']) ?></small>
            <?php endif; ?>
        </div>
        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i><?= htmlspecialchars(t('save')) ?></button>
            <a href="lisitra_mpianatra.php" class="btn btn-secondary"><?= htmlspecialchars(t('cancel')) ?></a>
        </div>
    </form>
</div>
</main>
<?php include("../tongony.php"); ?>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
