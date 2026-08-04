<?php
	require "db_connect.php";
	require "header.php";
	session_start();
	
	if(empty($_SESSION['type']));
	else if(strcmp($_SESSION['type'], "librarian") == 0)
		header("Location: librarian/home.php");
	else if(strcmp($_SESSION['type'], "member") == 0)
		header("Location: member/home.php");
?>

<!DOCTYPE html>
<html>
<head>
		<title>Smart Library</title>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<link rel="stylesheet" type="text/css" href="css/theme.css" />
		<link rel="stylesheet" type="text/css" href="css/index_style.css" />
	</head>
	<body>

		<!-- HERO -->
		<section class="hero">
			<div class="hero-inner">
				<div>
					<h1>Welcome to the <span class="gold">Smart Library</span></h1>
					<p class="tagline">
						Your gateway to a world of knowledge. Browse the catalog, reserve
						books, and manage your borrowing — all in one scholarly space.
					</p>
					<div class="hero-cta">
						<a href="member/register.php" class="btn btn--gold">Sign Up</a>
						<a href="member/" class="btn btn--ghost-light">Log In</a>
						<a href="librarian/" class="btn btn--ghost-light">Librarian Portal</a>
					</div>
				</div>

				<!-- Open book SVG motif (no stock photo) -->
				<div class="hero-art">
					<svg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Open book illustration">
						<defs>
							<linearGradient id="bookNavy" x1="0" y1="0" x2="1" y2="1">
								<stop offset="0%" stop-color="#2A3F6B"/>
								<stop offset="100%" stop-color="#1B2A4A"/>
							</linearGradient>
						</defs>
						<!-- spine -->
						<rect x="96" y="34" width="8" height="132" rx="3" fill="#C9A227"/>
						<!-- left page -->
						<path d="M96 36 C72 30 44 34 20 44 L22 162 C46 150 72 148 96 154 Z" fill="#F5F0E6" stroke="#C9A227" stroke-width="2"/>
						<!-- right page -->
						<path d="M104 36 C128 30 156 34 180 44 L178 162 C154 150 128 148 104 154 Z" fill="#F5F0E6" stroke="#C9A227" stroke-width="2"/>
						<!-- text lines left -->
						<g stroke="#8B5E3C" stroke-width="3" stroke-linecap="round" opacity="0.6">
							<line x1="34" y1="64" x2="80" y2="60"/>
							<line x1="34" y1="80" x2="84" y2="76"/>
							<line x1="34" y1="96" x2="78" y2="92"/>
							<line x1="34" y1="112" x2="82" y2="108"/>
							<line x1="34" y1="128" x2="70" y2="124"/>
						</g>
						<!-- text lines right -->
						<g stroke="#8B5E3C" stroke-width="3" stroke-linecap="round" opacity="0.6">
							<line x1="120" y1="60" x2="166" y2="64"/>
							<line x1="116" y1="76" x2="166" y2="80"/>
							<line x1="122" y1="92" x2="166" y2="96"/>
							<line x1="118" y1="108" x2="166" y2="112"/>
							<line x1="130" y1="124" x2="166" y2="128"/>
						</g>
						<!-- base line -->
						<line x1="18" y1="168" x2="182" y2="168" stroke="#C9A227" stroke-width="2" stroke-linecap="round"/>
					</svg>
				</div>
			</div>
		</section>

		<!-- FEATURES -->
		<section class="section section--cream">
			<div class="container">
				<div class="section-head">
					<span class="eyebrow">Features</span>
					<h2>Everything you need, under one roof</h2>
				</div>
				<div class="feature-grid">
					<div class="feature-card">
						<div class="feature-icon">
							<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
								<path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
							</svg>
						</div>
						<h3>Browse the Catalog</h3>
						<p>Explore the full collection by title, author, and category.</p>
					</div>
					<div class="feature-card">
						<div class="feature-icon">
							<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<circle cx="12" cy="12" r="10"/>
								<polyline points="12 6 12 12 16 14"/>
							</svg>
						</div>
						<h3>Reserve Books</h3>
						<p>Request books online and track your borrowing limit with ease.</p>
					</div>
					<div class="feature-card">
						<div class="feature-icon">
							<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
								<circle cx="9" cy="7" r="4"/>
								<path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
								<path d="M16 3.13a4 4 0 0 1 0 7.75"/>
							</svg>
						</div>
						<h3>Student &amp; Lecturer Portals</h3>
						<p>Dedicated member access with notifications and due-date reminders.</p>
					</div>
				</div>
			</div>
		</section>

					<!-- Librarian CTA strip -->
					<section class="section section--white">
						<div class="container">
							<div class="section-head">
								<span class="eyebrow">For Staff</span>
								<h2>Librarian dashboard</h2>
								<p style="color: var(--ink-light); max-width: 60ch; margin: 0 auto var(--space-4);">
									Approve registrations, grant book requests, manage the collection,
									and run due-date reports — all from the librarian portal.
								</p>
								<div class="hero-cta" style="justify-content: center;">
									<a href="librarian/" class="btn btn--secondary">Open Librarian Portal</a>
								</div>
							</div>
						</div>
					</section>

		<!-- FOOTER -->
		<footer class="footer">
			<div class="container">
				<div class="footer-grid">
					<div class="footer-col">
						<h3>Smart Library</h3>
						<p>Fostering a love of learning with a modern, accessible library
						experience for students and lecturers.</p>
					</div>
					<div class="footer-col">
						<h3>Library Hours</h3>
						<ul>
							<li><a href="#">Mon–Fri: 7:00 AM – 9:00 PM</a></li>
							<li><a href="#">Saturday: 8:00 AM – 6:00 PM</a></li>
							<li><a href="#">Sunday: Closed</a></li>
						</ul>
					</div>
					<div class="footer-col">
						<h3>Contact</h3>
						<ul>
							<li><a href="#">+254 712 345 678</a></li>
							<li><a href="#">library@university.ac.ke</a></li>
							<li><a href="#">Main Campus, Learning Resource Centre</a></li>
						</ul>
					</div>
					<div class="footer-col">
						<h3>Quick Links</h3>
						<ul>
							<li><a href="member/register.php">Member Sign Up</a></li>
							<li><a href="member/">Member Login</a></li>
							<li><a href="librarian/">Librarian Login</a></li>
						</ul>
					</div>
				</div>
				<div class="footer-bottom">
					&copy; <?php echo date("Y"); ?> Smart Library. All rights reserved.
				</div>
			</div>
		</footer>

	</body>
</html>
