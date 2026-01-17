<?php
// insert.php - メモ作成処理

require_once('funcs.php');

// POSTデータ取得
$content = $_POST['content'];

// DB接続
$pdo = db_conn();

// SQL実行
$stmt = $pdo->prepare("INSERT INTO memos (content, created_at, updated_at) VALUES (:content, sysdate(), sysdate())");
$stmt->bindValue(':content', $content, PDO::PARAM_STR);
$status = $stmt->execute();

// エラーチェック
if ($status == false) {
    sql_error($stmt);
} else {
    redirect('index.php');
}
?>