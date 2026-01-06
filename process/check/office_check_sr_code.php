<?php
header('Content-Type: application/json');
if (!isset($_POST['sr_code'])) {
    echo json_encode(['exists' => false]);
    exit;
}

require_once '../server/conn.php';
$sr_code = trim($_POST['sr_code']);
$exclude_id = isset($_POST['exclude_id']) ? intval($_POST['exclude_id']) : 0;

if ($exclude_id > 0) {
    $stmt = $conn->prepare('SELECT office_ID FROM tb_office_heads WHERE sr_code = ? AND office_ID != ? LIMIT 1');
    $stmt->bind_param('si', $sr_code, $exclude_id);
} else {
    $stmt = $conn->prepare('SELECT office_ID FROM tb_office_heads WHERE sr_code = ? LIMIT 1');
    $stmt->bind_param('s', $sr_code);
}
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    echo json_encode(['exists' => true]);
} else {
    echo json_encode(['exists' => false]);
}
$stmt->close();
$conn->close(); 