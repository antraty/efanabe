<?php
/**
 * Helper pour la messagerie interne (table hafatra) entre admin, mpampianatra et mpianatra.
 */

function send_internal_message(
    PDO $pdo,
    string $senderRole,
    int $senderId,
    string $senderName,
    array $targets,
    string $sujet,
    string $votoaty,
    ?int $parentId = null
): int {
    $stmt = $pdo->prepare(
        "INSERT INTO hafatra (parent_id, sender_role, sender_id, sender_name, recipient_role, recipient_id, sujet, votoaty)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );

    $seen = [];
    $count = 0;
    foreach ($targets as $t) {
        $rRole = $t['role'] ?? '';
        $rId   = (int)($t['id'] ?? 0);
        if (!$rRole || $rId <= 0) continue;
        $key = $rRole . ':' . $rId;
        if (isset($seen[$key])) continue;
        $seen[$key] = true;

        $stmt->execute([$parentId, $senderRole, $senderId, $senderName, $rRole, $rId, $sujet, $votoaty]);
        $count++;
    }
    return $count;
}

function count_unread_messages(PDO $pdo, string $role, int $userId): int
{
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM hafatra WHERE recipient_role = ? AND recipient_id = ? AND voavaky = 0");
        $stmt->execute([$role, $userId]);
        return (int)$stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function get_recipient_label(PDO $pdo, string $role, int $id): string
{
    static $cache = [];
    $key = $role . ':' . $id;
    if (isset($cache[$key])) return $cache[$key];

    $tableMap = [
        'admin'        => ['admins', 'anarana', 'Mpitantana'],
        'mpampianatra' => ['mpampianatra', 'anarana, fanampiny', 'Mpampianatra'],
        'mpianatra'    => ['mpianatra', 'anarana, fanampiny, kilasy', 'Mpianatra'],
    ];
    if (!isset($tableMap[$role])) return $key;

    [$table, $cols, $prefix] = $tableMap[$role];
    $stmt = $pdo->prepare("SELECT {$cols} FROM {$table} WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        $cache[$key] = "{$prefix} #{$id}";
    } else {
        $name = trim(($row['anarana'] ?? '') . ' ' . ($row['fanampiny'] ?? ''));
        if (!empty($row['kilasy'])) $name .= " ({$row['kilasy']})";
        $cache[$key] = $name;
    }
    return $cache[$key];
}

function get_teachers_by_class(PDO $pdo, string $kilasy): array
{
    // Chercher les profs qui enseignent cette classe via fandaharana, notes, devoirs ou rakitra
    $sql = "
        SELECT DISTINCT m.id, m.anarana, m.fanampiny, m.mailaka, m.taranja
        FROM mpampianatra m
        WHERE m.id IN (
            SELECT id_prof FROM notes WHERE classe = ?
            UNION
            SELECT id_prof FROM devoirs WHERE classe = ?
            UNION
            SELECT id_prof FROM rakitra WHERE classe = ?
        )
        OR CONCAT(m.anarana, ' ', m.fanampiny) IN (
            SELECT mpampianatra FROM fandaharana WHERE kilasy = ?
        )
        OR m.anarana IN (
            SELECT mpampianatra FROM fandaharana WHERE kilasy = ?
        )
        ORDER BY m.anarana, m.fanampiny
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$kilasy, $kilasy, $kilasy, $kilasy, $kilasy]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
