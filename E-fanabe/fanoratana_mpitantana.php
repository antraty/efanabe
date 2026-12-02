<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/lang.php';
$success = $error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $anarana = trim($_POST['anarana'] ?? '');
    $mailaka = trim($_POST['mailaka'] ?? '');
    $tenimiafina = $_POST['tenimiafina'] ?? '';
    $tenimiafina2 = $_POST['tenimiafina2'] ?? '';

    if (!$anarana || !$mailaka || !$tenimiafina || !$tenimiafina2) {
        $error = tr("Fenoina avokoa ny saha rehetra.", "Veuillez remplir tous les champs.");
    } elseif (!filter_var($mailaka, FILTER_VALIDATE_EMAIL)) {
        $error = tr("Tsy azo raisina ny adiresy mailaka.", "Adresse email invalide.");
    } elseif ($tenimiafina !== $tenimiafina2) {
        $error = tr("Tsy mifanaraka ny tenimiafinao.", "Les mots de passe ne correspondent pas.");
    } else {
        $stmt = $pdo->prepare("SELECT id FROM admins WHERE mailaka = ?");
        $stmt->execute([$mailaka]);
        if ($stmt->fetch()) {
            $error = tr("Efa niasa ity mailaka ity.", "Cet email est déjà utilisé.");
        } else {
            $hash = password_hash($tenimiafina, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO admins (anarana, mailaka, tenimiafina) VALUES (?, ?, ?)");
            $stmt->execute([$anarana, $mailaka, $hash]);
            header("Location: templates/fidirana.php?created=1");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(tr('Fanoratana mpitantana', 'Création administrateur')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php include __DIR__ . '/templates/pwa_head.php'; ?>
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h3 class="mb-0 fs-5"><?= htmlspecialchars(tr('Fanoratana Mpitantana', 'Inscription Administrateur')) ?></h3>
                    <?= render_lang_switcher('header') ?>
                </div>
                <div class="card-body">
                    <?php if($success): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label"><?= htmlspecialchars(tr('Anarana', 'Nom')) ?></label>
                            <input type="text" name="anarana" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?= htmlspecialchars(tr('Adiresy mailaka', 'Adresse email')) ?></label>
                            <input type="email" name="mailaka" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?= htmlspecialchars(t('password')) ?></label>
                            <input type="password" name="tenimiafina" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?= htmlspecialchars(tr('Hanamarina tenimiafina', 'Confirmer le mot de passe')) ?></label>
                            <input type="password" name="tenimiafina2" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><?= htmlspecialchars(tr('Hisoratra', 'S\'inscrire')) ?></button>
                    </form>
                    <br>
                    <a href="/templates/fidirana.php" class="btn btn-outline-primary w-100"><?= htmlspecialchars(t('login_btn')) ?></a>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>