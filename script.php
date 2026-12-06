<html>
	<body>
        <?php

        ini_set("display_errors", 1);
        ini_set("display_startup_errors", 1);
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
        	taste_rating FLOAT DEFAULT 0,

        	cumulative_value_score INT DEFAULT 0,
        	value_rating FLOAT DEFAULT 0,

        	cumulative_exp_score INT DEFAULT 0,
            exp_rating FLOAT DEFAULT 0,
            
            total_reviewers INT DEFAULT 1
        )";
		
        

        if (!(mysqli_query($conn, $table_creation1))) {
            die("Reviews table creation failed: " .mysqli_error($conn));
        }
		
        $table1 = mysqli_query($conn, "SELECT * FROM reviews");

        if (mysqli_num_rows($table1) > 0) {
            echo '<ol>';
        while ($entries = mysqli_fetch_array($table1)) {
        $name = htmlspecialchars($entries['Name']);
        $address = htmlspecialchars($entries['Address']);

        $reviewers = $entries['total_reviewers'];
        
        $taste_score = $entries['cumulative_taste_score'] / $reviewers;
        $value_score = $entries['cumulative_value_score'] / $reviewers;
        $exp_score = $entries['cumulative_exp_score'] / $reviewers;

        echo "<li>
                <span class='name'>{$name}</span>
                <br>
                <span class='address'>$address</span>
                <div class='scores'>
                Taste: {$taste_score}/5 
                Value: {$value_score}/5    
                Experience: {$exp_score}/5 
                </div>
              </li>";
        } 
        echo '</ol>';
        } else {
            echo "<p>No reviews yet :(</p>";
        }
	mysqli_close($conn);

    ?>
    </body>
</html>
