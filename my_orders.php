<?php
require_once "includes/connect.php";
require_once "includes/auth.php";

requireLogin();

$user_id = (int)$_SESSION["user_id"];

$stmt = mysqli_prepare($conn, "
    SELECT * FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC
");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$orders = mysqli_stmt_get_result($stmt);

include("includes/header.php");
?>

<section class="section">
    <div class="container">
        <div class="section-title">
            <h3>My Orders</h3>
            <p>Track your purchases and payment status</p>
        </div>

        <div class="my-orders-list">

            <?php if ($orders && mysqli_num_rows($orders) > 0): ?>
                <?php while ($order = mysqli_fetch_assoc($orders)): ?>
                    <div class="my-order-card">

                        <div class="my-order-header">
                            <div class="my-order-main">
                                <div class="order-id">Order #<?php echo (int)$order["id"]; ?></div>
                                <div class="order-date">
                                    <?php echo !empty($order["created_at"]) ? htmlspecialchars($order["created_at"]) : "—"; ?>
                                </div>
                            </div>

                            <div class="order-badges">
                                <span class="status-badge badge-order">
                                    Order: <?php echo ucwords(strtolower($order["status"] ?? "Pending")); ?>
                                </span>

                                <?php if (isset($order["payment_status"])): ?>
                                    <span class="status-badge badge-payment">
                                        Payment: <?php echo ucwords(strtolower($order["payment_status"] ?: "Pending")); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="my-order-info-grid">
                            <div class="order-info-box">
                                <h4>Delivery Info</h4>
                                <p><strong>Name:</strong> <?php echo htmlspecialchars($order["full_name"]); ?></p>
                                <p><strong>Phone:</strong> <?php echo htmlspecialchars($order["phone"]); ?></p>
                                <p><strong>Address:</strong> <?php echo nl2br(htmlspecialchars($order["address"])); ?></p>
                            </div>

                            <div class="order-info-box">
                                <h4>Order Info</h4>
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
                                <p><strong>Total:</strong> $<?php echo number_format((float)$order["total_amount"], 2); ?></p>
                            </div>
                        </div>

                        <div class="my-order-bottom-grid">
                            <div class="order-items-box">
                                <h4>Ordered Items</h4>

                                <?php
                                $order_id = (int)$order["id"];
                                $itemsStmt = mysqli_prepare($conn, "
                                    SELECT order_items.quantity, order_items.price, books.title
                                    FROM order_items
                                    LEFT JOIN books ON order_items.book_id = books.id
                                    WHERE order_items.order_id = ?
                                ");
                                mysqli_stmt_bind_param($itemsStmt, "i", $order_id);
                                mysqli_stmt_execute($itemsStmt);
                                $itemsResult = mysqli_stmt_get_result($itemsStmt);
                                ?>

                                <?php if ($itemsResult && mysqli_num_rows($itemsResult) > 0): ?>
                                    <div class="ordered-items-list">
                                        <?php while ($item = mysqli_fetch_assoc($itemsResult)): ?>
                                            <div class="ordered-item-row">
                                                <div><strong><?php echo !empty($item["title"]) ? htmlspecialchars($item["title"]) : "Deleted Book"; ?></strong></div>
                                                <div>Qty: <?php echo (int)$item["quantity"]; ?></div>
                                                <div>$<?php echo number_format((float)$item["price"], 2); ?></div>
                                            </div>
                                        <?php endwhile; ?>
                                    </div>
                                <?php else: ?>
                                    <p>No items found.</p>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($order["proof_image"])): ?>
                                <div class="proof-box">
                                    <h4>Your Payment Proof</h4>
                                    <img
                                        src="<?php echo htmlspecialchars($order["proof_image"]); ?>"
                                        alt="Payment Proof"
                                        class="proof-image"
                                    >
                                </div>
                            <?php endif; ?>
                        </div>

                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="form-box">
                    <h2>No Orders Yet</h2>
                    <p style="text-align:center;">You have not placed any orders yet.</p>
                    <a href="books.php" class="btn" style="width:100%; text-align:center;">Browse Books</a>
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>

<?php include("includes/footer.php"); ?>