<?php
    require "../db_connect.php";
    require "../message_display.php";
    require "../notifications_helper.php";
    require "verify_member.php";
    require "header_member.php";
?>

<html>
    <head>
        <title>Welcome</title>
        <link rel="stylesheet" type="text/css" href="../css/global_styles.css">
        <link rel="stylesheet" type="text/css" href="css/home_style.css">
        <link rel="stylesheet" type="text/css" href="../css/custom_radio_button_style.css">
    </head>
    <body>
        <?php
            $query = $con->prepare("SELECT * FROM book ORDER BY title");
            $query->execute();
            $result = $query->get_result();

            if (!$result)
                die("ERROR: Couldn't fetch books");

            $rows = mysqli_num_rows($result);

            if ($rows == 0) {
                echo "<h2 align='center'>No books available</h2>";
            } else {
                echo "<form class='cd-form' method='POST' action='#'>";
                echo "<legend>Available books</legend>";
                echo "<div class='error-message' id='error-message'>
                        <p id='error'></p>
                      </div>";
                echo "<table width='100%' cellpadding=10 cellspacing=10>";
                echo "<tr>
                        <th></th>
                        <th>ISBN<hr></th>
                        <th>Title<hr></th>
                        <th>Author<hr></th>
                        <th>Category<hr></th>
                        <th>Price<hr></th>
                        <th>Copies available<hr></th>
                      </tr>";

                for ($i = 0; $i < $rows; $i++) {
                    $row = mysqli_fetch_array($result);
                    echo "<tr>
                            <td>
                                <label class='control control--radio'>
                                    <input type='radio' name='rd_book' value=" . $row[0] . " />
                                    <div class='control__indicator'></div>
                                </label>
                            </td>";
                    // Columns: 0=isbn, 1=title, 2=author, 3=category, 4=price, 5=copies
                    for ($j = 0; $j <= 5; $j++) {
                        if ($j == 4)
                            echo "<td>$" . $row[$j] . "</td>";
                        else
                            echo "<td>" . $row[$j] . "</td>";
                    }
                    echo "</tr>";
                }

                echo "</table>";
                echo "<br /><br /><input type='submit' name='m_request' value='Request book' />";
                echo "</form>";
            }

            if (isset($_POST['m_request'])) {
                if (empty($_POST['rd_book'])) {
                    echo error_without_field("Please select a book to issue");
                } else {
                    // Check available copies
                    $query = $con->prepare("SELECT copies FROM book WHERE isbn = ?;");
                    $query->bind_param("s", $_POST['rd_book']);
                    $query->execute();
                    $copies = mysqli_fetch_array($query->get_result())[0];

                    if ($copies == 0) {
                        echo error_without_field("No copies of the selected book are available");
                    } else {
                        // Check if member already has a pending request
                        $query = $con->prepare("SELECT request_id FROM pending_book_requests WHERE member = ?;");
                        $query->bind_param("s", $_SESSION['username']);
                        $query->execute();

                        if (mysqli_num_rows($query->get_result()) == 1) {
                            echo error_without_field("You can only request one book at a time");
                        } else {
                            // Check total issued books
                            $query = $con->prepare("SELECT book_isbn FROM book_issue_log WHERE member = ?;");
                            $query->bind_param("s", $_SESSION['username']);
                            $query->execute();
                            $result = $query->get_result();
                            $issuedCount = mysqli_num_rows($result);

                            if ($issuedCount >= 3) {
                                echo error_without_field("You cannot issue more than 3 books at a time");
                            } else {
                                // Check if member already has this book issued
                                $alreadyIssued = false;
                                for ($i = 0; $i < $issuedCount; $i++) {
                                    if (strcmp(mysqli_fetch_array($result)[0], $_POST['rd_book']) == 0) {
                                        $alreadyIssued = true;
                                        break;
                                    }
                                }

                                if ($alreadyIssued) {
                                    echo error_without_field("You have already issued a copy of this book");
                                } else {
                                    // Check member balance
                                    $query = $con->prepare("SELECT balance FROM member WHERE username = ?;");
                                    $query->bind_param("s", $_SESSION['username']);
                                    $query->execute();
                                    $memberBalance = mysqli_fetch_array($query->get_result())[0];

                                    // Get book price
                                    $query = $con->prepare("SELECT price FROM book WHERE isbn = ?;");
                                    $query->bind_param("s", $_POST['rd_book']);
                                    $query->execute();
                                    $bookPrice = mysqli_fetch_array($query->get_result())[0];

                                    if ($memberBalance < $bookPrice) {
                                        echo error_without_field("You do not have sufficient balance to issue this book");
                                    } else {
                                        // Insert pending request
                                        $query = $con->prepare("INSERT INTO pending_book_requests(member, book_isbn) VALUES(?, ?);");
                                        $query->bind_param("ss", $_SESSION['username'], $_POST['rd_book']);

                                        if (!$query->execute()) {
                                            echo error_without_field("ERROR: Couldn't request book");
                                        } else {
                                            // Send notification with book title
                                            $bookQuery = $con->prepare("SELECT title FROM book WHERE isbn = ?");
                                            $bookQuery->bind_param("s", $_POST['rd_book']);
                                            $bookQuery->execute();
                                            $book = $bookQuery->get_result()->fetch_assoc();

                                            $message = "Your request for '" . $book['title'] . "' has been submitted successfully and is awaiting librarian approval.";
                                            if (addNotification($con, $_SESSION['username'], $message, "Book Request")) {
												echo "Notification inserted successfully.<br>";
											}else{
												echo "Notification insertion failed.<br>";
												echo "Mysql Error:". $con->error."<br>";
											}
											echo success("Book successfully requested. You will be notified when the librarian processes your request.");
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        ?>
    </body>
</html>