<?php
session_start();
require 'db.php';
require 'extract.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Đúng thứ tự: lấy externalId trước, rồi gán userId
$externalId = $_COOKIE['chat_uid'] ?? bin2hex(random_bytes(8));
if (!isset($_COOKIE['chat_uid'])) setcookie('chat_uid', $externalId, time()+3600*24*365, '/');
$userId = $externalId;

// Đúng cú pháp SQL
$pdo->beginTransaction();
$stmt = $pdo->prepare("SELECT id FROM users WHERE external_id=? ORDER BY id DESC LIMIT 1");
$stmt->execute([$userId]);
$convId = $stmt->fetchColumn();
if (!$convId) {
  $pdo->prepare("INSERT INTO users(external_id) VALUES (?)")->execute([$userId]); // Thêm user nếu chưa có
  $stmt = $pdo->prepare("SELECT id FROM users WHERE external_id=? ORDER BY id DESC LIMIT 1");
  $stmt->execute([$userId]);
  $convId = $stmt->fetchColumn();
  $pdo->prepare("INSERT INTO conversations(user_id) VALUES (?)")->execute([$convId]);
  $convId = (int)$pdo->lastInsertId();
}
$pdo->commit();

// 2) Nhận tin nhắn user
$input = json_decode(file_get_contents('php://input'), true);
$userMsg = trim($input['message'] ?? '');
if ($userMsg === '') { http_response_code(400); echo json_encode(['error'=>'Empty']); exit; }

// 3) Lưu message + trích xuất
$found = extract_contacts($userMsg);
$pdo->prepare("INSERT INTO messages(conversation_id,sender,content,extracted_phone,extracted_email,extracted_address)
VALUES (?,?,?,?,?,?)")->execute([$convId,'user',$userMsg,$found['phone'],$found['email'],$found['address']]);

// 4) Cập nhật trạng thái hội thoại
$flags = [
  'has_phone'   => (int)!empty($found['phone']),
  'has_email'   => (int)!empty($found['email']),
  'has_address' => (int)!empty($found['address'])
];

// Lấy trạng thái trước khi cập nhật
$stmt = $pdo->prepare("SELECT has_phone, has_email, has_address, contact_notified FROM conversations WHERE id=?");
$stmt->execute([$convId]);
$prevState = $stmt->fetch();
$wasContactProvided = $prevState['has_phone'] || $prevState['has_email'] || $prevState['has_address'];
$wasNotified = (int)$prevState['contact_notified'];

// Cập nhật flags
$pdo->prepare("UPDATE conversations
  SET has_phone = has_phone OR :p, has_email = has_email OR :e, has_address = has_address OR :a
  WHERE id=:id")->execute([':p'=>$flags['has_phone'], ':e'=>$flags['has_email'], ':a'=>$flags['has_address'], ':id'=>$convId]);

// Xác định trạng thái hội thoại
$stmt = $pdo->prepare("SELECT has_phone, has_email, has_address FROM conversations WHERE id=?");
$stmt->execute([$convId]);
$row = $stmt->fetch();
$status = ($row['has_phone'] || $row['has_email'] || $row['has_address']) ? 'checked' : 'pending';

// Kiểm tra spam
$cnt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE conversation_id=? AND sender='user'");
$cnt->execute([$convId]);
$userMsgCount = (int)$cnt->fetchColumn();
if ($status === 'pending' && $userMsgCount >= 5) $status = 'spam';

// Cập nhật trạng thái
$pdo->prepare("UPDATE conversations SET status=? WHERE id=?")->execute([$status, $convId]);

function ask_ollama($message) {
    $url = 'http://localhost:11434/api/chat'; // URL API của Ollama
    $data = [
        "model" => "llama3",
        "messages" => [
            [
                "role" => "system",
                "content" => "Bạn là một trợ lý tư vấn mỹ phẩm, trả lời ngắn gọn và chỉ trả lời liên quan tới mỹ phẩm và phải hỏi thông tin của khách hàng như số điện thoại, địa chỉ, email các thứ, thân thiện bằng tiếng Việt."
            ],
            [
                "role" => "user",
                "content" => $message
            ]
        ],
        "stream" => false // Tắt stream để nhận phản hồi hoàn chỉnh
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    
    $result = curl_exec($ch);
    if ($result === false) {
        return 'Lỗi cURL: ' . curl_error($ch);
    }
    curl_close($ch);

    $response = json_decode($result, true);
    if (isset($response['error'])) {
        return 'Lỗi API: ' . $response['error'];
    }

    return $response['message']['content'] ?? 'Xin lỗi, hiện tại mình chưa trả lời được.';
}

// 5) Trả lời bot
$isNewContact = (!$wasContactProvided && ($flags['has_phone'] || $flags['has_email'] || $flags['has_address']));
if ($isNewContact && !$wasNotified) {
    $botReply = 'Mình đã nhận được thông tin liên hệ của bạn, tư vấn sẽ gọi lại sớm!';
    $pdo->prepare("UPDATE conversations SET contact_notified=1 WHERE id=?")->execute([$convId]);
} else {
    $botReply = ($status === 'spam') ? 'Xin lỗi, hội thoại này đã bị đánh dấu là spam.' : ask_ollama($userMsg);
}

$pdo->prepare("INSERT INTO messages(conversation_id,sender,content) VALUES (?,?,?)")
    ->execute([$convId, 'bot', $botReply]);

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'conversation_id' => $convId,
    'status' => $status,
    'found' => $found,
    'reply' => $botReply
]);