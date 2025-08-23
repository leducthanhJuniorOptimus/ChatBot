<?php
session_start();
require 'db.php';
require 'extract.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json; charset=utf-8');

// Hàm khởi tạo user và conversation (chỉ tạo 1 conversation duy nhất)
function initUserAndConversation(PDO $pdo, string $userId): array {
    try {
        $pdo->beginTransaction();

        // Tìm hoặc tạo user
        $stmt = $pdo->prepare("SELECT id FROM users WHERE user_ref_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $userIdDb = $stmt->fetchColumn();
        if (!$userIdDb) {
            $pdo->prepare("INSERT INTO users (user_ref_id) VALUES (?)")->execute([$userId]);
            $userIdDb = (int)$pdo->lastInsertId();
        }

        // Tìm conversation theo client_id (chỉ có 1 do UNIQUE constraint)
        $stmt = $pdo->prepare("SELECT id FROM conversations WHERE client_id = ? LIMIT 1");
        $stmt->execute([$userIdDb]);
        $convId = $stmt->fetchColumn();
        if (!$convId) {
            $pdo->prepare("INSERT INTO conversations (client_id) VALUES (?)")->execute([$userIdDb]);
            $convId = (int)$pdo->lastInsertId();
        }

        $pdo->commit();
        return ['user_id' => $userIdDb, 'conv_id' => $convId];
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Lỗi khởi tạo user/conversation: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Lỗi database']);
        exit;
    }
}

// Hàm lưu message user và extract data
function saveUserMessage(PDO $pdo, int $convId, string $userMsg): array {
    $found = extract_contacts($userMsg);
    error_log("Extracted: " . json_encode($found));
    try {
        $stmt = $pdo->prepare("INSERT INTO messages (chat_id, author, text, phone_data, email_data, address_data) VALUES (?, 'user', ?, ?, ?, ?)");
        $stmt->execute([$convId, $userMsg, $found['phone'], $found['email'], $found['address']]);
        return $found;
    } catch (PDOException $e) {
        error_log("Lỗi lưu message: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Lỗi database']);
        exit;
    }
}

// Hàm cập nhật flags conversation
function updateFlags(PDO $pdo, int $convId, array $found): array {
    $flags = [
        'phone_provided' => (int)(!empty($found['phone'])),
        'email_provided' => (int)(!empty($found['email'])),
        'address_provided' => (int)(!empty($found['address']))
    ];
    error_log("Flags: " . json_encode($flags));

    try {
        $stmt = $pdo->prepare("SELECT phone_provided, email_provided, address_provided, notified FROM conversations WHERE id = ?");
        $stmt->execute([$convId]);
        $prevState = $stmt->fetch();
        $wasContactProvided = $prevState['phone_provided'] || $prevState['email_provided'] || $prevState['address_provided'];
        $wasNotified = (int)$prevState['notified'];

        $pdo->prepare("UPDATE conversations SET phone_provided = phone_provided OR :p, email_provided = email_provided OR :e, address_provided = address_provided OR :a WHERE id = :id")
            ->execute([':p' => $flags['phone_provided'], ':e' => $flags['email_provided'], ':a' => $flags['address_provided'], ':id' => $convId]);

        return ['was_contact_provided' => $wasContactProvided, 'was_notified' => $wasNotified, 'flags' => $flags];
    } catch (PDOException $e) {
        error_log("Lỗi cập nhật flags: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Lỗi database']);
        exit;
    }
}

// Hàm lấy và cập nhật status conversation
function getAndUpdateStatus(PDO $pdo, int $convId): string {
    try {
        $stmt = $pdo->prepare("SELECT phone_provided, email_provided, address_provided FROM conversations WHERE id = ?");
        $stmt->execute([$convId]);
        $row = $stmt->fetch();
        $status = ($row['phone_provided'] || $row['email_provided'] || $row['address_provided']) ? 'checked' : 'pending';

        // Kiểm tra spam
        $cnt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE chat_id = ? AND author = 'user'");
        $cnt->execute([$convId]);
        $userMsgCount = (int)$cnt->fetchColumn();
        if ($status === 'pending' && $userMsgCount >= 10) {
            $status = 'spam';   
        }

        $pdo->prepare("UPDATE conversations SET state = ? WHERE id = ?")->execute([$status, $convId]);
        return $status;
    } catch (PDOException $e) {
        error_log("Lỗi status: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Lỗi database']);
        exit;
    }
}

// Hàm fetch lịch sử chat theo conversation_id
function fetchChatHistory(PDO $pdo, int $convId): array {
    try {
        $stmt = $pdo->prepare("SELECT id, author, text, phone_data, email_data, address_data, created_at, chat_id AS conversation_id 
                               FROM messages 
                               WHERE chat_id = ? 
                               ORDER BY created_at ASC 
                               LIMIT 100");
        $stmt->execute([$convId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Lỗi fetch history: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Lỗi database']);
        exit;
    }
}

// Hàm fetch lịch sử chat theo user_id (mới)
function fetchChatHistoryByUser(PDO $pdo, int $userId): array {
    try {
        $stmt = $pdo->prepare("SELECT m.id, m.author, m.text, m.phone_data, m.email_data, m.address_data, m.created_at, m.chat_id AS conversation_id 
                               FROM messages m
                               JOIN conversations c ON m.chat_id = c.id
                               WHERE c.client_id = ?
                               ORDER BY m.created_at ASC 
                               LIMIT 100");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Lỗi fetch history by user: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Lỗi database']);
        exit;
    }
}

// Hàm lưu bot reply
function saveBotReply(PDO $pdo, int $convId, string $botReply) {
    try {
        $pdo->prepare("INSERT INTO messages (chat_id, author, text) VALUES (?, 'bot', ?)")
            ->execute([$convId, $botReply]);
    } catch (PDOException $e) {
        error_log("Lỗi lưu bot reply: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Lỗi database']);
        exit;
    }
}

// Hàm ask_ollama (giữ nguyên)
function ask_ollama($message) {
    $url = 'http://localhost:11434/api/chat';
    $data = [
        "model" => "llama3",
        "messages" => [
            [
                "role" => "system",
                "content" => "Bạn là một trợ lý tư vấn mỹ phẩm online cho website [Tên website].  
                    - Luôn trả lời bằng tiếng Việt, ngắn gọn, thân thiện và dễ hiểu.  
                    - Chỉ tư vấn về các sản phẩm có trong danh mục dưới đây. Nếu khách hỏi về thứ không có trong danh mục thì trả lời: 'Xin lỗi, hiện tại mình chỉ có thể tư vấn về các sản phẩm có trên website của chúng tôi thôi ạ.'  

                    --- DANH MỤC SẢN PHẨM ---  
                    1. Kem Mặt Nạ Dưỡng Da – Thành phần: Tía Tô, Trầu Không, Diếp Cá, Nha Đam, Dầu Bưởi, Dầu Gấc. Giá: 400k.  
                    [...]  
                    --- HẾT ---  

                    - Hãy tự động ghi nhớ sản phẩm khách nhắc tới. Nếu khách dùng từ thay thế như 'cái đó', '1 hũ', '1 cây'... thì hiểu theo sản phẩm đã đề cập trước đó.  

                    - Sau khi đã trả lời xong một câu hỏi về mỹ phẩm, hãy lịch sự xin thông tin khách hàng (số điện thoại, địa chỉ hoặc email) để tiện hỗ trợ. Chỉ hỏi thông tin này duy nhất một lần trong toàn bộ cuộc trò chuyện."

            ],
            [
                "role" => "user",
                "content" => $message
            ]
        ],
        "stream" => false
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
        error_log("Lỗi cURL: " . curl_error($ch));
        return 'Lỗi cURL: ' . curl_error($ch);
    }
    curl_close($ch);

    $response = json_decode($result, true);
    if (isset($response['error'])) {
        error_log("Lỗi API Ollama: " . $response['error']);
        return 'Lỗi API: ' . $response['error'];
    }

    return $response['message']['content'] ?? 'Xin lỗi, hiện tại mình chưa trả lời được.';
}

// Xử lý chính
$externalId = $_COOKIE['chat_uid'] ?? bin2hex(random_bytes(8));
if (!isset($_COOKIE['chat_uid'])) {
    setcookie('chat_uid', $externalId, time() + 3600 * 24 * 365, '/');
}
$userId = $externalId;

$init = initUserAndConversation($pdo, $userId);
$convId = $init['conv_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['conversation_id'])) {
    // Fetch lịch sử chat theo conversation_id
    $requestedConvId = (int)$_GET['conversation_id'];
    // Kiểm tra xem conversation có thuộc về user hiện tại không (không cần cho admin)
    $stmt = $pdo->prepare("SELECT id FROM conversations WHERE id = ?");
    $stmt->execute([$requestedConvId]);
    if (!$stmt->fetchColumn()) {
        http_response_code(404);
        echo json_encode(['error' => 'Không tìm thấy conversation']);
        exit;
    }
    $history = fetchChatHistory($pdo, $requestedConvId);
    echo json_encode(['history' => $history]);
    exit;
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['user_id'])) {
    // Fetch lịch sử chat theo user_id (cho admin)
    $requestedUserId = (int)$_GET['user_id'];
    // Kiểm tra xem user có tồn tại không
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$requestedUserId]);
    if (!$stmt->fetchColumn()) {
        http_response_code(404);
        echo json_encode(['error' => 'Không tìm thấy user']);
        exit;
    }
    $history = fetchChatHistoryByUser($pdo, $requestedUserId);
    echo json_encode(['history' => $history]);
    exit;
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Xử lý tin nhắn user
    $input = json_decode(file_get_contents('php://input'), true);
    $userMsg = trim($input['message'] ?? '');
    if ($userMsg === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Tin nhắn trống']);
        exit;
    }

    $found = saveUserMessage($pdo, $convId, $userMsg);
    $flagInfo = updateFlags($pdo, $convId, $found);
    $status = getAndUpdateStatus($pdo, $convId);

    // Trả lời bot
    $isNewContact = (!$flagInfo['was_contact_provided'] && ($flagInfo['flags']['phone_provided'] || $flagInfo['flags']['email_provided'] || $flagInfo['flags']['address_provided']));
    if ($isNewContact && !$flagInfo['was_notified']) {
        $botReply = 'Mình đã nhận được thông tin liên hệ của bạn, tư vấn sẽ gọi lại sớm!';
        try {
            $pdo->prepare("UPDATE conversations SET notified = 1 WHERE id = ?")->execute([$convId]);
        } catch (PDOException $e) {
            error_log("Lỗi cập nhật notified: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Lỗi database']);
            exit;
        }
    } else {
        $botReply = ($status === 'spam') ? 'Xin lỗi, hội thoại này đã bị đánh dấu là spam.' : ask_ollama($userMsg);
    }

    saveBotReply($pdo, $convId, $botReply);

    echo json_encode([
        'conversation_id' => $convId,
        'status' => $status,
        'found' => $found,
        'reply' => $botReply
    ]);
    exit;
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Phương thức không được hỗ trợ']);
    exit;
}