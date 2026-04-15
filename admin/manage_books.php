<?php
require_once "../includes/connect.php";
require_once "../includes/auth.php";
requireAdmin();

if (isset($_GET["delete"]) && is_numeric($_GET["delete"])) {
    $book_id = (int)$_GET["delete"];

    $stmt = mysqli_prepare($conn, "SELECT image FROM books WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $book_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);

    if ($row && !empty($row["image"])) {
        $path = "../" . $row["image"];
        if (file_exists($path)) {
            unlink($path);
        }
    }

    $del = mysqli_prepare($conn, "DELETE FROM books WHERE id=?");
    mysqli_stmt_bind_param($del, "i", $book_id);
    mysqli_stmt_execute($del);

    header("Location: manage_books.php");
    exit();
}

$books = mysqli_query($conn,"
    SELECT books.*, categories.name AS category_name
    FROM books
    LEFT JOIN categories ON books.category_id = categories.id
    ORDER BY books.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Books</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="topbar">Book Haven Admin Panel</div>

<nav class="navbar">
<div class="container nav-flex">

<div class="logo-box">
<img src="../assets/images/logo.png">
<div class="logo-text">
<h1>Manage Books</h1>
<p>Edit or remove books</p>
</div>
</div>

<div class="nav-links">
<a href="dashboard.php">Dashboard</a>
<a href="add_book.php">Add Book</a>
<a href="manage_books.php">Manage Books</a>
<a href="manage_categories.php">Manage Categories</a>
<a href="orders.php">Orders</a>
<a href="../logout.php">Logout</a>
</div>

</div>
</nav>

<section class="section">
<div class="container">

<div class="section-title">
<h3>All Books</h3>
<p>Review, edit, and delete books</p>
</div>

<div class="manage-books-wrap">

<div class="manage-books-head">
<div>Book</div>
<div>Details</div>
<div>Price / Stock</div>
<div>Actions</div>
</div>

<?php while($book = mysqli_fetch_assoc($books)): ?>
<div class="manage-books-row">

<div class="manage-book-cover-cell">
<div class="manage-book-cover-box">
<img
src="<?php echo !empty($book['image']) ? '../'.htmlspecialchars($book['image']) : '../assets/images/no-book.png'; ?>"
class="manage-book-cover">
</div>
</div>

<div class="manage-book-details-cell">
<h4><?php echo htmlspecialchars($book["title"]); ?></h4>
<p><strong>Author:</strong> <?php echo htmlspecialchars($book["author"]); ?></p>
<p><strong>Category:</strong> <?php echo htmlspecialchars($book["category_name"] ?? "Uncategorized"); ?></p>
</div>

<div class="manage-book-price-cell">
<p><strong>Price:</strong> $<?php echo number_format($book["price"],2); ?></p>
<p><strong>Stock:</strong> <?php echo (int)$book["stock"]; ?></p>
</div>

<div class="manage-book-actions-cell">
<a href="edit_book.php?id=<?php echo $book["id"]; ?>" class="small-btn small-btn-primary">Edit</a>

<a href="manage_books.php?delete=<?php echo $book["id"]; ?>"
class="small-btn small-btn-danger"
onclick="return confirm('Delete this book?');">
Delete
</a>
</div>

</div>
<?php endwhile; ?>

</div>

</div>
</section>

</body>
</html>