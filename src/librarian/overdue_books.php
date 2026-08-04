<?php
	require "../db_connect.php";
	require "verify_librarian.php";
	require "header_librarian.php";
?>

<html>
	<head>
		<title>Overdue Books Dashboard</title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<link rel="stylesheet" type="text/css" href="../css/theme.css" />
		<style>
			.overdue-wrap { max-width: 1100px; margin: 2em auto; padding: 0 16px; }
			.overdue-wrap h2 { color: var(--navy, #1B2A4A); text-align: center; font-family: var(--font-heading, Merriweather, serif); }
			.overdue-wrap table { border-collapse: collapse; background: var(--white, #fff); width: 100%; border-radius: 8px; overflow: hidden; box-shadow: var(--shadow-sm, 0 1px 3px rgba(27,42,74,0.12)); }
			.overdue-wrap th { background: var(--navy, #1B2A4A); color: var(--on-dark, #F5F0E6); padding: 14px 16px; font-family: var(--font-heading, Merriweather, serif); font-weight: 600; }
			.overdue-wrap td { padding: 12px 16px; border-top: 1px solid var(--cream-dark, #ECE4D3); color: var(--ink, #2B2B2B); }
			.overdue-wrap tr:nth-child(even) { background: var(--cream, #F5F0E6); }
			.days-overdue { color: var(--maroon, #7A2E2E); font-weight: bold; }
		</style>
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