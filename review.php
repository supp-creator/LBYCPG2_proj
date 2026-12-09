<?php
session_start();

if (!isset($_SESSION['user_ID'])) {
    die("You must be logged in. <a href='login.html'>Login</a>");
}
?>
<html>
    <body>
        <?php

        ini_set("display_errors", 1);
        ini_set("display_startup_errors", 1);
        error_reporting(E_ALL);

        $sqlConnect = mysqli_connect("localhost", "root", "", "taft-a-teria");

        if (!$sqlConnect) {
            die("Can't connect to the database: " . mysqli_connect_error());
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

        $table_creation3 = "CREATE TABLE IF NOT EXISTS user_reviews (
		    user_ID INT NOT NULL,
		    place_id INT NOT NULL,
		    taste INT NOT NULL,
		    value INT NOT NULL,
		    experience INT NOT NULL,
		
		    PRIMARY KEY (user_ID, place_id),
		
		    FOREIGN KEY (user_ID) REFERENCES users(ID),
		    FOREIGN KEY (place_id) REFERENCES reviews(place_id)
		)";

        if (!(mysqli_query($sqlConnect, $table_creation3))) {
            die("User reviews table creation failed: " .mysqli_error($sqlConnect));
        }

        $place_id = isset($_GET['place_id']) ? (int)$_GET['place_id'] : 0;
        $user_ID = (int)$_SESSION['user_ID'];

        if ($place_id <= 0) {
            die("Place not found. <a href='home.php'>Back</a>");
        }

        // get place
        $stmt = mysqli_prepare($sqlConnect, "SELECT * FROM reviews WHERE place_id = ?");
        if (!$stmt) {
            die("Prepare failed: " . mysqli_error($sqlConnect));
        }
        mysqli_stmt_bind_param($stmt, "i", $place_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $place = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$place) {
            die("Place not found. <a href='home.php'>Back</a>");
        }

        $name = htmlspecialchars($place['Name']);
        $address = htmlspecialchars($place['Address']);
        $reviewers = (int)$place['total_reviewers'];

        if ($reviewers > 0) {
            $taste_score = $place['cumulative_taste_score'] / $reviewers;
            $value_score = $place['cumulative_value_score'] / $reviewers;
            $exp_score = $place['cumulative_exp_score'] / $reviewers;
        } else {
            $taste_score = 0;
            $value_score = 0;
            $exp_score = 0;
        }

        echo "<h1>" . $name . "</h1>";
        echo "<p>" . $address . "</p>";
        echo "<p>Taste: " . $taste_score . "/5</p>";
        echo "<p>Value: " . $value_score . "/5</p>";
        echo "<p>Experience: " . $exp_score . "/5</p>";
        echo "<p>Total reviewers: " . $reviewers . "</p>";
        echo "<a href='home.php'>Back</a>";
        echo "<hr>";

        if (isset($_POST['submit'])) {

            $taste = (int)$_POST['taste'];
            $value = (int)$_POST['value'];
            $experience = (int)$_POST['experience'];

            if ($taste < 1 || $taste > 5 || $value < 1 || $value > 5 || $experience < 1 || $experience > 5) {
                die("Ratings must be between 1 and 5. <a href='review.php?place_id=" . $place_id . "'>Back</a>");
            }

            // check if user already reviewed this place
            $stmt = mysqli_prepare($sqlConnect, "SELECT 1 FROM user_reviews WHERE user_ID = ? AND place_id = ?");
            if (!$stmt) {
                die("Prepare failed: " . mysqli_error($sqlConnect));
            }
            mysqli_stmt_bind_param($stmt, "ii", $user_ID, $place_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            $already = (mysqli_stmt_num_rows($stmt) > 0);
            mysqli_stmt_close($stmt);

            if ($already) {
                echo "<p>You have already reviewed this place.</p>";
            } else {
                mysqli_begin_transaction($sqlConnect);

                // update cumulative scores in reviews table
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
                if (!$stmt) {
                    mysqli_rollback($sqlConnect);
                    die("Prepare failed: " . mysqli_error($sqlConnect));
                }

                mysqli_stmt_bind_param($stmt,"iiiiiii",$taste,$value,$experience,$taste,$value,$experience,$place_id);

                if (!mysqli_stmt_execute($stmt)) {
                    mysqli_rollback($sqlConnect);
                    die("Failed to update ratings: " . mysqli_stmt_error($stmt));
                }
                mysqli_stmt_close($stmt);

                // record user review
                $stmt = mysqli_prepare($sqlConnect, "INSERT INTO user_reviews (user_ID, place_id, taste, value, experience) VALUES (?, ?, ?, ?, ?)");
                if (!$stmt) {
                    mysqli_rollback($sqlConnect);
                    die("Prepare failed: " . mysqli_error($sqlConnect));
                }
                mysqli_stmt_bind_param($stmt, "iiiii", $user_ID, $place_id, $taste, $value, $experience);

                if (!mysqli_stmt_execute($stmt)) {
                    mysqli_rollback($sqlConnect);
                    die("Failed to save review: " . mysqli_stmt_error($stmt));
                }
                mysqli_stmt_close($stmt);

                $stmt = mysqli_prepare($sqlConnect, "SELECT reviewed FROM users WHERE ID = ?");
                mysqli_stmt_bind_param($stmt, "i", $user_ID);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                $user = mysqli_fetch_assoc($res);
                mysqli_stmt_close($stmt);

                $reviewed = $user['reviewed'];
                $new_reviewed = empty($reviewed) ? (string)$place_id : $reviewed . "," . $place_id;

                $stmt = mysqli_prepare($sqlConnect, "UPDATE users SET reviewed = ? WHERE ID = ?");
                mysqli_stmt_bind_param($stmt, "si", $new_reviewed, $user_ID);

                if (!mysqli_stmt_execute($stmt)) {
                    mysqli_rollback($sqlConnect);
                    die("Failed to update review history.");
                }
                mysqli_stmt_close($stmt);

                mysqli_commit($sqlConnect);

                echo "<p>Review submitted!</p>";
                echo "<a href='home.php'>Back to Home</a>";
                mysqli_close($sqlConnect);
                exit;
            }
        }

        // review form (only if not reviewed yet)
        $stmt = mysqli_prepare($sqlConnect, "SELECT 1 FROM user_reviews WHERE user_ID = ? AND place_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $user_ID, $place_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        $already = (mysqli_stmt_num_rows($stmt) > 0);
        mysqli_stmt_close($stmt);

        if ($already) {
            echo "<p>You have already reviewed this place.</p>";
        } else {
            ?>
            <h2>Leave a Review</h2>
            <form action="review.php?place_id=<?php echo $place_id; ?>" method="post">
                Taste (1-5):
                <br>
                <input type="number" name="taste" min="1" max="5" required><br>
                <br>
                Value (1-5):
                <br>
                <input type="number" name="value" min="1" max="5" required><br>
                <br>
                Experience (1-5):
                <br>
                <input type="number" name="experience" min="1" max="5" required><br>
                <br>
                <input type="submit" name="submit" value="Submit Review"><br>
            </form>
            <?php
        }

        mysqli_close($sqlConnect);
        ?>

    </body>
</html>
