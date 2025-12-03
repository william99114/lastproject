<?php

declare(strict_types=1);

// 開發除錯用
ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../middleware/auth_required.php'; // 確保已登入

// 取得當前使用者資料
$user = current_user();
$role = $user['role'] ?? 'student'; // 預設為學生

// ==========================================
//  邏輯區：處理 API Token (自動產生 + 手動更新)
// ==========================================

// 1. 先查詢目前是否已有有效的 Token
try {
    $stmt = $pdo->prepare("SELECT token, expired_at FROM api_tokens WHERE user_id=? AND expired_at > NOW() LIMIT 1");
    $stmt->execute([$user['id']]);
    $myToken = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("資料庫讀取錯誤: " . htmlspecialchars($e->getMessage()));
}

// 2. 判斷是否需要產生新 Token
//    情況 A: 使用者按了「重新產生」按鈕 (POST gen_token)
//    情況 B: 使用者目前沒有 Token ($myToken 為空) -> 自動產生！
$needNewToken = false;
$isManualAction = false; // 標記是否為手動按按鈕

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gen_token'])) {
    $needNewToken = true;
    $isManualAction = true;
} elseif (!$myToken) {
    $needNewToken = true; // 自動產生
}

// 3. 執行產生邏輯
if ($needNewToken) {
    try {
        $newToken = bin2hex(random_bytes(32));
        $exp = (new DateTime('+30 days'))->format('Y-m-d H:i:s');
        
        // 刪除舊的
        $pdo->prepare("DELETE FROM api_tokens WHERE user_id=?")->execute([$user['id']]);
        
        // 寫入新的 (注意欄位是 expired_at)
        $pdo->prepare("INSERT INTO api_tokens (user_id,student_id, token, expired_at) VALUES (?, ?, ?, ?)")
            ->execute([$user['id'],$user['student_id'] ?? null, $newToken, $exp]);
            
        // 如果是手動按按鈕，重新整理頁面 (避免重複送單)
        if ($isManualAction) {
            header('Location: dashboard.php');
            exit;
        }

        // 如果是自動產生，直接更新變數讓下方顯示，不用轉址
        $myToken = ['token' => $newToken, 'expired_at' => $exp];

    } catch (PDOException $e) {
        die("資料庫寫入錯誤: " . htmlspecialchars($e->getMessage()));
    }
}
// ==========================================

// 根據身分設定頁面標題
$pageTitle = ($role === 'teacher') ? '教師後台' : '學生主頁';

include __DIR__ . '/../templates/header.php';
?>

<div class="card">
  <h2>歡迎，<?= htmlspecialchars($user['name']) ?></h2>
  <p class="muted">
    您的帳號：<?= htmlspecialchars($user['student_id'] ?? $user['email']) ?>
    <span class="badge" style="margin-left: 8px; font-size: 0.9em; background-color: #e0f2fe; color: #0369a1; padding: 2px 8px; border-radius: 4px;">
      <?= ($role === 'teacher') ? '教師' : '學生' ?>
    </span>
  </p>

  <hr style="margin: 24px 0; border: 0; border-top: 1px solid #eee;">

  <?php if ($role === 'teacher'): ?>

       <div style="background-color: #e7e4e4ff; padding: 20px; border-radius: 12px; border: 1px solid #c9cbcaff;">
          <h3 style="color: #000000ff; margin-top:0; display:flex; align-items:center; gap:8px;">
            <span>👨‍🏫</span> 教師控制台
          </h3>
          <p style="color: #6b7280; margin-bottom: 16px;">您可以管理課程與查看學生狀況。</p>
          
          <div style="display: grid; gap: 12px;">
            <a href="#" class="btn" style="background:#b7b8b7ff; color:white; text-decoration:none; text-align:center;">查看修課學生名單</a>
            <a href="#" class="btn" style="background:#b7b8b7ff; color:white; text-decoration:none; text-align:center;">輸入學期成績</a>
            <a href="#" class="btn" style="background:#b7b8b7ff; color:white; text-decoration:none; text-align:center;">課程管理</a>
          </div>
      </div>
  <?php else: ?>

      <div style="background-color: #e7e4e4ff; padding: 20px; border-radius: 12px; border: 1px solid #c9cbcaff;">
          <h3 style="color: #000000ff; margin-top:0; display:flex; align-items:center; gap:8px;">
            <span>🎓</span> 學生資訊
          </h3>
          <p style="color: #6b7280; margin-bottom: 16px;">查詢您的修課與成績紀錄。</p>

          <div style="display: grid; gap: 12px;">
            <a href="#" class="btn" style="background:#b7b8b7ff; color:white; text-decoration:none; text-align:center;">查詢個人課表</a>
            <a href="#" class="btn" style="background:#b7b8b7ff; color:white; text-decoration:none; text-align:center;">查詢缺曠紀錄</a>
            <a href="#" class="btn" style="background:#b7b8b7ff; color:white; text-decoration:none; text-align:center;">歷年成績查詢</a>
          </div>
      </div>

  <?php endif; ?>

  <hr style="margin: 24px 0; border: 0; border-top: 1px solid #eee;">
  
  <h3>快速連結 (SSO 演示)</h3>
  <div style="display: flex; gap: 10px; flex-wrap: wrap;">
      <?php
        $base = dirname($_SERVER['SCRIPT_NAME']); 
        $base = str_replace('\\', '/', $base);
      ?>
      <a href="sso_redirect.php?to=course" class="btn primary" 
         style="text-decoration: none; background-color: #3c4945c5; color: white; display: inline-flex; align-items: center; justify-content: center; padding: 10px 20px;">
         進入選課系統
      </a>
  </div>
<!--
  <hr style="margin: 24px 0; border: 0; border-top: 1px solid #eee;">

  <h3>API 金鑰 (開發者專用)</h3>
  <div style="background:#f8fafc; padding:15px; border-radius:8px; border:1px solid #e2e8f0;">
      <p style="margin-top:0; font-size:0.9em; color:#64748b;">
          此 Token 可用於讓外部程式 (如 App、其他伺服器) 直接讀取您的資料，無需再次登入。
      </p>
      
      <?php if ($myToken): ?>
          <div style="margin-bottom:10px;">
              <input type="text" value="<?= htmlspecialchars($myToken['token']) ?>" readonly 
                     style="width:100%; padding:8px; font-family:monospace; background:#fff; border:1px solid #cbd5e1; border-radius:4px; color:#0f172a;" 
                     onclick="this.select()">
              <small style="color:green;">有效期限：<?= $myToken['expired_at'] ?></small>
          </div>
          <form method="post" onsubmit="return confirm('確定要重新產生嗎？舊的 Token 將會失效。');">
              <button type="submit" name="gen_token"  class="btn primary" style="background:#3c4945c5; color:white; padding:5px 12px; font-size:13px; border:none; cursor:pointer; border-radius:4px;">
                  重新產生 Token
              </button>
          </form>
      <?php else: ?>
          <p style="color:#ef4444;">Token 產生中...</p>
      <?php endif; ?>
  </div>

  
</div>-->

<?php include __DIR__ . '/../templates/footer.php'; ?>