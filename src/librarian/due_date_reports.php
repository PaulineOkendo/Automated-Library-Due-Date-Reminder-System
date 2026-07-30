<?php
session_start();
require_once '../db_connect.php';

/*
|--------------------------------------------------------------------------
| Summary Statistics
|--------------------------------------------------------------------------
*/

// Total currently borrowed
$sql = "SELECT COUNT(*) AS total_borrowed
        FROM book_issue_log
        WHERE return_date IS NULL";

$result = mysqli_query($con, $sql);
$total_borrowed = mysqli_fetch_assoc($result)['total_borrowed'];

// Due today
$sql = "SELECT COUNT(*) AS due_today
        FROM book_issue_log
        WHERE return_date IS NULL
        AND due_date = CURDATE()";

$result = mysqli_query($con, $sql);
$due_today = mysqli_fetch_assoc($result)['due_today'];

// Due within 7 days
$sql = "SELECT COUNT(*) AS due_week
        FROM book_issue_log
        WHERE return_date IS NULL
        AND due_date > CURDATE()
        AND due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)";

$result = mysqli_query($con, $sql);
$due_week = mysqli_fetch_assoc($result)['due_week'];

// Overdue
$sql = "SELECT COUNT(*) AS overdue
        FROM book_issue_log
        WHERE return_date IS NULL
        AND due_date < CURDATE()";

$result = mysqli_query($con, $sql);
$overdue = mysqli_fetch_assoc($result)['overdue'];

// Returned
$sql = "SELECT COUNT(*) AS returned
        FROM book_issue_log
        WHERE return_date IS NOT NULL";

$result = mysqli_query($con, $sql);
$returned = mysqli_fetch_assoc($result)['returned'];


/*
|--------------------------------------------------------------------------
| Detailed Report
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        bil.issue_id,
        bil.member,
        bil.book_isbn,
        b.title,
        bil.issue_date,
        bil.due_date,
        bil.return_date,
        DATEDIFF(bil.due_date, CURDATE()) AS days_left
    FROM book_issue_log bil
    LEFT JOIN book b
        ON bil.book_isbn = b.isbn
    ORDER BY bil.due_date ASC
";

$result = mysqli_query($con, $sql);

if (!$result) {
    die("Error loading report: " . mysqli_error($con));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Due Date Reports</title>

    <link rel="stylesheet" href="home_style.css">

    <style>
        .report-container {
            padding: 25px;
        }

        .report-title {
            margin-bottom: 20px;
        }

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            text-align: center;
        }

        .summary-card h3 {
            margin: 0;
            font-size: 16px;
        }

        .summary-card p {
            font-size: 28px;
            font-weight: bold;
            margin: 10px 0 0;
        }

        .report-actions {
            margin-bottom: 20px;
        }

        .report-actions button {
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-right: 8px;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            background: #ffffff;
        }

        .report-table th,
        .report-table td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }

        .report-table th {
            background: #f2f2f2;
        }

        .status {
            padding: 5px 9px;
            border-radius: 4px;
            font-weight: bold;
        }

        .overdue {
            background: #ffd6d6;
            color: #b00000;
        }

        .due-today {
            background: #fff0c2;
            color: #8a5a00;
        }

        .due-soon {
            background: #dceeff;
            color: #005b96;
        }

        .active {
            background: #e1f5e1;
            color: #187318;
        }

        .returned {
            background: #eeeeee;
            color: #555555;
        }

        @media print {
            .report-actions {
                display: none;
            }
        }

        @media (max-width: 1000px) {
            .summary-cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .summary-cards {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="report-container">

    <h1 class="report-title">Due Date Reports</h1>

    <!-- Summary Cards -->

    <div class="summary-cards">

        <div class="summary-card">
            <h3>Currently Borrowed</h3>
            <p><?php echo $total_borrowed; ?></p>
        </div>

        <div class="summary-card">
            <h3>Due Today</h3>
            <p><?php echo $due_today; ?></p>
        </div>

        <div class="summary-card">
            <h3>Due Within 7 Days</h3>
            <p><?php echo $due_week; ?></p>
        </div>

        <div class="summary-card">
            <h3>Overdue</h3>
            <p><?php echo $overdue; ?></p>
        </div>

        <div class="summary-card">
            <h3>Returned</h3>
            <p><?php echo $returned; ?></p>
        </div>

    </div>


    <!-- Report Actions -->

    <div class="report-actions">

        <button onclick="window.print()">
            Print Report
        </button>

    </div>


    <!-- Detailed Report -->

    <table class="report-table">

        <thead>
            <tr>
                <th>#</th>
                <th>Member</th>
                <th>Book Title</th>
                <th>ISBN</th>
                <th>Issue Date</th>
                <th>Due Date</th>
                <th>Return Date</th>
                <th>Days Left</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>

        <?php

        $counter = 1;

        while ($row = mysqli_fetch_assoc($result)):

            $return_date = $row['return_date'];
            $days_left = $row['days_left'];

            if (!empty($return_date)) {

                $status = "Returned";
                $status_class = "returned";

            } elseif ($days_left < 0) {

                $status = "Overdue";
                $status_class = "overdue";

            } elseif ($days_left == 0) {

                $status = "Due Today";
                $status_class = "due-today";

            } elseif ($days_left <= 7) {

                $status = "Due Soon";
                $status_class = "due-soon";

            } else {

                $status = "Active";
                $status_class = "active";
            }

        ?>

            <tr>

                <td>
                    <?php echo $counter++; ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row['member']); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row['title'] ?? 'Unknown Book'); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row['book_isbn']); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row['issue_date']); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row['due_date']); ?>
                </td>

                <td>
                    <?php
                    echo !empty($return_date)
                        ? htmlspecialchars($return_date)
                        : '-';
                    ?>
                </td>

                <td>
                    <?php
                    if (!empty($return_date)) {
                        echo '-';
                    } else {
                        echo $days_left;
                    }
                    ?>
                </td>

                <td>
                    <span class="status <?php echo $status_class; ?>">
                        <?php echo $status; ?>
                    </span>
                </td>

            </tr>

        <?php endwhile; ?>

        </tbody>

    </table>

</div>

</body>
</html>