<html>
<body>

<?php
session_start();

ini_set("display_errors", 1);
ini_set("display_startup_errors", 1);
error_reporting(E_ALL);

$sqlConnect = mysqli_connect("localhost", "root", "", "taft-a-teria");

if (!$sqlConnect) {
    die("Can't connect to the database: " . mysqli_connect_error());
}

if (!isset($_SESSION['user_ID'])) {
    header("Location: login.html");
    exit;
}

$user_ID = $_SESSION['user_ID'];

// restaurant id
if (!isset($_GET['place_id'])) {
    die("No restaurant selected.");
}

$place_ID = (int)$_GET['place_id'];

// restaurant reviews
$sql = "SELECT * FROM reviews WHERE place_id = ?";
$stmt = mysqli_prepare($sqlConnect, $sql);

mysqli_stmt_bind_param($stmt, "i", $place_ID);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$restaurant = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$restaurant) {
    die("Establishment not found.");
}

// user review history
$sql = "SELECT reviewed FROM users WHERE ID = ?";
$stmt = mysqli_prepare($sqlConnect, $sql);

mysqli_stmt_bind_param($stmt, "i", $user_ID);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$user) {
    die("User not found.");
}

// duplicate review
$reviewed = $user['reviewed'];
$reviewed_list = array_filter(explode(",", $reviewed));

if (in_array((string)$place_ID, $reviewed_list, true)) {
    die("You have already reviewed this establishment.");
}

// Store restaurant info
$_SESSION['place_ID'] = $place_ID;
$_SESSION['restaurant_name'] = $restaurant['Name'];
$_SESSION['restaurant_address'] = $restaurant['Address'];

mysqli_close($sqlConnect);

if (isset($_POST['submit'])) {
    header("Location: SubmitReview.php");
    exit;
}
$_SESSION['show_review_form'] = true;
header("Location: review.html");
exit;
?>
  

</body>
</html>
