// Enting Zhu, 261227322
// login page sends email/username, and pass

function logInForm() {
    var identification = document.getElementById("email-usn-input").value.trim();
    var password = document.getElementById("pass-input").value;

    if (identification == "" || password == "") {
        showMessage("Please fill in a valid email/username and password");
        return false;
    }

    send("php/auth.php", 
        "action=login&identification=" + encodeURIComponent(identification) + 
        "&password=" + encodeURIComponent(password), 
        function(data) {
            window.location.href = "foryou.php";
        });
    
    return false;
}

