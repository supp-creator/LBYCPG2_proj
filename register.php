<html>
<body>

<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


// Connect database
$sqlConnect = mysqli_connect("localhost", "root", "", "taft_a_teria");
if (!$sqlConnect) {
    die("Can't connect to the database: " . mysqli_connect_error());
}


// registration
if (isset($_POST['submit'])) {

    $student_ID = $_POST['id'];
    $passwd = $_POST['passwd'];


    //check for 8 digits
    if (!preg_match("/^[0-9]{8}$/", $student_ID)) {
        die("Invalid ID: ID must contain exactly 8 digits.");
    }


    // ID with modulo-11 algorithm
    $sum = 0;

    for ($i = 0; $i < 8; $i++) {
        $digit = (int) $student_ID[$i];
        $sum += $digit * (8 - $i);
    }


    if ($sum % 11 != 0) {
        die("Invalid DLSU ID number.");
    }


    if (empty($passwd)) {
        die("Password cannot be empty.");
    }


    // Check 4 dupes
    $sql = "SELECT ID FROM users WHERE ID = ?";
    $stmt = mysqli_prepare($sqlConnect, $sql);

    if (!$stmt) {
        die("Prepare failed: " . mysqli_error($sqlConnect));
    }

    $ID = (int) $student_ID;

    mysqli_stmt_bind_param($stmt, "i", $ID);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);


    if (mysqli_stmt_num_rows($stmt) > 0) {
        die("Registration failed: ID already exists.");
    }
    mysqli_stmt_close($stmt);


    // 128-bit random salt
    $salt = bin2hex(random_bytes(16));


    //SHA-256 password hash
    $password_hash = hash("sha256", $passwd . $salt);


    // Insert into database
    $sql = "INSERT INTO users
            (ID, password_hash, salt, reviewed)
            VALUES (?, ?, ?, '')";

    $stmt = mysqli_prepare($sqlConnect, $sql);

    if (!$stmt) {
        die("Prepare failed: " . mysqli_error($sqlConnect));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "iss",
        $ID,
        $password_hash,
        $salt
    );


    if (mysqli_stmt_execute($stmt)) {

        echo "Registration successful!";
    } else {

        echo "Registration failed: " . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
}


//Close connection
mysqli_close($sqlConnect);

?>

</body>
</html>