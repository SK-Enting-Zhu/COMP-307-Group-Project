<?php
// Yvan Yin - 261238020
// Profile page - like the Profile Page of the wireframe
// profile circle, full name, username, email, bio and interests, Save changes, Log out and Delete account
// it is a php page so the nav bar can show the first letter of the username (like For You and My Clubs)
// profile.js fills the form with php/profile.php
require "php/db.php";
require "php/check.php";
$user = requireLogin($conn);
$username = $user["username"];
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>McClub - Profile</title>
		<link rel="stylesheet" href="css/style.css">
		<link rel="stylesheet" href="css/club.css">
		<link rel="stylesheet" href="css/profile.css">
	</head>
	<body>
		<!-- nav bar of the logged in pages -->
		<div class="nav">
			<a class="logo" href="myclubs.php">McClub</a>
			<a href="foryou.php">For You</a>
			<a href="myclubs.php">My Clubs</a>
			<a href="createclub.php">Create Club</a>
			<a class="pfp" id="navPfp" href="profile.php"><?php echo substr($username, 0, 1); ?></a>
		</div>
		<div class="page">
			<h1 class="profileTitle">Your profile</h1>
			<div class="profile">
				<!-- profile circle on the left - the first letter of the username (it cant be changed here) -->
				<div class="photoSide">
					<div id="bigPfp" class="bigPfp"><?php echo substr($username, 0, 1); ?></div>
				</div>
				<!-- profile.js fills the form, it stays disabled until then so nothing empty gets saved -->
				<form class="profileForm" onsubmit="return saveProfile()">
					<fieldset id="fields" disabled>
						<div class="twoFields">
							<div>
								<label for="fullName">Full name</label>
								<input type="text" id="fullName" maxlength="100">
							</div>
							<div>
								<label for="username">Username</label>
								<div class="at">
									<span>@</span>
									<input type="text" id="username" maxlength="30">
								</div>
							</div>
						</div>
						<label for="email">Email</label>
						<input type="email" id="email" maxlength="100">
						<label for="bio">Bio</label>
						<textarea id="bio" maxlength="1000"></textarea>
						<span class="label" id="interests">Interests</span>
						<!-- clubform.js puts one checkbox per tag here, profile.css makes them look like the round labels of the wireframe -->
						<div id="tagChoices" class="tagChoices" role="group" aria-labelledby="interests"></div>
						<div class="profileButtons">
							<button type="submit">Save changes</button>
							<button type="button" class="light" onclick="logout()">Log out</button>
							<span class="time" id="saved"></span>
							<button type="button" class="link deleteAccount" onclick="deleteAccount()">Delete account</button>
						</div>
					</fieldset>
				</form>
			</div>
		</div>
		<div id="message"></div>
		<script src="js/common.js"></script>
		<script src="js/clubform.js"></script>
		<script src="js/profile.js"></script>
	</body>
</html>
