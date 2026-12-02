<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpampianatra');
require_once __DIR__ . '/../../config/db.php';

$prof_id = $_SESSION['id'];
$stmt = $pdo->prepare("SELECT * FROM mpampianatra WHERE id=?");
$stmt->execute([$prof_id]);
$prof = $stmt->fetch(PDO::FETCH_ASSOC);

$hafatra = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $finday  = htmlspecialchars($_POST['finday'] ?? '');
    $mailaka = trim($_POST['mailaka'] ?? '');
    $adiresy = htmlspecialchars($_POST['adiresy'] ?? '');

    // Upload photo
    $sary = $prof['sary'];
    if (isset($_FILES['sary']) && $_FILES['sary']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['sary']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            if (!is_dir('../../templates/mpitantana/rakitra_sary/mpampianatra'))
                mkdir('../../templates/mpitantana/rakitra_sary/mpampianatra', 0777, true);
            $sary = uniqid('mpampianatra_').'.'.$ext;
            move_uploaded_file($_FILES['sary']['tmp_name'], '../../templates/mpitantana/rakitra_sary/mpampianatra/'.$sary);
        }
    }

    // Changement de mot de passe
    if (!empty($_POST['tenimiafina_vaovao'])) {
        if (!password_verify($_POST['tenimiafina_taloha'], $prof['tenimiafina'])) {
            $hafatra = '<div class="alert alert-danger">' . htmlspecialchars(tr('Tenimiafina taloha diso.', 'Ancien mot de passe incorrect.')) . '</div>';
        } else {
            $tenimiafina = password_hash($_POST['tenimiafina_vaovao'], PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE mpampianatra SET finday=?, mailaka=?, adiresy=?, sary=?, tenimiafina=? WHERE id=?")
                ->execute([$finday, $mailaka ?: null, $adiresy, $sary, $tenimiafina, $prof_id]);
            $hafatra = '<div class="alert alert-success">' . htmlspecialchars(tr('Mombamomba voavaly soa aman-tsara!', 'Profil mis à jour avec succès !')) . '</div>';
        }
    } else {
        $pdo->prepare("UPDATE mpampianatra SET finday=?, mailaka=?, adiresy=?, sary=? WHERE id=?")
            ->execute([$finday, $mailaka ?: null, $adiresy, $sary, $prof_id]);
        $hafatra = '<div class="alert alert-success">' . htmlspecialchars(tr('Mombamomba voavaly soa aman-tsara!', 'Profil mis à jour avec succès !')) . '</div>';
    }
    // Rafraîchir
    $stmt = $pdo->prepare("SELECT * FROM mpampianatra WHERE id=?");
    $stmt->execute([$prof_id]);
    $prof = $stmt->fetch(PDO::FETCH_ASSOC);
}

$avatar = '/templates/mpitantana/rakitra_sary/mpampianatra/'.htmlspecialchars($prof['sary'] ?? '');
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(t('my_profile')) ?> – <?= htmlspecialchars(t('role_prof')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include("../loha.php"); ?>
<?php include("../sisiny_mpampianatra.php"); ?>
<main class="votoaty" id="votoaty">
<div class="container">
    <h2 class="mb-4"><i class="fas fa-id-card me-2"></i><?= htmlspecialchars(t('my_profile')) ?></h2>
    <?php if ($hafatra) echo $hafatra; ?>
    <div class="row g-4">
        <div class="col-md-3 text-center">
            <?php if (!empty($prof['sary'])): ?>
                <img src="<?= $avatar ?>" class="rounded-circle img-thumbnail mb-2" style="width:120px;height:120px;object-fit:cover;">
            <?php else: ?>
                <div class="bg-secondary rounded-circle d-inline-flex align-items-center justify-content-center mb-2"
                    style="width:120px;height:120px;">
                    <i class="fas fa-user fa-3x text-white"></i>
                </div>
            <?php endif; ?>
            <h5><?= htmlspecialchars($prof['anarana'].' '.$prof['fanampiny']) ?></h5>
            <span class="badge bg-primary"><?= htmlspecialchars($prof['taranja'] ?? '') ?></span>
        </div>
        <div class="col-md-9">
            <form class="row g-3" method="post" enctype="multipart/form-data">
                <div class="col-md-6">
                    <label class="form-label text-muted"><?= htmlspecialchars(tr('Anarana', 'Nom')) ?></label>
                    <p class="form-control-plaintext fw-bold"><?= htmlspecialchars($prof['anarana']) ?></p>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-muted"><?= htmlspecialchars(t('username')) ?></label>
                    <p class="form-control-plaintext fw-bold"><?= htmlspecialchars($prof['solonanarana']) ?></p>
                </div>
                <div class="col-md-6">
                    <label class="form-label"><?= htmlspecialchars(tr('Nomeraon-telefaonina', 'Téléphone')) ?></label>
                    <input type="tel" class="form-control" name="finday" value="<?= htmlspecialchars($prof['finday'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label"><?= htmlspecialchars(tr('Mailaka (Email)', 'Email')) ?></label>
                    <input type="email" class="form-control" name="mailaka" value="<?= htmlspecialchars($prof['mailaka'] ?? '') ?>" placeholder="exemple@email.mg">
                </div>
                <div class="col-md-12">
                    <label class="form-label"><?= htmlspecialchars(tr('Adiresy', 'Adresse')) ?></label>
                    <input type="text" class="form-control" name="adiresy" value="<?= htmlspecialchars($prof['adiresy'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label"><?= htmlspecialchars(tr('Sary vaovao', 'Nouvelle photo')) ?></label>
                    <input type="file" class="form-control" name="sary" accept="image/*">
                </div>
                <hr>
                <h6><i class="fas fa-lock me-2"></i><?= htmlspecialchars(tr('Hanova tenimiafina (avelao foana raha tsy te hanova)', 'Changer le mot de passe (laisser vide si inchangé)')) ?></h6>
                <div class="col-md-4">
                    <label class="form-label"><?= htmlspecialchars(tr('Tenimiafina taloha', 'Ancien mot de passe')) ?></label>
                    <input type="password" class="form-control" name="tenimiafina_taloha">
                </div>
                <div class="col-md-4">
                    <label class="form-label"><?= htmlspecialchars(tr('Tenimiafina vaovao', 'Nouveau mot de passe')) ?></label>
                    <input type="password" class="form-control" name="tenimiafina_vaovao">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i><?= htmlspecialchars(t('save')) ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
</main>
<?php include("../tongony.php"); ?>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
