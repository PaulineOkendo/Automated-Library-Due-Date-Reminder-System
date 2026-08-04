<?php
	require "../db_connect.php";
	require "../message_display.php";
	require "../verify_logged_out.php";
	require "../header.php";
?>

<html>
<head>
		<title>Librarian Login</title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<link rel="stylesheet" type="text/css" href="../css/theme.css">
		<link rel="stylesheet" type="text/css" href="../css/form_styles.css">
		<link rel="stylesheet" type="text/css" href="css/index_style.css">
	</head>
	<body>
	<div class="auth-wrap">
		<div class="auth-card">
			<div class="auth-head">
				<h2>Librarian Login</h2>
				<p>Staff Portal</p>
			</div>
			<div class="auth-body">
				<form class="cd-form" method="POST" action="#" style="margin:0; max-width:none; width:100%;">
					
					<div class="error-message" id="error-message">
						<p id="error"></p>
					</div>
					
					<div class="icon">
						<input class="l-user" type="text" name="l_user" placeholder="Username" required />
					</div>
					
					<div class="icon">
						<input class="l-pass" type="password" name="l_pass" placeholder="Password" required />
					</div>
					
					<input type="submit" value="Login" name="l_login"/>
				</form>
			</div>
		</div>
	</div>
	</body>
	
	<?php
		if(isset($_POST['l_login']))
		{
			$query = $con->prepare("SELECT id FROM librarian WHERE username = ? AND password = ?;");
			$query->bind_param("ss", $_POST['l_user'], sha1($_POST['l_pass']));
			$query->execute();
			$result = $query->get_result();
			if(mysqli_num_rows($result) != 1)
				echo error_without_field("Invalid username/password combination");
			else
			{
				$_SESSION['type'] = "librarian";
				$_SESSION['id'] = mysqli_fetch_array($result)[0];
				$_SESSION['username'] = $_POST['l_user'];
				header('Location: home.php');
			}
		}
	?>
	
</html>