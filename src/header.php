<?php
	// Theme fonts + shared nav. Session is started by the including page.
	// Compute an absolute-from-root base for nav links so the shared header
	// works regardless of which subfolder includes it (src/, src/member/, src/librarian/).
	$self = isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : '';
	if (preg_match('#^(.*/src)(?:/.*)?$#', $self, $m)) {
		$srcBase = $m[1];
	} else {
		$srcBase = '';
	}
?>
<html>
	<head>
		<link rel="preconnect" href="https://fonts.googleapis.com">
		<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
		<link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
	</head>
	<body>
		<nav class="nav">
			<div class="nav-inner">
				<a href="<?php echo $srcBase; ?>/" class="nav-logo">
					<img src="<?php echo $srcBase; ?>/img/ic_logo.svg" alt="Smart Library" />
					<span class="wordmark">SMART <span class="gold-letter">LIBRARY</span></span>
				</a>
				<div class="nav-links">
					<a href="<?php echo $srcBase; ?>/member/">Member</a>
					<a href="<?php echo $srcBase; ?>/librarian/">Librarian</a>
				</div>
			</div>
		</nav>
	</body>
</html>
