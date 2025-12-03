<?php
// 檔案路徑: public/sso_redirect.php
declare(strict_types=1);

// 引用驗證邏輯，確保有 $pdo 和 session
require_once __DIR__ . '/../lib/auth.php'; 

// 1. 檢查是否登入
if (!is_logged_in()) {
    // 未登入則踢回登入頁
    header('Location: login.php');
    exit;
}

$user = current_user(); // 取得當前使用者資料
$target = $_GET['to'] ?? ''; // 目標系統代號，例如 'course'

// 設定目標系統的接收網址
// 這裡假設你已經建立了 mock_course 資料夾
$base = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']);
$targetUrls = [
    // 模擬選課系統的登入接收端
    'course' => $base . '/mock_course/sso_login.php', 
];

if (!isset($targetUrls[$target])) {
    exit('錯誤：未知的目標系統 (to=' . htmlspecialchars($target) . ')');
}

// 2. 產生一次性票據 (Ticket)
$ticket = bin2hex(random_bytes(32)); // 64 字元亂碼

// 3. 將票據寫入資料庫
try {
    // [修正重點]：改用資料庫函數 DATE_ADD(NOW(), ...) 來計算過期時間
    // 這樣可以確保建立時間與過期時間都在同一個時區，不會有時差問題
    // 這裡設定 5 分鐘內有效 (INTERVAL 5 MINUTE)
    $stmt = $pdo->prepare("INSERT INTO sso_tickets (user_id,student_id, ticket, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 5 MINUTE))");
    
    // 注意：這裡只需要傳入 2 個參數 (user_id, ticket)，expires_at 已經在 SQL 裡寫死了
    $stmt->execute([$user['id'],$user['student_id'] ?? null, $ticket]);

} catch (PDOException $e) {
    // 印出詳細錯誤以便除錯
    exit('資料庫錯誤：無法建立票據 - ' . htmlspecialchars($e->getMessage()));
}

// 4. 帶著 Ticket 轉址到目標系統
$redirectUrl = $targetUrls[$target] . '?ticket=' . $ticket;
header('Location: ' . $redirectUrl);
exit;