<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpianatra');
require_once __DIR__ . '/../../config/db.php';

$mp_id = $_SESSION['id'];
$stmt = $pdo->prepare("SELECT * FROM mpianatra WHERE id=?");
$stmt->execute([$mp_id]);
$mp = $stmt->fetch(PDO::FETCH_ASSOC);

$hafatra = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Changement de mot de passe uniquement
    if (!empty($_POST['tenimiafina_vaovao'])) {
        if (!password_verify($_POST['tenimiafina_taloha'], $mp['tenimiafina'])) {
            $hafatra = '<div class="alert alert-danger">' . htmlspecialchars(tr('Tenimiafina taloha diso.', 'Ancien mot de passe incorrect.')) . '</div>';
        } else {
            $tenimiafina = password_hash($_POST['tenimiafina_vaovao'], PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE mpianatra SET tenimiafina=? WHERE id=?")->execute([$tenimiafina, $mp_id]);
            $hafatra = '<div class="alert alert-success">' . htmlspecialchars(tr('Tenimiafina voavaly soa aman-tsara!', 'Mot de passe modifié avec succès !')) . '</div>';
        }
    }
}

$avatar = !empty($mp['sary']) ? '/templates/mpitantana/rakitra_sary/mpianatra/'.htmlspecialchars($mp['sary']) : null;
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(t('my_profile')) ?> – <?= htmlspecialchars(t('role_student')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include("../loha.php"); ?>
<?php include("../sisiny_mpianatra.php"); ?>
<main class="votoaty" id="votoaty">
<div class="container">
    <h2 class="mb-4"><i class="fas fa-id-card me-2"></i><?= htmlspecialchars(t('my_profile')) ?></h2>
    <?php if ($hafatra) echo $hafatra; ?>
    <div class="row g-4">
        <div class="col-md-3 text-center">
            <?php if ($avatar): ?>
                <img src="<?= $avatar ?>" class="rounded-circle img-thumbnail mb-2" style="width:120px;height:120px;object-fit:cover;">
            <?php else: ?>
                <div class="bg-secondary rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width:120px;height:120px;">
                    <i class="fas fa-user-graduate fa-3x text-white"></i>
                </div>
            <?php endif; ?>
            <h5><?= htmlspecialchars($mp['anarana'].' '.($mp['fanampiny'] ?? '')) ?></h5>
            <span class="badge bg-info text-dark"><?= htmlspecialchars($mp['kilasy'] ?? '') ?></span>
        </div>
        <div class="col-md-9">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="text-muted small"><?= htmlspecialchars(t('username')) ?></label>
                    <p class="fw-bold"><?= htmlspecialchars($mp['solonanarana'] ?? '') ?></p>
                </div>
                <div class="col-md-6">
                    <label class="text-muted small"><?= htmlspecialchars(tr('Daty nahaterahana', 'Date de naissance')) ?></label>
                    <p><?= !empty($mp['daty_nahaterahana']) ? date('d/m/Y', strtotime($mp['daty_nahaterahana'])) : '–' ?></p>
                </div>
                <div class="col-md-6">
                    <label class="text-muted small"><?= htmlspecialchars(t('class')) ?></label>
                    <p><?= htmlspecialchars($mp['kilasy'] ?? '') ?></p>
                </div>
                <div class="col-md-6">
                    <label class="text-muted small"><?= htmlspecialchars(tr('Nomeraon-telefaonina Ray/Reny', 'Téléphone Parents')) ?></label>
                    <p><?= htmlspecialchars($mp['finday_ray'] ?? '–') ?></p>
                </div>
                <div class="col-md-6">
                    <label class="text-muted small"><?= htmlspecialchars(tr('Email Ray', 'Email Père')) ?></label>
                    <p><?= htmlspecialchars($mp['mailaka_ray'] ?? '–') ?></p>
                </div>
                <div class="col-md-6">
                    <label class="text-muted small"><?= htmlspecialchars(tr('Email Reny', 'Email Mère')) ?></label>
                    <p><?= htmlspecialchars($mp['mailaka_reny'] ?? '–') ?></p>
                </div>
            </div>
            <form class="row g-3" method="post">
                <h6><i class="fas fa-lock me-2"></i><?= htmlspecialchars(tr('Hanova tenimiafina', 'Changer le mot de passe')) ?></h6>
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
