<?php
require_once "includes/connect.php";
require_once "includes/auth.php";

$search = isset($_GET["search"]) ? trim($_GET["search"]) : "";
$category = isset($_GET["category"]) ? (int)$_GET["category"] : 0;

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["book_id"])) {
    if (!isset($_SESSION["user_id"])) {
        header("Location: login.php");
        exit();
    }

    $user_id = $_SESSION["user_id"];
    $book_id = (int)$_POST["book_id"];

    $checkBook = mysqli_prepare($conn, "SELECT id, stock FROM books WHERE id = ?");
    mysqli_stmt_bind_param($checkBook, "i", $book_id);
    mysqli_stmt_execute($checkBook);
    $bookResult = mysqli_stmt_get_result($checkBook);
    $bookData = mysqli_fetch_assoc($bookResult);

    if (!$bookData) {
        $message = "Book not found.";
        $messageType = "error";
    } elseif ((int)$bookData["stock"] <= 0) {
        $message = "This book is out of stock.";
        $messageType = "error";
    } else {
        $checkCart = mysqli_prepare($conn, "SELECT id, quantity FROM cart WHERE user_id = ? AND book_id = ?");
        mysqli_stmt_bind_param($checkCart, "ii", $user_id, $book_id);
        mysqli_stmt_execute($checkCart);
        $cartResult = mysqli_stmt_get_result($checkCart);

        if ($cartItem = mysqli_fetch_assoc($cartResult)) {
            if ((int)$cartItem["quantity"] < (int)$bookData["stock"]) {
                $newQty = (int)$cartItem["quantity"] + 1;

                $updateCart = mysqli_prepare($conn, "UPDATE cart SET quantity = ? WHERE id = ?");
                mysqli_stmt_bind_param($updateCart, "ii", $newQty, $cartItem["id"]);
                mysqli_stmt_execute($updateCart);

                $message = "Cart updated.";
                $messageType = "success";
            } else {
                $message = "No more stock available.";
                $messageType = "error";
            }
        } else {
            $insertCart = mysqli_prepare($conn, "INSERT INTO cart (user_id, book_id, quantity) VALUES (?, ?, 1)");
            mysqli_stmt_bind_param($insertCart, "ii", $user_id, $book_id);
            mysqli_stmt_execute($insertCart);

            $message = "Book added to cart.";
            $messageType = "success";
        }
    }
}

$sql = "
SELECT books.*, categories.name AS category_name
FROM books
LEFT JOIN categories ON books.category_id = categories.id
WHERE 1=1
";

$params = [];
$types = "";

if ($search !== "") {
    $sql .= " AND (books.title LIKE ? OR books.author LIKE ?)";
    $like = "%" . $search . "%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}

if ($category > 0) {
    $sql .= " AND books.category_id = ?";
    $params[] = $category;
    $types .= "i";
}

$sql .= " ORDER BY books.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$books = mysqli_stmt_get_result($stmt);

$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");

include("includes/header.php");
?>

<section class="section">
    <div class="container">
        <div class="section-title">
            <h3>Browse Books</h3>
            <p>Discover the Book Haven collection</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form method="GET" style="display:grid; grid-template-columns:1fr 180px 140px; gap:12px; margin-bottom:30px;">
            <input
                type="text"
                name="search"
                placeholder="Search by title or author"
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <select name="category">
                <option value="0">All Categories</option>
                <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                    <option value="<?php echo $cat["id"]; ?>" <?php echo ($category === (int)$cat["id"]) ? "selected" : ""; ?>>
                        <?php echo htmlspecialchars($cat["name"]); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <button type="submit" class="btn">Search</button>
        </form>

        <div class="books-grid">
            <?php if (mysqli_num_rows($books) > 0): ?>
                <?php while ($book = mysqli_fetch_assoc($books)): ?>
                    <div class="book-card">
                        <div class="book-thumb-box">
                            <img
                                src="<?php echo !empty($book["image"]) ? htmlspecialchars($book["image"]) : "assets/images/no-book.png"; ?>"
                                alt="<?php echo htmlspecialchars($book["title"]); ?>"
                                class="book-thumb-image"
                            >
                        </div>

                        <div class="book-card-content">
                            <h4><?php echo htmlspecialchars($book["title"]); ?></h4>
                            <p>By <?php echo htmlspecialchars($book["author"]); ?></p>
                            <p><?php echo htmlspecialchars($book["category_name"] ?? "Uncategorized"); ?></p>

                            <div class="price">$<?php echo number_format($book["price"], 2); ?></div>

                            <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:12px;">
                                <a href="book_details.php?id=<?php echo $book["id"]; ?>" class="btn btn-outline">View</a>

                                <form method="POST" style="margin:0;">
                                    <input type="hidden" name="book_id" value="<?php echo $book["id"]; ?>">
                                    <button type="submit" class="btn">Add to Cart</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-box">
                    <h4>No books found</h4>
                    <p>Try another search or category.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include("includes/footer.php"); ?>