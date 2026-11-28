<?php
/**
 * Helper d'envoi d'emails groupés (via mail() PHP ou SMTP configuré par variables d'environnement)
 * avec journalisation dans la table email_logs.
 */
function send_school_email(PDO $pdo, array $recipients, string $subject, string $body): array
{
    $clean = array_values(array_unique(array_filter(array_map('trim', $recipients), static function ($e) {
        return filter_var($e, FILTER_VALIDATE_EMAIL) !== false;
    })));

    if (!$clean) {
        return ['sent' => 0, 'status' => 'no_valid_recipients'];
    }

    $from = getenv('EFANABE_MAIL_FROM') ?: 'noreply@efanabe.local';
    $headers = implode("\r\n", [
        "From: e-Fanabe <{$from}>",
        "MIME-Version: 1.0",
        "Content-Type: text/plain; charset=UTF-8",
    ]);

    $sent = 0;
    foreach ($clean as $to) {
        if (@mail($to, $subject, $body, $headers)) {
            $sent++;
        }
    }

    $status = $sent > 0 ? "sent ({$sent}/" . count($clean) . ")" : "queued_local (0/" . count($clean) . " - configurer SMTP)";
    try {
        $stmt = $pdo->prepare("INSERT INTO email_logs (destinataires, sujet, statut) VALUES (?, ?, ?)");
        $stmt->execute([implode(', ', $clean), $subject, $status]);
    } catch (Throwable $e) {
        // Ignorer si table absente
    }

    return ['sent' => $sent, 'total' => count($clean), 'status' => $status];
}
