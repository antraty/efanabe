<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/lang.php';
$classe_eleve = $_SESSION['kilasy'] ?? '';
// Récupérer toutes les matières où il y a du contenu pour cette classe
$stmt = $pdo->prepare("
    SELECT DISTINCT matiere FROM (
        SELECT matiere FROM rakitra WHERE classe=?
        UNION
        SELECT matiere FROM devoirs WHERE classe=?
        UNION
        SELECT taranja as matiere FROM mpampianatra
        UNION
        SELECT taranja as matiere FROM mpampianatra_taranja
    ) as all_matieres
    WHERE matiere IS NOT NULL AND TRIM(matiere) != ''
    ORDER BY matiere
");
$stmt->execute([$classe_eleve, $classe_eleve]);
$raw_matieres = $stmt->fetchAll(PDO::FETCH_COLUMN);
$matieres = [];
foreach ($raw_matieres as $rm) {
    foreach (explode(',', $rm) as $part) {
        $part = trim($part);
        if ($part !== '' && !in_array($part, $matieres, true)) {
            $matieres[] = $part;
        }
    }
}
sort($matieres);
?>
<nav class="menu-ankavia" id="menu-ankavia">
    <div class="pt-3 pb-2 text-center">
        <div class="logo-container">
            <img src="../../logo.png" alt="sary-famantarana" class="logo-img">
        </div>
        <h5 class="mb-0"><?= htmlspecialchars(t('your_account')) ?></h5>
    </div>
    <div class="mt-3">
        <a href="lohany.php"><i class="fas fa-newspaper"></i> <?= htmlspecialchars(t('home')) ?></a>
        <a href="naoty.php"><i class="fas fa-chart-line"></i> <?= htmlspecialchars(t('my_grades')) ?></a>
        <a href="bulletin.php"><i class="fas fa-file-alt"></i> <?= htmlspecialchars(t('my_bulletin')) ?></a>
        <a href="fampiasana_miandry.php"><i class="fas fa-tasks"></i> <?= htmlspecialchars(t('pending_tasks')) ?></a>
        <a href="fandaharam_potoana.php"><i class="fas fa-calendar-alt"></i> <?= htmlspecialchars(t('schedule')) ?></a>
        <a href="#" id="sokajy-fianarana">
            <i class="fas fa-book"></i> <?= htmlspecialchars(t('subjects')) ?>
            <i class="fas fa-chevron-down float-end mt-1" id="chevron-sokajy"></i>
        </a>
        <div class="lisitra-sokajy" id="lisitra-sokajy">
            <?php foreach($matieres as $m): ?>
                <a href="taranja_manokana.php?matiere=<?= urlencode($m) ?>"><?= htmlspecialchars($m) ?></a>
            <?php endforeach; ?>
            <?php if(!$matieres): ?>
                <span class="text-muted ps-2"><?= htmlspecialchars(t('no_subject')) ?></span>
            <?php endif; ?>
        </div>
        <a href="vao2.php"><i class="fas fa-newspaper"></i> <?= htmlspecialchars(t('all_news')) ?></a>
        <a href="hafatra.php"><i class="fas fa-comments"></i> <?= htmlspecialchars(t('messages')) ?><?php
            if (!empty($_SESSION['id'])) {
                require_once __DIR__ . '/../config/messaging.php';
                $nbMsg = count_unread_messages($pdo, 'mpianatra', (int)$_SESSION['id']);
                if ($nbMsg > 0) echo " <span class='badge bg-danger ms-1'>{$nbMsg}</span>";
            }
        ?></a>
        <a href="../chatbot.php"><i class="fas fa-robot"></i> <?= htmlspecialchars(t('chatbot')) ?></a>
        <a href="profil.php"><i class="fas fa-id-card"></i> <?= htmlspecialchars(t('my_profile')) ?></a>
    </div>
</nav>
