<?php
	require "../db_connect.php";
	require "../message_display.php";
	require "../notifications_helper.php";
	require "verify_librarian.php";
	require "../send_email.php";
	require "header_librarian.php";
?>

<html>
	<head>
		<title>Manage Book Returns</title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<link rel="stylesheet" type="text/css" href="../css/theme.css" />
		<link rel="stylesheet" type="text/css" href="../css/custom_checkbox_style.css" />
		<link rel="stylesheet" type="text/css" href="css/book_returns_style.css" />
	</head>
	<body>
		<?php
			$memberName = $con->prepare("SELECT name FROM member WHERE username = ? LIMIT 1");
			$fetchName = function($username) use ($con, $memberName) {
				$memberName->bind_param("s", $username);
				$memberName->execute();
				$res = $memberName->get_result();
				return $res->num_rows ? $res->fetch_assoc()['name'] : $username;
			};

			// ---- 1. Currently borrowed books (not yet returned) ----
			$query = $con->prepare("SELECT l.issue_id, l.member, l.book_isbn, b.title, b.author, b.category, l.issue_date, l.due_date
									FROM book_issue_log l
									JOIN book b ON l.book_isbn = b.isbn
									WHERE l.return_date IS NULL
									ORDER BY l.due_date ASC, l.issue_date ASC");
			$query->execute();
			$borrowed = $query->get_result();
			$borrowedRows = mysqli_num_rows($borrowed);

			if($borrowedRows == 0)
				echo "<div class='cd-form'><legend>Currently Borrowed</legend><h2 align='center'>No books currently borrowed</h2></div>";
			else
			{
				echo "<form class='cd-form' method='POST' action='#'>";
				echo "<legend>Currently Borrowed Books</legend>";
				echo "<div class='error-message' id='error-message'>
						<p id='error'></p>
					</div>";
				echo "<div class='success-message' id='success-message'>
						<p id='success'></p>
					</div>";
				echo "<table width='100%' cellpadding=10 cellspacing=10>
						<tr>
							<th></th>
							<th>Member<hr></th>
							<th>ISBN<hr></th>
							<th>Title<hr></th>
							<th>Author<hr></th>
							<th>Category<hr></th>
							<th>Issue Date<hr></th>
							<th>Due Date<hr></th>
						</tr>";
				$i = 0;
				while($row = $borrowed->fetch_assoc())
				{
					echo "<tr>";
					echo "<td>
							<label class='control control--checkbox'>
								<input type='checkbox' name='ret_".$i."' value='".$row['issue_id']."' />
								<div class='control__indicator'></div>
							</label>
						</td>";
					echo "<td>".htmlspecialchars($row['member'])."<br><small>".htmlspecialchars($fetchName($row['member']))."</small></td>";
					echo "<td>".htmlspecialchars($row['book_isbn'])."</td>";
					echo "<td>".htmlspecialchars($row['title'])."</td>";
					echo "<td>".htmlspecialchars($row['author'])."</td>";
					echo "<td>".htmlspecialchars($row['category'])."</td>";
					echo "<td>".htmlspecialchars($row['issue_date'])."</td>";
					echo "<td>".htmlspecialchars($row['due_date'])."</td>";
					echo "</tr>";
					$i++;
				}
				echo "</table><br />";
				echo "<input type='submit' name='l_return' value='Mark selected as returned' />";
				echo "</form>";
			}

			// ---- 2. Previously returned books ----
			$query = $con->prepare("SELECT l.member, l.book_isbn, b.title, b.author, b.category, l.issue_date, l.due_date, l.return_date
									FROM book_issue_log l
									JOIN book b ON l.book_isbn = b.isbn
									WHERE l.return_date IS NOT NULL
									ORDER BY l.return_date DESC, l.issue_date DESC");
			$query->execute();
			$returned = $query->get_result();

			if(mysqli_num_rows($returned) == 0)
				echo "<div class='cd-form returned-section'><legend>Returned Books</legend><h2 align='center'>No returned books yet</h2></div>";
			else
			{
				echo "<div class='cd-form returned-section'>";
				echo "<legend>Returned Books</legend>";
				echo "<table width='100%' cellpadding=10 cellspacing=10>
						<tr>
							<th>Member<hr></th>
							<th>ISBN<hr></th>
							<th>Title<hr></th>
							<th>Author<hr></th>
							<th>Category<hr></th>
							<th>Issue Date<hr></th>
							<th>Due Date<hr></th>
							<th>Returned On<hr></th>
						</tr>";
				while($row = $returned->fetch_assoc())
				{
					echo "<tr>";
					echo "<td>".htmlspecialchars($row['member'])."<br><small>".htmlspecialchars($fetchName($row['member']))."</small></td>";
					echo "<td>".htmlspecialchars($row['book_isbn'])."</td>";
					echo "<td>".htmlspecialchars($row['title'])."</td>";
					echo "<td>".htmlspecialchars($row['author'])."</td>";
					echo "<td>".htmlspecialchars($row['category'])."</td>";
					echo "<td>".htmlspecialchars($row['issue_date'])."</td>";
					echo "<td>".htmlspecialchars($row['due_date'])."</td>";
					echo "<td>".htmlspecialchars($row['return_date'])."</td>";
					echo "</tr>";
				}
				echo "</table>";
				echo "</div>";
			}

			// ---- 3. Process returns ----
			if(isset($_POST['l_return']))
			{
				$returnedCount = 0;
				for($i = 0; $i < $borrowedRows; $i++)
				{
					if(isset($_POST['ret_'.$i]))
					{
						$issueId = $_POST['ret_'.$i];

						// Fetch issue details before updating
						$query = $con->prepare("SELECT l.member, l.book_isbn, b.title
												FROM book_issue_log l
												JOIN book b ON l.book_isbn = b.isbn
												WHERE l.issue_id = ? AND l.return_date IS NULL LIMIT 1");
						$query->bind_param("d", $issueId);
						$query->execute();
						$issueRes = $query->get_result();

						if($issueRes->num_rows != 1)
							continue; // Already returned / invalid — skip

						$issueRow = $issueRes->fetch_assoc();
						$member = $issueRow['member'];
						$isbn   = $issueRow['book_isbn'];
						$title  = $issueRow['title'];

						// Mark as returned
						$update = $con->prepare("UPDATE book_issue_log SET return_date = CURDATE() WHERE issue_id = ? AND return_date IS NULL");
						$update->bind_param("d", $issueId);
						if(!$update->execute())
						{
							error_log("Failed to process return for issue_id {$issueId}: " . $con->error);
							echo error_without_field("ERROR: Couldn't process returns. Please check logs.");
							continue;
						}

						// Restore a copy to the shelf
						$copies = $con->prepare("UPDATE book SET copies = copies + 1 WHERE isbn = ?");
						$copies->bind_param("s", $isbn);
						$copies->execute();

						// Notify the borrower (in-app + email)
						$message = "Your return for '".$title."' (ISBN: ".$isbn.") has been received. The book was returned successfully on ".date("Y-m-d").". Thank you!";
						addNotification($con, $member, $message, "Book Return");

						$emailQuery = $con->prepare("SELECT email FROM member WHERE username = ?");
						$emailQuery->bind_param("s", $member);
						$emailQuery->execute();
						$emailRes = $emailQuery->get_result();
						if($emailRes->num_rows == 1)
						{
							$to = $emailRes->fetch_assoc()['email'];
							if(!empty($to) && !sendEmail($to, "Book returned successfully", $message))
								error_log("Email delivery failed for returned book to: " . $to);
						}

						$returnedCount++;
					}
				}

				if($returnedCount > 0)
					echo success("Successfully processed ".$returnedCount." return(s). The borrower has been notified.");
				else
					echo error_without_field("No borrowed books selected");
			}
		?>
	</body>
</html>

