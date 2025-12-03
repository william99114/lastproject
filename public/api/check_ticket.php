<?php
// public/api/check_ticket.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/db.php'; 

$ticket = $_POST['ticket'] ?? '';

if (empty($ticket)) {
    echo json_encode(['valid' => false, 'message' => '未提供 Ticket']);
    exit;
}

try {
    // 1. 查詢 Ticket
    $sql = "
        SELECT t.id, u.id AS user_id, u.email, u.name, t.student_id
        FROM sso_tickets t
        JOIN users u ON t.user_id = u.id
        WHERE t.ticket = ? 
          AND t.expires_at > NOW() 
          AND t.used = 0
        LIMIT 1
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$ticket]);
    $row = $stmt->fetch();

    if ($row) {
        // 2. 標記 Ticket 已使用
        $pdo->prepare("UPDATE sso_tickets SET used = 1 WHERE id = ?")->execute([$row['id']]);

        // === 順便發放 API Token ===
        $newToken = bin2hex(random_bytes(32));
        $exp = (new DateTime('+30 days'))->format('Y-m-d H:i:s');

        // 3. 寫入 API Token (注意欄位名稱 expired_at 和 student_id)
        $stmtToken = $pdo->prepare("INSERT INTO api_tokens (user_id, student_id, token, expired_at) VALUES (?, ?, ?, ?)");
        $stmtToken->execute([
            $row['user_id'], 
            $row['student_id'], 
            $newToken, 
            $exp
        ]);

        // 4. 回傳資料
        echo json_encode([
            'valid' => true,
            'user' => [
                'id' => $row['user_id'],
                'student_id' => $row['student_id'],
                'email' => $row['email'],
                'name' => $row['name']
            ],
            'access_token' => $newToken,
            'token_expiry' => $exp
        ]);
    } else {
        echo json_encode(['valid' => false, 'message' => '票據無效、過期或已使用']);
    }

} catch (Exception $e) {
    http_response_code(500);
    // 【這裡修改了】：把具體錯誤印出來
    echo json_encode([
        'valid' => false, 
        'message' => '資料庫錯誤: ' . $e->getMessage()
    ]);
}