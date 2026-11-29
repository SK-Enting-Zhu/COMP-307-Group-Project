<?php

// Enting: made changes and added functions to here. 

// login check for the php scripts and the php pages
// random ticket is saved in users.ticket and in a cookie called "ticket" at login time
// browser sends cookie with every request
// the post field "ticket" (old localStorage way) is still accepted while pages switch over


/* 
removed by Enting

// login check for the php scripts of the private pages
// the browser sends the ticket it got at login with every request (POST field "ticket")

*/

// sends an error back to the browser as JSON then ends the script
function stop($error) {
	echo json_encode(["error" => $error]);
	exit;
}



/*

removed by by Enting

// returns the row of the logged in user
// if the ticket is missing or wrong it ends the script with the error "login"
function getUser($conn) {
	$ticket = trim($_POST["ticket"] ?? "");
	if ($ticket == "") {
		stop("login");
	}
	$stmt = $conn->prepare("SELECT id, full_name FROM users WHERE ticket = ?");
	$stmt->bind_param("s", $ticket);
	$stmt->execute();
	$user = $stmt->get_result()->fetch_assoc();
	if (!$user) {
		stop("login");
	}
	return $user;
}

*/



// returns the row of the logged in user
// if nobody is logged in it ends the script with the error "login"
function getUser($conn) {
	$user = findUser($conn);
	if (!$user) {
		stop("login");
	}
	return $user;
}

// for the php pages (like myclubs.php), at the very top:
//   require "php/db.php";
//   require "php/check.php";
//   $user = requireLogin($conn);
// returns the row of the logged in user, or sends the browser to the login page
function requireLogin($conn) {
	$user = findUser($conn);
	if (!$user) {
		header("Location: login.html");
		exit;
	}
	return $user;
}

// returns the role of a user in a club - "member" or "exec"
// returns "" if the user is not in the club
function getRole($conn, $userId, $clubId) {
	$stmt = $conn->prepare("SELECT role FROM members WHERE club_id = ? AND user_id = ?");
	$stmt->bind_param("ii", $clubId, $userId);
	$stmt->execute();
	$row = $stmt->get_result()->fetch_assoc();
	if (!$row) {
		return "";
	}
	return $row["role"];
}


// We use cookies for login, so browser attaches it to every site request
// need to prevent posts from other sites.
function checkOrigin() {
	// return  if not post method
	if ($_SERVER["REQUEST_METHOD"] != "POST") {
		return;
	}

	$origin = $_SERVER["HTTP_ORIGIN"] ?? "";
	// return if origin is nothing
	if ($origin == "") {
		return;
	}

	$parts = parse_url($origin);
	if ($parts === false) {
		stop("Request not from McClub");
	}

	$host = $parts["host"] ?? "";
	if (isset($parts["port"])) {
		$host .= ":" .$parts["port"];
	}

	if ($host != ($_SERVER["HTTP_HOST"] ?? "")) {
		stop("Request not from McClub");
	}
}

// finds user of ticket, and returns their row info from db.
function findUser($conn) {
	checkOrigin();
	$ticket = trim($_COOKIE["ticket"] ?? "");
	if ($ticket == "") {
		$ticket = trim($_POST["ticket"] ?? "");
	}

	// empty ticket means logged out. should never match any user
	if ($ticket == "") {
		return null;
	}

	$now = date("Y-m-d H:i:s");
	$stmt = $conn->prepare("SELECT id, full_name, username, tags FROM users WHERE ticket = ? AND ticket_expires > ?");
	$stmt->bind_param("ss", $ticket, $now);
	$stmt->execute();

	return $stmt->get_result()->fetch_assoc(); 

}


?>
