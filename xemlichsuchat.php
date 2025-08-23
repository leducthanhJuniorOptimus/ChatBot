<?php
session_start();
require 'db.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: text/html; charset=utf-8');

// Lấy danh sách users
$stmt = $pdo->query("SELECT id, user_ref_id FROM users ORDER BY id DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$user_ref_id = $_COOKIE['chat_uid'] ?? null;
if (!$user_ref_id) {
    die(json_encode(['error' => 'Không tìm thấy user']));
}

$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xem Lịch Sử Chat (Admin)</title>
    <style>
        :root {
            --bpSpacing-1: 8px;
            --primary-color: #06c;
            --secondary-color: #005bb5;
            --user-color: #0a7;
            --bg-color: #f9fafb;
            --border-color: #ddd;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --text-color: #333;
            --light-text: #666;
        }

        body {
            font-family: system-ui, -apple-system, sans-serif;
            margin: 0;
            background: var(--bg-color);
            color: var(--text-color);
            padding: 20px;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
            padding: 20px;
        }

        h2 {
            text-align: center;
            color: var(--primary-color);
            margin-bottom: 20px;
        }

        .input-container {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            position: relative;
        }

        select, button {
            flex-grow: 1;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(0, 102, 204, 0.1);
        }

        .fetch-btn {
            margin-left: 8px;
            padding: 10px 20px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.2s ease, transform 0.1s ease;
        }

        .fetch-btn:hover {
            background: var(--secondary-color);
            transform: translateY(-1px);
        }

        .fetch-btn:active {
            transform: translateY(1px);
        }

        .bpMessageListContainer {
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            max-height: 500px;
            width: 100%;
            box-sizing: border-box;
            padding: var(--bpSpacing-1);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: #fff;
        }

        .msg {
            margin: 8px;
            padding: 12px 16px;
            border-radius: 12px;
            max-width: 80%;
            word-wrap: break-word;
            font-size: 14px;
            line-height: 1.5;
            position: relative;
            transition: transform 0.2s ease;
        }

        .msg:hover {
            transform: scale(1.02);
        }

        .me {
            background: linear-gradient(to right, var(--user-color), #059669);
            color: white;
            align-self: flex-end;
        }

        .bot {
            background: #e5e7eb;
            color: #111;
            align-self: flex-start;
        }

        .extracted {
            background: #fef3c7;
            color: #111;
            align-self: flex-start;
            font-size: 12px;
            font-style: italic;
        }

        .timestamp {
            font-size: 10px;
            color: var(--light-text);
            text-align: right;
            margin-top: 4px;
        }

        .conversation-header {
            font-weight: bold;
            color: var(--primary-color);
            margin: 10px 8px;
            font-size: 14px;
        }

        .loading {
            display: none;
            position: absolute;
            right: 100px;
            top: 50%;
            transform: translateY(-50%);
            border: 4px solid #f3f3f3;
            border-radius: 50%;
            border-top: 4px solid var(--primary-color);
            width: 20px;
            height: 20px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @media (max-width: 600px) {
            .container {
                padding: 15px;
            }
            .fetch-btn {
                padding: 8px 16px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Xem Lịch Sử Chat (Admin)</h2>
        <div class="input-container">
            <select id="userSelect" onchange="changeUser()">
                <option value="">-- Chọn User --</option>
                <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $user_id == $u['id'] ? 'selected' : '' ?>>
                        User <?= $u['id'] ?> (<?= htmlspecialchars($u['user_ref_id']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="fetch-btn" onclick="fetchHistory()">Xem</button>
            <div id="loadingSpinner" class="loading"></div>
        </div>
        <div class="bpMessageListContainer" id="log"></div>
    </div>

    <script>
        const loadingSpinner = document.getElementById('loadingSpinner');

        function changeUser() {
            const userId = document.getElementById('userSelect').value;
            window.location.href = '?user_id=' + userId;
        }

        async function fetchHistory() {
            const userId = document.getElementById('userSelect').value.trim();
            if (!userId) {
                alert('Vui lòng chọn User');
                return;
            }

            const log = document.getElementById('log');
            log.innerHTML = ''; // Xóa danh sách cũ
            loadingSpinner.style.display = 'block'; // Hiện spinner

            try {
                const res = await fetch(`chat.php?user_id=${userId}`, {
                    method: 'GET',
                    headers: { 'Content-Type': 'application/json' }
                });
                const data = await res.json();

                if (data.error) {
                    alert(data.error);
                    loadingSpinner.style.display = 'none';
                    return;
                }

                // Giả sử data.history là mảng các tin nhắn, có thể nhóm theo conversation_id
                let currentConvId = null;
                data.history.forEach(msg => {
                    // Hiển thị tiêu đề conversation nếu thay đổi
                    if (msg.conversation_id && msg.conversation_id !== currentConvId) {
                        currentConvId = msg.conversation_id;
                        const convHeader = document.createElement('div');
                        convHeader.className = 'conversation-header';
                        convHeader.textContent = `Conversation ${currentConvId}`;
                        log.appendChild(convHeader);
                    }

                    // Hiển thị tin nhắn
                    const className = msg.author === 'user' ? 'me' : 'bot';
                    const p = document.createElement('div');
                    p.className = `msg ${className}`;
                    p.textContent = `${msg.author === 'user' ? 'Bạn' : 'Bot'}: ${msg.text}`;
                    log.appendChild(p);

                    // Thêm timestamp nếu có
                    if (msg.created_at) {
                        const ts = document.createElement('div');
                        ts.className = 'timestamp';
                        ts.textContent = new Date(msg.created_at).toLocaleString('vi-VN');
                        p.appendChild(ts);
                    }

                    // Hiển thị thông tin extracted nếu có
                    if (msg.phone_data || msg.email_data || msg.address_data) {
                        const extracted = document.createElement('div');
                        extracted.className = 'msg extracted';
                        extracted.textContent = `→ Thông tin: ${JSON.stringify({
                            phone: msg.phone_data,
                            email: msg.email_data,
                            address: msg.address_data
                        })}`;
                        log.appendChild(extracted);
                    }
                });

                log.scrollTop = log.scrollHeight;
                loadingSpinner.style.display = 'none'; // Ẩn spinner
            } catch (e) {
                console.error('Lỗi:', e);
                alert('Đã xảy ra lỗi khi lấy lịch sử chat');
                loadingSpinner.style.display = 'none';
            }
        }

        // Tự động lấy lịch sử nếu có user_id từ URL
        <?php if ($user_id) : ?>
            fetchHistory();
        <?php endif; ?>
    </script>
</body>
</html>