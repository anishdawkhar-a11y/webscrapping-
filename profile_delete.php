<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$conn    = new mysqli(getenv("DB_HOST") ?: "localhost", getenv("DB_USER") ?: "root", getenv("DB_PASS") ?: "", getenv("DB_NAME") ?: "price_comparison");
$user_id = intval($_SESSION['user_id']);

// Delete all related data first (foreign key safe order)
$conn->query("DELETE FROM wishlist       WHERE user_id = '$user_id'");
$conn->query("DELETE FROM search_history WHERE user_id = '$user_id'");
$conn->query("DELETE FROM users          WHERE id      = '$user_id'");

if ($conn->affected_rows >= 0) {
    // Destroy session
    session_unset();
    session_destroy();
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Could not delete account']);
}

$conn->close();