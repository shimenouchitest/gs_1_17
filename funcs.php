<?php
// funcs.php - 共通関数ファイル

// データベース接続関数
function db_conn() {
    try {
        $pdo = new PDO(
            'mysql:dbname=voice_memo_db;charset=utf8mb4;host=localhost',
            'root',
            ''
        );
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        exit('DB Connection Error: ' . $e->getMessage());
    }
}

// SQLエラー処理関数
function sql_error($stmt) {
    $error = $stmt->errorInfo();
    exit('SQL Error: ' . $error[2]);
}

// リダイレクト関数
function redirect($file_name) {
    header("Location: " . $file_name);
    exit();
}

// XSS対策関数
function h($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>