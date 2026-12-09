<html>
    <body>

        <?php

        ini_set("display_errors", 1);
        ini_set("display_startup_errors", 1);
        error_reporting(E_ALL);

        // Connect database
        $sqlConnect = mysqli_connect("localhost", "root", "", "taft-a-teria");

        if (!$sqlConnect) {
            die("Can't connect to the database: " . mysqli_connect_error());
        }

		// users table
		$table_creation2 = "CREATE TABLE IF NOT EXISTS users (
		    ID INT PRIMARY KEY,
		    password_hash CHAR(64) NOT NULL,
		    salt CHAR(32) NOT NULL,
		    reviewed TEXT
		)";
        
		if (!(mysqli_query($sqlConnect, $table_creation2))) {
            die("Users table creation failed: " .mysqli_error($sqlConnect));
        }

		// reviews table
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

        // registration
        if (isset($_POST['submit'])) {

            $student_ID = $_POST['id'];
            $passwd = $_POST['passwd'];


            //check for 8 digits
            if (!preg_match("/^[0-9]{8}$/", $student_ID)) {
                die("Invalid ID.");
            }


            // ID with modulo-11 algorithm
            $sum = 0;

            for ($i = 0; $i < 8; $i++) {
                $digit = (int) $student_ID[$i];
                $sum += $digit * (8 - $i);
            }


            if ($sum % 11 != 0) {
                echo "<a href='index.html'>Back to Home</a><br><br>";
                die("Invalid DLSU ID number.");
            }


        if (empty($passwd)) {
            
                echo "<a href='index.html'>Back to Home</a><br><br>";
                die("Password cannot be empty.");
            }


            // Check for dupes
            $sql = "SELECT ID FROM users WHERE ID = ?";
            $stmt = mysqli_prepare($sqlConnect, $sql);

            if (!$stmt) {
                echo "<a href='index.html'>Back to Home</a><br><br>";
                die("Prepare failed: " . mysqli_error($sqlConnect));
            }

            $ID = (int) $student_ID;

            mysqli_stmt_bind_param($stmt, "i", $ID);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);


            if (mysqli_stmt_num_rows($stmt) > 0) {
                echo "<a href='index.html'>Back to Home</a><br><br>";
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
                echo "<a href='index.html'>Back to Home</a><br><br>";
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
                echo "<br><br><a href='index.html'>Back to Home</a>";
            } else {

                echo "Registration failed: " . mysqli_stmt_error($stmt);
                echo "<br><br><a href='index.html'>Back to Home</a>";
            }
            mysqli_stmt_close($stmt);
        }
        mysqli_close($sqlConnect);
    ?>
    </body>
</html>
