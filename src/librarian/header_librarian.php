<?php
	// Assumes theme.css is included by the parent page.
?>
<html>
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<link rel="preconnect" href="https://fonts.googleapis.com">
		<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
		<link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
		<link rel="stylesheet" type="text/css" href="../css/theme.css" />
		<link rel="stylesheet" type="text/css" href="css/header_librarian_style.css" />
	</head>
	<body>
		<header class="nav">
			<div class="nav-inner">
				<div id="cd-logo">
					<a href="../" class="nav-logo">
						<img src="img/ic_logo.svg" alt="Logo" />
						<span class="wordmark">SMART <span class="gold-letter">LIBRARY</span></span>
					</a>
				</div>

				<div class="dropdown">
					<button class="dropbtn" aria-haspopup="true" aria-expanded="false">
						<svg class="dropbtn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<circle cx="12" cy="8" r="4"/>
							<path d="M4 21v-1a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v1"/>
						</svg>
						<span id="librarian-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
						<svg class="dropbtn-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<polyline points="6 9 12 15 18 9"/>
						</svg>
					</button>
					<div class="dropdown-content" role="menu">
						<div class="dropdown-user-info">
							<span class="user-role">Librarian Account</span>
						</div>
						<div class="dropdown-divider"></div>
						<a href="../logout.php" class="logout-link" role="menuitem">
							<svg class="logout-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
								<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
								<polyline points="16 17 21 12 16 7"/>
								<line x1="21" y1="12" x2="10" y2="12"/>
							</svg>
							<span>Logout</span>
						</a>
					</div>
				</div>
			</div>
		</header>
	</body>
</html>
