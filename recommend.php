<?php
session_start();

if (!isset($_SESSION['user_ID'])) {
    die("You must be logged in. <a href='login.html'>Login</a>");
}
?>
<html>
    <body>
        <h1>Add a Place</h1>

        <form action="add_place.php" method="post">
            Place Name:
            <br>
            <input type="text" name="name" maxlength="50" required><br>
            <br>
            Address:
            <br>
            <input type="text" name="address" maxlength="100" required><br>
            <br>
            <input type="submit" name="submit" value="Add Place"><br>
        </form>

        <a href="home.php">Back</a>

        <?php

        ini_set("display_errors", 1);
        ini_set("display_startup_errors", 1);
        error_reporting(E_ALL);

        $sqlConnect = mysqli_connect("localhost", "root", "", "taft-a-teria");

        if (!$sqlConnect) {
            die("Can't connect to the database: " .mysqli_connect_error());
        }

        $table_creation1 = "CREATE TABLE IF NOT EXISTS reviews (
        	place_id INT PRIMARY KEY,
        	Name VARCHAR(50) NOT NULL,
        	Address VARCHAR(100) UNIQUE NOT NULL,

        	cumulative_taste_score INT DEFAULT 0,
        	taste_rating FLOAT DEFAULT 0,

        	cumulative_value_score INT DEFAULT 0,
        	value_rating FLOAT DEFAULT 0,

        	cumulative_exp_score INT DEFAULT 0,
            exp_rating FLOAT DEFAULT 0,
            
            total_reviewers INT DEFAULT 1
        )";

        if (!(mysqli_query($sqlConnect, $table_creation1))) {
            die("Reviews table creation failed: " .mysqli_error($sqlConnect));
        }

        if (isset($_POST['submit'])) {

            $name = trim($_POST['name']);
            $address = trim($_POST['address']);

            if ($name == "" || $address == "") {
                die("Place name and address are required.");
            }

            // check duplicate address
            $sql = "SELECT place_id FROM reviews WHERE Address = ?";
            $stmt = mysqli_prepare($sqlConnect, $sql);

            if (!$stmt) {
                die("Prepare failed: " . mysqli_error($sqlConnect));
            }

            mysqli_stmt_bind_param($stmt, "s", $address);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);

            if (mysqli_stmt_num_rows($stmt) > 0) {
                die("A place with this address already exists.");
            }
            mysqli_stmt_close($stmt);

            $result = mysqli_query($sqlConnect, "SELECT COALESCE(MAX(place_id), 0) + 1 AS next_id FROM reviews");
            $row = mysqli_fetch_assoc($result);
            $place_id = (int)$row['next_id'];

            $sql = "INSERT INTO reviews
                    (place_id, Name, Address, cumulative_taste_score, taste_rating, cumulative_value_score, value_rating, cumulative_exp_score, exp_rating, total_reviewers)
                    VALUES (?, ?, ?, 0, 0, 0, 0, 0, 0, 0)";

            $stmt = mysqli_prepare($sqlConnect, $sql);

            if (!$stmt) {
                die("Prepare failed: " . mysqli_error($sqlConnect));
            }

            mysqli_stmt_bind_param($stmt, "iss", $place_id, $name, $address);

            if (mysqli_stmt_execute($stmt)) {
                echo "<p>Place added!</p>";
                echo "<a href='place.php?id=" . $place_id . "'>Go to place</a>";
            } else {
                echo "Failed to add place: " . mysqli_stmt_error($stmt);
            }
            mysqli_stmt_close($stmt);
        }

        mysqli_close($sqlConnect);
        ?>
    </body>
</html>
