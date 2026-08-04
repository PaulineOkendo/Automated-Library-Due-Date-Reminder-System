<?php
	require "../db_connect.php";
	require "verify_librarian.php";
	require "header_librarian.php";
	require "../send_email.php"; // Include the new email helper
?>

<html>
<head>
		<title>Reminders for today</title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<link rel="stylesheet" type="text/css" href="../css/theme.css" />
	</head>
	<body>
	
	<?php
		$query = "CALL generate_due_list();";
		$reminders = [];
		$result = mysqli_query($con, $query);

		if ($result) {
			while ($row = mysqli_fetch_assoc($result)) {
				$reminders[] = $row;
			}
			mysqli_free_result($result);
		}

		// Clear the connection state for the procedure to prevent "Commands out of sync" errors.
		while (mysqli_more_results($con) && mysqli_next_result($con));

		if(count($reminders) > 0)
		{
			$successfulEmails = 0;
			$subject = "Return your book today";

			// Prepare the update statement once outside the loop for better performance
			$updateQuery = $con->prepare("UPDATE book_issue_log SET last_reminded = CURRENT_DATE WHERE issue_id = ?;");
		
			foreach ($reminders as $row) {
				// Defensive check: Ensure the database returned the expected alias
				if (!isset($row['days_left'])) {
					$availableKeys = implode(', ', array_keys($row));
					echo "<p align='center' style='color:red;'>Error: Column 'days_left' not found. Available columns: [$availableKeys]. Please re-run the SQL stored procedure update in PHPMyAdmin.</p>";
					break; 
				}

				$issue_id = $row['issue_id'];
				$to = isset($row['email']) ? $row['email'] : '';
				$isbn = $row['isbn'];
				$title = $row['title'];
				$daysLeft = $row['days_left'];
				
				if ($daysLeft == 0) {
					$message = "This is a reminder that the book '$title' (ISBN: $isbn) is due TODAY. Please return it to avoid penalties.";
				} elseif ($daysLeft < 0) {
					$message = "URGENT: The book '$title' (ISBN: $isbn) is " . abs($daysLeft) . " day(s) OVERDUE. Please return it immediately to avoid further penalties.";
				} else {
					$message = "This is a reminder that the book '$title' (ISBN: $isbn) is due in $daysLeft days.";
				}

				if(sendEmail($to, $subject, $message))
				{
					// Update immediately after success to prevent duplicate reminders if the script crashes later
					$updateQuery->bind_param("i", $issue_id);
					$updateQuery->execute();
					$successfulEmails++;
				}
			}

			if($successfulEmails > 0)
				echo "<h2 align='center'>Successfully notified ".$successfulEmails." members</h2>";
			else
				echo "ERROR: Couldn't notify any member.";
		}
		else
			echo "<h2 align='center'>No reminders pending</h2>";
	?>
	</body>
</html>