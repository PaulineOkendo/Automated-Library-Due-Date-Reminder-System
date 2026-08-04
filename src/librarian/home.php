<?php
	require "../db_connect.php";
	require "verify_librarian.php";
	require "header_librarian.php";
?>

<html>
	<head>
		<title>Welcome</title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<link rel="stylesheet" type="text/css" href="../css/theme.css" />
		<link rel="stylesheet" type="text/css" href="css/home_style.css" />
	</head>
	<body>
		<div class="dashboard">
			<h1 class="dashboard-title">Librarian Dashboard</h1>
			<p class="dashboard-subtitle">Manage registrations, book requests, and the collection.</p>
			<div id="allTheThings">
				<a href="pending_registrations.php" class="btn btn--primary btn--block">Pending registrations</a>
				<a href="pending_book_requests.php" class="btn btn--primary btn--block">Pending book requests</a>
				<a href="insert_book.php" class="btn btn--secondary btn--block">Add a new book</a>
				<a href="update_copies.php" class="btn btn--secondary btn--block">Update copies of a book</a>
				<a href="due_handler.php" class="btn btn--brown btn--block">Reminders for today</a>
				<a href="overdue_books.php" class="btn btn--brown btn--block">View overdue books</a>
				<a href="borrowing_history.php" class="btn btn--brown btn--block">Borrowing History</a>
				<a href="book_returns.php" class="btn btn--secondary btn--block">Manage Book Returns</a>
				<a href="due_date_reports.php" class="btn btn--brown btn--block">Due Date Reports</a>
			</div>
		</div>
	</body>
</html>
