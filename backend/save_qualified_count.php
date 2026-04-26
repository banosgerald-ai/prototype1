<?php

include("db_connection.php");

header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit;
}

$pageant_id = isset($_POST["pageant_id"])
    ? intval($_POST["pageant_id"])
    : 0;

$qualified_count = isset($_POST["qualified_count"])
    ? intval($_POST["qualified_count"])
    : 0;

if ($pageant_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid pageant ID."
    ]);
    exit;
}

if ($qualified_count <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid qualified count."
    ]);
    exit;
}

$sql = "UPDATE pageants 
        SET qualified_count = ? 
        WHERE id = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Database prepare failed."
    ]);
    exit;
}

$stmt->bind_param("ii", $qualified_count, $pageant_id);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Qualified count saved successfully."
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Failed to save qualified count."
    ]);
}

$stmt->close();
$conn->close();
?>