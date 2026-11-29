<?php
// Enting Zhu, 261227322
// sign up and login validation
// we get everything from signup.html and login.html via signup.js and login.js

require "db.php";
require "check.php";
header("Content-Type: application/json");

checkOrigin();

// we give user new ticket with new expiry date
//    we store it in browser's cookies

function giveTicket($conn, $userId) {
    $week = 7 * 24 * 3600;

    $ticket = bin2hex(random_bytes(20));
    // stops working in one week
    $expiry_date = date("Y-m-d H:i:s", time() + $week);

    $stmt = $conn->prepare("UPDATE users SET ticket = ?, ticket_expires = ? WHERE id = ?");
    $stmt->bind_param("ssi", $ticket, $expiry_date, $userId);
    $stmt->execute();

    // server nginx does https part and tells php with X-Forwarded-Proto
    setcookie("ticket", $ticket, [
        "expires" => time() + $week,
        "path" => "/",
        "secure" => ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") == "https", 
        "httponly" => true,
        "samesite" => "Lax"
    ]);

    echo json_encode(["ok" => true]);
    
    }

$action = $_POST["action"] ?? "";
if ($action == "signup") {
    $tagNames = ["Anime", "Music", "Reading", "Chess", "Games", "Biology", "Film", "Dance", "Biking", "Hiking", "Coding", "Sport"];

    $fullName = trim($_POST["fullname"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $tags = array_intersect($tagNames, explode(",", $_POST["tags"] ?? ""));

    // verification
    if ($fullName == "") {
        stop("Please enter a valid name");
    }

    if (strlen($fullName) > 100) {
        stop("Name is too long. 100 chars max");
    }

    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        stop("invalid username. must be a combination of 3-30 letters, numbers, or _");
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        stop("invalid email address. re-enter");
    }

    if (strlen($password) < 8 || strlen($password) > 72) {
        stop("invalid password. must be between 8 - 72 chars long");
    }

    if (count($tags) < 3) {
        stop("You must pick at least 3 interests");
    }

    // check for duplicate email/username
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        stop("Username or email is already in use.");
    }

    // save user and log user in
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $tagString = implode(",", $tags);

    $stmt = $conn->prepare("INSERT INTO users (full_name, username, email, password, tags) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $fullName, $username, $email, $hash, $tagString);
    $stmt->execute();

    giveTicket($conn, $conn->insert_id);

}
else if ($action == "login") {
    $identification = trim($_POST["identification"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare("SELECT id, password FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $identification, $identification);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    // if either is incorrect, present same message so no one knows which is wrong
    if (!$user || !password_verify($password, $user["password"])) {
        stop("Wrong username or password");
    }

    giveTicket($conn, $user["id"]);

}
else {
    stop("Error. Unknown action");
    }
    



?>