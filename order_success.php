<?php
require_once "includes/connect.php";
require_once "includes/auth.php";

requireLogin();

if (!isset($_GET["order_id"]) || !is_numeric($_GET["order_id"])) {
    header("Location: /book_haven/index.php");
    exit();
}

$order_id = (int)$_GET["order_id"];
$user_id = $_SESSION["user_id"];

$stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($result);

if (!$order) {
    header("Location: /book_haven/index.php");
    exit();
}

include("includes/header.php");
?>

<section class="section">
    <div class="container">
        <div class="form-box">
            <h2>Order Placed Successfully</h2>

            <div class="message success">
                Thank you. Your order has been placed successfully.
            </div>

            <p><strong>Order ID:</strong> <?php echo (int)$order["id"]; ?></p>

            <p><strong>Payment Method:</strong>
                <?php
                if ($order["payment_method"] === "cash_on_delivery") {
                    echo "Cash on Delivery";
                } elseif ($order["payment_method"] === "whish") {
                    echo "Whish";
                } else {
                    echo htmlspecialchars($order["payment_method"]);
                }
                ?>
            </p>

            <?php if (isset($order["payment_status"])): ?>
                <p><strong>Payment Status:</strong> <?php echo !empty($order["payment_status"]) ? htmlspecialchars($order["payment_status"]) : "Pending"; ?></p>
            <?php endif; ?>

            <p><strong>Order Status:</strong> <?php echo !empty($order["status"]) ? htmlspecialchars($order["status"]) : "Pending"; ?></p>
            <p><strong>Total:</strong> $<?php echo number_format((float)$order["total_amount"], 2); ?></p>

            <?php if ($order["payment_method"] === "whish"): ?>
                <div class="message" style="margin-top:15px; background:#f4edf1; color:#6a4357;">
                    Your Whish payment proof has been submitted. Please wait for admin verification.
                </div>
            <?php endif; ?>

            <div style="margin-top:20px;">
                <a href="books.php" class="btn">Continue Shopping</a>
            </div>
        </div>
    </div>
</section>

<?php include("includes/footer.php"); ?>