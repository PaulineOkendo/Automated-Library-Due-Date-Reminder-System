<?php
    require "../db_connect.php";
    require "../message_display.php";
    require "../notifications_helper.php";
    require "verify_member.php";
    require "header_member.php";

    // Retrieve user role from session, or fetch from database if not set
    if (!isset($_SESSION['role'])) {
        $roleQuery = $con->prepare("SELECT role FROM member WHERE username = ?");
        $roleQuery->bind_param("s", $_SESSION['username']);
        $roleQuery->execute();
        $roleResult = $roleQuery->get_result()->fetch_assoc();
        $_SESSION['role'] = $roleResult['role'] ?? 'Member';
    }
    $userRole = $_SESSION['role'];
?>

<html>
    <head>
        <title>Welcome to the Library</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" type="text/css" href="../css/theme.css">
        <link rel="stylesheet" type="text/css" href="css/home_style.css">
        <link rel="stylesheet" type="text/css" href="../css/custom_radio_button_style.css">
        <style>
            .welcome-banner {
                background: linear-gradient(135deg, var(--navy, #1B2A4A) 0%, var(--navy-light, #2A3F6B) 100%);
                color: var(--on-dark, #ffffff);
                padding: 20px 28px;
                border-radius: 10px;
                margin: 20px auto 30px auto;
                box-shadow: 0 4px 12px rgba(27, 42, 74, 0.15);
                max-width: 90%;
                border-left: 5px solid var(--gold, #C9A227);
            }
            .welcome-banner p {
                margin: 0;
                font-size: 26px;
                font-weight: 600;
                letter-spacing: 0.3px;
                line-height: 1.4;
                font-family: var(--font-heading, 'Merriweather', serif);
            }
        </style>
    </head>
    <body>
        <?php if (isset($_SESSION['welcome_msg'])): ?>
            <div class="welcome-banner">
                <p><?php echo $_SESSION['welcome_msg']; ?></p>
            </div>
        <?php endif;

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
                    // Columns: 0=isbn, 1=title, 2=author, 3=category, 4=price (skipped), 5=copies
                    for ($j = 0; $j < 5; $j++) {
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
                    $query = $con->prepare("SELECT copies FROM book WHERE isbn = ?;");
                    $query->bind_param("s", $_POST['rd_book']);
                    $query->execute();
                    $copies = mysqli_fetch_array($query->get_result())[0];

                    if ($copies == 0) {
                        echo error_without_field("No copies of the selected book are available");
                    } else {
                        $query = $con->prepare("SELECT request_id FROM pending_book_requests WHERE member = ?;");
                        $query->bind_param("s", $_SESSION['username']);
                        $query->execute();

                        if (mysqli_num_rows($query->get_result()) == 1) {
                            echo error_without_field("You can only request one book at a time");
                        } else {
                            // SQL: JOIN book_issue_log with book table to get title & category (book type)
                            $query = $con->prepare("SELECT l.book_isbn, b.title, b.category FROM book_issue_log l JOIN book b ON l.book_isbn = b.isbn WHERE l.member = ?;");
                            $query->bind_param("s", $_SESSION['username']);
                            $query->execute();
                            $result = $query->get_result();
                            $issuedCount = mysqli_num_rows($result);

                            if ($issuedCount >= 3) {
                                // Format and append list of currently issued books and their types/categories
                                $errorMsg = "As a " . htmlspecialchars($userRole) . ", you cannot issue more than 3 books at a time. Your currently borrowed books are:<br><ul style='margin-top: 5px; text-align: left; display: inline-block;'>";
                                while ($issuedBook = $result->fetch_assoc()) {
                                    $errorMsg .= "<li><strong>" . htmlspecialchars($issuedBook['title']) . "</strong> (Type: " . htmlspecialchars($issuedBook['category']) . ")</li>";
                                }
                                $errorMsg .= "</ul>";

                                echo error_without_field($errorMsg);
                            } else {
                                $alreadyIssued = false;
                                
                                while ($row = $result->fetch_array()) {
                                    if (strcmp($row['book_isbn'], $_POST['rd_book']) == 0) {
                                        $alreadyIssued = true;
                                        break;
                                    }
                                }

                                if ($alreadyIssued) {
                                    echo error_without_field("You have already issued a copy of this book");
                                } else {
                                    $query = $con->prepare("INSERT INTO pending_book_requests(member, book_isbn) VALUES(?, ?);");
                                    $query->bind_param("ss", $_SESSION['username'], $_POST['rd_book']);

                                    if (!$query->execute()) {
                                        echo error_without_field("ERROR: Couldn't request book");
                                    } else {
                                        $bookQuery = $con->prepare("SELECT title FROM book WHERE isbn = ?");
                                        $bookQuery->bind_param("s", $_POST['rd_book']);
                                        $bookQuery->execute();
                                        $book = $bookQuery->get_result()->fetch_assoc();

                                        $message = "Your request for '" . $book['title'] . "' has been submitted successfully and is awaiting librarian approval.";
                                        if (addNotification($con, $_SESSION['username'], $message, "Book Request")) {
                                            echo "Notification inserted successfully.<br>";
                                        } else {
                                            echo "Notification insertion failed.<br>";
                                            echo "Mysql Error:" . $con->error . "<br>";
                                        }
                                        echo success("Book successfully requested. You will be notified when the librarian processes your request.");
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