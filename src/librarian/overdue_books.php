<?php
	require "../db_connect.php";
	require "verify_librarian.php";
	require "header_librarian.php";
?>

<html>
	<head>
		<title>Overdue Books Dashboard</title>
		<link rel="stylesheet" type="text/css" href="../css/global_styles.css" />
	</head>
	<body>
		<h2 align="center">Overdue Books</h2>
		<?php
			$query = "SELECT I.member, M.email, B.title, I.due_date, DATEDIFF(CURRENT_DATE, I.due_date) AS days_overdue 
					  FROM book_issue_log I 
					  JOIN member M ON I.member = M.username 
					  JOIN book B ON I.book_isbn = B.isbn 
					  WHERE I.due_date < CURRENT_DATE
					  AND I.return_date IS NULL 
					  ORDER BY days_overdue DESC";
			$result = mysqli_query($con, $query);
			
			if(mysqli_num_rows($result) > 0)
			{
				echo "<table width='90%' align='center' cellpadding=10 cellspacing=10 style='border-collapse: collapse;'>
						<tr style='background: #343642; color: white;'>
							<th>Member</th>
							<th>Email</th>
							<th>Book Title</th>
							<th>Due Date</th>
							<th>Days Overdue</th>
						</tr>";
				while($row = mysqli_fetch_array($result))
				{
					echo "<tr>";
					echo "<td align='center'>".$row['member']."</td>";
					echo "<td align='center'>".$row['email']."</td>";
					echo "<td align='center'>".$row['title']."</td>";
					echo "<td align='center'>".$row['due_date']."</td>";
					echo "<td align='center' style='color: red; font-weight: bold;'>".$row['days_overdue']."</td>";
					echo "</tr>";
				}
				echo "</table>";
			}
			else
			{
				echo "<h3 align='center'>No books are currently overdue.</h3>";
			}
		?>
		<div style="text-align: center; margin-top: 20px;">
			<a href="home.php"><input type="button" value="Back to Home" /></a>
		</div>
	</body>
</html>