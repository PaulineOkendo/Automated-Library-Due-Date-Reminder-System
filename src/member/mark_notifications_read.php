<?php
require "../db_connect.php";
require "verify_member.php";

$query = $con->prepare("
    UPDATE notifications
    SET is_read = 1
    WHERE username = ? AND is_read = 0
");

$query->bind_param("s", $_SESSION['username']);
if ($query->execute())
    {
        echo "update rows:" . $query->affected_rows; 
    }
    else
        {
            echo "Error:" . $query->error;
        }

echo "success";
?>