<html>
	<body>
	<?php
		$conn = mysqli_connect("localhost", "root", "", "taft-a-teria");
        if (!$conn)
		{
			die("Connection faild: " .mysqli_connect_error());
        }

        $table_creation1 = "CREATE TABLE IF NOT EXISTS reviews (
        	place_id INT PRIMARY KEY,
        	Name VARCHAR(50),
        	Address VARCHAR(100) UNIQUE,

        	cumulative_taste_score INT DEFAULT 0,
        	total_taste_reviewers INT DEFAULT 1,
        	taste_rating FLOAT DEFAULT 0,

        	cumulative_value_score INT DEFAULT 0,
        	value_rating FLOAT DEFAULT 0,

        	cumulative_exp_score INT DEFAULT 0,
        	exp_rating FLOAT DEFAULT 0
        )";

        

        ?>

    </body>
</html>
