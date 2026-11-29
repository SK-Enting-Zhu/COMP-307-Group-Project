// Yvan Yin - 261238020
// changes made by Yu Fei Dong - 261239680
// showHeader builds the header of the wireframe now (no more banner and boxes)
// leaveClub and openManage are new
// header of a club page - image, name, tags, president, member count and the Leave club / Manage buttons
// it goes in the <div id="clubHeader"> of the About, Feed, Events and Members tabs
// needs common.js first (send and club)
// texts coming from the server already went through htmlspecialchars

// what the server sent about the club the last time
var clubInfo = null;

// turns a text that went through htmlspecialchars back into the real text
// needed for form fields and confirm boxes (otherwise "&" would show up as "&amp;")
function decode(text) {
	var box = document.createElement("textarea");
	box.innerHTML = text;
	return box.value;
}

// gets the club info and builds the header
// done(data) is called after, so a page can load its own part next
// (send() only does one request at a time so the requests have to follow each other)
function showHeader(done) {
	send("php/club.php", "action=info", function(data) {
		clubInfo = data;
		// the profile circle of the nav bar shows the first letter of the username (like the php pages)
		// only on the pages that have id="navPfp" (About and Members)
		var pfp = document.getElementById("navPfp");
		if (pfp) {
			pfp.innerHTML = data.me;
		}
		// the picture of the club (from Create Club) - a grey box like the wireframe if there is none
		var html = '<div class="clubImage"></div>';
		if (data.image != "") {
			html = '<img class="clubImage" src="clubsImage/' + data.image + '" alt="Picture of the club">';
		}
		html += '<div class="clubInfo"><b class="clubName" id="clubName">' + data.name + '</b><div>';
		// one small label per tag of the club
		for (var i = 0; i < data.tags.length; i++) {
			html += '<span class="tag">' + data.tags[i] + '</span>';
		}
		var word = " members";
		if (data.members == 1) {
			word = " member";
		}
		html += '</div>President: ' + data.presidentName + '<br>' + data.members + word + '</div><div class="clubButtons">';
		// the president cant leave the club so no button for them
		if (data.role != "" && !data.president) {
			html += '<button class="light" onclick="leaveClub()">Leave club</button>';
		}
		// only execs get the Manage button
		if (data.role != "" && data.role != "member") {
			html += '<button onclick="openManage()">Manage</button>';
		}
		document.getElementById("clubHeader").innerHTML = html + '</div>';
		document.title = "McClub - " + document.getElementById("clubName").textContent;
		if (done) {
			done(data);
		}
	});
}

// Leave club button of the header
// the server also takes back the RSVPs of the user (members.php)
function leaveClub() {
	if (confirm("Leave this club?")) {
		send("php/members.php", "action=leave", function(data) {
			window.location.href = "myclubs.php";
		});
	}
}

// Manage button of the header
// goes to the About tab with the edit form open (about.js)
function openManage() {
	window.location.href = "about.html?club=" + encodeURIComponent(club) + "&manage=1";
}
