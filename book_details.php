<?php
require_once "includes/connect.php";

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: books.php");
    exit();
}

$book_id = (int)$_GET["id"];
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["book_id"])) {
    if (!isset($_SESSION["user_id"])) {
        header("Location: login.php");
        exit();
    }

    $user_id = $_SESSION["user_id"];

    $checkBook = mysqli_prepare($conn, "SELECT id, stock FROM books WHERE id = ?");
    mysqli_stmt_bind_param($checkBook, "i", $book_id);
    mysqli_stmt_execute($checkBook);
    $bookResultCheck = mysqli_stmt_get_result($checkBook);
    $bookCheck = mysqli_fetch_assoc($bookResultCheck);

    if ($bookCheck && $bookCheck["stock"] > 0) {
        $checkCart = mysqli_prepare($conn, "SELECT id, quantity FROM cart WHERE user_id = ? AND book_id = ?");
        mysqli_stmt_bind_param($checkCart, "ii", $user_id, $book_id);
        mysqli_stmt_execute($checkCart);
        $cartResult = mysqli_stmt_get_result($checkCart);

        if ($cartItem = mysqli_fetch_assoc($cartResult)) {
            if ($cartItem["quantity"] < $bookCheck["stock"]) {
                $newQty = $cartItem["quantity"] + 1;
                $updateCart = mysqli_prepare($conn, "UPDATE cart SET quantity = ? WHERE id = ?");
                mysqli_stmt_bind_param($updateCart, "ii", $newQty, $cartItem["id"]);
                mysqli_stmt_execute($updateCart);
            }
        } else {
            $insertCart = mysqli_prepare($conn, "INSERT INTO cart (user_id, book_id, quantity) VALUES (?, ?, 1)");
            mysqli_stmt_bind_param($insertCart, "ii", $user_id, $book_id);
            mysqli_stmt_execute($insertCart);
        }

        $message = "Book added to cart.";
    } else {
        $message = "This book is out of stock.";
    }
}

$stmt = mysqli_prepare($conn, "SELECT books.*, categories.name AS category_name FROM books LEFT JOIN categories ON books.category_id = categories.id WHERE books.id = ?");
mysqli_stmt_bind_param($stmt, "i", $book_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$book = mysqli_fetch_assoc($result);

if (!$book) {
    header("Location: books.php");
    exit();
}

include("includes/header.php");
?>

<section class="section">
    <div class="container">
        <?php if (!empty($message)): ?>
            <div class="message success"><?php echo $message; ?></div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: 1fr 1.2fr; gap: 40px; background: #fff; padding: 30px; border-radius: 20px; box-shadow: 0 8px 24px rgba(0,0,0,0.08); border: 1px solid #ddd2d7;">
            <div>
               <img src="<?php echo !empty($book['image']) ? htmlspecialchars($book['image']) : 'assets/images/no-book.png'; ?>" alt="<?php echo htmlspecialchars($book['title']); ?>" style="width: 100%; border-radius: 16px;">
            </div>

            <div>
                <h2 style="margin-bottom: 10px;"><?php echo htmlspecialchars($book['title']); ?></h2>
                <p style="margin-bottom: 8px;"><strong>Author:</strong> <?php echo htmlspecialchars($book['author']); ?></p>
                <p style="margin-bottom: 8px;"><strong>Category:</strong> <?php echo htmlspecialchars($book['category_name'] ?? 'Uncategorized'); ?></p>
                <p style="margin-bottom: 8px;"><strong>Stock:</strong> <?php echo (int)$book['stock']; ?></p>
                <div class="price" style="margin-top: 12px;">$<?php echo number_format($book['price'], 2); ?></div>

                <p style="margin: 20px 0;"><?php echo nl2br(htmlspecialchars($book['description'])); ?></p>

                <form method="POST">
                    <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                    <button type="submit" class="btn" <?php echo ($book['stock'] <= 0) ? 'disabled' : ''; ?>>
                        <?php echo ($book['stock'] > 0) ? 'Add to Cart' : 'Out of Stock'; ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php include("includes/footer.php"); ?>