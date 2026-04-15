<?php
require_once "../includes/connect.php";
require_once "../includes/auth.php";
requireAdmin();

$message = "";
$messageType = "";

/* Add category */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_category"])) {
    $category_name = trim($_POST["category_name"]);

    if ($category_name === "") {
        $message = "Please enter a category name.";
        $messageType = "error";
    } else {
        $checkStmt = mysqli_prepare($conn, "SELECT id FROM categories WHERE name = ?");
        mysqli_stmt_bind_param($checkStmt, "s", $category_name);
        mysqli_stmt_execute($checkStmt);
        $checkResult = mysqli_stmt_get_result($checkStmt);

        if ($checkResult && mysqli_num_rows($checkResult) > 0) {
            $message = "This category already exists.";
            $messageType = "error";
        } else {
            $insertStmt = mysqli_prepare($conn, "INSERT INTO categories (name) VALUES (?)");
            mysqli_stmt_bind_param($insertStmt, "s", $category_name);

            if (mysqli_stmt_execute($insertStmt)) {
                $message = "Category added successfully.";
                $messageType = "success";
            } else {
                $message = "Could not add category.";
                $messageType = "error";
            }
        }
    }
}

/* Delete category */
if (isset($_GET["delete"]) && is_numeric($_GET["delete"])) {
    $category_id = (int)$_GET["delete"];

    /* Check if category is used by books */
    $booksCheck = mysqli_prepare($conn, "SELECT id FROM books WHERE category_id = ? LIMIT 1");
    mysqli_stmt_bind_param($booksCheck, "i", $category_id);
    mysqli_stmt_execute($booksCheck);
    $booksResult = mysqli_stmt_get_result($booksCheck);

    if ($booksResult && mysqli_num_rows($booksResult) > 0) {
        $message = "Cannot delete this category because it is used by books.";
        $messageType = "error";
    } else {
        $deleteStmt = mysqli_prepare($conn, "DELETE FROM categories WHERE id = ?");
        mysqli_stmt_bind_param($deleteStmt, "i", $category_id);

        if (mysqli_stmt_execute($deleteStmt)) {
            $message = "Category deleted successfully.";
            $messageType = "success";
        } else {
            $message = "Could not delete category.";
            $messageType = "error";
        }
    }
}

/* Read categories */
$categories = mysqli_query($conn, "
    SELECT categories.*,
           COUNT(books.id) AS total_books
    FROM categories
    LEFT JOIN books ON books.category_id = categories.id
    GROUP BY categories.id
    ORDER BY categories.name ASC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Book Haven</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="topbar">Book Haven Admin Panel</div>

<nav class="navbar">
    <div class="container nav-flex">
        <div class="logo-box">
            <img src="../assets/images/logo.png" alt="Book Haven Logo">
            <div class="logo-text">
                <h1>Manage Categories</h1>
                <p>Add and organize book categories</p>
            </div>
        </div>

        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="add_book.php">Add Book</a>
            <a href="manage_books.php">Manage Books</a>
            <a href="manage_categories.php">Categories</a>
            <a href="orders.php">Orders</a>
            <a href="../logout.php">Logout</a>
        </div>
    </div>
</nav>

<section class="section">
    <div class="container">
        <div class="section-title">
            <h3>Manage Categories</h3>
            <p>Add new categories and remove unused ones</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="categories-admin-grid">
            <div class="form-box categories-form-box" style="max-width: 100%; margin: 0;">
                <h2>Add Category</h2>

                <form method="POST">
                    <div class="form-group">
                        <label>Category Name</label>
                        <input type="text" name="category_name" placeholder="Enter category name" required>
                    </div>

                    <button type="submit" name="add_category" class="btn" style="width: 100%;">
                        Add Category
                    </button>
                </form>
            </div>

            <div class="categories-list-box">
                <div class="categories-list-head">
                    <div>Name</div>
                    <div>Books</div>
                    <div>Action</div>
                </div>

                <?php if ($categories && mysqli_num_rows($categories) > 0): ?>
                    <?php while ($category = mysqli_fetch_assoc($categories)): ?>
                        <div class="categories-list-row">
                            <div>
                                <strong><?php echo htmlspecialchars($category["name"]); ?></strong>
                            </div>

                            <div>
                                <?php echo (int)$category["total_books"]; ?>
                            </div>

                            <div>
                                <?php if ((int)$category["total_books"] > 0): ?>
                                    <span class="category-used-badge">In Use</span>
                                <?php else: ?>
                                    <a
                                        href="manage_categories.php?delete=<?php echo $category["id"]; ?>"
                                        class="small-btn small-btn-danger"
                                        onclick="return confirm('Are you sure you want to delete this category?');"
                                    >
                                        Delete
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="categories-empty-box">
                        No categories found.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

</body>
</html>