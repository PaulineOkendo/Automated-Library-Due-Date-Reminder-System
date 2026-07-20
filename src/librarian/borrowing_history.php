<?php
include("../db_connect.php");
?>
<?php

$sql = "
SELECT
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
    echo "<span style='color:blue;font-weight:bold;'>Borrowed</span>";
}
elseif($row['status']=="Returned")
{
    echo "<span style='color:green;font-weight:bold;'>Returned</span>";
}
else
{
    echo "<span style='color:red;font-weight:bold;'>Overdue</span>";
}

?>

</td>

</tr>

<?php

}

?>

</tbody>

</table>
