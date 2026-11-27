<?php

function notificationsTableExists(mysqli $conn): bool {
    $result = @mysqli_query($conn, "SHOW TABLES LIKE 'notifications'");
    if (!$result) return false;
    $exists = mysqli_num_rows($result) > 0;
    mysqli_free_result($result);
    return $exists;
}

function addNotification(mysqli $conn, int $userId, string $type, string $title, string $message, ?int $orderId = null): bool {
    if (!notificationsTableExists($conn)) return false;
    $stmt = mysqli_prepare($conn, 'INSERT INTO notifications (user_id, type, title, message, order_id) VALUES (?, ?, ?, ?, ?)');
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, 'isssi', $userId, $type, $title, $message, $orderId);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function unreadNotificationCount(mysqli $conn, int $userId): int {
    if (!notificationsTableExists($conn)) return 0;
    $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM notifications WHERE user_id=? AND is_read=0');
    if (!$stmt) return 0;
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return (int)($row['total'] ?? 0);
}
