<?php
/**
 * Enregistrement des actions sensibles dans audit_log.
 */
function log_action(PDO $pdo, string $action, string $details = ''): void
{
    $role = $_SESSION['profil'] ?? 'system';
    $name = $_SESSION['anarana'] ?? ($_SESSION['solonanarana'] ?? 'System');
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO audit_log (user_role, user_name, action, details) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$role, $name, $action, $details]);
    } catch (Throwable $e) {
        // Ne pas bloquer l'action principale si le log échoue
    }
}
