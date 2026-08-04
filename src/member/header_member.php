<?php
// Get unread notification count
$query = $con->prepare("SELECT COUNT(*) AS total FROM notifications WHERE username = ? AND is_read = 0");
$query->bind_param("s", $_SESSION['username']);
$query->execute();
$result = $query->get_result();
$row = $result->fetch_assoc();
$unread = (int)$row['total'];
// TEMPORARY DEBUG
echo "<div style='position:fixed; top:5px; left:5px; padding:5px;z-index:9999'> Unread = $unread </div>";

// Get latest notifications
$query = $con->prepare("SELECT * FROM notifications WHERE username = ? ORDER BY created_at DESC LIMIT 10");
$query->bind_param("s", $_SESSION['username']);
$query->execute();
$notifications = $query->get_result();
?>

<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="../css/theme.css" />
    <link rel="stylesheet" type="text/css" href="css/header_member_style.css" />
</head>

<body>

<header class="nav">
    <div class="nav-inner">

        <!-- Logo -->
        <div id="cd-logo">
            <a href="../" class="nav-logo">
                <img src="img/ic_logo.svg" alt="Logo" />
                <span class="wordmark">SMART <span class="gold-letter">LIBRARY</span></span>
            </a>
        </div>

        <!-- User + Notification -->
        <div class="dropdown">
            <button id="notificationBell" class="dropbtn">
                <span class="user-name">
                    <?php echo htmlspecialchars($_SESSION['username']); ?>
                    <span class="role-badge"><?php echo htmlspecialchars($_SESSION['role'] ?? 'Member'); ?></span>
                </span>
                <span class="bell-area">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                    </svg>
                    <?php if($unread > 0){ ?>
                        <span class="badge">
                            <?php echo $unread; ?>
                        </span>
                    <?php } ?>
                </span>
            </button>

            <div class="dropdown-content">
                <a href="my_books.php">My Books</a>
                <hr>
                <?php
                if($notifications->num_rows == 0){
                    echo "<a>No notifications</a>";
                }else{
                    while($row = $notifications->fetch_assoc()){
                        $style = "";
                        if($row['is_read'] == 0){
                            $style = "font-weight:bold;background:#f4f4f4;";
                        }
                        echo "<a style='$style'>";
                        echo "<strong>".htmlspecialchars($row['notification_type'])."</strong><br>";
                        echo htmlspecialchars($row['message'])."<br>";
                        echo "<small>".$row['created_at']."</small>";
                        echo "</a>";
                    }
                }
                ?>
                <hr>
                <a href="../logout.php">Logout</a>
            </div>
        </div>
    </div>
</header>

<script>
document.getElementById("notificationBell").addEventListener("click", function(){
    fetch("mark_notifications_read.php")
    .then(response => response.text())
    .then(data => {
        const badge = document.querySelector(".badge");
        if(badge){
            badge.style.display = "none";
        }
    });
});
</script>

</body>
</html>
