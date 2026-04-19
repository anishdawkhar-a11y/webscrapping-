<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$conn = new mysqli(getenv("DB_HOST") ?: "localhost", getenv("DB_USER") ?: "root", getenv("DB_PASS") ?: "", getenv("DB_NAME") ?: "price_comparison");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB error']);
    exit();
}

$user_id = intval($_SESSION['user_id']);
$data    = json_decode(file_get_contents('php://input'), true);
$mode    = $data['mode'] ?? 'single'; // 'single' or 'all'
$id      = intval($data['id'] ?? 0);

if ($mode === 'single') {
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid ID']);
        exit();
    }
    $stmt = $conn->prepare("SELECT * FROM wishlist WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();
    $stmt->close();

    if (!$item) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Not found']);
        exit();
    }

    $platform = ucfirst($item['platform']);
    $text = "🛍️ Check this out on {$platform}!\n\n";
    $text .= "*{$item['product_title']}*\n";
    if (!empty($item['product_price'])) $text .= "💰 {$item['product_price']}\n";
    if (!empty($item['product_link']))  $text .= "🔗 {$item['product_link']}";

    echo json_encode(['success' => true, 'text' => $text, 'link' => $item['product_link'] ?? '']);
} else {
    // All items
    $stmt = $conn->prepare("SELECT * FROM wishlist WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $items = [];
    while ($row = $result->fetch_assoc()) $items[] = $row;
    $stmt->close();

    if (empty($items)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Wishlist is empty']);
        exit();
    }

    $text = "🛍️ My Price Compare Wishlist\n\n";
    foreach ($items as $i => $item) {
        $n = $i + 1;
        $platform = ucfirst($item['platform']);
        $text .= "{$n}. *{$item['product_title']}*\n";
        if (!empty($item['product_price'])) $text .= "   💰 {$item['product_price']} ({$platform})\n";
        if (!empty($item['product_link']))  $text .= "   🔗 {$item['product_link']}\n";
        $text .= "\n";
    }

    echo json_encode(['success' => true, 'text' => trim($text)]);
}

$conn->close();