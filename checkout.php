<?php
require_once("includes/connect.php");
require_once("includes/auth.php");

requireLogin();

$user_id = $_SESSION["user_id"];
$message = "";
$messageType = "";

/* Get cart items */
$stmt = mysqli_prepare($conn, "
    SELECT cart.book_id, cart.quantity, books.title, books.price, books.stock
    FROM cart
    INNER JOIN books ON cart.book_id = books.id
    WHERE cart.user_id = ?
");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$items = [];
$total = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $subtotal = $row["price"] * $row["quantity"];
    $total += $subtotal;
    $items[] = $row;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name = trim($_POST["full_name"]);
    $phone = trim($_POST["phone"]);
    $address = trim($_POST["address"]);
    $payment_method = trim($_POST["payment_method"]);

    if (empty($full_name) || empty($phone) || empty($address) || empty($payment_method)) {
        $message = "Please fill in all checkout fields.";
        $messageType = "error";
    } elseif (empty($items)) {
        $message = "Your cart is empty.";
        $messageType = "error";
    } else {
        mysqli_begin_transaction($conn);

        try {
            $status = "Pending";

            $insertOrder = mysqli_prepare($conn, "
                INSERT INTO orders
                (user_id, full_name, phone, address, payment_method, total_amount, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            mysqli_stmt_bind_param(
                $insertOrder,
                "issssds",
                $user_id,
                $full_name,
                $phone,
                $address,
                $payment_method,
                $total,
                $status
            );

            mysqli_stmt_execute($insertOrder);

            $order_id = mysqli_insert_id($conn);

            foreach ($items as $item) {
                $insertItem = mysqli_prepare($conn, "
                    INSERT INTO order_items
                    (order_id, book_id, quantity, price)
                    VALUES (?, ?, ?, ?)
                ");

                mysqli_stmt_bind_param(
                    $insertItem,
                    "iiid",
                    $order_id,
                    $item["book_id"],
                    $item["quantity"],
                    $item["price"]
                );

                mysqli_stmt_execute($insertItem);

                $updateStock = mysqli_prepare($conn, "
                    UPDATE books
                    SET stock = stock - ?
                    WHERE id = ? AND stock >= ?
                ");

                mysqli_stmt_bind_param(
                    $updateStock,
                    "iii",
                    $item["quantity"],
                    $item["book_id"],
                    $item["quantity"]
                );

                mysqli_stmt_execute($updateStock);
            }

            $deleteCart = mysqli_prepare($conn, "DELETE FROM cart WHERE user_id = ?");
            mysqli_stmt_bind_param($deleteCart, "i", $user_id);
            mysqli_stmt_execute($deleteCart);

            mysqli_commit($conn);

            if ($payment_method === "whish") {
                header("Location: /book_haven/whish_payment.php?order_id=" . $order_id);
            } else {
                header("Location: /book_haven/order_success.php?order_id=" . $order_id);
            }
            exit();

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $message = "Could not place order. Please try again.";
            $messageType = "error";
        }
    }
}

include("includes/header.php");
?>

<section class="section">
    <div class="container">
        <div class="section-title">
            <h3>Checkout</h3>
            <p>Complete your order</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($items)): ?>
            <div class="form-box">
                <h2>Your cart is empty</h2>
                <a href="books.php" class="btn" style="width:100%; text-align:center;">Browse Books</a>
            </div>
        <?php else: ?>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:30px;">
                <div class="form-box" style="margin:0;">
                    <h2>Delivery Details</h2>

                    <form method="POST">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name" required>
                        </div>

                        <div class="form-group">
                            <label>Phone</label>
                            <input type="text" name="phone" required>
                        </div>

                        <div class="form-group">
                            <label>Address</label>
                            <textarea name="address" rows="4" required></textarea>
                        </div>

                        <div class="form-group">
                            <label>Payment Method</label>
                            <select name="payment_method" required>
                                <option value="">Choose Payment Method</option>
                                <option value="cash_on_delivery">Cash on Delivery</option>
                                <option value="whish">Whish</option>
                            </select>
                        </div>

                        <button type="submit" class="btn" style="width:100%;">
                            Place Order
                        </button>
                    </form>
                </div>

                <div class="form-box" style="margin:0;">
                    <h2>Order Summary</h2>

                    <?php foreach ($items as $item): ?>
                        <div style="padding:10px 0; border-bottom:1px solid #eee;">
                            <strong><?php echo htmlspecialchars($item["title"]); ?></strong><br>
                            Qty: <?php echo (int)$item["quantity"]; ?> |
                            $<?php echo number_format((float)$item["price"], 2); ?>
                        </div>
                    <?php endforeach; ?>

                    <h3 style="margin-top:20px;">
                        Total: $<?php echo number_format((float)$total, 2); ?>
                    </h3>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include("includes/footer.php"); ?>