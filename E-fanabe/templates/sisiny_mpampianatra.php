<?php require_once __DIR__ . '/../config/lang.php'; ?>
<nav class="menu-ankavia" id="menu-ankavia">
    <div class="pt-3 pb-2 text-center">
        <div class="logo-container">
            <img src="../../logo.png" alt="sary-famantarana" class="logo-img">
        </div>
        <h5 class="mb-0"><?= htmlspecialchars(t('your_account')) ?></h5>
    </div>
    <div class="mt-3">
        <a href="lohany_mpampianatra.php"><i class="fas fa-home"></i> <?= htmlspecialchars(t('home')) ?></a>
        <a href="naoty_omena.php"><i class="fas fa-pen"></i> <?= htmlspecialchars(t('manage_grades')) ?></a>
        <a href="fandaharam_potoana_mpampianatra.php"><i class="fas fa-calendar-alt"></i> <?= htmlspecialchars(t('schedule')) ?></a>
        <a href="rakitra.php"><i class="fas fa-folder-open"></i> <?= htmlspecialchars(t('files_courses')) ?></a>
        <a href="vaovao.php"><i class="fas fa-newspaper"></i> <?= htmlspecialchars(t('news')) ?></a>
        <a href="hafatra.php"><i class="fas fa-comments"></i> <?= htmlspecialchars(t('messages')) ?><?php
            if (!empty($_SESSION['id'])) {
                require_once __DIR__ . '/../config/messaging.php';
                $nbMsg = count_unread_messages($pdo, 'mpampianatra', (int)$_SESSION['id']);
                if ($nbMsg > 0) echo " <span class='badge bg-danger ms-1'>{$nbMsg}</span>";
            }
        ?></a>
        <a href="../chatbot.php"><i class="fas fa-robot"></i> <?= htmlspecialchars(t('chatbot')) ?></a>
        <a href="profil.php"><i class="fas fa-id-card"></i> <?= htmlspecialchars(t('my_profile')) ?></a>
    </div>
</nav>
