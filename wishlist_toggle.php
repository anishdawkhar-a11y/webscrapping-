<?php
session_start();
header('Content-Type: application/json');

// ── Auth check ───────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$conn = new mysqli(getenv("DB_HOST") or "localhost", getenv("DB_USER") or "root", getenv("DB_PASS") or "", getenv("DB_NAME") or "price_comparison");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB connection failed']);
    exit();
}

$user_id = intval($_SESSION['user_id']);
$data    = json_decode(file_get_contents('php://input'), true);

$title    = trim($data['title']    ?? '');
$price    = trim($data['price']    ?? '');
$image    = trim($data['image']    ?? '');
$link     = trim($data['link']     ?? '');
$platform = trim($data['platform'] ?? 'ebay');

// ── Basic validation ─────────────────────────────────────────
if (empty($title) || empty($platform)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit();
}

// Whitelist platform values
$allowed_platforms = ['amazon', 'flipkart'];
if (!in_array($platform, $allowed_platforms, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid platform']);
    exit();
}

// ── Check if already wishlisted for THIS user only ───────────
$stmt = $conn->prepare(
    "SELECT id FROM wishlist WHERE user_id = ? AND product_title = ? AND platform = ?"
);
$stmt->bind_param("iss", $user_id, $title, $platform);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    // ── Item exists → remove it ──────────────────────────────
    $stmt->bind_result($existing_id);
    $stmt->fetch();
    $stmt->close();

    $del = $conn->prepare("DELETE FROM wishlist WHERE id = ? AND user_id = ?");
    $del->bind_param("ii", $existing_id, $user_id);
    $del->execute();
    $del->close();

    echo json_encode(['success' => true, 'wishlisted' => false, 'message' => 'Removed from wishlist']);

} else {
    // ── Item does not exist → add it ────────────────────────
    $stmt->close();

    $ins = $conn->prepare(
        "INSERT INTO wishlist (user_id, product_title, product_price, product_image, product_link, platform)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $ins->bind_param("isssss", $user_id, $title, $price, $image, $link, $platform);

    if ($ins->execute()) {
        echo json_encode(['success' => true, 'wishlisted' => true, 'message' => 'Added to wishlist']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Could not save item']);
    }
    $ins->close();
}

$conn->close();