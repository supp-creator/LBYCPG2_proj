<html>
	<body>
	<?php

		ini_set('display_errors', 1);
		ini_set('display_startup_errors', 1);
		error_reporting(E_ALL);


		$conn = mysqli_connect("localhost", "root", "", "taft-a-teria");
        
		if (!$conn)
		{
			die("Connection failed: " .mysqli_connect_error());
        }


		// review table
        $table_creation1 = "CREATE TABLE IF NOT EXISTS reviews (
        	place_id INT PRIMARY KEY,
        	Name VARCHAR(50) NOT NULL,
        	Address VARCHAR(100) UNIQUE NOT NULL,

        	cumulative_taste_score INT DEFAULT 0,
        	total_taste_reviewers INT DEFAULT 1,
        	taste_rating FLOAT DEFAULT 0,

        	cumulative_value_score INT DEFAULT 0,
			total_value_reviewers INT DEFAULT 1,
        	value_rating FLOAT DEFAULT 0,

        	cumulative_exp_score INT DEFAULT 0,
			total_exp_reviewers INT DEFAULT 1,
        	exp_rating FLOAT DEFAULT 0
        )";
		
        if (mysqli_query($conn, $table_creation1)) {
	    echo "Reviews table created successfully!<br><br>";
		} else {
		    die("Reviews table creation failed: " . mysqli_error($sqlConnect));
		}
		
		
		// users table
		$table_creation2 = "CREATE TABLE IF NOT EXISTS users (
		    ID INT PRIMARY KEY,
		    password_hash CHAR(64) NOT NULL,
		    salt CHAR(32) NOT NULL,
		    reviewed TEXT
		)";
		
		if (mysqli_query($sqlConnect, $table_creation2)) {
		    echo "Users table created successfully!<br><br>";
		} else {
		    die("Users table creation failed: " . mysqli_error($sqlConnect));
		}
	

        $table1 = mysqli_query($conn, "SELECT Name, Address FROM reviews");

        if ($table1 > 0) {
            echo '<ol>';
        while ($entries = mysqli_fetch_array($table1)) {
        echo "<li>
                <span class='name'>$entries[Name]</span>
                <br>
                <span class='address'>$entries[Address]</span>
              <li>";
        } 
        echo '</ol>';
        } else {
            echo "No reviews yet :(";
        }
        
        
        
	// Close connection
	mysqli_close($conn);

    ?>
    </body>
</html>
