<?php
// 檔案: public/api/user_info.php
declare(strict_types=1);

// 開發階段開啟錯誤顯示 (正式上線可關閉)
ini_set('display_errors', '0'); // API 不建議直接印錯誤到畫面，會破壞 JSON 格式
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/db.php'; 

// 1. 取得 Token
$token = '';
$headers = getallheaders();
if (isset($headers['Authorization']) && preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
    $token = $matches[1];
} else {
    $token = $_REQUEST['token'] ?? '';
}

if (!$token) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => '未提供 Token']);
    exit;
}

try {
    // 2. 驗證 Token (修正重點：expires_at -> expired_at)
    // 我們同時也把回傳的欄位名稱統一一下
    $sql = "
        SELECT u.id, u.name, u.email, t.expired_at,t.student_id
        FROM api_tokens t
        JOIN users u ON t.user_id = u.id
        WHERE t.token = ? AND t.expired_at > NOW()
        LIMIT 1
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // 3. 驗證成功
        echo json_encode([
            'status' => 'success',
            'message' => 'Token 有效',
            'data' => [
                'user_id' => $user['id'],
                'name'    => $user['name'],
                'email'   => $user['email'],
                'student_id' => $user['student_id'],
                'expires_in' => $user['expired_at']
            ]
        ]);
    } else {
        // 4. 驗證失敗 (找不到或已過期)
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Token 無效或已過期']);
    }

} catch (PDOException $e) {
    // 5. 資料庫錯誤處理 (避免 500 當機)
    http_response_code(500);
    echo json_encode([
        'status' => 'error', 
        'message' => '資料庫錯誤: ' . $e->getMessage()
    ]);
}