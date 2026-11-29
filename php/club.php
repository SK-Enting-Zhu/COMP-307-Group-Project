<?php
// Yvan Yin - 261238020
// changes made by Yu Fei Dong - 261239680
// took out the contact email (nothing shows it anymore)
// delete is for all the execs now - not only the president
// a club itself - for the club header, the About tab and the Create Club page
// actions: info, create, edit, delete
// anyone logged in can see the info (so they can decide to join)
// anyone logged in can create a club and becomes its president
// only execs can edit and delete (the president is an exec too)
require "db.php";
require "check.php";
header("Content-Type: application/json");

// the tags a club can have - same list as the Create Club page of P2 (createclub.php)
// they are saved in clubs.tags as one string like "Music,Chess,Film" so For You can match them
$tagNames = ["Anime", "Music", "Reading", "Chess", "Games", "Biology", "Film", "Dance", "Biking", "Hiking", "Coding", "Sport"];

// checks the fields of the create and edit forms
// ends the script with a message if something is wrong
// the tags come as one field like "Music,Chess" and go back as the same kind of string
function checkFields($tagNames) {
	$name = trim($_POST["name"] ?? "");
	$description = trim($_POST["description"] ?? "");
	$tags = [];
	foreach (explode(",", $_POST["tags"] ?? "") as $tag) {
		$tag = trim($tag);
		if ($tag == "") {
			continue;
		}
		if (!in_array($tag, $tagNames)) {
			stop("Please pick tags from the list.");
		}
		if (!in_array($tag, $tags)) {
			$tags[] = $tag;
		}
	}
	if ($name == "" || $description == "") {
		stop("Please fill in the name and the description of the club.");
	}
	if (count($tags) == 0) {
		stop("Please pick at least one tag.");
	}
	// strlen counts bytes (mbstring is not on the school server), so a letter with an accent counts as 2
	if (strlen($name) > 100 || strlen($description) > 2000) {
		stop("The name or the description is too long.");
	}
	return [$name, implode(",", $tags), $description];
}

// the tags string of the database as a list, ready to be shown
// clubs made before the tags existed can have NULL or ""
function tagList($tags) {
	$list = [];
	foreach (explode(",", $tags ?? "") as $tag) {
		if (trim($tag) != "") {
			$list[] = htmlspecialchars(trim($tag));
		}
	}
	return $list;
}

// two clubs cant have the same name
// $id is the club being edited (0 when creating) so it doesnt count itself
function checkName($conn, $name, $id) {
	$stmt = $conn->prepare("SELECT id FROM clubs WHERE name = ? AND id <> ?");
	$stmt->bind_param("si", $name, $id);
	$stmt->execute();
	if ($stmt->get_result()->num_rows > 0) {
		stop("There is already a club with this name.");
	}
}

$user = getUser($conn);
$club = intval($_POST["club"] ?? 0);
$action = $_POST["action"] ?? "";

if ($action == "create") {
	list($name, $tags, $description) = checkFields($tagNames);
	checkName($conn, $name, 0);
	$today = date("Y-m-d");
	$stmt = $conn->prepare("INSERT INTO clubs (name, description, president_id, tags, founded) VALUES (?, ?, ?, ?, ?)");
	$stmt->bind_param("ssiss", $name, $description, $user["id"], $tags, $today);
	$stmt->execute();
	$id = $conn->insert_id;
	// the president is also an exec of the club (see README)
	$stmt = $conn->prepare("INSERT INTO members (club_id, user_id, role, joined) VALUES (?, ?, 'exec', ?)");
	$stmt->bind_param("iis", $id, $user["id"], $today);
	$stmt->execute();
	echo json_encode(["id" => $id]);
	exit;
}

// every other action is about an existing club
$stmt = $conn->prepare("SELECT clubs.id, clubs.name, clubs.description, clubs.tags, clubs.image, clubs.founded, clubs.president_id, users.full_name FROM clubs JOIN users ON clubs.president_id = users.id WHERE clubs.id = ?");
$stmt->bind_param("i", $club);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if (!$row) {
	stop("This club does not exist.");
}
$role = getRole($conn, $user["id"], $club);
$president = $row["president_id"] == $user["id"];
$exec = $role == "exec";

if ($action == "info") {
	$stmt = $conn->prepare("SELECT COUNT(*) AS n FROM members WHERE club_id = ?");
	$stmt->bind_param("i", $club);
	$stmt->execute();
	$count = $stmt->get_result()->fetch_assoc()["n"];
	// next 3 events of the club for the Upcoming events box (events table of the Events tab)
	$events = [];
	$now = date("Y-m-d H:i:s");
	$stmt = $conn->prepare("SELECT title, event_time FROM events WHERE club_id = ? AND event_time >= ? ORDER BY event_time LIMIT 3");
	$stmt->bind_param("is", $club, $now);
	$stmt->execute();
	$result = $stmt->get_result();
	while ($e = $result->fetch_assoc()) {
		$time = strtotime($e["event_time"]);
		$events[] = [
			"title" => htmlspecialchars($e["title"]),
			"month" => date("M", $time),
			"day" => date("j", $time),
			"hour" => date("g:i A", $time)
		];
	}
	$founded = "";
	if ($row["founded"]) {
		$founded = date("M j, Y", strtotime($row["founded"]));
	}
	echo json_encode([
		"name" => htmlspecialchars($row["name"]),
		"description" => htmlspecialchars($row["description"]),
		"tags" => tagList($row["tags"]),
		// file name of the club picture in clubsImage/ (uploaded by Create Club of P2) - "" if none
		// basename keeps only the file name so the path cant leave the folder
		"image" => htmlspecialchars(basename($row["image"] ?? "")),
		"founded" => $founded,
		"presidentName" => htmlspecialchars($row["full_name"]),
		"members" => $count,
		"role" => $role,
		"president" => $president,
		"events" => $events,
		// first letter of the username for the profile circle of the nav bar
		"me" => htmlspecialchars(substr($user["username"], 0, 1))
	]);
}
else if ($action == "edit") {
	if (!$exec) {
		stop("Only execs can edit the club.");
	}
	list($name, $tags, $description) = checkFields($tagNames);
	checkName($conn, $name, $club);
	$stmt = $conn->prepare("UPDATE clubs SET name = ?, tags = ?, description = ? WHERE id = ?");
	$stmt->bind_param("sssi", $name, $tags, $description, $club);
	$stmt->execute();
	echo json_encode(["ok" => true]);
}
else if ($action == "delete") {
	if (!$exec) {
		stop("Only execs can delete the club.");
	}
	// the database also deletes the members, announcements, events... of the club (CASCADE)
	$stmt = $conn->prepare("DELETE FROM clubs WHERE id = ?");
	$stmt->bind_param("i", $club);
	$stmt->execute();
	echo json_encode(["ok" => true]);
}
else {
	stop("Unknown action.");
}
?>
