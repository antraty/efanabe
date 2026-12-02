<?php
require_once __DIR__ . '/../config/lang.php';

$lang = $_REQUEST['lang'] ?? 'mg';
$lang = set_current_lang((string)$lang);

$isAjax = (!empty($_REQUEST['ajax'])) ||
    (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

if ($isAjax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true, 'lang' => $lang]);
    exit;
}

$redirect = $_REQUEST['redirect'] ?? ($_SERVER['HTTP_REFERER'] ?? '/templates/fidirana.php');
// Sécurité : autoriser uniquement les redirections locales relatives
$parsed = parse_url((string)$redirect);
$safePath = $parsed['path'] ?? '/templates/fidirana.php';
if ($safePath === '' || $safePath[0] !== '/' || strpos($safePath, '//') === 0) {
    $safePath = '/templates/fidirana.php';
}
$target = $safePath . (!empty($parsed['query']) ? '?' . $parsed['query'] : '');

header('Location: ' . $target);
exit;
