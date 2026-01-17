<?php
// index.php - メモ一覧表示

require_once('funcs.php');
$pdo = db_conn();

// メモ一覧の取得
$stmt = $pdo->prepare("SELECT * FROM memos ORDER BY created_at DESC");
$status = $stmt->execute();

if ($status == false) {
    sql_error($stmt);
}

$memos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>音声入力メモアプリ</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 30px;
        }
        
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 2em;
        }
        
        .input-section {
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        textarea {
            width: 100%;
            min-height: 120px;
            padding: 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            resize: vertical;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        
        textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        button {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
            flex: 1;
        }
        
        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-voice {
            background: #48bb78;
            color: white;
            flex: 1;
        }
        
        .btn-voice:hover {
            background: #38a169;
            transform: translateY(-2px);
        }
        
        .btn-voice.recording {
            background: #f56565;
            animation: pulse 1.5s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        
        .memo-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .memo-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #667eea;
            transition: all 0.3s;
        }
        
        .memo-item:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateX(5px);
        }
        
        .memo-item.editing {
            border-left-color: #f59e0b;
            background: #fffbeb;
        }
        
        .memo-content {
            color: #333;
            line-height: 1.6;
            margin-bottom: 10px;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        
        .memo-edit-form {
            display: none;
        }
        
        .memo-item.editing .memo-content {
            display: none;
        }
        
        .memo-item.editing .memo-edit-form {
            display: block;
        }
        
        .memo-date {
            color: #666;
            font-size: 0.85em;
            margin-bottom: 10px;
        }
        
        .memo-actions {
            display: flex;
            gap: 8px;
            margin-top: 10px;
        }
        
        .btn-small {
            padding: 6px 14px;
            font-size: 14px;
        }
        
        .btn-edit {
            background: #f59e0b;
            color: white;
        }
        
        .btn-edit:hover {
            background: #d97706;
        }
        
        .btn-delete {
            background: #ef4444;
            color: white;
        }
        
        .btn-delete:hover {
            background: #dc2626;
        }
        
        .btn-save {
            background: #10b981;
            color: white;
        }
        
        .btn-save:hover {
            background: #059669;
        }
        
        .btn-cancel {
            background: #6b7280;
            color: white;
        }
        
        .btn-cancel:hover {
            background: #4b5563;
        }
        
        .no-memos {
            text-align: center;
            color: #999;
            padding: 40px;
            font-size: 1.1em;
        }
        
        .status-message {
            text-align: center;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .status-listening {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-error {
            background: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎤 音声入力メモ</h1>
        
        <div class="input-section">
            <div id="statusMessage"></div>
            <form method="POST" action="insert.php" id="memoForm">
                <textarea 
                    id="memoInput" 
                    name="content" 
                    placeholder="ここにメモを入力、または音声入力ボタンを押してください..."
                    required
                ></textarea>
                <div class="button-group">
                    <button type="submit" class="btn-primary">💾 保存</button>
                    <button type="button" id="voiceBtn" class="btn-voice">🎤 音声入力</button>
                </div>
            </form>
        </div>
        
        <div class="memo-list">
            <?php if (empty($memos)): ?>
                <div class="no-memos">まだメモがありません。最初のメモを作成しましょう！</div>
            <?php else: ?>
                <?php foreach ($memos as $memo): ?>
                    <div class="memo-item" data-id="<?= h($memo['id']) ?>">
                        <div class="memo-date">
                            📅 <?= h(date('Y年m月d日 H:i', strtotime($memo['created_at']))) ?>
                            <?php if ($memo['updated_at'] !== $memo['created_at']): ?>
                                <span style="color: #f59e0b;"> (編集済み)</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="memo-content"><?= h($memo['content']) ?></div>
                        
                        <form method="POST" action="update.php" class="memo-edit-form">
                            <input type="hidden" name="id" value="<?= h($memo['id']) ?>">
                            <textarea name="content" required><?= h($memo['content']) ?></textarea>
                            <div class="button-group" style="margin-top: 10px;">
                                <button type="submit" class="btn-save btn-small">✓ 保存</button>
                                <button type="button" class="btn-cancel btn-small" onclick="cancelEdit(this)">✕ キャンセル</button>
                            </div>
                        </form>
                        
                        <div class="memo-actions">
                            <button class="btn-edit btn-small" onclick="editMemo(this)">✏️ 編集</button>
                            <button class="btn-delete btn-small" onclick="deleteMemo(<?= h($memo['id']) ?>)">🗑️ 削除</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // 音声認識の設定
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        let recognition = null;
        let isRecording = false;

        if (SpeechRecognition) {
            recognition = new SpeechRecognition();
            recognition.lang = 'ja-JP';
            recognition.continuous = true;
            recognition.interimResults = true;

            const voiceBtn = document.getElementById('voiceBtn');
            const memoInput = document.getElementById('memoInput');
            const statusMessage = document.getElementById('statusMessage');

            voiceBtn.addEventListener('click', () => {
                if (!isRecording) {
                    recognition.start();
                    isRecording = true;
                    voiceBtn.classList.add('recording');
                    voiceBtn.textContent = '⏹️ 停止';
                    showStatus('listening', '🎤 音声を認識中...');
                } else {
                    recognition.stop();
                    isRecording = false;
                    voiceBtn.classList.remove('recording');
                    voiceBtn.textContent = '🎤 音声入力';
                    statusMessage.innerHTML = '';
                }
            });

            recognition.onresult = (event) => {
                let finalTranscript = '';
                let interimTranscript = '';

                for (let i = event.resultIndex; i < event.results.length; i++) {
                    const transcript = event.results[i][0].transcript;
                    if (event.results[i].isFinal) {
                        finalTranscript += transcript;
                    } else {
                        interimTranscript += transcript;
                    }
                }

                if (finalTranscript) {
                    memoInput.value += finalTranscript;
                }
            };

            recognition.onerror = (event) => {
                console.error('音声認識エラー:', event.error);
                isRecording = false;
                voiceBtn.classList.remove('recording');
                voiceBtn.textContent = '🎤 音声入力';
                showStatus('error', 'エラーが発生しました: ' + event.error);
            };

            recognition.onend = () => {
                isRecording = false;
                voiceBtn.classList.remove('recording');
                voiceBtn.textContent = '🎤 音声入力';
            };
        } else {
            document.getElementById('voiceBtn').disabled = true;
            document.getElementById('voiceBtn').textContent = '音声入力非対応';
        }

        function showStatus(type, message) {
            const statusMessage = document.getElementById('statusMessage');
            statusMessage.className = 'status-message status-' + type;
            statusMessage.textContent = message;
            
            if (type !== 'listening') {
                setTimeout(() => {
                    statusMessage.innerHTML = '';
                }, 3000);
            }
        }

        // 編集機能
        function editMemo(button) {
            const memoItem = button.closest('.memo-item');
            memoItem.classList.add('editing');
        }

        function cancelEdit(button) {
            const memoItem = button.closest('.memo-item');
            memoItem.classList.remove('editing');
            // フォームをリセット
            const form = memoItem.querySelector('.memo-edit-form');
            const originalContent = memoItem.querySelector('.memo-content').textContent;
            form.querySelector('textarea').value = originalContent;
        }

        // 削除機能
        function deleteMemo(id) {
            if (confirm('このメモを削除してもよろしいですか？')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'delete.php';
                form.innerHTML = `<input type="hidden" name="id" value="${id}">`;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>