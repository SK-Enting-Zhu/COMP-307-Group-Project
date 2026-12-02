// Enting Zhu, 261227322
// sign up page sends full name, username, email, password, and interests

function signUpForm() {
    var fullName = document.getElementById("full-name-input").value.trim();
    var username = document.getElementById("username-input").value.trim();
    var email = document.getElementById("email-input").value.trim();
    var password = document.getElementById("password-input").value;

    // interests
    var tags =[];
    var interests = document.querySelectorAll(".tags input:checked");
    for (var i = 0; i < interests.length; i++) {
        tags.push(interests[i].value);
    }


    if (fullName == "" || username == "" || email == "" || password == "" || tags.length < 3) {
        showMessage("Please fill in valid credentials. All 4 fields and at least 3 interests are required to proceed.");
        return false;
    }

    send("php/auth.php", 
        "action=signup&fullname=" + encodeURIComponent(fullName) + 
        "&username=" + encodeURIComponent(username) + 
        "&email=" + encodeURIComponent(email) + 
        "&password=" + encodeURIComponent(password) + 
        "&tags=" + encodeURIComponent(tags.join(",")), 
        function(data) {
            window.location.href = "foryou.php";
        });

    return false;
}

