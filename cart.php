<?php
require_once "includes/connect.php";
require_once "includes/auth.php";

requireLogin();

$user_id = $_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["update_cart"])) {
        foreach ($_POST["quantities"] as $cart_id => $qty) {
            $cart_id = (int)$cart_id;
            $qty = (int)$qty;

            if ($qty <= 0) {
                $deleteStmt = mysqli_prepare($conn, "DELETE FROM cart WHERE id = ? AND user_id = ?");
                mysqli_stmt_bind_param($deleteStmt, "ii", $cart_id, $user_id);
                mysqli_stmt_execute($deleteStmt);
            } else {
                $checkStmt = mysqli_prepare($conn, "
                    SELECT cart.id, books.stock
                    FROM cart
                    INNER JOIN books ON cart.book_id = books.id
                    WHERE cart.id = ? AND cart.user_id = ?
                ");
                mysqli_stmt_bind_param($checkStmt, "ii", $cart_id, $user_id);
                mysqli_stmt_execute($checkStmt);
                $result = mysqli_stmt_get_result($checkStmt);
                $item = mysqli_fetch_assoc($result);

                if ($item) {
                    $finalQty = min($qty, $item["stock"]);
                    $updateStmt = mysqli_prepare($conn, "UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
                    mysqli_stmt_bind_param($updateStmt, "iii", $finalQty, $cart_id, $user_id);
                    mysqli_stmt_execute($updateStmt);
                }
            }
        }
    }

    if (isset($_POST["remove_item"])) {
        $cart_id = (int)$_POST["cart_id"];
        $deleteStmt = mysqli_prepare($conn, "DELETE FROM cart WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($deleteStmt, "ii", $cart_id, $user_id);
        mysqli_stmt_execute($deleteStmt);
    }

    header("Location: cart.php");
    exit();
}

$stmt = mysqli_prepare($conn, "
    SELECT cart.id AS cart_id, cart.quantity, books.id AS book_id, books.title, books.author, books.price, books.image, books.stock
    FROM cart
    INNER JOIN books ON cart.book_id = books.id
    WHERE cart.user_id = ?
");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$cartItems = mysqli_stmt_get_result($stmt);

$total = 0;

include("includes/header.php");
?>

<section class="section">
    <div class="container">
        <div class="section-title">
            <h3>Your Cart</h3>
            <p>Review your selected books</p>
        </div>

        <?php if (mysqli_num_rows($cartItems) > 0): ?>
            <form method="POST">
                <div style="display: grid; gap: 20px;">
                    <?php while ($item = mysqli_fetch_assoc($cartItems)): ?>
                        <?php $subtotal = $item["price"] * $item["quantity"]; $total += $subtotal; ?>
                        <div style="display: grid; grid-template-columns: 120px 1fr 120px 120px 120px; gap: 20px; align-items: center; background: #fff; padding: 20px; border-radius: 18px; border: 1px solid #ddd2d7; box-shadow: 0 8px 24px rgba(0,0,0,0.08);">
                            <img src="<?php echo !empty($item['image']) ? htmlspecialchars($item['image']) : 'assets/images/no-book.png'; ?>" alt="<?php echo htmlspecialchars($item['title']); ?>" style="width: 100%; height: 140px; object-fit: cover; border-radius: 10px;">

                            <div>
                                <h4><?php echo htmlspecialchars($item["title"]); ?></h4>
                                <p>By <?php echo htmlspecialchars($item["author"]); ?></p>
                                <p>Price: $<?php echo number_format($item["price"], 2); ?></p>
                                <p>Available: <?php echo (int)$item["stock"]; ?></p>
                            </div>

                            <div>
                                <label>Quantity</label>
                                <input type="number" name="quantities[<?php echo $item['cart_id']; ?>]" value="<?php echo $item['quantity']; ?>" min="0" max="<?php echo $item['stock']; ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd2d7; border-radius: 10px;">
                            </div>

                            <div>
                                <strong>$<?php echo number_format($subtotal, 2); ?></strong>
                            </div>

                            <div>
                                <form method="POST">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                    <button type="submit" name="remove_item" value="1" class="btn btn-outline" style="width: 100%; margin-bottom: 8px;">Remove</button>
                                </form>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

                <div style="margin-top: 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <h3>Total: $<?php echo number_format($total, 2); ?></h3>
                    <div>
                        <button type="submit" name="update_cart" class="btn btn-outline">Update Cart</button>
                        <a href="checkout.php" class="btn">Proceed to Checkout</a>
                    </div>
                </div>
            </form>
        <?php else: ?>
            <div class="form-box">
                <h2>Your cart is empty</h2>
                <p style="text-align: center; margin-bottom: 20px;">Browse our collection and add books you love.</p>
                <a href="books.php" class="btn" style="width: 100%; text-align: center;">Go to Books</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include("includes/footer.php"); ?>