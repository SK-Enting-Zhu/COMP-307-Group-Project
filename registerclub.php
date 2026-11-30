<?php 
// Stephen Chen 261233356
// Enting: found a few bugs in testing, moved code from Yvan's club.php to here

require "php/db.php";
require "php/check.php";
$user = requireLogin($conn);
$userId = $user["id"];
$username = $user["username"];

//////////////////////////////////////////////////////////////

// Enting: rewired everything to work like above

/*

$conn = new mysqli("localhost", "root", "", "mcclub_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if brower has ticket
if (!isset($_COOKIE["ticket"])) {
    header("Location: login.html");
    exit();
}

// Check if browser ticket matches with db ticket
$ticket = $_COOKIE["ticket"];
$stmt = $conn->prepare("SELECT id, username FROM users WHERE ticket = ?");
$stmt->bind_param("s", $ticket);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: login.html");
    exit();
}

$row = $result->fetch_assoc();
$userId = $row["id"];
$username = $row["username"];

*/

//////////////////////////////////////////////////////////////

// code from club.php slightly changed. 
// These are the tests to ensure valid club creations

// the tags a club can have - same list as the Create Club page of P2 (createclub.php)
// they are saved in clubs.tags as one string like "Music,Chess,Film" so For You can match them
$tagNames = ["Anime", "Music", "Reading", "Chess", "Games", "Biology", "Film", "Dance", "Biking", "Hiking", "Coding", "Sport"];

// two clubs cant have the same name
// $id is the club being edited (0 when creating) so it doesnt count itself
function checkName($conn, $clubName, $id) {
	$stmt = $conn->prepare("SELECT id FROM clubs WHERE name = ? AND id <> ?");
	$stmt->bind_param("si", $clubName, $id);
	$stmt->execute();
	if ($stmt->get_result()->num_rows > 0) {
        header("Location: createclub.php?error=name_taken");
        exit();
	}
}



// $clubName = $_POST["clubName"] ?? "";
// $clubDesc = $_POST["clubDesc"] ?? "";
// $tagsArray = $_POST["tags"] ?? [];

$clubName = trim($_POST["clubName"] ?? "");
$clubDesc = trim($_POST["clubDesc"] ?? "");
$tagsArray = [];
foreach ((array) ($_POST["tags"] ?? []) as $tag) {
	$tag = trim($tag);
	if ($tag == "") {
		continue;
	}
	if (!in_array($tag, $tagNames)) {
		header("Location: createclub.php?error=bad_tags");
        exit();
	}
	if (!in_array($tag, $tagsArray)) {
		$tagsArray[] = $tag;
	}
}

checkName($conn, $clubName, 0);

$today = date("Y-m-d");

// strlen counts bytes (mbstring is not on the school server), so a letter with an accent counts as 2
if (strlen($clubName) > 100 || strlen($clubDesc) > 2000) {
	header("Location: createclub.php?error=too_long");
    exit();
}


//////////////////////////////////////////////////////////////

$fileName = $_FILES["clubImage"]["name"] ?? "";
$fileSize = $_FILES["clubImage"]["size"] ?? 0;
$maxSize = 838861; // 0.8MB in bytes

if ($clubName === "" || $clubDesc === "" || $fileName === "" || empty($tagsArray)) {
    header("Location: createclub.php?error=empty_fields");
    exit();
}

// Convert tagsArray to a string
$tags = implode(",", $tagsArray);
// we check if upload worked as uploaded file can be bigger than allowed by socs server
if ($_FILES["clubImage"]["error"] !== UPLOAD_ERR_OK) {
    header("Location: createclub.php?error=upload_failed");
    exit();
}

// Check if file size is respected
if ($fileSize > $maxSize) {
    header("Location: createclub.php?error=file_too_large");
    exit();
}

// Move file from temp to clubsImage
$fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
if ($fileExtension !== "jpg" && $fileExtension !== "jpeg" && $fileExtension !== "png") {
    header("Location: createclub.php?error=invalid_file");
    exit();
}
$newFileName = bin2hex(random_bytes(16)) . "." . $fileExtension;
$destPath = "clubsImage/" . $newFileName;
// move_uploaded_file($_FILES['clubImage']['tmp_name'], $destPath);
if (!move_uploaded_file($_FILES['clubImage']['tmp_name'], $destPath)) {
    header("Location: createclub.php?error=upload_failed");
    exit();
}

// $stmt = $conn->prepare("INSERT INTO clubs (name, $clubDesc, tags, image, president_id) VALUES (?, ?, ?, ?, ?)");
// $stmt->bind_param("ssssi", $clubName, $clubDesc, $tags, $newFileName, $userId);
$stmt = $conn->prepare("INSERT INTO clubs (name, description, tags, image, president_id, founded) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssis", $clubName, $clubDesc, $tags, $newFileName, $userId, $today);
$stmt->execute();

$clubId = $conn->insert_id;
$stmt2 = $conn->prepare("INSERT INTO members (club_id, user_id, role, joined) VALUES (?, ?, 'exec', CURDATE())");
$stmt2->bind_param("ii", $clubId, $userId);
$stmt2->execute();

header("Location: myclubs.php");
exit();
?>