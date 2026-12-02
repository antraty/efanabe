<?php require_once __DIR__ . '/../config/lang.php'; ?>
<footer class="tongotra">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-6">
                <h5>E-fanabe</h5>
                <p><?= htmlspecialchars(t('footer_tagline')) ?></p>
            </div>
            <div class="col-md-6 text-md-end">
                <a href="/templates/fitsipika.php" class="text-white me-3"><?= htmlspecialchars(t('rules')) ?></a>
                <a href="#" class="text-white me-3"><?= htmlspecialchars(t('docs')) ?></a>
                <a href="/templates/fomba_fampiasa.php" class="text-white"><?= htmlspecialchars(t('terms')) ?></a>
            </div>
        </div>
    </div>
</footer>
