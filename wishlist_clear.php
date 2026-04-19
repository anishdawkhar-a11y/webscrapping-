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

// ── Delete ONLY this user's wishlist items ───────────────────
// user_id = ? ensures no other user's data is ever touched
$stmt = $conn->prepare("DELETE FROM wishlist WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();

$deleted = $stmt->affected_rows;
$stmt->close();
$conn->close();

echo json_encode(['success' => true, 'deleted' => $deleted]);