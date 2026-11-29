// Yvan Yin - 261238020
// changes made by Yu Fei Dong - 261239680
// took out the Leave club and Edit club buttons - they are in the header now
// the edit form opens by itself when coming from Manage (manage=1)
// took out the contact email, and Delete club is a button of the edit form (deleteClub)
// About tab of a club page - the description (like the wireframe) and the edit form for execs
// Leave club and Manage are in the header (club.js)
// needs common.js, club.js and clubform.js first
// texts coming from the server already went through htmlspecialchars

// true when the page was opened by the Manage button of the header (about.html?club=3&manage=1)
var manage = new URLSearchParams(window.location.search).get("manage") == "1";

// builds the About tab with the info that showHeader() got
function showAbout(data) {
	document.getElementById("description").innerHTML = data.description;

	// Feed, Events and Members are only for people in the club
	var member = data.role != "";
	show("feedTab", member);
	show("eventsTab", member);
	show("membersTab", member);

	// Manage opens the edit form - only once so it doesnt come back after a save
	if (manage && data.role == "exec") {
		manage = false;
		openForm();
	}
}

// shows or hides an element of the page
function show(id, visible) {
	if (visible) {
		document.getElementById(id).style.display = "inline-block";
	}
	else {
		document.getElementById(id).style.display = "none";
	}
}

// shows the form filled with the club so an exec can change it
function openForm() {
	document.getElementById("name").value = decode(clubInfo.name);
	var tags = [];
	for (var i = 0; i < clubInfo.tags.length; i++) {
		tags.push(decode(clubInfo.tags[i]));
	}
	showTagChoices(tags);
	document.getElementById("clubDescription").value = decode(clubInfo.description);
	document.getElementById("clubForm").style.display = "block";
	document.getElementById("clubForm").scrollIntoView();
}

function closeForm() {
	document.getElementById("clubForm").style.display = "none";
}

// runs when the edit form is submitted
// returns false so the page doesnt reload
function saveClub() {
	var data = clubFormData();
	if (data != "") {
		send("php/club.php", "action=edit&" + data, function(answer) {
			closeForm();
			showHeader(showAbout);
		});
	}
	return false;
}

// Delete club button of the edit form - for the execs (the president is one too)
function deleteClub() {
	if (confirm("Delete this club? Its members, announcements and events will be deleted too. This cannot be undone.")) {
		send("php/club.php", "action=delete", function(data) {
			window.location.href = "myclubs.php";
		});
	}
}

// runs when the page opens
setTabs();
showHeader(showAbout);
