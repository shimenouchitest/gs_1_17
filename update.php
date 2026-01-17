<?php
// update.php - メモ更新処理

require_once('funcs.php');

// POSTデータ取得
$id = $_POST['id'];
$content = $_POST['content'];

// DB接続
$pdo = db_conn();

// SQL実行
$stmt = $pdo->prepare("UPDATE memos SET content = :content, updated_at = sysdate() WHERE id = :id");
$stmt->bindValue(':content', $content, PDO::PARAM_STR);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$status = $stmt->execute();

// エラーチェック
if ($status == false) {
    sql_error($stmt);
} else {
    redirect('index.php');
}
?>