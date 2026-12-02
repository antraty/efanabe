<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/bulletin_helper.php';

$students = $pdo->query("SELECT id, anarana, fanampiny, kilasy FROM mpianatra ORDER BY kilasy, anarana")->fetchAll();
$selectedId = isset($_GET['id']) ? (int) $_GET['id'] : (int) ($students[0]['id'] ?? 0);
$trimester = isset($_GET['telovolana']) ? (int) $_GET['telovolana'] : 1;
$schoolYear = trim($_GET['taom_pianarana'] ?? '2025-2026');

$bulletin = $selectedId > 0 ? build_student_bulletin($pdo, $selectedId, $trimester, $schoolYear) : null;
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(tr('Bulletin naoty - Admin', 'Bulletins de notes - Admin')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
    <style>
        @media print {
            header.lohany, nav.menu-ankavia, .no-print, #efanabe-install-btn { display: none !important; }
            main.votoaty { margin-left: 0 !important; padding: 0 !important; }
            .card { border: 1px solid #000 !important; box-shadow: none !important; }
        }
    </style>
</head>
<body class="tany-fototra">
<?php include __DIR__ . '/../loha.php'; ?>
<?php include __DIR__ . '/../sisiny_mpitantana.php'; ?>
<main class="votoaty" id="votoaty">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <h2><i class="fas fa-file-alt me-2"></i> <?= htmlspecialchars(tr('Bulletin naoty (Admin)', 'Bulletins de notes (Admin)')) ?></h2>
        <?php if ($bulletin): ?>
            <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print me-1"></i> <?= htmlspecialchars(tr('Hamoaka / PDF', 'Imprimer / PDF')) ?></button>
        <?php endif; ?>
    </div>

    <form method="get" class="row g-2 mb-4 no-print">
        <div class="col-md-5">
            <select name="id" class="form-select" onchange="this.form.submit()">
                <?php foreach ($students as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= $selectedId === (int) $s['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s['kilasy'] . ' - ' . $s['anarana'] . ' ' . $s['fanampiny']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="telovolana" class="form-select" onchange="this.form.submit()">
                <option value="1" <?= $trimester === 1 ? 'selected' : '' ?>><?= htmlspecialchars(t('trimester_n', ['n' => 1])) ?></option>
                <option value="2" <?= $trimester === 2 ? 'selected' : '' ?>><?= htmlspecialchars(t('trimester_n', ['n' => 2])) ?></option>
                <option value="3" <?= $trimester === 3 ? 'selected' : '' ?>><?= htmlspecialchars(t('trimester_n', ['n' => 3])) ?></option>
            </select>
        </div>
        <div class="col-md-3">
            <input type="text" name="taom_pianarana" class="form-control" value="<?= htmlspecialchars($schoolYear) ?>" placeholder="2025-2026">
        </div>
        <div class="col-md-1">
            <button class="btn btn-outline-secondary w-100" type="submit">OK</button>
        </div>
    </form>

    <?php if ($bulletin): ?>
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between border-bottom pb-3 mb-3">
                <div>
                    <h4 class="mb-1"><?= htmlspecialchars(tr('TATITRY NY NAOTY', 'BULLETIN DE NOTES')) ?> — <?= htmlspecialchars($schoolYear) ?></h4>
                    <div><strong><?= htmlspecialchars(t('role_student')) ?> :</strong> <?= htmlspecialchars($bulletin['student']['anarana'] . ' ' . $bulletin['student']['fanampiny']) ?></div>
                    <div><strong><?= htmlspecialchars(t('class')) ?> :</strong> <?= htmlspecialchars($bulletin['student']['kilasy']) ?> | <strong><?= htmlspecialchars(t('trimester')) ?> :</strong> <?= $trimester ?></div>
                </div>
                <div class="text-end">
                    <span class="badge bg-danger fs-6"><?= htmlspecialchars(tr('Tsy tonga', 'Absences')) ?> : <?= $bulletin['absences'] ?></span><br>
                    <span class="badge bg-warning text-dark fs-6 mt-1"><?= htmlspecialchars(tr('Tara', 'Retards')) ?> : <?= $bulletin['retards'] ?></span>
                </div>
            </div>

            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th><?= htmlspecialchars(t('subject')) ?></th>
                        <th><?= htmlspecialchars(tr('Isa', 'Nb notes')) ?></th>
                        <th><?= htmlspecialchars(tr('Coef', 'Coef')) ?></th>
                        <th><?= htmlspecialchars(tr('Salany / 20', 'Moyenne / 20')) ?></th>
                        <th><?= htmlspecialchars(tr('Fanamarihana', 'Appréciation')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bulletin['subjects'] as $sub): ?>
                    <tr>
                        <td><?= htmlspecialchars($sub['matiere']) ?></td>
                        <td><?= (int) $sub['nb_notes'] ?></td>
                        <td><?= htmlspecialchars((string) $sub['coef']) ?></td>
                        <td><strong><?= number_format($sub['moyenne'], 2) ?></strong></td>
                        <td><?= htmlspecialchars($sub['appreciation']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$bulletin['subjects']): ?>
                    <tr><td colspan="5" class="text-center text-muted"><?= htmlspecialchars(tr("Tsy mbola misy naoty ho an'ity telovolana ity.", 'Aucune note pour ce trimestre.')) ?></td></tr>
                    <?php endif; ?>
                </tbody>
                <?php if ($bulletin['general_avg'] !== null): ?>
                <tfoot>
                    <tr class="table-primary">
                        <th colspan="3" class="text-end"><?= htmlspecialchars(tr('Salany ankapobeny', 'Moyenne générale')) ?></th>
                        <th><?= number_format($bulletin['general_avg'], 2) ?> / 20</th>
                        <th><?= htmlspecialchars($bulletin['general_appreciation']) ?></th>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
    <?php else: ?>
        <div class="alert alert-info"><?= htmlspecialchars(tr('Tsy mbola misy mpianatra voasoratra.', 'Aucun élève inscrit pour le moment.')) ?></div>
    <?php endif; ?>
</div>
</main>
<?php include __DIR__ . '/../tongony.php'; ?>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
