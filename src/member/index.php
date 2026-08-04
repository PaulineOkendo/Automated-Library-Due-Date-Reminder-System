<?php
	require "../db_connect.php";
	require "../message_display.php";
	require "../verify_logged_out.php";
	require "../auth_helper.php";
	require "../header.php";
?>

<html>
<head>
		<title>Member Login</title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<link rel="stylesheet" type="text/css" href="../css/theme.css">
		<link rel="stylesheet" type="text/css" href="../css/form_styles.css">
		<link rel="stylesheet" type="text/css" href="css/index_style.css">
	</head>
	<body>
	<div class="auth-wrap">
		<div class="auth-card">
			<div class="auth-head">
				<h2>Member Login</h2>
				<p>Student &amp; Lecturer Portal</p>
			</div>
			<div class="auth-body">
				<form class="cd-form" method="POST" action="#" style="margin:0; max-width:none; width:100%;">
				
					<div class="error-message" id="error-message">
						<p id="error"></p>
					</div>
					
					<div class="icon">
						<input class="m-user" type="text" name="m_user" placeholder="Assigned ID (e.g. STU2024001)" required />
					</div>
					
					<div class="icon">
						<input class="m-pass" type="password" name="m_pass" placeholder="Password" required />
					</div>
					
					<input type="submit" value="Login" name="m_login" />
				</form>
			</div>
			<div class="auth-foot">
				Don't have an account?&nbsp;<a href="register.php">Sign up</a>
			</div>
		</div>
	</div>
	</body>
	
<?php
		if(isset($_POST['m_login']))
		{
			$m_user = strtoupper(trim($_POST['m_user']));
			$m_pass = $_POST['m_pass'];

// Rate limit per-username to prevent brute-forcing.
			// Using only the username (not the IP) means one user's failures never
			// lock out other users on a shared library/school network, and clearing
			// attempts on approval (by username) works reliably.
			$rateId = $m_user;

			// Only block if this specific username has too many failed attempts.
			// A freshly approved/registered user has 0 attempts, so they always pass.
			$rateResult = rate_limit_check($con, $rateId);
			if($rateResult !== true)
			{
				echo error_without_field($rateResult);
			}
			else
			{

			$probe = $con->prepare("SELECT id, password, role FROM member WHERE username = ?;");
			$probe->bind_param("s", $m_user);
			$probe->execute();
			$probeResult = $probe->get_result();

			if(mysqli_num_rows($probeResult) != 1)
			{
				// No such user — generic message, do not reveal whether ID exists.
				rate_limit_record($con, $rateId);
				echo error_without_field("Invalid ID or password");
			}
			else
			{
				$resultRow = mysqli_fetch_array($probeResult);

				// Verify password (supports bcrypt + legacy sha1)
				if(!verify_password($m_pass, $resultRow['password'], $m_user))
				{
					rate_limit_record($con, $rateId);
					echo error_without_field("Invalid ID or password");
				}
				else
				{
					// Successful login — clear any recorded attempts for this user
					$clear = $con->prepare("DELETE FROM auth_attempts WHERE identifier = ?");
					$clear->bind_param("s", $rateId);
					$clear->execute();

					$_SESSION['type'] = "member";
					$_SESSION['id'] = $resultRow[0];
					$_SESSION['username'] = $m_user;
					$_SESSION['role'] = $resultRow['role'];
$_SESSION['welcome_msg'] = "Welcome back," . htmlspecialchars($m_user) . "!";
					header('Location: home.php');
				}
			}
			} // end else (rate limit passed)
		}
	?>
	
</html>