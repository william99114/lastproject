<?php
// 檔案: public/mock_course/index.php
// 1. 開啟錯誤顯示 (除錯用，讓你不再看到白畫面)
ini_set('display_errors', '1');
error_reporting(E_ALL);

session_start();

// 2. 檢查權限：如果沒登入，踢回主系統
if (empty($_SESSION['course_user_id'])) {
    // 這裡的路徑可能要根據你的實際環境微調，但通常這樣是對的
    header('Location: /auth2fa/public/login.php'); 
    exit;
}

// 取得 Session 中的資料
$userName = $_SESSION['course_user_name'] ?? '未知同學';
$studentId = $_SESSION['course_student_id'] ?? '未設定';
$myToken  = $_SESSION['course_api_token'] ?? '未取得 Token';

// 處理測試按鈕的邏輯 (放在 HTML 之前)
$apiResult = null;
if (isset($_POST['test_api'])) {
    // 自動判斷 API 網址
    $apiUrl = 'http://' . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['SCRIPT_NAME'])) . '/api/user_info.php';
    
    // 處理 Windows 路徑反斜線問題
    $apiUrl = str_replace('\\', '/', $apiUrl);
    // 修正路徑: 確保指向 /auth2fa/public/api/user_info.php
    // 如果上面的 dirname 抓不準，請直接寫死：
    // $apiUrl = 'http://140.129.2.28/auth2fa/public/api/user_info.php';

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer $myToken"]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $res = curl_exec($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    
    $apiResult = [
        'http_code' => $info['http_code'],
        'response'  => $res
    ];
}

require_once __DIR__ . '/../../templates/header.php';


?>
<style>
/* 只給 mock_course 單頁使用的背景 */
body {
    background-image: url("/auth2fa/public/image/bg1.jpg");
    background-size: cover;
    background-position: center 12%;
    background-repeat: no-repeat;
    background-attachment: fixed;
}
</style>
    <div class="card">
       <h2 class="title">模擬選課系統</h2>

        <p>歡迎，<span class="badge"><?= htmlspecialchars($userName) ?></span></p>

        <p style="color: #64748b; font-size: 0.9em;">
            您的帳號：<?= htmlspecialchars($studentId) ?>
        </p>
        <hr style="border: 0; border-top: 1px solid #eee; margin: 20px 0;">

        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; padding: 15px; border-radius: 10px;">
            <strong style="color: #047857;">✅ 自動授權成功 (OAuth 2.0)</strong>
            <p style="font-size: 0.9em; color: #065f46; margin: 10px 0;">
                系統已自動取得 <strong>API Token</strong>，可代表您存取資料：
            </p>
            <div class="token-box">
                <code><?= htmlspecialchars($myToken) ?></code>
            </div>

        </div>

        <br>

        

        <?php if ($apiResult): ?>
             <div class="msg" style="margin-top: 10px; word-break: break-all;">
                <strong>HTTP 狀態碼：</strong> <?= $apiResult['http_code'] ?><br>
                <strong>原始回應：</strong><br>
                <?= htmlspecialchars($apiResult['response']) ?><br><br>
                
                <?php 
                $json = json_decode($apiResult['response'], true);
                if (isset($json['status']) && $json['status'] === 'success'): 
                ?>
                     <div class="msg ok">
                        <strong>🎉 解析成功！主系統資料：</strong><br>
                        姓名：<?= htmlspecialchars($json['data']['name']) ?><br>
                        信箱：<?= htmlspecialchars($json['data']['email']) ?><br>
                        學號：<?= htmlspecialchars($json['data']['student_id'] ?? '未設定') ?>
                    </div>
                <?php else: ?>
                    <div style="color: #f87171;">❌ 解析失敗，請檢查 API 回應</div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <form method="post">
            <button type="submit" name="test_api" class="btn primary block" style="background:#3c4945c5; color:white; padding:5px 12px; font-size:13px; border:none; cursor:pointer; border-radius:4px;">
                使用 Token 向主系統請求資料
            </button>
        </form>
        <div style="text-align: center; margin-top: 20px;">
              <a href="/auth2fa/public/dashboard.php" class="link">返回</a>
        </div>
    </div>

</main>
</body>
</html>