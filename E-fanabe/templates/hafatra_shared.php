<?php
/**
 * Vue & contrôleur partagés pour la messagerie interne (hafatra)
 * Attend que $currentRole ('admin'|'mpampianatra'|'mpianatra') et $sidebarPath soient définis.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/messaging.php';
require_once __DIR__ . '/../config/mailer.php';

$userId   = (int)($_SESSION['id'] ?? 0);
$userName = $_SESSION['anarana'] ?? 'Mpampiasa';
$feedback = '';

// Traitement POST (nouveau message ou réponse)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'send';

    if ($action === 'reply') {
        $origId  = (int)($_POST['orig_id'] ?? 0);
        $votoaty = trim($_POST['votoaty'] ?? '');
        $stmt = $pdo->prepare("SELECT * FROM hafatra WHERE id = ? AND recipient_role = ? AND recipient_id = ?");
        $stmt->execute([$origId, $currentRole, $userId]);
        $orig = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($orig && $votoaty !== '') {
            $sujet = (strpos($orig['sujet'], 'Re: ') === 0) ? $orig['sujet'] : 'Re: ' . $orig['sujet'];
            send_internal_message(
                $pdo,
                $currentRole,
                $userId,
                $userName,
                [['role' => $orig['sender_role'], 'id' => (int)$orig['sender_id']]],
                $sujet,
                $votoaty,
                $orig['parent_id'] ? (int)$orig['parent_id'] : (int)$orig['id']
            );
            $feedback = '<div class="alert alert-success">' . htmlspecialchars(tr('Lasa ny valin-kafatra!', 'Réponse envoyée !')) . '</div>';
        }
    } elseif ($action === 'send') {
        $destType = $_POST['dest_type'] ?? '';
        $sujet    = trim($_POST['sujet'] ?? '');
        $votoaty  = trim($_POST['votoaty'] ?? '');
        $targets  = [];
        $emails   = [];

        if ($destType === 'admin') {
            $admins = $pdo->query("SELECT id FROM admins")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($admins as $aid) $targets[] = ['role' => 'admin', 'id' => (int)$aid];
        } elseif ($destType === 'mpampianatra_iray') {
            $tid = (int)($_POST['mpampianatra_id'] ?? 0);
            if ($tid > 0) {
                $targets[] = ['role' => 'mpampianatra', 'id' => $tid];
                $st = $pdo->prepare("SELECT mailaka FROM mpampianatra WHERE id = ?");
                $st->execute([$tid]);
                $em = $st->fetchColumn();
                if ($em) $emails[] = $em;
            }
        } elseif ($destType === 'mpianatra_iray' && in_array($currentRole, ['admin', 'mpampianatra'], true)) {
            $sid = (int)($_POST['mpianatra_id'] ?? 0);
            if ($sid > 0) {
                $targets[] = ['role' => 'mpianatra', 'id' => $sid];
                $st = $pdo->prepare("SELECT mailaka_ray, mailaka_reny FROM mpianatra WHERE id = ?");
                $st->execute([$sid]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if (!empty($row['mailaka_ray'])) $emails[] = $row['mailaka_ray'];
                if (!empty($row['mailaka_reny'])) $emails[] = $row['mailaka_reny'];
            }
        } elseif ($destType === 'kilasy' && in_array($currentRole, ['admin', 'mpampianatra'], true)) {
            $kl = trim($_POST['kilasy_sel'] ?? '');
            if ($kl !== '') {
                $st = $pdo->prepare("SELECT id, mailaka_ray, mailaka_reny FROM mpianatra WHERE kilasy = ?");
                $st->execute([$kl]);
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $targets[] = ['role' => 'mpianatra', 'id' => (int)$r['id']];
                    if (!empty($r['mailaka_ray'])) $emails[] = $r['mailaka_ray'];
                    if (!empty($r['mailaka_reny'])) $emails[] = $r['mailaka_reny'];
                }
            }
        }

        if ($sujet !== '' && $votoaty !== '' && !empty($targets)) {
            $cnt = send_internal_message($pdo, $currentRole, $userId, $userName, $targets, $sujet, $votoaty);
            if (!empty($emails)) send_school_email($pdo, $emails, $sujet, $votoaty);
            $feedback = "<div class='alert alert-success'>" . htmlspecialchars(tr("Hafatra lasa soa aman-tsara ({$cnt} mpandray)!", "Message envoyé avec succès ({$cnt} destinataire(s)) !")) . "</div>";
        } else {
            $feedback = '<div class="alert alert-danger">' . htmlspecialchars(tr('Safidio ny mpandray ary fenoy ny lohateny sy ny hafatra.', 'Veuillez choisir un destinataire et remplir l\'objet et le message.')) . '</div>';
        }
    }
}

// Marquer un message comme lu si ouvert
$openId = (int)($_GET['id'] ?? 0);
$openMsg = null;
if ($openId > 0) {
    $st = $pdo->prepare("SELECT * FROM hafatra WHERE id = ? AND ((recipient_role = ? AND recipient_id = ?) OR (sender_role = ? AND sender_id = ?))");
    $st->execute([$openId, $currentRole, $userId, $currentRole, $userId]);
    $openMsg = $st->fetch(PDO::FETCH_ASSOC);
    if ($openMsg && $openMsg['recipient_role'] === $currentRole && (int)$openMsg['recipient_id'] === $userId && (int)$openMsg['voavaky'] === 0) {
        $pdo->prepare("UPDATE hafatra SET voavaky = 1 WHERE id = ?")->execute([$openId]);
        $openMsg['voavaky'] = 1;
    }
}

$tab = $_GET['tab'] ?? 'inbox';
$inbox = $pdo->prepare("SELECT * FROM hafatra WHERE recipient_role = ? AND recipient_id = ? ORDER BY created_at DESC LIMIT 60");
$inbox->execute([$currentRole, $userId]);
$inboxRows = $inbox->fetchAll(PDO::FETCH_ASSOC);

$sent = $pdo->prepare("SELECT * FROM hafatra WHERE sender_role = ? AND sender_id = ? ORDER BY created_at DESC LIMIT 60");
$sent->execute([$currentRole, $userId]);
$sentRows = $sent->fetchAll(PDO::FETCH_ASSOC);

$teachers = $pdo->query("SELECT id, anarana, fanampiny, taranja FROM mpampianatra ORDER BY anarana, fanampiny")->fetchAll(PDO::FETCH_ASSOC);
$students = in_array($currentRole, ['admin', 'mpampianatra'], true)
    ? $pdo->query("SELECT id, anarana, fanampiny, kilasy FROM mpianatra ORDER BY kilasy, anarana, fanampiny")->fetchAll(PDO::FETCH_ASSOC)
    : [];
$classes = in_array($currentRole, ['admin', 'mpampianatra'], true)
    ? $pdo->query("SELECT DISTINCT kilasy FROM mpianatra WHERE kilasy IS NOT NULL AND kilasy != '' ORDER BY kilasy")->fetchAll(PDO::FETCH_COLUMN)
    : [];
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(t('messages')) ?> – e-Fanabe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include __DIR__ . '/loha.php'; ?>
<?php include $sidebarPath; ?>
<main class="votoaty" id="votoaty">
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h2 class="mb-0"><i class="fas fa-comments me-2 text-primary"></i><?= htmlspecialchars(tr('Hafatra (Messagerie)', 'Messagerie')) ?></h2>
        <?php if ($currentRole === 'admin'): ?>
            <a href="email_groupe.php" class="btn btn-primary btn-sm"><i class="fas fa-bullhorn me-1"></i> <?= htmlspecialchars(tr('Email & Hafatra iombonana', 'Email & Message groupé')) ?></a>
        <?php endif; ?>
    </div>

    <?= $feedback ?>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'inbox' ? 'active' : '' ?>" href="?tab=inbox">
                <i class="fas fa-inbox me-1"></i> <?= htmlspecialchars(tr('Voaray', 'Boîte de réception')) ?> (<?= count($inboxRows) ?>)
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'sent' ? 'active' : '' ?>" href="?tab=sent">
                <i class="fas fa-paper-plane me-1"></i> <?= htmlspecialchars(tr('Nalefa', 'Envoyés')) ?> (<?= count($sentRows) ?>)
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'compose' ? 'active' : '' ?>" href="?tab=compose">
                <i class="fas fa-pen me-1"></i> <?= htmlspecialchars(tr('Hanoratra hafatra', 'Nouveau message')) ?>
            </a>
        </li>
    </ul>

    <?php if ($openMsg): ?>
        <div class="card shadow-sm mb-4 border-primary">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <span><strong><?= htmlspecialchars($openMsg['sujet']) ?></strong></span>
                <a href="?tab=<?= htmlspecialchars($tab) ?>" class="btn btn-sm btn-light"><?= htmlspecialchars(tr('Hidio', 'Fermer')) ?></a>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-2">
                    <?= htmlspecialchars(tr("Avy amin'ny:", 'De :')) ?> <strong><?= htmlspecialchars($openMsg['sender_name']) ?></strong> (<?= htmlspecialchars($openMsg['sender_role']) ?>)
                    &bull; <?= date('d/m/Y H:i', strtotime($openMsg['created_at'])) ?>
                </p>
                <div class="p-3 bg-light rounded mb-3" style="white-space:pre-line;"><?= htmlspecialchars($openMsg['votoaty']) ?></div>

                <?php if ($openMsg['recipient_role'] === $currentRole && (int)$openMsg['recipient_id'] === $userId): ?>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="reply">
                        <input type="hidden" name="orig_id" value="<?= (int)$openMsg['id'] ?>">
                        <label class="form-label fw-bold"><i class="fas fa-reply me-1"></i><?= htmlspecialchars(tr('Hamaly ity hafatra ity', 'Répondre à ce message')) ?></label>
                        <textarea name="votoaty" rows="3" class="form-control mb-2" required placeholder="<?= htmlspecialchars(tr('Soraty eto ny valiny...', 'Écrivez votre réponse ici...')) ?>"></textarea>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-paper-plane me-1"></i> <?= htmlspecialchars(tr('Alefa ny valiny', 'Envoyer la réponse')) ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($tab === 'compose'): ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="send">
                    <div class="mb-3">
                        <label class="form-label fw-bold"><?= htmlspecialchars(tr('Mpandray', 'Destinataire')) ?></label>
                        <select name="dest_type" id="destType" class="form-select">
                            <?php if ($currentRole !== 'admin'): ?>
                                <option value="admin"><?= htmlspecialchars(tr('Mpitantana (Administration)', 'Administration')) ?></option>
                            <?php endif; ?>
                            <option value="mpampianatra_iray"><?= htmlspecialchars(tr('Mpampianatra iray', 'Un professeur')) ?></option>
                            <?php if (in_array($currentRole, ['admin', 'mpampianatra'], true)): ?>
                                <option value="mpianatra_iray"><?= htmlspecialchars(tr('Mpianatra iray', 'Un élève')) ?></option>
                                <option value="kilasy"><?= htmlspecialchars(tr('Kilasy iray manontolo', 'Toute une classe')) ?></option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="mb-3 d-none" id="boxProf">
                        <label class="form-label"><?= htmlspecialchars(tr('Safidio ny mpampianatra', 'Choisir le professeur')) ?></label>
                        <select name="mpampianatra_id" class="form-select">
                            <?php foreach ($teachers as $t): ?>
                                <option value="<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['anarana'].' '.$t['fanampiny'].(!empty($t['taranja']) ? ' ('.$t['taranja'].')' : '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if (in_array($currentRole, ['admin', 'mpampianatra'], true)): ?>
                    <div class="mb-3 d-none" id="boxEleve">
                        <label class="form-label"><?= htmlspecialchars(tr('Safidio ny mpianatra', 'Choisir l\'élève')) ?></label>
                        <select name="mpianatra_id" class="form-select">
                            <?php foreach ($students as $s): ?>
                                <option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['anarana'].' '.$s['fanampiny'].' ('.$s['kilasy'].')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3 d-none" id="boxKilasy">
                        <label class="form-label"><?= htmlspecialchars(tr('Safidio ny kilasy', 'Choisir la classe')) ?></label>
                        <select name="kilasy_sel" class="form-select">
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label fw-bold"><?= htmlspecialchars(tr('Lohateny', 'Objet')) ?></label>
                        <input type="text" name="sujet" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold"><?= htmlspecialchars(tr('Hafatra', 'Message')) ?></label>
                        <textarea name="votoaty" rows="4" class="form-control" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i> <?= htmlspecialchars(tr('Alefa', 'Envoyer')) ?></button>
                </form>
            </div>
        </div>
    <?php elseif ($tab === 'sent'): ?>
        <div class="list-group shadow-sm">
            <?php if (empty($sentRows)): ?>
                <div class="list-group-item text-muted text-center py-4"><?= htmlspecialchars(tr('Tsy mbola nisy hafatra nalefa.', 'Aucun message envoyé.')) ?></div>
            <?php else: foreach ($sentRows as $m): ?>
                <a href="?tab=sent&id=<?= (int)$m['id'] ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                    <div>
                        <strong><?= htmlspecialchars($m['sujet']) ?></strong>
                        <br><small class="text-muted"><?= htmlspecialchars(tr("Ho an'i:", 'À :')) ?> <?= htmlspecialchars(get_recipient_label($pdo, $m['recipient_role'], (int)$m['recipient_id'])) ?></small>
                    </div>
                    <small class="text-muted"><?= date('d/m H:i', strtotime($m['created_at'])) ?></small>
                </a>
            <?php endforeach; endif; ?>
        </div>
    <?php else: ?>
        <div class="list-group shadow-sm">
            <?php if (empty($inboxRows)): ?>
                <div class="list-group-item text-muted text-center py-4"><?= htmlspecialchars(tr('Tsy misy hafatra voaray mbola.', 'Aucun message reçu.')) ?></div>
            <?php else: foreach ($inboxRows as $m): ?>
                <a href="?tab=inbox&id=<?= (int)$m['id'] ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= (int)$m['voavaky'] === 0 ? 'list-group-item-primary fw-bold' : '' ?>">
                    <div>
                        <?php if ((int)$m['voavaky'] === 0): ?><span class="badge bg-primary me-1"><?= htmlspecialchars(tr('Vaovao', 'Nouveau')) ?></span><?php endif; ?>
                        <?= htmlspecialchars($m['sujet']) ?>
                        <br><small class="text-muted fw-normal"><?= htmlspecialchars(tr("Avy amin'i:", 'De :')) ?> <?= htmlspecialchars($m['sender_name']) ?> (<?= htmlspecialchars($m['sender_role']) ?>)</small>
                    </div>
                    <small class="text-muted fw-normal"><?= date('d/m H:i', strtotime($m['created_at'])) ?></small>
                </a>
            <?php endforeach; endif; ?>
        </div>
    <?php endif; ?>
</div>
</main>
<?php include __DIR__ . '/tongony.php'; ?>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var d = document.getElementById('destType');
    if (!d) return;
    var bProf = document.getElementById('boxProf');
    var bEleve = document.getElementById('boxEleve');
    var bKilasy = document.getElementById('boxKilasy');
    function sync() {
        var v = d.value;
        if (bProf) bProf.classList.toggle('d-none', v !== 'mpampianatra_iray');
        if (bEleve) bEleve.classList.toggle('d-none', v !== 'mpianatra_iray');
        if (bKilasy) bKilasy.classList.toggle('d-none', v !== 'kilasy');
    }
    d.addEventListener('change', sync);
    sync();
});
</script>
</body>
</html>
