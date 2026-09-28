<?php
session_start();
header("Content-Type: application/json");
if(!is_dir("temp")){
    mkdir("temp",0777,true);
}
if(!is_dir("upload")){
    mkdir("upload",0777,true);
}

if(!isset($_FILES["file"])){
    echo json_encode([
        "success" => false,
        "message" => "No file received"
    ]);
    exit;
}

$file = $_FILES["file"];
$fileName = basename($_POST["fileName"]);
$fileId = $_POST["fileId"];
$chunkNumber = intval($_POST["chunkNumber"]);
$totalchunk = intval($_POST["totalchunk"]);

$extension = strtolower(pathinfo($fileName,PATHINFO_EXTENSION));

$allowed = [
    "jpg","jpeg","gif","pdf",
    "xls","xlsx","doc","docx","png"
];

if(!in_array($extension,$allowed)){
    echo json_encode([
        "success" => false,
        "message" => "File type is not allowed"
    ]);
    exit;
}

$tempFolder = "temp/" . $fileId;

if(!is_dir($tempFolder)){
    mkdir($tempFolder,0777,true);
}

$chunkPath = $tempFolder . "/chunk_" . $chunkNumber;

if(!move_uploaded_file($file["tmp_name"],$chunkPath)){
    echo json_encode([
        "success" => false,
        "message" => "Could not save chunk"
    ]);
    exit;
}

$progress = round((($chunkNumber + 1) / $totalchunk) * 100);

if($chunkNumber + 1 < $totalchunk){

    echo json_encode([
        "success" => true,
        "progress" => $progress
    ]);

    exit;
}

$finalName = $fileId . "_" . $fileName;
$finalPath = "upload/" . $finalName;

$output = fopen($finalPath,"wb");

for($i = 0; $i < $totalchunk; $i++){

    $chunkPath = $tempFolder . "/chunk_" . $i;

    if(!file_exists($chunkPath)){

        fclose($output);

        echo json_encode([
            "success" => false,
            "message" => "A chunk is missing"
        ]);
        exit;
    }

    $input = fopen($chunkPath,"rb");

    while(!feof($input)){
        fwrite($output,fread($input,8192));
    }

    fclose($input);
}
fclose($output);

if(filesize($finalPath) > 50 * 1024 * 1024){

    unlink($finalPath);

    echo json_encode([
        "success" => false,
        "message" => "File is larger than 50 MB"
    ]);
    exit;
}
for($i = 0; $i < $totalchunk; $i++){

    $chunkPath = $tempFolder . "/chunk_" . $i;

    if(file_exists($chunkPath)){
        unlink($chunkPath);
    }
}
rmdir($tempFolder);
echo json_encode([
    "success" => true,
    "progress" => 100,
    "message" => "File uploaded successfully",
    "file" => $finalName
]);

exit;

?>