<?php
	require "../db_connect.php";
	require "../message_display.php";
	require "verify_librarian.php";
	require "../send_email.php"; // Include the new email helper
	require "header_librarian.php";
?>

<html>
	<head>
		<title>Pending Registrations</title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<link rel="stylesheet" type="text/css" href="../css/theme.css">
		<link rel="stylesheet" type="text/css" href="../css/custom_checkbox_style.css">
		<link rel="stylesheet" type="text/css" href="css/pending_registrations_style.css">
	</head>
	<body>
		<?php
$query = $con->prepare("SELECT username, role, name, email FROM pending_registrations");
			$query->execute();
			$result = $query->get_result();
			$rows = mysqli_num_rows($result);
			if($rows == 0)
				echo "<h2 align='center'>No registrations pending</h2>";
			else
			{
				echo "<form class='cd-form' method='POST' action='#'>";
				echo "<legend>Pending registrations</legend>";
				echo "<div class='error-message' id='error-message'>
						<p id='error'></p>
					</div>";
				echo "<table width='100%' cellpadding=10 cellspacing=10>
						<tr>
							<th></th>
							<th>Assigned ID<hr></th>
							<th>Role<hr></th>
							<th>Name<hr></th>
							<th>Email<hr></th>
						</tr>";
				for($i=0; $i<$rows; $i++)
				{
					$row = mysqli_fetch_array($result);
					echo "<tr>";
					echo "<td>
							<label class='control control--checkbox'>
								<input type='checkbox' name='cb_".$i."' value='".$row[0]."' />
								<div class='control__indicator'></div>
							</label>
						</td>";
					// Swap columns: username(ID), role, name, email
					echo "<td>".htmlspecialchars($row[0])."</td>";
					echo "<td>".htmlspecialchars($row[1])."</td>";
					echo "<td>".htmlspecialchars($row[2])."</td>";
					echo "<td>".htmlspecialchars($row[3])."</td>";
					echo "</tr>";
				}
				echo "</table><br /><br />";
				echo "<div style='float: right;'>";
				echo "<input type='submit' value='Delete selected' name='l_delete' />&nbsp;&nbsp;&nbsp;&nbsp;";
				echo "<input type='submit' value='Confirm selected' name='l_confirm' />";
				echo "</div>";
				echo "</form>";
			}
			
			if(isset($_POST['l_confirm']))
			{
				$members = 0;
				for($i=0; $i<$rows; $i++)
				{
					if(isset($_POST['cb_'.$i]))
					{
						$username =  $_POST['cb_'.$i];
						$query = $con->prepare("SELECT * FROM pending_registrations WHERE username = ?;");
						$query->bind_param("s", $username);
						$query->execute();
						$row = mysqli_fetch_array($query->get_result());
						
						$query = $con->prepare("INSERT INTO member(username, role, password, name, email, phone) VALUES(?, ?, ?, ?, ?, ?);");
						$query->bind_param("ssssss", $username, $row['role'], $row['password'], $row['name'], $row['email'], $row['phone']);
						if(!$query->execute()) {
							error_log("Failed to insert new member: " . $con->error);
							echo error_without_field("ERROR: Couldn't insert values. Please check logs.");
						}

// Mark the ID as used in the ID pool
						$query = $con->prepare("UPDATE id_pool SET status = 'used' WHERE id = ?;");
						$query->bind_param("s", $username);
						$query->execute();

						// Clear any rate-limit attempts so the user can log in immediately
						$query = $con->prepare("DELETE FROM auth_attempts WHERE identifier = ?;");
						$query->bind_param("s", $username);
						$query->execute();

$members++;
						
						$to = $row['email'];
						$subject = "Library membership accepted";
						$message = "Your membership has been accepted by the library. You can now issue books using your account.";
						if(!sendEmail($to, $subject, $message)) {
							error_log("Email delivery failed for accepted member: " . $username);
						}
					}
				}
				if($members > 0)
					echo success("Successfully added ".$members." members");
				else
					echo error_without_field("No registration selected");
			}
			
			if(isset($_POST['l_delete']))
			{
				$requests = 0;
				for($i=0; $i<$rows; $i++)
				{
					if(isset($_POST['cb_'.$i]))
					{
						$username =  $_POST['cb_'.$i];
						$query = $con->prepare("SELECT email FROM pending_registrations WHERE username = ?;");
						$query->bind_param("s", $username);
						$query->execute();
						$email = mysqli_fetch_array($query->get_result())[0];
						
						$query = $con->prepare("DELETE FROM pending_registrations WHERE username = ?;");
						$query->bind_param("s", $username);
						if(!$query->execute()) {
							error_log("Failed to delete pending registration: " . $con->error);
							echo error_without_field("ERROR: Couldn't delete values. Please check logs.");
						}

						// Free the ID back to 'unused' in the pool
						$query = $con->prepare("UPDATE id_pool SET status = 'unused' WHERE id = ?;");
						$query->bind_param("s", $username);
						$query->execute();

						$requests++;
						
						$to = $email;
						$subject = "Library membership rejected";
						$message = "Your membership has been rejected by the library. Please contact a librarian for further information.";
						if(!sendEmail($to, $subject, $message)) {
							error_log("Email delivery failed for rejected member: " . $username);
						}
					}
				}
				if($requests > 0)
					echo success("Successfully deleted ".$requests." requests");
				else
					echo error_without_field("No registration selected");
			}
		?>
	</body>
</html>