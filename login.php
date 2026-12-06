<html>
	<body>
        <?php

        ini_set("display_errors", 1);
        ini_set("display_startup_errors", 1);
        error_reporting(E_ALL);
        
        $sqlConnect = mysqli_connect("localhost", "root", "", "taft-a-teria");

        if (!$sqlConnect) {
            die("Can't connect to the database: " .mysqli_connect_error());
        }

        if (isset($_POST['submit'])) {

            $ID = (int)$_POST['id'];
            $passwd = $_POST['passwd'];
            
            
            $stmt = mysqli_prepare($sqlConnect, "SELECT ID, password_hash, salt FROM users WHERE ID = ?");

            mysqli_stmt_bind_param($stmt, "i", $ID);

            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);

            if ($user = mysqli_fetch_assoc($result)) {
            
                $check = hash("sha256", $passwd .$user['salt']);
            
                if (hash_equals($user['password_hash'], $check)) {
                    $_SERVER["ID"] = $user['ID'];
                    echo "<h2>Login Successful</h2>";
                    echo "<a href='index.html'>Back</a>";
                } else {
                    echo "<p>Incorrect password.</p>";
                }
            } else {
                echo "<p>User not found.</p>";
            }

            mysqli_stmt_close($stmt);
        }

	    ?>
	</body>
</html>
