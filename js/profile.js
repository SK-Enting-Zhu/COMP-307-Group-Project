// Yvan Yin - 261238020
// Profile page - change your name, username, email, bio and interests, log out or delete your account
// needs common.js (send) and clubform.js (showTagChoices) first

// fills the form with what is in the database
function loadProfile() {
	send("php/profile.php", "action=info", function(data) {
		document.getElementById("fullName").value = data.name;
		document.getElementById("username").value = data.username;
		document.getElementById("email").value = data.email;
		document.getElementById("bio").value = data.bio;
		showTagChoices(data.tags);
		document.getElementById("bigPfp").textContent = data.username.charAt(0);
		document.getElementById("fields").disabled = false;
	});
}

// runs when the form is submitted
// returns false so the page doesnt reload
function saveProfile() {
	var name = document.getElementById("fullName").value.trim();
	var username = document.getElementById("username").value.trim();
	var email = document.getElementById("email").value.trim();
	var bio = document.getElementById("bio").value.trim();
	if (name == "") {
		showMessage("Please fill in your name.");
		return false;
	}
	// same rules as the Sign up page
	if (!/^[A-Za-z0-9_]{3,30}$/.test(username)) {
		showMessage("The username has to be 3 to 30 letters, numbers or _.");
		return false;
	}
	if (email == "" || !document.getElementById("email").checkValidity()) {
		showMessage("Please enter a valid email address.");
		return false;
	}
	var tags = [];
	var boxes = document.querySelectorAll("#tagChoices input:checked");
	for (var i = 0; i < boxes.length; i++) {
		tags.push(boxes[i].value);
	}
	document.getElementById("saved").textContent = "";
	send("php/profile.php", "action=save&name=" + encodeURIComponent(name) +
		"&username=" + encodeURIComponent(username) +
		"&email=" + encodeURIComponent(email) +
		"&bio=" + encodeURIComponent(bio) +
		"&tags=" + encodeURIComponent(tags.join(",")), function(data) {
		document.getElementById("saved").textContent = "Saved!";
		// the letter of the nav bar and of the big circle follows the new username
		document.getElementById("navPfp").textContent = username.charAt(0);
		document.getElementById("bigPfp").textContent = username.charAt(0);
	});
	return false;
}

// the browser forgets the ticket (the server already erased it or the user is gone)
// replace so the Back button doesnt come back to the profile
function leave() {
	localStorage.removeItem("ticket");
	// the cookie used by the P2 pages
	document.cookie = "ticket=; max-age=0";
	document.cookie = "ticket=; max-age=0; path=/";
	// the landing page (index of this folder)
	window.location.replace("./");
}

// the server erases the ticket of the database first, then the browser forgets it
// if the server cant be reached the user stays logged in and gets a message
function logout() {
	send("php/profile.php", "action=logout", leave);
}

function deleteAccount() {
	if (confirm("Delete your account? Your memberships, posts and the clubs you are the president of will be deleted too. This cannot be undone.")) {
		send("php/profile.php", "action=delete", leave);
	}
}

// runs when the page opens
loadProfile();
