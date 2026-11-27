<?php
/**
 * Garde d'authentification et de contrôle d'accès par rôle.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Vérifie que l'utilisateur est connecté et possède un des rôles autorisés.
 * Redirige vers la page de connexion sinon.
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
