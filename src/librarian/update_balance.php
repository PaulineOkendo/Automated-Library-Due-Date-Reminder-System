<?php
	require "../db_connect.php";
	require "../message_display.php";
	require "verify_librarian.php";
	require "header_librarian.php";
?>

<html>
<head>
		<title>Update Balance</title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<link rel="stylesheet" type="text/css" href="../css/theme.css" />
		<link rel="stylesheet" type="text/css" href="../css/form_styles.css" />
	</head>
	<body>
		<div class="cd-form">
			<legend>Notice</legend>
			<p style="text-align: center; padding: 20px;">
				<strong>Balance tracking has been disabled.</strong><br>
				Members can request books directly up to their borrowing limit.
			</p>
		</div>
	</body>
</html>