<?php
include "db.php";

$user_id = $_POST['user_id'];

$targetDir = "uploads/profile/";
$fileName = time() . "_" . basename($_FILES["image"]["name"]);
$targetFile = $targetDir . $fileName;

if (move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile)) {

    $stmt = $conn->prepare("UPDATE users SET profile_image=? WHERE id=?");
    $stmt->bind_param("si", $fileName, $user_id);
    $stmt->execute();

    echo json_encode([
        "status" => "success",
        "image" => $fileName
    ]);

} else {
    echo json_encode([
        "status" => "error"
    ]);
}
?>