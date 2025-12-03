<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/auth.php'; // 提供 $pdo, session_start(), log_login()

// 0. 防呆機制：如果已經登入，直接送去主頁 (避免重複提交報錯)
if (isset($_SESSION['user'])) {
    header('Location: ./dashboard.php');
    exit;
}

// 1. 檢查 Session 狀態
// 如果沒有 'force_totp_setup_user'，代表流程不對或 Session 過期
if (!isset($_SESSION['force_totp_setup_user'])) {
    header('Location: ./login.php?err=session_expired');
    exit;
}

$pendingUser = $_SESSION['force_totp_setup_user'];
$userId = (int)$pendingUser['id'];
$code   = trim($_POST['code'] ?? '');

// 2. 檢查是否有輸入驗證碼
if ($code === '') {
    header('Location: ./force_totp_setup.php?err=' . urlencode('請輸入驗證碼'));
    exit;
}

try {
    // 3. 從資料庫撈取該使用者的 Secret (最新的一筆)
    $stmt = $pdo->prepare("SELECT secret FROM totp_secrets WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        header('Location: ./force_totp_setup.php?err=' . urlencode('找不到密鑰設定，請重新整理頁面'));
        exit;
    }

    $secret = $row['secret'];

    // 4. 進行 TOTP 驗證
    if (totp_verify($secret, $code)) {
        // === A. 驗證成功 ===

        // (選用) 更新使用者狀態：不再是首次登入
        $updateStmt = $pdo->prepare("UPDATE users SET is_first_login = 'N' WHERE id = ?");
        $updateStmt->execute([$userId]);
        // 將使用者升級為「正式登入」狀態
        $_SESSION['user'] = $pendingUser;
        
        // 清除暫存 Session
        unset($_SESSION['force_totp_setup_user']);
        unset($_SESSION['pending_user']);

        // 📌【關鍵修改】配合新的 log_login 參數定義
        // 順序：$pdo, $userId, $studentId, $email, $success, $reason
        log_login(
            $pdo, 
            $userId, 
            $pendingUser['student_id'] ?? null,  // 補上學號
            true, 
            "首次TOTP登入成功"
               // 補上原因
        );

        // 🎉 成功！導向主頁
        header('Location: ./dashboard.php');
        exit;

    } else {
        // === B. 驗證失敗 ===
        header('Location: ./force_totp_setup.php?err=' . urlencode('驗證碼錯誤，請再試一次'));
        exit;
    }

} catch (Throwable $e) {
    error_log('Force TOTP Verify Error: ' . $e->getMessage());
    header('Location: ./force_totp_setup.php?err=' . urlencode('系統發生錯誤'));
    exit;
}