<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';
require_once __DIR__ . '/../../config/messaging.php';

$admin = $_SESSION['anarana'] ?? 'Admin';
$admin_id = (int)($_SESSION['id'] ?? 0);
$taom_courant = get_taom_pianarana($pdo);

$nb_mpianatra = 0;
$nb_mpampianatra = 0;
$nb_unread = 0;
try {
    $s1 = $pdo->prepare("SELECT COUNT(*) FROM mpianatra WHERE taom_pianarana = ?");
    $s1->execute([$taom_courant]);
    $nb_mpianatra = (int)$s1->fetchColumn();
    $nb_mpampianatra = (int)$pdo->query("SELECT COUNT(*) FROM mpampianatra")->fetchColumn();
    if ($admin_id > 0) {
        $nb_unread = count_unread_messages($pdo, 'admin', $admin_id);
    }
} catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Fanabe - <?= htmlspecialchars(t('role_admin')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
    <style>
        .admin-action-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            border: 1px solid rgba(0,0,0,0.08);
        }
        .admin-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(14,60,101,0.12);
        }
        .admin-action-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
    </style>
</head>
<body class="tany-fototra">
<?php include("../loha.php"); ?>
<?php include("../sisiny_mpitantana.php"); ?>

<main class="votoaty" id="votoaty">
    <div class="container-fluid py-3">
        <div class="takelaka-fandraisana">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="mb-0"><i class="fas fa-chalkboard text-primary me-2"></i><?= htmlspecialchars(tr('Pejy fandraisana (Admin)', 'Tableau de bord (Administration)')) ?></h2>
            </div>

            <div class="alert alert-info mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <i class="fas fa-info-circle me-2"></i>
                    <?= htmlspecialchars(tr('Eto no itantanana ny mpampiasa, mpianatra, mpampianatra, fandaharam-potoana sy vaovao rehetra.', 'Gérez ici les utilisateurs, élèves, professeurs, emplois du temps et actualités.')) ?>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-primary fs-6">
                        <i class="fas fa-calendar me-1"></i><?= htmlspecialchars(t('school_year')) ?> : <?= htmlspecialchars($taom_courant) ?>
                    </span>
                    <a href="config_sekoly.php" class="btn btn-sm btn-primary">
                        <i class="fas fa-cog me-1"></i><?= htmlspecialchars(tr('Ovàna', 'Modifier')) ?>
                    </a>
                </div>
            </div>

            <!-- Statistiques rapides -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-4">
                    <a href="lisitra_mpianatra.php" class="text-decoration-none">
                        <div class="card border-0 bg-primary bg-opacity-10 h-100">
                            <div class="card-body d-flex align-items-center gap-3">
                                <div class="admin-action-icon bg-primary text-white"><i class="fas fa-user-graduate"></i></div>
                                <div>
                                    <div class="fs-4 fw-bold text-primary"><?= $nb_mpianatra ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars(tr('Mpianatra', 'Élèves')) ?> (<?= htmlspecialchars($taom_courant) ?>)</div>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-12 col-sm-4">
                    <a href="lisitra_mpampianatra.php" class="text-decoration-none">
                        <div class="card border-0 bg-success bg-opacity-10 h-100">
                            <div class="card-body d-flex align-items-center gap-3">
                                <div class="admin-action-icon bg-success text-white"><i class="fas fa-chalkboard-teacher"></i></div>
                                <div>
                                    <div class="fs-4 fw-bold text-success"><?= $nb_mpampianatra ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars(tr('Mpampianatra', 'Professeurs')) ?></div>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-12 col-sm-4">
                    <a href="hafatra.php" class="text-decoration-none">
                        <div class="card border-0 bg-warning bg-opacity-10 h-100">
                            <div class="card-body d-flex align-items-center gap-3">
                                <div class="admin-action-icon bg-warning text-dark"><i class="fas fa-comments"></i></div>
                                <div>
                                    <div class="fs-4 fw-bold text-dark"><?= $nb_unread ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars(tr('Hafatra tsy voavaky', 'Messages non lus')) ?></div>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Boutons d'actions avec design -->
            <div class="row g-4">
                <div class="col-md-6">
                    <h4 class="mb-3"><i class="fas fa-user-plus text-success me-2"></i><?= htmlspecialchars(tr('Fisoratana anarana', 'Inscriptions')) ?></h4>
                    <div class="d-grid gap-3">
                        <a href="fanoratana_mpianatra.php" class="admin-action-btn bg-success bg-opacity-10 text-success">
                            <span class="admin-action-icon bg-success text-white"><i class="fas fa-user-plus"></i></span>
                            <div class="flex-grow-1">
                                <div><?= htmlspecialchars(tr('Mpianatra vaovao', 'Nouvel élève')) ?></div>
                                <small class="fw-normal text-muted"><?= htmlspecialchars(tr('Hanoratra mpianatra sy kilasy', 'Inscrire un élève et sa classe')) ?></small>
                            </div>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        <a href="fanoratana_mpampianatra.php" class="admin-action-btn bg-primary bg-opacity-10 text-primary">
                            <span class="admin-action-icon bg-primary text-white"><i class="fas fa-user-tie"></i></span>
                            <div class="flex-grow-1">
                                <div><?= htmlspecialchars(tr('Mpampianatra vaovao', 'Nouveau professeur')) ?></div>
                                <small class="fw-normal text-muted"><?= htmlspecialchars(tr('Hanoratra mpampianatra sy taranja', 'Inscrire un professeur et ses matières')) ?></small>
                            </div>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        <a href="import_mpianatra.php" class="admin-action-btn bg-secondary bg-opacity-10 text-dark">
                            <span class="admin-action-icon bg-secondary text-white"><i class="fas fa-file-import"></i></span>
                            <div class="flex-grow-1">
                                <div><?= htmlspecialchars(tr('Hanafatra mpianatra (CSV)', 'Importer des élèves (CSV)')) ?></div>
                                <small class="fw-normal text-muted"><?= htmlspecialchars(tr('Fampidirana maromaro miaraka', 'Importation groupée')) ?></small>
                            </div>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </div>
                </div>

                <div class="col-md-6">
                    <h4 class="mb-3"><i class="fas fa-cogs text-warning me-2"></i><?= htmlspecialchars(tr('Fitantanana hafa', 'Autres gestions')) ?></h4>
                    <div class="d-grid gap-3">
                        <a href="lisitra_fandaharana.php" class="admin-action-btn bg-info bg-opacity-10 text-dark">
                            <span class="admin-action-icon bg-info text-white"><i class="fas fa-calendar-alt"></i></span>
                            <div class="flex-grow-1">
                                <div><?= htmlspecialchars(tr('Fandaharam-potoana (Agenda)', 'Emploi du temps (Agenda)')) ?></div>
                                <small class="fw-normal text-muted"><?= htmlspecialchars(tr('Hijery sy hanampy fandaharana', 'Consulter et ajouter des cours')) ?></small>
                            </div>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        <a href="fampahafantarana.php" class="admin-action-btn bg-warning bg-opacity-10 text-dark">
                            <span class="admin-action-icon bg-warning text-dark"><i class="fas fa-bullhorn"></i></span>
                            <div class="flex-grow-1">
                                <div><?= htmlspecialchars(tr('Vaovao / Fampahafantarana', 'Actualités / Annonces')) ?></div>
                                <small class="fw-normal text-muted"><?= htmlspecialchars(tr('Hamoaka vaovao ho an\'ny rehetra', 'Publier une annonce générale')) ?></small>
                            </div>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        <a href="email_groupe.php" class="admin-action-btn bg-danger bg-opacity-10 text-danger">
                            <span class="admin-action-icon bg-danger text-white"><i class="fas fa-envelope-open-text"></i></span>
                            <div class="flex-grow-1">
                                <div><?= htmlspecialchars(tr('Email iombonana & Hafatra', 'Email groupé & Messages')) ?></div>
                                <small class="fw-normal text-muted"><?= htmlspecialchars(tr('Handefa hafatra amin\'ny kilasy na mpampianatra', 'Envoyer un message à une classe ou aux professeurs')) ?></small>
                            </div>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<?php include("../tongony.php"); ?>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
