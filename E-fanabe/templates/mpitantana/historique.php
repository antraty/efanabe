<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';

$audits = $pdo->query("SELECT * FROM audit_log ORDER BY created_at DESC LIMIT 100")->fetchAll();
$emails = $pdo->query("SELECT * FROM email_logs ORDER BY created_at DESC LIMIT 50")->fetchAll();
?>
<!DOCTYPE html>
<html lang="mg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tantaran'ny hetsika (Audit Log)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include __DIR__ . '/../loha.php'; ?>
<?php include __DIR__ . '/../sisiny_mpitantana.php'; ?>
<main class="votoaty" id="votoaty">
<div class="container py-4">
    <h2><i class="fas fa-history me-2"></i> Tantaran'ny hetsika &amp; Email</h2>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-light"><strong>Audit Log (100 farany)</strong></div>
        <div class="card-body table-responsive">
            <table class="table table-sm table-hover">
                <thead><tr><th>Daty</th><th>Mpampiasa</th><th>Andraikitra</th><th>Hetsika</th><th>Antsipiriany</th></tr></thead>
                <tbody>
                    <?php foreach ($audits as $a): ?>
                    <tr>
                        <td><?= htmlspecialchars($a['created_at']) ?></td>
                        <td><?= htmlspecialchars($a['user_name']) ?></td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars($a['user_role']) ?></span></td>
                        <td><strong><?= htmlspecialchars($a['action']) ?></strong></td>
                        <td><?= htmlspecialchars($a['details']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$audits): ?><tr><td colspan="5" class="text-muted">Tsy mbola misy hetsika voarakitra.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-light"><strong>Email nalefa (50 farany)</strong></div>
        <div class="card-body table-responsive">
            <table class="table table-sm table-hover">
                <thead><tr><th>Daty</th><th>Lohateny</th><th>Mpandray</th><th>Statut</th></tr></thead>
                <tbody>
                    <?php foreach ($emails as $e): ?>
                    <tr>
                        <td><?= htmlspecialchars($e['created_at']) ?></td>
                        <td><?= htmlspecialchars($e['sujet']) ?></td>
                        <td><?= htmlspecialchars(mb_strimwidth($e['destinataires'], 0, 80, '...')) ?></td>
                        <td><span class="badge bg-info text-dark"><?= htmlspecialchars($e['statut']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$emails): ?><tr><td colspan="4" class="text-muted">Tsy mbola misy email nalefa.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</main>
<?php include __DIR__ . '/../tongony.php'; ?>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
