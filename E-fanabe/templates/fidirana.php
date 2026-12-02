<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/lang.php';
require_once __DIR__ . '/../config/sekoly.php';
$hafatra = "";

if (isset($_GET['created']) && $_GET['created'] === '1') {
    $hafatra = '<div class="alert alert-success">' . htmlspecialchars(tr("Voasoratra soa aman-tsara ny mpitantana! Afaka miditra ianao izao.", "Administrateur créé avec succès ! Vous pouvez maintenant vous connecter.")) . '</div>';
}

$adminCount = (int) $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $solonanarana = trim($_POST['solonanarana'] ?? '');
    $tenimiafina = $_POST['tenimiafina'] ?? '';
    $profil = $_POST['profil'] ?? '';

    if ($profil === "mpampianatra") {
        $stmt = $pdo->prepare("SELECT * FROM mpampianatra WHERE solonanarana = ?");
        $stmt->execute([$solonanarana]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && password_verify($tenimiafina, $user['tenimiafina'])) {
            $_SESSION['id'] = $user['id'];
            $_SESSION['anarana'] = $user['anarana'];
            $_SESSION['solonanarana'] = $user['solonanarana'];
            $_SESSION['profil'] = 'mpampianatra';
            $tarianja_rehetra = get_taranja_mpampianatra($pdo, (int)$user['id']);
            $_SESSION['tarianja_rehetra'] = $tarianja_rehetra;
            $_SESSION['matiere'] = $tarianja_rehetra[0] ?? '';
            session_write_close();
            header("Location: mpampianatra/lohany_mpampianatra.php");
            exit;
        } else {
            $hafatra = '<div class="alert alert-danger">' . htmlspecialchars(tr("Misy fandisoana ny anarana na tenimiafina ho an'ny mpampianatra.", "Identifiant ou mot de passe incorrect pour le professeur.")) . '</div>';
        }
    } elseif ($profil === "mpianatra") {
        $stmt = $pdo->prepare("SELECT * FROM mpianatra WHERE solonanarana = ?");
        $stmt->execute([$solonanarana]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && password_verify($tenimiafina, $user['tenimiafina'])) {
            $_SESSION['id'] = $user['id'];
            $_SESSION['anarana'] = $user['anarana'];
            $_SESSION['solonanarana'] = $user['solonanarana'];
            $_SESSION['profil'] = 'mpianatra';
            $_SESSION['kilasy'] = $user['kilasy'];
            session_write_close();
            header("Location: mpianatra/lohany.php");
            exit;
        } else {
            $hafatra = '<div class="alert alert-danger">' . htmlspecialchars(tr("Misy fandisoana ny anarana na tenimiafina ho an'ny mpianatra.", "Identifiant ou mot de passe incorrect pour l'élève.")) . '</div>';
        }
    } elseif ($profil === "admin") {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE anarana = ?");
        $stmt->execute([$solonanarana]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && password_verify($tenimiafina, $user['tenimiafina'])) {
            $_SESSION['id'] = $user['id'];
            $_SESSION['anarana'] = $user['anarana'];
            $_SESSION['profil'] = 'admin';
            session_write_close();
            header("Location: mpitantana/fandraisana.php");
            exit;
        } else {
            $hafatra = '<div class="alert alert-danger">' . htmlspecialchars(tr("Misy fandisoana ny anarana na tenimiafina ho an'ny admin.", "Identifiant ou mot de passe incorrect pour l'administrateur.")) . '</div>';
        }
    } else {
        $hafatra = '<div class="alert alert-danger">' . htmlspecialchars(tr("Misafidiana andraikitra!", "Veuillez choisir un profil !")) . '</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(t('login_title')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .tany-mainty { background-color: #f0f2f5; min-height: 100vh; padding-top: 30px; padding-bottom: 30px; }
        .trano-fampidirana { background-color: white; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); padding: 24px; max-width: 420px; margin: 0 auto; }
        .sary-famantarana { display: block; margin: 0 auto 16px; max-width: 180px; }
        .tandrokely { border-bottom: 1px solid #ddd; margin-bottom: 20px; padding-bottom: 10px; text-align: center; }
        .boky-fampidirana { margin-bottom: 15px; }
        .tsindry-hiditra { background-color: #1877f2; border: none; color: white; font-weight: bold; padding: 10px; width: 100%; border-radius: 5px; margin-bottom: 15px; }
        .tsindry-hiditra:hover { background-color: #166fe5; }
    </style>
    <?php include __DIR__ . '/pwa_head.php'; ?>
</head>
<body class="tany-mainty">
    <div class="container">
        <div class="trano-fampidirana">
            <div class="d-flex justify-content-end mb-2">
                <?= render_lang_switcher('light') ?>
            </div>
            <img src="../logo.png" alt="Logo" class="sary-famantarana">
            <h2 class="tandrokely"><?= htmlspecialchars(t('login_heading')) ?></h2>
            <?php if ($hafatra) echo $hafatra; ?>
            <form method="post" autocomplete="off">
                <div class="mb-3 boky-fampidirana">
                    <label for="solonanarana" class="form-label"><?= htmlspecialchars(t('username')) ?></label>
                    <input type="text" class="form-control" id="solonanarana" name="solonanarana" placeholder="<?= htmlspecialchars(t('username_ph')) ?>" required>
                </div>
                <div class="mb-3 boky-fampidirana">
                    <label for="tenimiafina" class="form-label"><?= htmlspecialchars(t('password')) ?></label>
                    <input type="password" class="form-control" id="tenimiafina" name="tenimiafina" placeholder="<?= htmlspecialchars(t('password_ph')) ?>" required>
                </div>
                <div class="mb-3 boky-fampidirana">
                    <label for="profil" class="form-label"><?= htmlspecialchars(t('role')) ?></label>
                    <select class="form-select" id="profil" name="profil" required>
                        <option value="" selected disabled><?= htmlspecialchars(t('choose_role')) ?></option>
                        <option value="mpampianatra"><?= htmlspecialchars(t('role_prof')) ?></option>
                        <option value="mpianatra"><?= htmlspecialchars(t('role_student')) ?></option>
                        <option value="admin"><?= htmlspecialchars(t('role_admin')) ?></option>
                    </select>
                </div>
                <button type="submit" class="btn tsindry-hiditra"><?= htmlspecialchars(t('login_btn')) ?></button>
            </form>
            <?php if ($adminCount === 0): ?>
                <div class="alert alert-info py-2 px-3 small text-center mt-2 mb-0">
                    <?= htmlspecialchars(tr("Tsy mbola misy mpitantana.", "Aucun administrateur enregistré.")) ?>
                    <a href="../fanoratana_mpitantana.php" class="alert-link"><?= htmlspecialchars(tr("Mamorona kaonty voalohany", "Créer le premier compte")) ?></a>
                </div>
            <?php else: ?>
                <div class="text-center mt-2">
                    <a href="../fanoratana_mpitantana.php" class="text-muted small text-decoration-none opacity-75"><?= htmlspecialchars(tr("Famoronana mpitantana", "Création d'administrateur")) ?></a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
