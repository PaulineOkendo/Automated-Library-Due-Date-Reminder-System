<?php

class ReminderService
{
    private $con;

    public function __construct($connection)
    {
        $this->con = $connection;
    }

    public function getBorrowedBooks()
    {
        $sql = "
            SELECT
                I.issue_id,
                I.member,
                M.name,
                M.email,
                M.phone,
                B.isbn,
                B.title,
                I.due_date,
                I.last_reminded,
                DATEDIFF(I.due_date, CURDATE()) AS days_left
            FROM book_issue_log I
            INNER JOIN member M
                ON I.member = M.username
            INNER JOIN book B
                ON I.book_isbn = B.isbn WHERE I.return_date IS NULL
            ORDER BY I.due_date ASC
        ";

        $stmt = $this->con->prepare($sql);

        if (!$stmt) {
            die("SQL Error: " . $this->con->error);
        }

        $stmt->execute();

        $result = $stmt->get_result();

        $books = [];

        while ($row = $result->fetch_assoc()) {
            $books[] = $row;
        }

        $stmt->close();

        return $books;
    }
}