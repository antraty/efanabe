<?php
/**
 * Garde d'authentification, contrôle d'accès par rôle et protection CSRF.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/lang.php';

/**
 * Vérifie que l'utilisateur est connecté et possède un des rôles autorisés.
 *
 * @param string|array<string> $allowedRoles
 */
function require_role($allowedRoles): void
{
    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    $profil = $_SESSION['profil'] ?? null;

    if (!isset($_SESSION['id']) || !in_array($profil, $roles, true)) {
        header('Location: /templates/fidirana.php');
        exit;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        die(t('csrf_invalid'));
    }
}
