<?php
include("../db_connect.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrowing History</title>
    <link rel="stylesheet" href="../css/theme.css">
    <style>
        .report-wrap { max-width: 1200px; margin: 2em auto; padding: 0 16px; }
        .report-wrap h2 { color: var(--navy, #1B2A4A); font-family: var(--font-heading, Merriweather, serif); }
        .report-wrap table { border-collapse: collapse; width: 100%; background: var(--white, #fff); border-radius: 8px; overflow: hidden; box-shadow: var(--shadow-sm, 0 1px 3px rgba(27,42,74,0.12)); }
        .report-wrap th { background: var(--navy, #1B2A4A); color: var(--on-dark, #F5F0E6); padding: 12px 16px; text-align: left; font-family: var(--font-heading, Merriweather, serif); font-weight: 600; }
        .report-wrap td { padding: 10px 16px; border-top: 1px solid var(--cream-dark, #ECE4D3); font-size: 14px; }
        .report-wrap tr:nth-child(even) { background: var(--cream, #F5F0E6); }
        .status-borrowed { color: var(--navy, #1B2A4A); font-weight: bold; }
        .status-returned { color: var(--success, #1E7A3C); font-weight: bold; }
        .status-overdue { color: var(--maroon, #7A2E2E); font-weight: bold; }
    </style>
</head>
<body>
<div class="report-wrap">
<?php

$sql = "
SELECT DISTINCT
    l.issue_id,
    l.member,
    l.book_isbn,
    b.title,
    b.author,
    b.category,
    l.issue_date,
    l.due_date,
    l.return_date,

    CASE
        WHEN l.return_date IS NOT NULL THEN 'Returned'
        WHEN CURDATE() > l.due_date THEN 'Overdue'
        ELSE 'Borrowed'
    END AS status

FROM book_issue_log l
INNER JOIN book b
ON l.book_isbn = b.isbn

ORDER BY l.issue_date DESC";

$result = mysqli_query($con, $sql);

?>
<h2>Borrowing History</h2>
<hr>
<table class="table table-bordered table-striped">

<thead>

<tr>

<th>Issue ID</th>
<th>Member</th>
<th>ISBN</th>
<th>Book Title</th>
<th>Author</th>
<th>Category</th>
<th>Issue Date</th>
<th>Due Date</th>
<th>Return Date</th>
<th>Status</th>

</tr>

</thead>

<tbody>

<?php

while($row=mysqli_fetch_assoc($result))
{

?>

<tr>

<td><?php echo $row['issue_id']; ?></td>

<td><?php echo $row['member']; ?></td>

<td><?php echo $row['book_isbn']; ?></td>

<td><?php echo $row['title']; ?></td>

<td><?php echo $row['author']; ?></td>

<td><?php echo $row['category']; ?></td>

<td><?php echo $row['issue_date']; ?></td>

<td><?php echo $row['due_date']; ?></td>

<td>

<?php

echo ($row['return_date'] != NULL) ? $row['return_date'] : "-";

?>

</td>

<td>

<?php

if($row['status']=="Borrowed")
{
    echo "<span class='status-borrowed'>Borrowed</span>";
}
elseif($row['status']=="Returned")
{
    echo "<span class='status-returned'>Returned</span>";
}
else
{
    echo "<span class='status-overdue'>Overdue</span>";
}

?>

</td>

</tr>

<?php

}

?>

</tbody>

</table>
</div>
</body>
</html>
