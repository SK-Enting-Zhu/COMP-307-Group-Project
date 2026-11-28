// Yvan Yin - 261238020
// Profile page - change your name and tags, and log out
// needs common.js (send) and clubform.js (showTagChoices) first

// fills the form with what is in the database
function loadProfile() {
	send("php/profile.php", "action=info", function(data) {
		document.getElementById("username").textContent = "@" + data.username;
		document.getElementById("fullName").value = data.name;
		showTagChoices(data.tags);
		document.getElementById("fields").disabled = false;
	});
}

// runs when the form is submitted
// returns false so the page doesnt reload
function saveProfile() {
	var name = document.getElementById("fullName").value.trim();
	if (name == "") {
		showMessage("Please fill in your name.");
		return false;
	}
	var tags = [];
	var boxes = document.querySelectorAll("#tagChoices input:checked");
	for (var i = 0; i < boxes.length; i++) {
		tags.push(boxes[i].value);
	}
	document.getElementById("saved").textContent = "";
	send("php/profile.php", "action=save&name=" + encodeURIComponent(name) + "&tags=" + encodeURIComponent(tags.join(",")), function(data) {
		document.getElementById("saved").textContent = "Saved!";
	});
	return false;
}

// the server erases the ticket of the database first, then the browser forgets it
// if the server cant be reached the user stays logged in and gets a message
function logout() {
	send("php/profile.php", "action=logout", function(data) {
		localStorage.removeItem("ticket");
		// the cookie used by the P2 pages
		document.cookie = "ticket=; max-age=0";
		document.cookie = "ticket=; max-age=0; path=/";
		// the landing page (index of this folder)
		// replace so the Back button doesnt come back to the profile
		window.location.replace("./");
	});
}

// runs when the page opens
loadProfile();
