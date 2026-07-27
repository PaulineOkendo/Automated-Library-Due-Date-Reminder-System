<?php
session_start();

include("../db_connect.php");

if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}
?>
<?php

// Total Borrowed
$totalBorrowed = mysqli_fetch_assoc(
    mysqli_query($con,
    "SELECT COUNT(*) AS total FROM book_issue_log")
)['total'];

// Currently Borrowed
$currentBorrowed = mysqli_fetch_assoc(
    mysqli_query($con,
    "SELECT COUNT(*) AS total
     FROM book_issue_log
     WHERE return_date IS NULL")
)['total'];

// Returned Books
$returnedBooks = mysqli_fetch_assoc(
    mysqli_query($con,
    "SELECT COUNT(*) AS total
     FROM book_issue_log
     WHERE return_date IS NOT NULL")
)['total'];

// Overdue Books
$overdueBooks = mysqli_fetch_assoc(
    mysqli_query($con,
    "SELECT COUNT(*) AS total
     FROM book_issue_log
     WHERE return_date IS NULL
     AND due_date < CURDATE()")
)['total'];

?>
<!DOCTYPE html>

<html>

<head>

<title>Due Date Reports</title>

<style>

body{

font-family:Arial;

background:#f5f5f5;

}

.cards{

display:flex;

gap:20px;

margin:30px;

}

.card{

background:white;

padding:20px;

width:220px;

border-radius:8px;

box-shadow:0 2px 5px rgba(0,0,0,.2);

text-align:center;

}

.card h2{

margin:0;

color:#0066cc;

}

.card p{

font-size:18px;

}

</style>

</head>

<body>

<h1 align="center">Library Due Date Reports</h1>

<div class="cards">

<div class="card">

<h2><?php echo $totalBorrowed; ?></h2>

<p>Total Borrowed</p>

</div>

<div class="card">

<h2><?php echo $currentBorrowed; ?></h2>

<p>Currently Borrowed</p>

</div>

<div class="card">

<h2><?php echo $returnedBooks; ?></h2>

<p>Returned Books</p>

</div>

<div class="card">

<h2><?php echo $overdueBooks; ?></h2>

<p>Overdue Books</p>

</div>

</div>

</body>

</html>