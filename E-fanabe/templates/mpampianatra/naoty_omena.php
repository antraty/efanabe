<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpampianatra');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';

$id_prof = (int)$_SESSION['id'];

// Toujours rafraîchir les matières du prof depuis la BDD (multi-matières)
$tarianja_rehetra = get_taranja_mpampianatra($pdo, $id_prof);
$_SESSION['tarianja_rehetra'] = $tarianja_rehetra;

$taom_courant = get_taom_pianarana($pdo);

// Helper pour récupérer les classes disponibles pour une année scolaire donnée
$classesByYear = [];
$allClassesFallback = $pdo->query("SELECT DISTINCT kilasy FROM mpianatra WHERE kilasy IS NOT NULL AND kilasy != '' ORDER BY kilasy")->fetchAll(PDO::FETCH_COLUMN) ?: [];
$getClassesForYear = function (string $year) use ($pdo, &$classesByYear, $allClassesFallback): array {
    if (!isset($classesByYear[$year])) {
        $stmt = $pdo->prepare("SELECT DISTINCT kilasy FROM mpianatra WHERE taom_pianarana=? AND kilasy IS NOT NULL AND kilasy != '' ORDER BY kilasy");
        $stmt->execute([$year]);
        $list = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $classesByYear[$year] = !empty($list) ? $list : $allClassesFallback;
    }
    return $classesByYear[$year];
};

// Initialiser les sélections indépendantes par matière en session
if (!isset($_SESSION['naoty_selections']) || !is_array($_SESSION['naoty_selections'])) {
    $_SESSION['naoty_selections'] = [];
}
if (!isset($_SESSION['naoty_selections'][$id_prof]) || !is_array($_SESSION['naoty_selections'][$id_prof])) {
    $_SESSION['naoty_selections'][$id_prof] = [];
}

foreach ($tarianja_rehetra as $subj) {
    if (!isset($_SESSION['naoty_selections'][$id_prof][$subj]) || !is_array($_SESSION['naoty_selections'][$id_prof][$subj])) {
        $defClasses = $getClassesForYear($taom_courant);
        $_SESSION['naoty_selections'][$id_prof][$subj] = [
            'taom_pianarana' => $taom_courant,
            'classe'         => $defClasses[0] ?? '',
            'telovolana'     => 'all',
        ];
    }
}

// Matière active
$active_matiere = $tarianja_rehetra[0] ?? '';
if (isset($_GET['matiere']) && in_array($_GET['matiere'], $tarianja_rehetra, true)) {
    $active_matiere = $_GET['matiere'];
    $_SESSION['matiere'] = $active_matiere;
} elseif (isset($_POST['matiere']) && in_array($_POST['matiere'], $tarianja_rehetra, true)) {
    $active_matiere = $_POST['matiere'];
    $_SESSION['matiere'] = $active_matiere;
} elseif (!empty($_SESSION['matiere']) && in_array($_SESSION['matiere'], $tarianja_rehetra, true)) {
    $active_matiere = $_SESSION['matiere'];
}

// Mise à jour des sélections UNIQUEMENT pour la matière ciblée en GET
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $active_matiere !== '' && isset($_GET['matiere'])) {
    $sel = $_SESSION['naoty_selections'][$id_prof][$active_matiere];
    if (isset($_GET['taom_pianarana']) && $_GET['taom_pianarana'] !== '') {
        $sel['taom_pianarana'] = trim((string)$_GET['taom_pianarana']);
    }
    $availClasses = $getClassesForYear($sel['taom_pianarana']);
    if (isset($_GET['classe']) && in_array($_GET['classe'], $availClasses, true)) {
        $sel['classe'] = $_GET['classe'];
    } elseif (!in_array($sel['classe'], $availClasses, true)) {
        $sel['classe'] = $availClasses[0] ?? '';
    }
    if (isset($_GET['telovolana']) && in_array((string)$_GET['telovolana'], ['all', '1', '2', '3'], true)) {
        $sel['telovolana'] = (string)$_GET['telovolana'];
    }
    $_SESSION['naoty_selections'][$id_prof][$active_matiere] = $sel;
}

// Traitement POST (ajout ou suppression de note pour UNE matière précise)
$info = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_naoty'])) {
    verify_csrf();
    $matiere_post = trim((string)($_POST['matiere'] ?? ''));
    $classe_post  = trim((string)($_POST['classe'] ?? ''));
    $taom_post    = trim((string)($_POST['taom_pianarana'] ?? $taom_courant));
    $telovolana   = max(1, min(3, (int)($_POST['telovolana'] ?? 1)));
    $coefficient  = max(0.5, (float)($_POST['coefficient'] ?? 1.0));

    if (!in_array($matiere_post, $tarianja_rehetra, true)) {
        $info = "<div class='alert alert-danger'>" . htmlspecialchars(tr("Tsy ara-dalàna ny taranja voafidy.", "Matière sélectionnée invalide.")) . "</div>";
    } elseif ($classe_post === '') {
        $info = "<div class='alert alert-danger'>" . htmlspecialchars(tr("Misafidiana kilasy.", "Veuillez sélectionner une classe.")) . "</div>";
    } else {
        $active_matiere = $matiere_post;
        $_SESSION['matiere'] = $matiere_post;
        $_SESSION['naoty_selections'][$id_prof][$matiere_post] = [
            'taom_pianarana' => $taom_post,
            'classe'         => $classe_post,
            'telovolana'     => (string)$telovolana,
        ];

        $inserted = 0;
        if (!empty($_POST['note']) && is_array($_POST['note'])) {
            $stmtIns = $pdo->prepare("INSERT INTO notes (id_prof, id_mpianatra, matiere, classe, note, coefficient, telovolana, date_note, type_note, appreciation, taom_pianarana)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($_POST['note'] as $id_mpianatra => $note) {
                if ($note === '' || $note === null) {
                    continue;
                }
                $type_note    = $_POST['type_note'][$id_mpianatra] ?? '';
                $appreciation = $_POST['appreciation'][$id_mpianatra] ?? '';
                $date_note    = $_POST['date_note'][$id_mpianatra] ?? date('Y-m-d');
                if (is_numeric($note) && (float)$note >= 0 && (float)$note <= 20 && !empty($type_note)) {
                    $stmtIns->execute([
                        $id_prof,
                        (int)$id_mpianatra,
                        $matiere_post,
                        $classe_post,
                        (float)$note,
                        $coefficient,
                        $telovolana,
                        $date_note,
                        $type_note,
                        $appreciation,
                        $taom_post,
                    ]);
                    $inserted++;
                }
            }
        }
        if ($inserted > 0) {
            $info = "<div class='alert alert-success'><i class='fas fa-check-circle me-1'></i>"
                  . htmlspecialchars(tr("{$inserted} naoty nampidirina ho an'ny {$matiere_post} ({$classe_post})!", "{$inserted} note(s) enregistrée(s) pour {$matiere_post} ({$classe_post}) !"))
                  . "</div>";
        } else {
            $info = "<div class='alert alert-warning'><i class='fas fa-info-circle me-1'></i>"
                  . htmlspecialchars(tr("Tsy nisy naoty nampidirina (hamarino ny isa 0-20).", "Aucune note enregistrée (vérifiez les valeurs entre 0 et 20)."))
                  . "</div>";
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_naoty'])) {
    verify_csrf();
    $note_id = (int)($_POST['note_id'] ?? 0);
    $matiere_post = trim((string)($_POST['matiere'] ?? ''));
    if ($note_id > 0) {
        $stmtDel = $pdo->prepare("DELETE FROM notes WHERE id=? AND id_prof=?");
        $stmtDel->execute([$note_id, $id_prof]);
        if ($stmtDel->rowCount() > 0) {
            $info = "<div class='alert alert-warning'><i class='fas fa-trash-alt me-1'></i>"
                  . htmlspecialchars(tr("Voafafa ny naoty.", "Note supprimée."))
                  . "</div>";
        }
    }
    if (in_array($matiere_post, $tarianja_rehetra, true)) {
        $active_matiere = $matiere_post;
        $_SESSION['matiere'] = $matiere_post;
    }
}

// Préparer les données complètes pour CHAQUE matière (chacune avec ses propres sélections)
$subjectsData = [];
foreach ($tarianja_rehetra as $subj) {
    $sel = $_SESSION['naoty_selections'][$id_prof][$subj];
    $s_taom = $sel['taom_pianarana'];
    $s_classes = $getClassesForYear($s_taom);
    $s_classe = in_array($sel['classe'], $s_classes, true) ? $sel['classe'] : ($s_classes[0] ?? '');
    $s_telo = $sel['telovolana'];
    $_SESSION['naoty_selections'][$id_prof][$subj]['classe'] = $s_classe;

    $s_eleves = [];
    if ($s_classe !== '') {
        $stmtE = $pdo->prepare("SELECT * FROM mpianatra WHERE kilasy=? AND (taom_pianarana=? OR taom_pianarana IS NULL OR taom_pianarana='') ORDER BY anarana, fanampiny");
        $stmtE->execute([$s_classe, $s_taom]);
        $s_eleves = $stmtE->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if (empty($s_eleves)) {
            $stmtE2 = $pdo->prepare("SELECT * FROM mpianatra WHERE kilasy=? ORDER BY anarana, fanampiny");
            $stmtE2->execute([$s_classe]);
            $s_eleves = $stmtE2->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    }

    $s_notes = [];
    if ($s_classe !== '') {
        $sqlN = "SELECT n.*, m.anarana, m.fanampiny
                 FROM notes n
                 JOIN mpianatra m ON n.id_mpianatra = m.id
                 WHERE n.id_prof = ? AND n.matiere = ? AND n.classe = ? AND COALESCE(n.taom_pianarana, ?) = ?";
        $paramsN = [$id_prof, $subj, $s_classe, $taom_courant, $s_taom];
        if (in_array($s_telo, ['1', '2', '3'], true)) {
            $sqlN .= " AND COALESCE(n.telovolana, 1) = ?";
            $paramsN[] = (int)$s_telo;
        }
        $sqlN .= " ORDER BY n.date_note DESC, n.id DESC";
        $stmtN = $pdo->prepare($sqlN);
        $stmtN->execute($paramsN);
        $s_notes = $stmtN->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    $subjectsData[$subj] = [
        'taom'       => $s_taom,
        'classes'    => $s_classes,
        'classe'     => $s_classe,
        'telovolana' => $s_telo,
        'eleves'     => $s_eleves,
        'notes'      => $s_notes,
    ];
}
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(t('manage_grades')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include("../loha.php"); ?>
<?php include("../sisiny_mpampianatra.php"); ?>
<main class="votoaty" id="votoaty">
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0"><i class="fas fa-star me-2 text-primary"></i><?= htmlspecialchars(t('manage_grades')) ?></h2>
        <span class="text-muted small">
            <i class="fas fa-layer-group me-1"></i>
            <?= htmlspecialchars(tr("Isaky ny taranja ny safidiny (kilasy, telovolana, taona)", "Chaque matière conserve ses propres sélections (classe, trimestre, année)")) ?>
        </span>
    </div>
    <?= $info ?>

    <?php if (empty($tarianja_rehetra)): ?>
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?= htmlspecialchars(tr("Tsy mbola misy taranja voatendry ho anao. Mifandraisa amin'ny mpitantana.", "Aucune matière ne vous est encore assignée. Veuillez contacter l'administration.")) ?>
        </div>
    <?php else: ?>
        <!-- === ONGLETS MULTI-MATIÈRES : chaque matière a sa propre sélection === -->
        <ul class="nav nav-pills mb-4 gap-2" id="matiereTabs" role="tablist">
            <?php foreach ($tarianja_rehetra as $idx => $subj):
                $sdata = $subjectsData[$subj];
                $isActive = ($subj === $active_matiere);
                $tabId = 'tab-subj-' . $idx;
                $paneId = 'pane-subj-' . $idx;
            ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $isActive ? 'active' : 'bg-white border text-dark' ?> d-flex align-items-center gap-2"
                        id="<?= $tabId ?>"
                        data-bs-toggle="pill"
                        data-bs-target="#<?= $paneId ?>"
                        type="button"
                        role="tab"
                        aria-controls="<?= $paneId ?>"
                        aria-selected="<?= $isActive ? 'true' : 'false' ?>">
                    <i class="fas fa-book-open"></i>
                    <span class="fw-semibold"><?= htmlspecialchars($subj) ?></span>
                    <span class="badge <?= $isActive ? 'bg-light text-primary' : 'bg-primary text-white' ?>">
                        <?= htmlspecialchars($sdata['classe'] ?: '—') ?>
                        <?= $sdata['telovolana'] !== 'all' ? ' · T' . htmlspecialchars($sdata['telovolana']) : '' ?>
                    </span>
                </button>
            </li>
            <?php endforeach; ?>
        </ul>

        <div class="tab-content" id="matiereTabsContent">
            <?php foreach ($tarianja_rehetra as $idx => $subj):
                $sdata = $subjectsData[$subj];
                $isActive = ($subj === $active_matiere);
                $tabId = 'tab-subj-' . $idx;
                $paneId = 'pane-subj-' . $idx;
                $s_classe = $sdata['classe'];
                $s_taom = $sdata['taom'];
                $s_telo = $sdata['telovolana'];
                $s_classes = $sdata['classes'];
                $s_eleves = $sdata['eleves'];
                $s_notes = $sdata['notes'];
                $default_add_telo = in_array($s_telo, ['1', '2', '3'], true) ? (int)$s_telo : 1;
            ?>
            <div class="tab-pane fade <?= $isActive ? 'show active' : '' ?>"
                 id="<?= $paneId ?>"
                 role="tabpanel"
                 aria-labelledby="<?= $tabId ?>">

                <!-- === SÉLECTIONS PROPRES À CETTE MATIÈRE === -->
                <div class="card mb-3 border-primary border-opacity-25">
                    <div class="card-body py-3">
                        <form class="row g-2 align-items-end" method="get" action="">
                            <input type="hidden" name="matiere" value="<?= htmlspecialchars($subj) ?>">
                            <div class="col-auto">
                                <label class="form-label mb-1 fw-bold"><i class="fas fa-book me-1 text-primary"></i><?= htmlspecialchars(t('subject')) ?></label>
                                <div class="form-control form-control-sm bg-primary bg-opacity-10 fw-bold text-primary border-primary">
                                    <?= htmlspecialchars($subj) ?>
                                </div>
                            </div>

                            <div class="col-auto">
                                <label class="form-label mb-1"><i class="fas fa-users me-1"></i><?= htmlspecialchars(t('class')) ?></label>
                                <select name="classe" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <?php foreach ($s_classes as $c): ?>
                                    <option value="<?= htmlspecialchars($c) ?>" <?= $c === $s_classe ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-auto">
                                <label class="form-label mb-1"><i class="fas fa-layer-group me-1"></i><?= htmlspecialchars(t('trimester')) ?></label>
                                <select name="telovolana" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="all" <?= $s_telo === 'all' ? 'selected' : '' ?>><?= htmlspecialchars(t('all_trimesters')) ?></option>
                                    <option value="1" <?= $s_telo === '1' ? 'selected' : '' ?>><?= htmlspecialchars(t('trimester_n', ['n' => 1])) ?></option>
                                    <option value="2" <?= $s_telo === '2' ? 'selected' : '' ?>><?= htmlspecialchars(t('trimester_n', ['n' => 2])) ?></option>
                                    <option value="3" <?= $s_telo === '3' ? 'selected' : '' ?>><?= htmlspecialchars(t('trimester_n', ['n' => 3])) ?></option>
                                </select>
                            </div>

                            <div class="col-auto">
                                <label class="form-label mb-1"><i class="fas fa-calendar me-1"></i><?= htmlspecialchars(t('school_year')) ?></label>
                                <?= select_taom_pianarana('taom_pianarana', $s_taom, 'form-select form-select-sm') ?>
                            </div>

                            <div class="col-auto">
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i class="fas fa-filter me-1"></i><?= htmlspecialchars(t('filter')) ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Badges résumé de la sélection de cette matière -->
                <div class="mb-3 d-flex flex-wrap gap-2">
                    <span class="badge bg-primary fs-6"><i class="fas fa-book-open me-1"></i><?= htmlspecialchars($subj) ?></span>
                    <span class="badge bg-secondary fs-6"><i class="fas fa-users me-1"></i><?= htmlspecialchars($s_classe ?: '—') ?></span>
                    <span class="badge bg-info text-dark fs-6">
                        <i class="fas fa-layer-group me-1"></i>
                        <?= $s_telo === 'all' ? htmlspecialchars(t('all_trimesters')) : htmlspecialchars(t('trimester_n', ['n' => $s_telo])) ?>
                    </span>
                    <span class="badge bg-success fs-6"><i class="fas fa-calendar me-1"></i><?= htmlspecialchars($s_taom) ?></span>
                </div>

                <!-- === FORMULAIRE D'AJOUT DE NOTES POUR CETTE MATIÈRE === -->
                <?php if ($s_classe !== '' && count($s_eleves) > 0): ?>
                <form method="post" class="mb-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="add_naoty" value="1">
                    <input type="hidden" name="matiere" value="<?= htmlspecialchars($subj) ?>">
                    <input type="hidden" name="classe" value="<?= htmlspecialchars($s_classe) ?>">
                    <input type="hidden" name="taom_pianarana" value="<?= htmlspecialchars($s_taom) ?>">
                    <div class="card">
                        <div class="card-header fw-bold">
                            <i class="fas fa-plus-circle me-1"></i><?= htmlspecialchars(tr('Ampidiro ny naoty', 'Saisir les notes')) ?> — <?= htmlspecialchars($subj) ?> / <?= htmlspecialchars($s_classe) ?>
                        </div>
                        <div class="card-body">
                            <div class="row g-2 mb-3">
                                <div class="col-auto">
                                    <label class="form-label mb-0"><?= htmlspecialchars(t('trimester')) ?></label>
                                    <select name="telovolana" class="form-select form-select-sm">
                                        <option value="1" <?= $default_add_telo === 1 ? 'selected' : '' ?>><?= htmlspecialchars(t('trimester_n', ['n' => 1])) ?></option>
                                        <option value="2" <?= $default_add_telo === 2 ? 'selected' : '' ?>><?= htmlspecialchars(t('trimester_n', ['n' => 2])) ?></option>
                                        <option value="3" <?= $default_add_telo === 3 ? 'selected' : '' ?>><?= htmlspecialchars(t('trimester_n', ['n' => 3])) ?></option>
                                    </select>
                                </div>
                                <div class="col-auto">
                                    <label class="form-label mb-0"><?= htmlspecialchars(tr('Coefficient', 'Coefficient')) ?></label>
                                    <input type="number" name="coefficient" value="1" min="0.5" max="10" step="0.5"
                                           class="form-control form-control-sm" style="width:90px;">
                                </div>
                            </div>
                            <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead class="table-light">
                                    <tr>
                                        <th><?= htmlspecialchars(tr('Anarana', 'Nom')) ?></th>
                                        <th><?= htmlspecialchars(tr('Fanampiny', 'Prénom')) ?></th>
                                        <th style="width:100px"><?= htmlspecialchars(tr('Naoty (/20)', 'Note (/20)')) ?></th>
                                        <th><?= htmlspecialchars(tr('Karazany', 'Type')) ?></th>
                                        <th><?= htmlspecialchars(tr('Fanamarihana', 'Appréciation')) ?></th>
                                        <th><?= htmlspecialchars(tr('Daty', 'Date')) ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($s_eleves as $el): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($el['anarana']) ?></td>
                                        <td><?= htmlspecialchars($el['fanampiny']) ?></td>
                                        <td>
                                            <input type="number" name="note[<?= (int)$el['id'] ?>]"
                                                   class="form-control form-control-sm" min="0" max="20" step="0.01">
                                        </td>
                                        <td>
                                            <select name="type_note[<?= (int)$el['id'] ?>]" class="form-select form-select-sm">
                                                <option value="Fanadinana"><?= htmlspecialchars(tr('Fanadinana', 'Examen')) ?></option>
                                                <option value="Devoir"><?= htmlspecialchars(tr('Devoir', 'Devoir')) ?></option>
                                                <option value="TP">TP</option>
                                                <option value="Participation"><?= htmlspecialchars(tr('Participation', 'Participation')) ?></option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="text" name="appreciation[<?= (int)$el['id'] ?>]" class="form-control form-control-sm">
                                        </td>
                                        <td>
                                            <input type="date" name="date_note[<?= (int)$el['id'] ?>]"
                                                   class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            </div>
                            <button class="btn btn-success" type="submit">
                                <i class="fas fa-save me-1"></i><?= htmlspecialchars(tr('Tehirizo ny naoty', 'Enregistrer les notes')) ?> (<?= htmlspecialchars($subj) ?>)
                            </button>
                        </div>
                    </div>
                </form>
                <?php elseif ($s_classe !== ''): ?>
                    <div class="alert alert-info"><?= htmlspecialchars(tr("Tsy misy mpianatra amin'ity kilasy ity", "Aucun élève dans cette classe")) ?> (<?= htmlspecialchars($s_classe . ' / ' . $s_taom) ?>).</div>
                <?php endif; ?>

                <!-- === NOTES EXISTANTES POUR CETTE MATIÈRE === -->
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-list me-1"></i><?= htmlspecialchars(tr('Naoty efa misy', 'Notes enregistrées')) ?> —
                        <b><?= htmlspecialchars($subj) ?></b> / <?= htmlspecialchars($s_classe ?: '—') ?> / <?= htmlspecialchars($s_taom) ?>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                                <tr>
                                    <th><?= htmlspecialchars(tr('Anarana', 'Nom')) ?></th>
                                    <th><?= htmlspecialchars(tr('Fanampiny', 'Prénom')) ?></th>
                                    <th><?= htmlspecialchars(tr('Naoty', 'Note')) ?></th>
                                    <th><?= htmlspecialchars(tr('Coef', 'Coef')) ?></th>
                                    <th><?= htmlspecialchars(t('trimester')) ?></th>
                                    <th><?= htmlspecialchars(tr('Karazany', 'Type')) ?></th>
                                    <th><?= htmlspecialchars(tr('Daty', 'Date')) ?></th>
                                    <th><?= htmlspecialchars(tr('Fanamarihana', 'Appréciation')) ?></th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($s_notes as $n): ?>
                                <tr>
                                    <td><?= htmlspecialchars($n['anarana']) ?></td>
                                    <td><?= htmlspecialchars($n['fanampiny']) ?></td>
                                    <td><strong><?= htmlspecialchars($n['note']) ?></strong>/20</td>
                                    <td><?= htmlspecialchars($n['coefficient']) ?></td>
                                    <td>T<?= htmlspecialchars($n['telovolana']) ?></td>
                                    <td><?= htmlspecialchars($n['type_note']) ?></td>
                                    <td><?= htmlspecialchars($n['date_note']) ?></td>
                                    <td><?= htmlspecialchars($n['appreciation']) ?></td>
                                    <td class="text-end">
                                        <form method="post" class="d-inline" onsubmit="return confirm('<?= htmlspecialchars(tr('Tena hofafana ve ity naoty ity?', 'Supprimer cette note ?'), ENT_QUOTES) ?>');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="delete_naoty" value="1">
                                            <input type="hidden" name="note_id" value="<?= (int)$n['id'] ?>">
                                            <input type="hidden" name="matiere" value="<?= htmlspecialchars($subj) ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="<?= htmlspecialchars(tr('Fafana', 'Supprimer')) ?>">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (!$s_notes): ?>
                                <tr><td colspan="9" class="text-muted text-center py-3"><?= htmlspecialchars(tr('Tsy misy naoty.', 'Aucune note.')) ?></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</main>
<?php include("../tongony.php"); ?>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
