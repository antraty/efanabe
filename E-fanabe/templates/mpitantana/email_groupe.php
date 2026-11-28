<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/mailer.php';
require_once __DIR__ . '/../../config/messaging.php';
require_once __DIR__ . '/../../config/audit.php';

$classes = $pdo->query("SELECT DISTINCT kilasy FROM mpianatra WHERE kilasy IS NOT NULL AND kilasy != '' ORDER BY kilasy")->fetchAll(PDO::FETCH_COLUMN);
$all_students = $pdo->query("SELECT id, anarana, fanampiny, kilasy, mailaka_ray, mailaka_reny FROM mpianatra ORDER BY kilasy, anarana, fanampiny")->fetchAll(PDO::FETCH_ASSOC);
$all_teachers = $pdo->query("SELECT id, anarana, fanampiny, taranja, mailaka FROM mpampianatra ORDER BY anarana, fanampiny")->fetchAll(PDO::FETCH_ASSOC);

$feedback = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $cible         = $_POST['cible'] ?? 'rehetra';
    $sujet         = trim($_POST['sujet'] ?? '');
    $message       = trim($_POST['message'] ?? '');
    $publierVaovao = isset($_POST['publier_vaovao']);
    $kilasySel     = trim($_POST['kilasy_sel'] ?? '');
    $mpianatraId   = (int)($_POST['mpianatra_id'] ?? 0);
    $mpampianatraId= (int)($_POST['mpampianatra_id'] ?? 0);

    if ($sujet && $message) {
        $emailRecipients = [];
        $internalTargets = [];
        $cibleLabel = $cible;

        $addTeachers = static function (array $rows) use (&$emailRecipients, &$internalTargets): void {
            foreach ($rows as $r) {
                $internalTargets[] = ['role' => 'mpampianatra', 'id' => (int)$r['id']];
                if (!empty($r['mailaka'])) $emailRecipients[] = $r['mailaka'];
            }
        };

        $addStudents = static function (array $rows) use (&$emailRecipients, &$internalTargets): void {
            foreach ($rows as $r) {
                $internalTargets[] = ['role' => 'mpianatra', 'id' => (int)$r['id']];
                if (!empty($r['mailaka_ray'])) $emailRecipients[] = $r['mailaka_ray'];
                if (!empty($r['mailaka_reny'])) $emailRecipients[] = $r['mailaka_reny'];
            }
        };

        switch ($cible) {
            case 'rehetra':
                $addTeachers($all_teachers);
                $addStudents($all_students);
                $cibleLabel = 'Sekoly manontolo';
                break;

            case 'mpampianatra':
                $addTeachers($all_teachers);
                $cibleLabel = 'Mpampianatra rehetra';
                break;

            case 'mpianatra':
                $addStudents($all_students);
                $cibleLabel = 'Mpianatra rehetra';
                break;

            case 'kilasy_mpianatra':
                if ($kilasySel !== '') {
                    $stmt = $pdo->prepare("SELECT id, mailaka_ray, mailaka_reny FROM mpianatra WHERE kilasy = ?");
                    $stmt->execute([$kilasySel]);
                    $addStudents($stmt->fetchAll(PDO::FETCH_ASSOC));
                    $cibleLabel = "Mpianatra kilasy {$kilasySel}";
                }
                break;

            case 'kilasy_mpampianatra':
                if ($kilasySel !== '') {
                    $addTeachers(get_teachers_by_class($pdo, $kilasySel));
                    $cibleLabel = "Mpampianatra kilasy {$kilasySel}";
                }
                break;

            case 'mpianatra_iray':
                if ($mpianatraId > 0) {
                    $stmt = $pdo->prepare("SELECT id, anarana, fanampiny, mailaka_ray, mailaka_reny FROM mpianatra WHERE id = ?");
                    $stmt->execute([$mpianatraId]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        $addStudents([$row]);
                        $cibleLabel = "Mpianatra: {$row['anarana']} {$row['fanampiny']}";
                    }
                }
                break;

            case 'mpampianatra_iray':
                if ($mpampianatraId > 0) {
                    $stmt = $pdo->prepare("SELECT id, anarana, fanampiny, mailaka FROM mpampianatra WHERE id = ?");
                    $stmt->execute([$mpampianatraId]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        $addTeachers([$row]);
                        $cibleLabel = "Mpampianatra: {$row['anarana']} {$row['fanampiny']}";
                    }
                }
                break;
        }

        // 1. Envoi dans l'application (messagerie interne hafatra)
        $senderId   = (int)($_SESSION['id'] ?? 1);
        $senderName = $_SESSION['anarana'] ?? 'Mpitantana';
        $internalCount = send_internal_message($pdo, 'admin', $senderId, $senderName, $internalTargets, $sujet, $message);

        // 2. Envoi par email externe (si adresses configurées)
        $mailRes = send_school_email($pdo, $emailRecipients, $sujet, $message);

        // 3. Publication optionnelle dans Vaovao
        if ($publierVaovao) {
            $mpandray = 'rehetra';
            if ($cible === 'mpampianatra' || $cible === 'kilasy_mpampianatra') $mpandray = 'mpampianatra';
            elseif ($cible === 'mpianatra') $mpandray = 'mpianatra';
            elseif ($cible === 'kilasy_mpianatra' && $kilasySel !== '') $mpandray = $kilasySel;
            $stmt = $pdo->prepare("INSERT INTO vaovao (lohateny, daty, ora, votoaty, mpandefa, mpandray) VALUES (?, CURDATE(), CURTIME(), ?, ?, ?)");
            $stmt->execute([$sujet, $message, $senderName, $mpandray]);
        }

        log_action($pdo, 'EMAIL_GROUPE', "Sujet: {$sujet} | Cible: {$cibleLabel} | Interne: {$internalCount} | Email: {$mailRes['status']}");

        $feedback = "<div class='alert alert-success'>
            <strong>Vita ny fandefasana!</strong><br>
            <i class='fas fa-inbox me-1'></i> Hafatra anatiny (ao amin'ny app): <b>{$internalCount}</b> mpandray nahazo.<br>
            <i class='fas fa-envelope me-1'></i> Email ivelany: <b>{$mailRes['status']}</b>"
            . ($publierVaovao ? "<br><i class='fas fa-newspaper me-1'></i> Navoaka tao amin'ny Vaovao ihany koa." : "")
            . "</div>";
    } else {
        $feedback = "<div class='alert alert-danger'>Fenoy ny lohateny sy ny hafatra.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="mg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hafatra sy Email iombonana</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include __DIR__ . '/../loha.php'; ?>
<?php include __DIR__ . '/../sisiny_mpitantana.php'; ?>
<main class="votoaty" id="votoaty">
<div class="container py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h2 class="mb-0"><i class="fas fa-envelope-open-text me-2"></i>Hafatra sy Email iombonana</h2>
        <a href="hafatra.php" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-inbox me-1"></i> Boatin-kafatra &amp; Valiny
        </a>
    </div>

    <div class="alert alert-light border small mb-3">
        <i class="fas fa-info-circle text-primary me-1"></i>
        Ny hafatra alefa eto dia tonga <strong>avy hatrany ao amin'ny boaty hafatra (Hafatra)</strong> an'ny mpampianatra sy mpianatra ato amin'ny app (afaka mamaly izy ireo), ary alefa amin'ny <strong>email</strong> ihany koa raha misy adiresy mailaka voasoratra.
    </div>

    <?= $feedback ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label fw-bold">Mpandray (Destinataires)</label>
                    <select name="cible" id="cibleSelect" class="form-select">
                        <option value="rehetra">Sekoly manontolo (Mpampianatra rehetra + Mpianatra rehetra)</option>
                        <option value="mpampianatra">Mpampianatra rehetra</option>
                        <option value="mpianatra">Mpianatra rehetra (+ Ray aman-dreny)</option>
                        <option value="kilasy_mpianatra">Mpianatra amin'ny kilasy iray manokana</option>
                        <option value="kilasy_mpampianatra">Mpampianatra mampianatra kilasy iray</option>
                        <option value="mpianatra_iray">Mpianatra iray ihany</option>
                        <option value="mpampianatra_iray">Mpampianatra iray ihany</option>
                    </select>
                </div>

                <div class="mb-3 d-none" id="wrapKilasy">
                    <label class="form-label">Safidio ny kilasy</label>
                    <select name="kilasy_sel" class="form-select">
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3 d-none" id="wrapMpianatra">
                    <label class="form-label">Safidio ny mpianatra</label>
                    <select name="mpianatra_id" class="form-select">
                        <?php foreach ($all_students as $s): ?>
                            <option value="<?= (int)$s['id'] ?>">
                                <?= htmlspecialchars($s['anarana'] . ' ' . $s['fanampiny'] . ' (' . $s['kilasy'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3 d-none" id="wrapMpampianatra">
                    <label class="form-label">Safidio ny mpampianatra</label>
                    <select name="mpampianatra_id" class="form-select">
                        <?php foreach ($all_teachers as $t): ?>
                            <option value="<?= (int)$t['id'] ?>">
                                <?= htmlspecialchars($t['anarana'] . ' ' . $t['fanampiny'] . (!empty($t['taranja']) ? ' - ' . $t['taranja'] : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Lohateny (Sujet)</label>
                    <input type="text" name="sujet" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Votoatin'ny hafatra</label>
                    <textarea name="message" rows="5" class="form-control" required></textarea>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="publier_vaovao" id="publier_vaovao">
                    <label class="form-check-label" for="publier_vaovao">Avoaka ao amin'ny Vaovao ihany koa</label>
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
<script>
document.addEventListener('DOMContentLoaded', function() {
    var cible = document.getElementById('cibleSelect');
    var wrapKilasy = document.getElementById('wrapKilasy');
    var wrapMpianatra = document.getElementById('wrapMpianatra');
    var wrapMpampianatra = document.getElementById('wrapMpampianatra');

    function updateFields() {
        var v = cible.value;
        wrapKilasy.classList.toggle('d-none', v !== 'kilasy_mpianatra' && v !== 'kilasy_mpampianatra');
        wrapMpianatra.classList.toggle('d-none', v !== 'mpianatra_iray');
        wrapMpampianatra.classList.toggle('d-none', v !== 'mpampianatra_iray');
    }
    cible.addEventListener('change', updateFields);
    updateFields();
});
</script>
</body>
</html>
