<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
?>

<html>

<head>
    <title>Taft-a-teria</title>
</head>

<body>

    <h1>Taft-a-teria</h1>

    <h2>Establishment Listings</h2>

    <?php

	$sqlConnect = mysqli_connect("localhost", "root", "", "taft-a-teria");
	
	if (!$sqlConnect) {
	    die("Can't connect to the database: " . mysqli_connect_error());
	}
	
	$login_success = isset($_SESSION['user_ID']);
	
	// Restaurants
	$sql = "SELECT * FROM reviews ORDER BY Name ASC";
	
	$result = mysqli_query($sqlConnect, $sql);
	if (!$result) {
	    die("Query failed: " . mysqli_error($sqlConnect));
	}

    if ($login_success) {
        echo "Logged in as ID: " . htmlspecialchars((string) $_SESSION['user_ID']);
        echo "<br><br>";
        echo "<a href='logout.php'>Logout</a>";
        echo "<br><br>";
        echo "<a href='recommend.php'>Recommend an Establishment</a>";

    } 
	else {
        echo "You are browsing as a guest.";
        echo "<br><br>";
        echo "<a href='index.html'>Login</a>";
        echo " | ";
        echo "<a href='register.html'>Register</a>";
    }

    echo "<hr>";

    // Check if restaurant exists
    if (mysqli_num_rows($result) > 0) {

        while ($row = mysqli_fetch_assoc($result)) {

            echo "<h3>" . htmlspecialchars($row['Name']) . "</h3>";
            echo "Address: " . htmlspecialchars($row['Address']);
            echo "<br><br>";
            echo "Taste: " . $row['taste_rating'];
            echo "<br>";
            echo "Value: " . $row['value_rating'];
            echo "<br>";
            echo "Experience: " . $row['exp_rating'];
            echo "<br><br>";
            echo "Total Reviewers: " . $row['total_reviewers'];
            echo "<br><br>";

            // Review only for users and goes to the review page
            if ($login_success) {
                echo "<a href='review.php?place_id="
                     . (int) $row['place_id']
                     . "'>Review</a>";
            }
			
            echo "<hr>";
        }

    } 
		else {

        	echo "No establishments have been added yet.";

    			}
    mysqli_free_result($result);
    mysqli_close($sqlConnect);
    ?>
</body>
</html>
