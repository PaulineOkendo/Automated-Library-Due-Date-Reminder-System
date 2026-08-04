<?php
	require "../db_connect.php";
	require "../message_display.php";
	require "verify_member.php";
	require "header_member.php";
	require "../notifications_helper.php";
?>

<html>
	<head>
		<title>My books</title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<link rel="stylesheet" type="text/css" href="../css/theme.css">
		<link rel="stylesheet" type="text/css" href="../css/custom_checkbox_style.css">
		<link rel="stylesheet" type="text/css" href="css/my_books_style.css">
	</head>
	<body>
	
		<?php
			$query = $con->prepare("SELECT book_isbn FROM book_issue_log WHERE member = ? AND return_date IS NULL;");
			$query->bind_param("s", $_SESSION['username']);
			$query->execute();
			$result = $query->get_result();
			$rows = mysqli_num_rows($result);
			if($rows == 0)
				echo "<h2 align='center'>No books currently issued</h2>";
			else
			{
				echo "<form class='cd-form' method='POST' action='#'>";
				echo "<legend>My books</legend>";
				echo "<div class='success-message' id='success-message'>
						<p id='success'></p>
					</div>";
				echo "<div class='error-message' id='error-message'>
						<p id='error'></p>
					</div>";
				echo"<table width='100%' cellpadding='10' cellspacing='10'>
						<tr>
							<th></th>
							<th>ISBN<hr></th>
							<th>Title<hr></th>
							<th>Author<hr></th>
							<th>Category<hr></th>
							<th>Due Date<hr></th>
						</tr>";
				for($i=0; $i<$rows; $i++)
				{
					$isbn = mysqli_fetch_array($result)[0];
					if($isbn != NULL)
					{
						$query = $con->prepare("SELECT title, author, category FROM book WHERE isbn = ?;");
						$query->bind_param("s", $isbn);
						$query->execute();
						$innerRow = mysqli_fetch_array($query->get_result());
						echo "<tr>
								<td>
									<label class='control control--checkbox'>
										<input type='checkbox' name='cb_book".$i."' value='".$isbn."'>
										<div class='control__indicator'></div>
									</label>
								</td>";
						echo "<td>".$isbn."</td>";
						for($j=0; $j<3; $j++)
							echo "<td>".$innerRow[$j]."</td>";
						$query = $con->prepare("SELECT due_date FROM book_issue_log WHERE member = ? AND book_isbn = ? AND return_date IS NULL;");
						$query->bind_param("ss", $_SESSION['username'], $isbn);
						$query->execute();
						echo "<td>".mysqli_fetch_array($query->get_result())[0]."</td>";
						echo "</tr>";
					}
				}
				echo "</table><br />";
				echo "<input type='submit' name='b_return' value='Return selected books' />";
				echo "</form>";
			}

			// Previously returned books
			$query = $con->prepare("SELECT l.book_isbn, b.title, b.author, b.category, l.issue_date, l.due_date, l.return_date FROM book_issue_log l JOIN book b ON l.book_isbn = b.isbn WHERE l.member = ? AND l.return_date IS NOT NULL ORDER BY l.return_date DESC");
			$query->bind_param("s", $_SESSION['username']);
			$query->execute();
			$retResult = $query->get_result();
			if(mysqli_num_rows($retResult) == 0)
				echo "<h2 align='center'>No returned books yet</h2>";
			else
			{
				echo "<div class='cd-form returned-section'>";
				echo "<legend>Previously Returned Books</legend>";
				echo "<table width='100%' cellpadding='10' cellspacing='10'>
						<tr>
							<th>ISBN<hr></th>
							<th>Title<hr></th>
							<th>Author<hr></th>
							<th>Category<hr></th>
							<th>Due Date<hr></th>
							<th>Returned On<hr></th>
						</tr>";
				while($retRow = mysqli_fetch_array($retResult))
				{
					echo "<tr>";
					echo "<td>".htmlspecialchars($retRow[0])."</td>";
					echo "<td>".htmlspecialchars($retRow[1])."</td>";
					echo "<td>".htmlspecialchars($retRow[2])."</td>";
					echo "<td>".htmlspecialchars($retRow[3])."</td>";
					echo "<td>".htmlspecialchars($retRow[5])."</td>";
					echo "<td>".htmlspecialchars($retRow[6])."</td>";
					echo "</tr>";
				}
				echo "</table>";
				echo "</div>";
			}
			
			if(isset($_POST['b_return']))
			{
				$books = 0;
				for($i=0; $i<$rows; $i++)
				{
					if(isset($_POST['cb_book'.$i]))
					{
						$isbn_selected = $_POST['cb_book'.$i];
						
						$query = $con->prepare("UPDATE book_issue_log SET return_date = CURDATE() WHERE member = ? AND book_isbn = ? AND return_date IS NULL");
						$query->bind_param("ss", $_SESSION['username'], $isbn_selected);
						if(!$query->execute())
						{
							error_log("Failed to return book: " . $con->error);
							echo error_without_field("ERROR: Couldn't return the books. Please check logs.");
							continue;
						}
						
						// Remove old Book Request notification
						$query = $con->prepare("DELETE FROM notifications WHERE username = ? AND notification_type = 'Book Request'");
						$query->bind_param("s", $_SESSION['username']);
						$query->execute();
						
						// Add return notification
						addNotification($con, $_SESSION['username'], "You have successfully returned your borrowed Book.", "Book Return");
						
						$books++;
					}
				}
				if($books > 0)
				{
					echo success("Successfully returned selected book(s).");
				}
				else
					echo error_without_field("Please select a book to return");
			}
		?>
		
	</body>
</html>