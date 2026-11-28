<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/mailer.php';
require_once __DIR__ . '/../../config/audit.php';

$classes = $pdo->query("SELECT DISTINCT kilasy FROM mpianatra WHERE kilasy IS NOT NULL AND kilasy != '' ORDER BY kilasy")->fetchAll(PDO::FETCH_COLUMN);
$feedback = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $cible = $_POST['cible'] ?? 'rehetra';
    $sujet = trim($_POST['sujet'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $publierVaovao = isset($_POST['publier_vaovao']);

    if ($sujet && $message) {
        $recipients = [];
        if ($cible === 'rehetra' || $cible === 'mpampianatra') {
            $profs = $pdo->query("SELECT mailaka FROM mpampianatra WHERE mailaka IS NOT NULL AND mailaka != ''")->fetchAll(PDO::FETCH_COLUMN);
            $recipients = array_merge($recipients, $profs);
        }
        if ($cible === 'rehetra' || $cible === 'ray_aman_dreny') {
            $parents = $pdo->query("SELECT mailaka_ray, mailaka_reny FROM mpianatra")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($parents as $p) {
                if (!empty($p['mailaka_ray'])) $recipients[] = $p['mailaka_ray'];
                if (!empty($p['mailaka_reny'])) $recipients[] = $p['mailaka_reny'];
            }
        } elseif (strpos($cible, 'kilasy:') === 0) {
            $kilasy = substr($cible, 7);
            $stmt = $pdo->prepare("SELECT mailaka_ray, mailaka_reny FROM mpianatra WHERE kilasy = ?");
            $stmt->execute([$kilasy]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
                if (!empty($p['mailaka_ray'])) $recipients[] = $p['mailaka_ray'];
                if (!empty($p['mailaka_reny'])) $recipients[] = $p['mailaka_reny'];
            }
        }

        $mailRes = send_school_email($pdo, $recipients, $sujet, $message);

        if ($publierVaovao) {
            $mpandray = strpos($cible, 'kilasy:') === 0 ? substr($cible, 7) : ($cible === 'ray_aman_dreny' ? 'mpianatra' : $cible);
            $stmt = $pdo->prepare("INSERT INTO vaovao (lohateny, daty, ora, votoaty, mpandefa, mpandray) VALUES (?, CURDATE(), CURTIME(), ?, ?, ?)");
            $stmt->execute([$sujet, $message, $_SESSION['anarana'] ?? 'Admin', $mpandray]);
        }

        log_action($pdo, 'EMAIL_GROUPE', "Sujet: {$sujet} | Cible: {$cible} | Statut: {$mailRes['status']}");
        $feedback = "<div class='alert alert-success'>Vita ny fandefasana ({$mailRes['status']})." . ($publierVaovao ? " Navoaka tao amin'ny Vaovao ihany koa." : "") . "</div>";
    } else {
        $feedback = "<div class='alert alert-danger'>Fenoy ny lohateny sy ny hafatra.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="mg">
<head>
    <meta charset="UTF-8">
    <title>Hafatra sy Email iombonana</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../loha.php'; ?>
<?php include __DIR__ . '/../sisiny_mpitantana.php'; ?>
<main class="votoaty" id="votoaty">
<div class="container py-4">
    <h2><i class="fas fa-envelope-open-text me-2"></i> Hafatra sy Email ho an'ny Sekoly</h2>
    <?= $feedback ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Mpandray (Destinataires)</label>
                    <select name="cible" class="form-select">
                        <option value="rehetra">Sekoly manontolo (Mpampianatra + Ray aman-dreny)</option>
                        <option value="mpampianatra">Mpampianatra rehetra</option>
                        <option value="ray_aman_dreny">Ray aman-drenin'ny mpianatra rehetra</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="kilasy:<?= htmlspecialchars($c) ?>">Kilasy <?= htmlspecialchars($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Lohateny (Sujet)</label>
                    <input type="text" name="sujet" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Votoatin'ny hafatra</label>
                    <textarea name="message" rows="5" class="form-control" required></textarea>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="publier_vaovao" id="publier_vaovao" checked>
                    <label class="form-check-label" for="publier_vaovao">Avoaka ao amin'ny Vaovao anaty rafitra ihany koa</label>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i> Alefa</button>
            </form>
        </div>
    </div>
</div>
</main>
<?php include __DIR__ . '/../tongony.php'; ?>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
