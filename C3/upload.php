<?php
session_start();
header("Content-Type: application/json");

if (!is_dir("temp")) {
    mkdir("temp", 0777, true);
}

if (!is_dir("uploads")) {
    mkdir("uploads", 0777, true);
}

if (!isset($_FILES["file"])) {
    echo json_encode([
        "success" => false,
        "message" => "No file received."
    ]);
    exit;
}

$file = $_FILES["file"];
$fileName = $_POST["fileName"];
$fileId = $_POST["fileId"];
$chunkNumber = intval($_POST["chunkNumber"]);
$totalChunks = intval($_POST["totalChunks"]);

$extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

$allowedExtensions = [
    "jpg",
    "jpeg",
    "png",
    "gif",
    "pdf",
    "doc",
    "docx",
    "xls",
    "xlsx"
];

if (!in_array($extension, $allowedExtensions)) {
    echo json_encode([
        "success" => false,
        "message" => "File type is not allowed."
    ]);
    exit;
}

$fileName = basename($fileName);
$tempFolder = "temp/" . $fileId;

if (!is_dir($tempFolder)) {
    mkdir($tempFolder, 0777, true);
}

$chunkPath = $tempFolder . "/chunk_" . $chunkNumber;

if (!move_uploaded_file($file["tmp_name"], $chunkPath)) {
    echo json_encode([
        "success" => false,
        "message" => "Could not save chunk."
    ]);
    exit;
}

$progress = round((($chunkNumber + 1) / $totalChunks) * 100);

$_SESSION["progress"][$fileId] = $progress;

if ($chunkNumber + 1 < $totalChunks) {
    echo json_encode([
        "success" => true,
        "message" => "Chunk uploaded.",
        "progress" => $progress
    ]);
    exit;
}

$finalName = $fileId . "_" . $fileName;
$finalPath = "uploads/" . $finalName;

$output = fopen($finalPath, "wb");

for ($i = 0; $i < $totalChunks; $i++) {
    $chunkPath = $tempFolder . "/chunk_" . $i;

    if (!file_exists($chunkPath)) {
        fclose($output);

        echo json_encode([
            "success" => false,
            "message" => "A chunk is missing."
        ]);
        exit;
    }

    $input = fopen($chunkPath, "rb");

    while (!feof($input)) {
        fwrite($output, fread($input, 8192));
    }

    fclose($input);
}

fclose($output);

$maxSize = 50 * 1024 * 1024;

if (filesize($finalPath) > $maxSize) {
    unlink($finalPath);

    echo json_encode([
        "success" => false,
        "message" => "File is larger than 50 MB."
    ]);
    exit;
}

if ($extension == "jpg" || $extension == "jpeg" || $extension == "png") {
    compressImage($finalPath);
}

for ($i = 0; $i < $totalChunks; $i++) {
    $chunkPath = $tempFolder . "/chunk_" . $i;

    if (file_exists($chunkPath)) {
        unlink($chunkPath);
    }
}

rmdir($tempFolder);

$_SESSION["progress"][$fileId] = 100;

echo json_encode([
    "success" => true,
    "message" => "File uploaded successfully.",
    "progress" => 100,
    "file" => $finalName
]);

function compressImage($filePath) {
    $imageInfo = getimagesize($filePath);

    if ($imageInfo === false) {
        return;
    }

    $type = $imageInfo["mime"];

    if ($type == "image/jpeg") {
        $image = imagecreatefromjpeg($filePath);
        imagejpeg($image, $filePath, 70);
        imagedestroy($image);
    } elseif ($type == "image/png") {
        $image = imagecreatefrompng($filePath);
        imagepng($image, $filePath, 6);
        imagedestroy($image);
    }
}
?>