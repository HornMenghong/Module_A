<?php
session_start();
header("Content-Type: application/json");

$fileId = $_GET["fileId"] ?? "";
$progress = 0;

if (isset($_SESSION["progress"][$fileId])) {
    $progress = $_SESSION["progress"][$fileId];
}

echo json_encode([
    "success" => true,
    "progress" => $progress
]);
?>