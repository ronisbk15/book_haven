<?php
require_once "../includes/connect.php";
require_once "../includes/auth.php";
requireAdmin();

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"]);
    $author = trim($_POST["author"]);
    $description = trim($_POST["description"]);
    $price = (float)$_POST["price"];
    $stock = (int)$_POST["stock"];
    $category_id = !empty($_POST["category_id"]) ? (int)$_POST["category_id"] : null;
    $imagePath = "";

    if (empty($title) || empty($author) || $price <= 0 || $stock < 0) {
        $message = "Please fill the book information correctly.";
        $messageType = "error";
    } else {
        if (isset($_FILES["image"]) && $_FILES["image"]["error"] === 0) {
            $allowed = ["jpg", "jpeg", "png", "webp"];
            $fileName = $_FILES["image"]["name"];
            $tmpName = $_FILES["image"]["tmp_name"];
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if (in_array($ext, $allowed)) {
                $newName = time() . "_" . uniqid() . "." . $ext;
                $uploadPath = "../assets/images/books/" . $newName;

                if (!is_dir("../assets/images/books")) {
                    mkdir("../assets/images/books", 0777, true);
                }

                if (move_uploaded_file($tmpName, $uploadPath)) {
                    $imagePath = "assets/images/books/" . $newName;
                }
            }
        }

        $stmt = mysqli_prepare($conn, "INSERT INTO books (title, author, description, price, stock, image, category_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssdisi", $title, $author, $description, $price, $stock, $imagePath, $category_id);

        if (mysqli_stmt_execute($stmt)) {
            $message = "Book added successfully.";
            $messageType = "success";
        } else {
            $message = "Could not add book.";
            $messageType = "error";
        }
    }
}

$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Book - Book Haven</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="topbar">Book Haven Admin Panel</div>

<nav class="navbar">
    <div class="container nav-flex">
        <div class="logo-box">
            <img src="../assets/images/logo.png" alt="Book Haven Logo">
            <div class="logo-text">
                <h1>Add Book</h1>
                <p>Insert a new book into the store</p>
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

<div class="container">
    <div class="form-box" style="max-width: 700px;">
        <h2>Add New Book</h2>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo $messageType; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Title *</label>
                <input type="text" name="title" required>
            </div>

            <div class="form-group">
                <label>Author *</label>
                <input type="text" name="author" required>
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="5"></textarea>
            </div>

            <div class="form-group">
                <label>Price *</label>
                <input type="number" step="0.01" name="price" required>
            </div>

            <div class="form-group">
                <label>Stock *</label>
                <input type="number" name="stock" required>
            </div>

            <div class="form-group">
                <label>Category</label>
                <select name="category_id">
                    <option value="">Choose category</option>
                    <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                        <option value="<?php echo $cat["id"]; ?>"><?php echo htmlspecialchars($cat["name"]); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Book Image</label>
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
            </div>

            <button type="submit" class="btn" style="width: 100%;">Add Book</button>
        </form>
    </div>
</div>

</body>
</html>