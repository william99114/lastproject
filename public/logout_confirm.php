<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/auth.php';
session_start();
include __DIR__ . '/../templates/header.php';
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
<meta charset="UTF-8">
<title>登出確認</title>

</head>
<body>

<div style="text-align:center; margin-top:80px; font-family:DFKai-SB, 標楷體; font-size:18px;">
    <p>確定登出本系統？</p>

    <form method="post" action="logout.php">
        <button type="submit">確定</button>
    </form>

    <p style="margin-top:20px;">如欲繼續作業，請直接點選左上角主頁。</p>
     <!-- 返回主頁按鈕 -->
    
</div>

</body>
</html>
