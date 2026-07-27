<html>
<head>
    <link rel="stylesheet" type="text/css" href="http://fonts.googleapis.com/css?family=Open+Sans:400,300,700">
    <link rel="stylesheet" type="text/css" href="css/header_member_style.css" />
</head>

<body>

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

// Get member balance
$query = $con->prepare("SELECT balance FROM member WHERE username = ?");
$query->bind_param("s", $_SESSION['username']);
$query->execute();
$balance = (int)$query->get_result()->fetch_array()[0];
?>

<header>

    <!-- Logo -->
    <div id="cd-logo">
        <a href="../">
            <img src="img/ic_logo.svg" alt="Logo" />
            <p>LIBRARY</p>
        </a>
    </div>

    <!-- User + Notification -->
    <div class="dropdown" style="float:right; margin-top:15px; margin-right:20px;">

        <button id="notificationBell" class="dropbtn">

            <span class="user-name">
                <?php echo $_SESSION['username']; ?>
            </span>

            <span class="bell-area">
                🔔

                <?php if($unread > 0){ ?>
                    <span class="badge">
                        <?php echo $unread; ?>
                    </span>
                <?php } ?>

            </span>

        </button>

        <div class="dropdown-content" style="width:350px; max-height:350px; overflow-y:auto;">

            <a>
                <?php echo "Balance: $".$balance; ?>
            </a>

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