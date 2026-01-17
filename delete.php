<?php
// delete.php - メモ削除処理

require_once('funcs.php');

// POSTデータ取得
$id = $_POST['id'];

// DB接続
$pdo = db_conn();

// SQL実行
$stmt = $pdo->prepare("DELETE FROM memos WHERE id = :id");
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$status = $stmt->execute();

// エラーチェック
if ($status == false) {
    sql_error($stmt);
} else {
    redirect('index.php');
}
?>