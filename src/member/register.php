<?php
	require "../db_connect.php";
	require "../message_display.php";
	require "../auth_helper.php";
	require "../header.php";
?>

<html>
	<head>
		<title>Register</title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<link rel="stylesheet" type="text/css" href="../css/theme.css">
		<link rel="stylesheet" type="text/css" href="../css/form_styles.css">
		<link rel="stylesheet" href="css/register_style.css">
		<style>
			/* Styling to match existing form field inputs */
			.cd-form select {
				width: 100%;
				padding: 12px 16px;
				margin-bottom: 15px;
				border: 1px solid var(--cream-dark, #ECE4D3);
				border-radius: 6px;
				font-size: 14px;
				color: var(--ink, #374151);
				background-color: var(--white, #f9fafb);
				outline: none;
				cursor: pointer;
			}
			.cd-form select:focus {
				border-color: var(--gold, #C9A227);
				background-color: #ffffff;
			}
		</style>
	</head>
	<body>
	<div class="auth-wrap">
		<div class="auth-card">
			<div class="auth-head">
				<h2>Member Registration</h2>
				<p>Enter your details to request access</p>
			</div>
			<div class="auth-body">
				<form class="cd-form" method="POST" action="#" style="margin:0; max-width:none; width:100%;">
					
					<div class="error-message" id="error-message">
						<p id="error"></p>
					</div>
					
					<div class="icon">
						<input class="m-user" type="text" name="m_user" id="m_user" placeholder="Assigned ID (e.g. STU2024001)" required />
					</div>

					<div class="icon">
						<input class="m-name" type="text" name="m_name" id="m_name" placeholder="Full Name" required />
					</div>
					
					<div class="icon">
						<input class="m-pass" type="password" name="m_pass" id="m_pass" placeholder="Password (min 8 chars, letter + number)" required />
					</div>

					<div class="icon">
						<input class="m-pass" type="password" name="m_pass_confirm" id="m_pass_confirm" placeholder="Confirm Password" required />
					</div>

					<div class="icon">
						<input class="m-email" type="email" name="m_email" id="m_email" placeholder="Email (optional)" />
					</div>

					<div class="icon">
						<input class="m-phone" type="text" name="m_phone" id="m_phone" placeholder="Phone Number (e.g. +254712345678)" />
					</div>  

					<br />
					<input type="submit" name="m_register" value="Register" />
				</form>
			</div>
			<div class="auth-foot">
				Already have an account?&nbsp;<a href="index.php">Login</a>
			</div>
		</div>
	</div>
	</body>
	
	<?php
		if(isset($_POST['m_register']))
		{
			$m_user = strtoupper(trim($_POST['m_user']));
			$m_name = trim($_POST['m_name']);
			$m_pass = $_POST['m_pass'];
			$m_pass_confirm = $_POST['m_pass_confirm'];
			$m_email = !empty($_POST['m_email']) ? $_POST['m_email'] : null;
			$m_phone = !empty($_POST['m_phone']) ? $_POST['m_phone'] : null;

			// Generic message (do not reveal whether the ID exists)
			$genericError = "Invalid registration details. Please check your assigned ID.";

			// 1. Check the ID pool
			$query = $con->prepare("SELECT id, role, status FROM id_pool WHERE id = ?;");
			$query->bind_param("s", $m_user);
			$query->execute();
			$poolResult = $query->get_result();

			if($poolResult->num_rows != 1)
			{
				// ID not in pool
				echo error_without_field($genericError);
			}
			else
			{
				$poolRow = $poolResult->fetch_assoc();

				// 2. ID already used?
				if(strcmp($poolRow['status'], 'used') == 0)
				{
					echo error_with_field("This ID has already been registered", "m_user");
				}
				else
				{
					// 3. Check if already in pending registrations
					$query = $con->prepare("SELECT username FROM pending_registrations WHERE username = ?;");
					$query->bind_param("s", $m_user);
					$query->execute();
					if(mysqli_num_rows($query->get_result()) != 0)
					{
						echo error_with_field("This ID is already pending verification", "m_user");
					}
					else
					{
						// 4. Validate password policy
						$passError = validate_password_policy($m_pass);
						if($passError !== null)
						{
							echo error_with_field($passError, "m_pass");
						}
						else if($m_pass !== $m_pass_confirm)
						{
							echo error_with_field("Passwords do not match", "m_pass_confirm");
						}
						else
						{
							// Optional: check email uniqueness if provided
							if($m_email !== null)
							{
								$query = $con->prepare("(SELECT email FROM member WHERE email = ?) UNION (SELECT email FROM pending_registrations WHERE email = ?);");
								$query->bind_param("ss", $m_email, $m_email);
								$query->execute();
								if(mysqli_num_rows($query->get_result()) != 0)
								{
									echo error_with_field("An account is already registered with that email", "m_email");
									return;
								}
							}

							// Derive role from the ID pool
							$role = (strcmp($poolRow['role'], 'lecturer') == 0) ? 'Lecturer' : 'Student';

							// Hash password (bcrypt via password_hash)
							$hashed = hash_password($m_pass);

							// Insert into pending_registrations (librarian approval step)
							$query = $con->prepare("INSERT INTO pending_registrations(username, role, password, name, email, phone) VALUES(?, ?, ?, ?, ?, ?);");
							$query->bind_param("ssssss", $m_user, $role, $hashed, $m_name, $m_email, $m_phone);

							if($query->execute())
								echo success("Details recorded. You will be notified on the email ID provided when your details have been verified");
							else
								echo error_without_field("Couldn't record details. Please try again later");
						}
					}
				}
			}
		}
	?>
	
</html>