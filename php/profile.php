<?php
// Yvan Yin - 261238020
// the logged in user - for the Profile page
// actions: info, save, delete, logout
// a user can only see and change their own account (it is found with the ticket, no id is sent)
require "db.php";
require "check.php";
header("Content-Type: application/json");

// same tags as the clubs (php/club.php and js/clubform.js)
// they are saved in users.tags as one string like "Music,Chess,Film" so For You can match them
$tagNames = ["Anime", "Music", "Reading", "Chess", "Games", "Biology", "Film", "Dance", "Biking", "Hiking", "Coding", "Sport"];

$action = $_POST["action"] ?? "";

// logout is before getUser: it has to work even if the ticket is already not good anymore
if ($action == "logout") {
	// the P3 and P4 pages send the ticket as a POST field, the P2 pages keep it in a cookie
	// both are erased from the database so neither of them can be used again
	foreach ([$_POST["ticket"] ?? "", $_COOKIE["ticket"] ?? ""] as $ticket) {
		$ticket = trim($ticket);
		// an empty ticket means logged out, it must not match anyone
		if ($ticket != "") {
			$stmt = $conn->prepare("UPDATE users SET ticket = '' WHERE ticket = ?");
			$stmt->bind_param("s", $ticket);
			$stmt->execute();
		}
	}
	setcookie("ticket", "", time() - 3600, "/");
	echo json_encode(["ok" => true]);
	exit;
}

$user = getUser($conn);

if ($action == "info") {
	$stmt = $conn->prepare("SELECT full_name, username, email, bio, tags FROM users WHERE id = ?");
	$stmt->bind_param("i", $user["id"]);
	$stmt->execute();
	$row = $stmt->get_result()->fetch_assoc();
	// no htmlspecialchars here: the page only puts these in form fields and in textContent
	echo json_encode([
		"name" => $row["full_name"],
		"username" => $row["username"],
		"email" => $row["email"],
		"bio" => $row["bio"] ?? "",
		"tags" => explode(",", $row["tags"] ?? "")
	]);
}
else if ($action == "save") {
	$name = trim($_POST["name"] ?? "");
	$username = trim($_POST["username"] ?? "");
	$email = trim($_POST["email"] ?? "");
	$bio = trim($_POST["bio"] ?? "");
	if ($name == "") {
		stop("Please fill in your name.");
	}
	// strlen counts bytes (mbstring is not on the school server), so a letter with an accent counts as 2
	if (strlen($name) > 100) {
		stop("Your name is too long.");
	}
	// same rules as the Sign up page (php/auth.php)
	if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
		stop("The username has to be 3 to 30 letters, numbers or _.");
	}
	if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
		stop("Please enter a valid email address.");
	}
	if (strlen($bio) > 1000) {
		stop("Your bio is too long.");
	}
	// someone else may already have this username or email
	$stmt = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
	$stmt->bind_param("ssi", $username, $email, $user["id"]);
	$stmt->execute();
	if ($stmt->get_result()->num_rows > 0) {
		stop("This username or email is already used by someone else.");
	}
	// only the tags of the list are kept - no tag at all is fine
	$tags = implode(",", array_intersect($tagNames, explode(",", $_POST["tags"] ?? "")));
	$stmt = $conn->prepare("UPDATE users SET full_name = ?, username = ?, email = ?, bio = ?, tags = ? WHERE id = ?");
	$stmt->bind_param("sssssi", $name, $username, $email, $bio, $tags, $user["id"]);
	$stmt->execute();
	echo json_encode(["ok" => true]);
}
else if ($action == "delete") {
	// the database also deletes the memberships, posts, RSVPs... of the user
	// and the clubs they are the president of (CASCADE, see sql/shared.sql)
	$stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
	$stmt->bind_param("i", $user["id"]);
	$stmt->execute();
	setcookie("ticket", "", time() - 3600, "/");
	echo json_encode(["ok" => true]);
}
else {
	stop("Unknown action.");
}
?>
