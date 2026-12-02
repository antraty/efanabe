<?php
/**
 * Système de traduction bilingue (Malagasy / Français) — Frontend & Backend
 */
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

/**
 * Définit la langue active dans la session et le cookie.
 */
function set_current_lang(string $lang): string
{
    $lang = in_array($lang, ['mg', 'fr'], true) ? $lang : 'mg';
    $_SESSION['lang'] = $lang;
    if (!headers_sent()) {
        setcookie('efanabe_lang', $lang, [
            'expires'  => time() + 86400 * 30,
            'path'     => '/',
            'samesite' => 'Lax',
        ]);
    }
    return $lang;
}

/**
 * Renvoie la langue active ('mg' ou 'fr').
 */
function current_lang(): string
{
    static $resolved = null;
    if (isset($_GET['set_lang']) && in_array($_GET['set_lang'], ['mg', 'fr'], true)) {
        $resolved = set_current_lang($_GET['set_lang']);
        return $resolved;
    }
    if (!empty($_SESSION['lang']) && in_array($_SESSION['lang'], ['mg', 'fr'], true)) {
        return $_SESSION['lang'];
    }
    if (!empty($_COOKIE['efanabe_lang']) && in_array($_COOKIE['efanabe_lang'], ['mg', 'fr'], true)) {
        $_SESSION['lang'] = $_COOKIE['efanabe_lang'];
        return $_COOKIE['efanabe_lang'];
    }
    return 'mg';
}

// Initialiser dès l'inclusion si ?set_lang= est présent
current_lang();

/**
 * Retourne le texte selon la langue active (Malagasy / Français).
 */
function tr(string $mg, string $fr): string
{
    return current_lang() === 'fr' ? $fr : $mg;
}

/**
 * Dictionnaire centralisé pour les composants partagés.
 */
function efanabe_translations(): array
{
    return [
        'welcome'              => ['mg' => 'Tongasoa!', 'fr' => 'Bienvenue !'],
        'logout'               => ['mg' => 'Hivoaka', 'fr' => 'Déconnexion'],
        'your_account'         => ['mg' => 'Ny kaontinao', 'fr' => 'Votre compte'],
        'home'                 => ['mg' => 'Pejy fandraisana', 'fr' => 'Accueil'],
        'manage_grades'        => ['mg' => 'Fitantanana naoty', 'fr' => 'Gestion des notes'],
        'schedule'             => ['mg' => 'Fandaharam-potoana', 'fr' => 'Emploi du temps'],
        'files_courses'        => ['mg' => 'Rakitra & Cours', 'fr' => 'Fichiers & Cours'],
        'news'                 => ['mg' => 'Vaovao', 'fr' => 'Actualités'],
        'messages'             => ['mg' => 'Hafatra', 'fr' => 'Messages'],
        'chatbot'              => ['mg' => 'Boty Malagasy', 'fr' => 'Assistant Boty'],
        'my_profile'           => ['mg' => 'Profil ahy', 'fr' => 'Mon profil'],
        'my_grades'            => ['mg' => 'Ireo naoty', 'fr' => 'Mes notes'],
        'my_bulletin'          => ['mg' => 'Ny Bulletiko', 'fr' => 'Mon Bulletin'],
        'pending_tasks'        => ['mg' => 'Ireo fampiasana miandry', 'fr' => 'Devoirs & Leçons'],
        'subjects'             => ['mg' => 'Sokajy fianarana', 'fr' => 'Matières'],
        'all_news'             => ['mg' => 'Ireo vaovao samihafa', 'fr' => 'Actualités'],
        'no_subject'           => ['mg' => 'Tsy misy taranja.', 'fr' => 'Aucune matière.'],
        'csrf_invalid'         => ['mg' => 'Fangatahana tsy azo antoka (Jeton CSRF invalide).', 'fr' => 'Requête non sécurisée (Jeton CSRF invalide).'],
        'footer_tagline'       => ['mg' => 'Vahaolana nomerika ho fampivoarana ny fanabeazana eto Madagasikara', 'fr' => 'Solution numérique pour le développement de l\'éducation à Madagascar'],
        'rules'                => ['mg' => 'Ireo fitsipika mifehy', 'fr' => 'Règlement intérieur'],
        'docs'                 => ['mg' => 'Tahirin-kevitra', 'fr' => 'Documentation'],
        'terms'                => ['mg' => 'Momba ny fampiasana', 'fr' => 'Conditions d\'utilisation'],
        'install_app'          => ['mg' => 'Hametraka ny fampiharana (PWA)', 'fr' => 'Installer l\'application (PWA)'],
        'login_title'          => ['mg' => 'Fidirana - Hiditra', 'fr' => 'Connexion'],
        'login_heading'        => ['mg' => 'Hiditra ao amin\'ny rafitra', 'fr' => 'Se connecter à la plateforme'],
        'username'             => ['mg' => 'Solon\'anarana', 'fr' => 'Nom d\'utilisateur'],
        'username_ph'          => ['mg' => 'Ampidiro ny solon\'anaranao', 'fr' => 'Entrez votre identifiant'],
        'password'             => ['mg' => 'Tenimiafina', 'fr' => 'Mot de passe'],
        'password_ph'          => ['mg' => 'Ampidiro ny tenimiafinao', 'fr' => 'Entrez votre mot de passe'],
        'role'                 => ['mg' => 'Andraikitra', 'fr' => 'Profil / Rôle'],
        'choose_role'          => ['mg' => 'Safidio ny andraikitrao', 'fr' => 'Choisissez votre profil'],
        'role_prof'            => ['mg' => 'Mpampianatra', 'fr' => 'Professeur'],
        'role_student'         => ['mg' => 'Mpianatra', 'fr' => 'Élève'],
        'role_admin'           => ['mg' => 'Admin (Mpitantana)', 'fr' => 'Administrateur'],
        'login_btn'            => ['mg' => 'Hiditra', 'fr' => 'Se connecter'],
        'save'                 => ['mg' => 'Tehirizo', 'fr' => 'Enregistrer'],
        'filter'               => ['mg' => 'Hamafio', 'fr' => 'Filtrer'],
        'cancel'               => ['mg' => 'Hiala', 'fr' => 'Annuler'],
        'back'                 => ['mg' => 'Hiverina', 'fr' => 'Retour'],
        'subject'              => ['mg' => 'Taranja', 'fr' => 'Matière'],
        'class'                => ['mg' => 'Kilasy', 'fr' => 'Classe'],
        'school_year'          => ['mg' => 'Taom-pianarana', 'fr' => 'Année scolaire'],
        'trimester'            => ['mg' => 'Telovolana', 'fr' => 'Trimestre'],
        'trimester_n'          => ['mg' => 'Telovolana {n}', 'fr' => 'Trimestre {n}'],
        'all_trimesters'       => ['mg' => 'Telovolana rehetra', 'fr' => 'Tous les trimestres'],
    ];
}

/**
 * Traduit une clé depuis le dictionnaire centralisé.
 */
function t(string $key, array $params = []): string
{
    $dict = efanabe_translations();
    $lang = current_lang();
    $text = $dict[$key][$lang] ?? $dict[$key]['mg'] ?? $key;
    foreach ($params as $k => $v) {
        $text = str_replace('{' . $k . '}', (string)$v, $text);
    }
    return $text;
}

/**
 * SVG drapeau Madagascar (rectangulaire arrondi)
 */
function flag_svg_mg(): string
{
    return '<svg width="18" height="12" viewBox="0 0 18 12" aria-hidden="true" style="border-radius:2px;box-shadow:0 0 0 1px rgba(0,0,0,0.2);flex-shrink:0;">'
         . '<rect x="0" y="0" width="6" height="12" fill="#FFFFFF"/>'
         . '<rect x="6" y="0" width="12" height="6" fill="#FC3D32"/>'
         . '<rect x="6" y="6" width="12" height="6" fill="#007E3A"/>'
         . '</svg>';
}

/**
 * SVG drapeau France (rectangulaire arrondi)
 */
function flag_svg_fr(): string
{
    return '<svg width="18" height="12" viewBox="0 0 18 12" aria-hidden="true" style="border-radius:2px;box-shadow:0 0 0 1px rgba(0,0,0,0.2);flex-shrink:0;">'
         . '<rect x="0" y="0" width="6" height="12" fill="#002395"/>'
         . '<rect x="6" y="0" width="6" height="12" fill="#FFFFFF"/>'
         . '<rect x="12" y="0" width="6" height="12" fill="#ED2939"/>'
         . '</svg>';
}

/**
 * Génère le sélecteur de langue avec drapeaux Malagasy / Français.
 * @param string $variant 'header' (fond sombre) ou 'light' (fond clair, ex: login)
 */
function render_lang_switcher(string $variant = 'header'): string
{
    $lang = current_lang();
    $currentUri = $_SERVER['REQUEST_URI'] ?? '/';
    // Retirer un éventuel paramètre set_lang existant
    $parsed = parse_url($currentUri);
    $path = $parsed['path'] ?? '/';
    $queryArr = [];
    if (!empty($parsed['query'])) {
        parse_str($parsed['query'], $queryArr);
        unset($queryArr['set_lang']);
    }
    $cleanRedirect = $path . (!empty($queryArr) ? '?' . http_build_query($queryArr) : '');

    $urlMg = '/templates/set_lang.php?lang=mg&redirect=' . urlencode($cleanRedirect);
    $urlFr = '/templates/set_lang.php?lang=fr&redirect=' . urlencode($cleanRedirect);

    if ($variant === 'header') {
        $mgCls = $lang === 'mg' ? 'btn-light text-dark fw-semibold' : 'btn-outline-light';
        $frCls = $lang === 'fr' ? 'btn-light text-dark fw-semibold' : 'btn-outline-light';
    } else {
        $mgCls = $lang === 'mg' ? 'btn-primary fw-semibold' : 'btn-outline-secondary';
        $frCls = $lang === 'fr' ? 'btn-primary fw-semibold' : 'btn-outline-secondary';
    }

    return '<div class="btn-group btn-group-sm efanabe-lang-switcher" role="group" aria-label="Langue / Fiteny">'
         . '<a href="' . htmlspecialchars($urlMg, ENT_QUOTES, 'UTF-8') . '" class="btn ' . $mgCls . ' d-inline-flex align-items-center gap-1" title="Malagasy" data-set-lang="mg">'
         . flag_svg_mg() . '<span class="d-none d-md-inline">MG</span>'
         . '</a>'
         . '<a href="' . htmlspecialchars($urlFr, ENT_QUOTES, 'UTF-8') . '" class="btn ' . $frCls . ' d-inline-flex align-items-center gap-1" title="Français" data-set-lang="fr">'
         . flag_svg_fr() . '<span class="d-none d-md-inline">FR</span>'
         . '</a>'
         . '</div>';
}
