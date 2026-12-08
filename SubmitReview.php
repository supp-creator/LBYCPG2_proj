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

// selected a restaurant
if (!isset($_SESSION['user_ID']) || !isset($_SESSION['place_ID'])) {
    header("Location: login.html");
    exit;
}

$user_ID = $_SESSION['user_ID'];
$place_ID = $_SESSION['place_ID'];

// if user already reviewed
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

$reviewed_list = array_filter(explode(",", $user['reviewed']));

if (in_array((string)$place_ID, $reviewed_list, true)) {
    die("You have already reviewed this establishment.");
}

$taste = (int)$_POST['taste'];
$value = (int)$_POST['value'];
$experience = (int)$_POST['experience'];

// is it 1-5
if (
    $taste < 1 || $taste > 5 ||
    $value < 1 || $value > 5 ||
    $experience < 1 || $experience > 5
) {
    die("Ratings must be between 1 and 5.");
}

mysqli_begin_transaction($sqlConnect);

// change the averages to account for new reviw
$sql = "UPDATE reviews SET
        cumulative_taste_score = cumulative_taste_score + ?,
        cumulative_value_score = cumulative_value_score + ?,
        cumulative_exp_score = cumulative_exp_score + ?,
        total_reviewers = total_reviewers + 1,
        taste_rating = (cumulative_taste_score + ?) / (total_reviewers + 1),
        value_rating = (cumulative_value_score + ?) / (total_reviewers + 1),
        exp_rating = (cumulative_exp_score + ?) / (total_reviewers + 1)
        WHERE place_id = ?";

$stmt = mysqli_prepare($sqlConnect, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "iiiiiii",
    $taste,
    $value,
    $experience,
    $taste,
    $value,
    $experience,
    $place_ID
);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_rollback($sqlConnect);
    die("Failed to update ratings: " . mysqli_stmt_error($stmt));
}

mysqli_stmt_close($stmt);

// Update user's review history
$sql = "SELECT reviewed FROM users WHERE ID = ?";
$stmt = mysqli_prepare($sqlConnect, $sql);

mysqli_stmt_bind_param($stmt, "i", $user_ID);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

$reviewed = $user['reviewed'];

$new_reviewed = empty($reviewed)
    ? (string)$place_ID
    : $reviewed . "," . $place_ID;

$sql = "UPDATE users SET reviewed = ? WHERE ID = ?";
$stmt = mysqli_prepare($sqlConnect, $sql);

mysqli_stmt_bind_param($stmt, "si", $new_reviewed, $user_ID);

if (mysqli_stmt_execute($stmt)) {

    mysqli_commit($sqlConnect);

    echo "<script>
        alert('Review submitted successfully!');
        window.location.href = 'home.php';
    </script>";

} else {

    mysqli_rollback($sqlConnect);
    echo "Failed to update review history.";
}
mysqli_stmt_close($stmt);
mysqli_close($sqlConnect);
?>
</body>
</html>
