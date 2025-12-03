<?php
// public/mock_course/sso_login.php
session_start();

$ticket = $_GET['ticket'] ?? '';
if (empty($ticket)) die('錯誤：沒有收到 Ticket');

// 設定主系統 API
$apiUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/auth2fa/public/api/check_ticket.php'; 

// CURL 呼叫
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, ['ticket' => $ticket]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

if (isset($data['valid']) && $data['valid'] === true) {
    // === 登入成功 ===
    
    // 1. 儲存使用者基本資料
    $_SESSION['course_user_id'] = $data['user']['id'];
    $_SESSION['course_user_name'] = $data['user']['name'];
    
    // 2. 【關鍵】把拿到的 API Token 也存起來！
    // 這樣以後這個系統就可以自己去跟主系統要資料，不用再問使用者
    $_SESSION['course_student_id'] = $data['user']['student_id'];
    $_SESSION['course_api_token'] = $data['access_token'];
    
    // 跳轉進首頁
    header('Location: ./index.php');
    exit;
} else {
   echo "<h2>🚫 SSO 登入失敗</h2>";
    echo "<strong>HTTP 狀態碼：</strong> " . $httpCode . "<br>";
    echo "<strong>API 回傳內容：</strong><br>";
    // 把 API 回傳的錯誤訊息完整印出來，這樣我們才知道是 SQL 錯還是票過期
    echo "<pre style='background:#eee; padding:10px;'>" . htmlspecialchars($response) . "</pre>";
    
    // 如果是 500 錯誤，通常代表 check_ticket.php 裡面 SQL 寫壞了
    if ($httpCode === 500) {
        echo "<p style='color:red;'>⚠️ 偵測到伺服器錯誤 (500)，請檢查 check_ticket.php 的 SQL 語法或資料庫欄位。</p>";
    }
    exit;
    exit;
}