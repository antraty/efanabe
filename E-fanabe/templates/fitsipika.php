<?php
require_once __DIR__ . '/../config/lang.php';
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(tr("Fitsipika ankapobeny amin'ny sehatra", "Règlement général de la plateforme")) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php include __DIR__ . '/pwa_head.php'; ?>
</head>
<body class="bg-light">
<div class="container my-5">
    <div class="d-flex justify-content-end mb-3">
        <?= render_lang_switcher('light') ?>
    </div>
    <h1 class="mb-4 text-center"><?= htmlspecialchars(tr("Fitsipika ankapobeny amin'ny fampiasana ny sehatra", "Règlement général d'utilisation de la plateforme")) ?></h1>
    <div class="card shadow-sm">
        <div class="card-body">
            <?php if (current_lang() === 'fr'): ?>
            <p>
                Ce règlement est conçu pour assurer une utilisation saine et harmonieuse de la plateforme éducative E-Fanabe.
                Tous les utilisateurs (professeurs, élèves ou administrateurs) sont invités à lire et respecter ces dispositions.
            </p>
            <h4>1. Respect mutuel</h4>
            <p>
                Tous les échanges doivent rester courtois et respectueux. Tout propos diffamatoire, injurieux ou discriminatoire est strictement interdit.
            </p>
            <h4>2. Usage approprié</h4>
            <p>
                Cette plateforme est dédiée à l'apprentissage et à la gestion scolaire. Tout usage nuisible ou perturbateur peut entraîner la suspension du compte.
            </p>
            <h4>3. Protection des données</h4>
            <p>
                Il est interdit de diffuser des informations personnelles sans autorisation. Les données sont utilisées uniquement à des fins éducatives.
            </p>
            <h4>4. Droits d'auteur</h4>
            <p>
                Les documents, fichiers et ressources publiés restent la propriété de leurs auteurs.
            </p>
            <h4>5. Sécurité du compte</h4>
            <p>
                Chaque utilisateur est responsable de la confidentialité de son mot de passe.
            </p>
            <hr>
            <p class="text-muted"><em>L'utilisation de cette plateforme implique l'acceptation complète de ce règlement.</em></p>
            <?php else: ?>
            <p>
                Ity fitsipika ity dia natao ho an'ny fampiasana tsara sy mirindra ao anatin'ny sehatra fitsapana natao ho an'ny fianarana sy fifampizarana vaovao. 
                Ny mpampiasa rehetra (mpampianatra, mpianatra, na mpitantana) dia asaina mamaky sy manaja ireo fepetra ireo.
            </p>
            <h4>1. Fifanajana sy fanajana</h4>
            <p>
                Tokony hifampiresaka am-pirahalahiana sy am-panajana avokoa izay rehetra mampiasa ny sehatra. 
                Voarara tanteraka ny fanaratsiana, fiteny manala-baraka, na fanavakavahana amin'ny endriny rehetra.
            </p>
            <h4>2. Fampiasana sahaza ny sehatra</h4>
            <p>
                Ity sehatra ity dia natao ho an'ny fianarana sy fitsapana. 
                Tsy azo ekena ny fampiasana amin'ny fomba manimba na manelingelina ny hafa. 
                Raha misy fitondrantena tsy mendrika dia mety hitarika fanakanana na famafana ny kaonty.
            </p>
            <h4>3. Fiarovana ny angon-drakitra</h4>
            <p>
                Tsy mahazo mamoaka na mizara fampahalalana manokana momba ny tena na ny hafa tsy misy fankatoavana mazava. 
                Ny angon-drakitra dia ampiasaina fotsiny amin'ny tanjona fitsapana sy fanatsarana ny sehatra.
            </p>
            <h4>4. Zon'ny mpamorona</h4>
            <p>
                Ny antontan-taratasy, rakitra, na hafatra apetraka eto amin'ny sehatra dia mbola an'ny tompony avy. 
                Raha tiana ampiasaina ivelan'ny sehatra dia mila mahazo alalana mialoha.
            </p>
            <h4>5. Fiarovana ny kaonty</h4>
            <p>
                Tompon'andraikitra amin'ny tenimiafina sy ny fidirana amin'ny kaontiny tsirairay ny mpampiasa. 
                Raha ahiahiana fa misy olona hafa mampiasa, dia ilaina miantso mpitantana.
            </p>
            <h4>6. Fepetra amin'ny fahavoazana</h4>
            <p>
                Sehatra fitsapana ity ka mety hisy fahatapahana na fahaverezan-dato. 
                Tsy tompon'andraikitra amin'izany ny mpitantana.
            </p>
            <hr>
            <p class="text-muted"><em>
                Ny fidirana sy fampiasana ity sehatra ity dia midika ho fankatoavana feno ny fitsipika rehetra. 
                Raha tsy manaja dia mety hisy sazy mifanaraka amin'izany.
            </em></p>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
