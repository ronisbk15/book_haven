<?php
require_once "../includes/connect.php";
require_once "../includes/auth.php";
requireAdmin();

/* Check if payment_status column exists */
$hasPaymentStatus = false;
$checkPaymentStatus = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'payment_status'");
if ($checkPaymentStatus && mysqli_num_rows($checkPaymentStatus) > 0) {
    $hasPaymentStatus = true;
}

/* Update order */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["order_id"])) {
    $order_id = (int)$_POST["order_id"];
    $status = trim($_POST["status"]);

    $allowedStatuses = ["Pending", "Confirmed", "Shipped", "Delivered", "Cancelled"];

    if (in_array($status, $allowedStatuses)) {
        $stmt = mysqli_prepare($conn, "UPDATE orders SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $status, $order_id);
        mysqli_stmt_execute($stmt);
    }

    if ($hasPaymentStatus && isset($_POST["payment_status"])) {
        $payment_status = trim($_POST["payment_status"]);
        $allowedPaymentStatuses = ["Pending", "Paid", "Rejected", "Waiting Verification"];

        if (in_array($payment_status, $allowedPaymentStatuses)) {
            $stmt2 = mysqli_prepare($conn, "UPDATE orders SET payment_status = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt2, "si", $payment_status, $order_id);
            mysqli_stmt_execute($stmt2);
        }
    }

    header("Location: orders.php");
    exit();
}

/* Read all orders */
$orders = mysqli_query($conn, "SELECT * FROM orders ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders - Book Haven</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="topbar">Book Haven Admin Panel</div>

<nav class="navbar">
    <div class="container nav-flex">
        <div class="logo-box">
            <img src="../assets/images/logo.png" alt="Book Haven Logo">
            <div class="logo-text">
                <h1>Orders</h1>
                <p>Track and update customer orders</p>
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
            <h3>All Orders</h3>
            <p>Manage customer purchases and order details</p>
        </div>

        <div class="admin-orders-grid">
            <?php if ($orders && mysqli_num_rows($orders) > 0): ?>
                <?php while ($order = mysqli_fetch_assoc($orders)): ?>
                    <div class="order-card">

                        <div class="order-top">
                            <div>
                                <div class="order-id">Order #<?php echo $order["id"]; ?></div>
                                <div class="order-date">
                                    <?php echo !empty($order["created_at"]) ? htmlspecialchars($order["created_at"]) : "—"; ?>
                                </div>
                            </div>

                            <div class="order-badges">
                                <span class="status-badge badge-order">
                                    Status: <?php echo !empty($order["status"]) ? htmlspecialchars($order["status"]) : "Pending"; ?>
                                </span>

                                <?php if ($hasPaymentStatus): ?>
                                    <span class="status-badge badge-payment">
                                        Payment: <?php echo !empty($order["payment_status"]) ? htmlspecialchars($order["payment_status"]) : "Pending"; ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="order-info-grid">
                            <div class="order-info-box">
                                <h4>Customer Info</h4>
                                <p><strong>Name:</strong> <?php echo !empty($order["full_name"]) ? htmlspecialchars($order["full_name"]) : "—"; ?></p>
                                <p><strong>Phone:</strong> <?php echo !empty($order["phone"]) ? htmlspecialchars($order["phone"]) : "—"; ?></p>
                                <p><strong>Address:</strong> <?php echo !empty($order["address"]) ? nl2br(htmlspecialchars($order["address"])) : "—"; ?></p>
                            </div>

                            <div class="order-info-box">
                                <h4>Order Info</h4>
                                <p><strong>Payment Method:</strong>
                                <?php
                                if (!empty($order["payment_method"])) {
                                    if ($order["payment_method"] === "cash_on_delivery") {
                                        echo "Cash on Delivery";
                                    } elseif ($order["payment_method"] === "whish") {
                                        echo "Whish";
                                    } else {
                                        echo htmlspecialchars($order["payment_method"]);
                                    }
                                } else {
                                    echo "—";
                                }
                                ?>
                                </p>

                                <p><strong>Total:</strong> $<?php echo isset($order["total_amount"]) ? number_format((float)$order["total_amount"], 2) : "0.00"; ?></p>

                                <?php if (isset($order["whish_sender_number"])): ?>
                                    <p><strong>Whish Sender Number:</strong> <?php echo !empty($order["whish_sender_number"]) ? htmlspecialchars($order["whish_sender_number"]) : "—"; ?></p>
                                <?php endif; ?>

                                <?php if (isset($order["whish_note"])): ?>
                                    <p><strong>Whish Note:</strong> <?php echo !empty($order["whish_note"]) ? htmlspecialchars($order["whish_note"]) : "—"; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (isset($order["proof_image"]) && !empty($order["proof_image"])): ?>
                            <div class="proof-box">
                                <h4>Payment Proof</h4>
                                <a href="../<?php echo htmlspecialchars($order["proof_image"]); ?>" target="_blank">
                                    <img
                                        src="../<?php echo htmlspecialchars($order["proof_image"]); ?>"
                                        alt="Payment Proof"
                                        class="proof-image"
                                    >
                                </a>
                            </div>
                        <?php endif; ?>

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
                                            <div>
                                                <strong><?php echo !empty($item["title"]) ? htmlspecialchars($item["title"]) : "Deleted Book"; ?></strong>
                                            </div>
                                            <div>Qty: <?php echo (int)$item["quantity"]; ?></div>
                                            <div>$<?php echo number_format((float)$item["price"], 2); ?></div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <p style="color:#777;">No order items found.</p>
                            <?php endif; ?>
                        </div>

                        <form method="POST" class="order-actions">
                            <input type="hidden" name="order_id" value="<?php echo $order["id"]; ?>">

                            <div class="form-group" style="margin:0;">
                                <label>Order Status</label>
                                <select name="status">
                                    <option value="Pending" <?php echo (isset($order["status"]) && $order["status"] === "Pending") ? "selected" : ""; ?>>Pending</option>
                                    <option value="Confirmed" <?php echo (isset($order["status"]) && $order["status"] === "Confirmed") ? "selected" : ""; ?>>Confirmed</option>
                                    <option value="Shipped" <?php echo (isset($order["status"]) && $order["status"] === "Shipped") ? "selected" : ""; ?>>Shipped</option>
                                    <option value="Delivered" <?php echo (isset($order["status"]) && $order["status"] === "Delivered") ? "selected" : ""; ?>>Delivered</option>
                                    <option value="Cancelled" <?php echo (isset($order["status"]) && $order["status"] === "Cancelled") ? "selected" : ""; ?>>Cancelled</option>
                                </select>
                            </div>

                            <?php if ($hasPaymentStatus): ?>
                                <div class="form-group" style="margin:0;">
                                    <label>Payment Status</label>
                                    <select name="payment_status">
                                        <option value="Pending" <?php echo (isset($order["payment_status"]) && $order["payment_status"] === "Pending") ? "selected" : ""; ?>>Pending</option>
                                        <option value="Paid" <?php echo (isset($order["payment_status"]) && $order["payment_status"] === "Paid") ? "selected" : ""; ?>>Paid</option>
                                        <option value="Rejected" <?php echo (isset($order["payment_status"]) && $order["payment_status"] === "Rejected") ? "selected" : ""; ?>>Rejected</option>
                                        <option value="Waiting Verification" <?php echo (isset($order["payment_status"]) && $order["payment_status"] === "Waiting Verification") ? "selected" : ""; ?>>Waiting Verification</option>
                                    </select>
                                </div>
                            <?php else: ?>
                                <div></div>
                            <?php endif; ?>

                            <div class="order-update-btn">
                                <button type="submit" class="btn">Update</button>
                            </div>
                        </form>

                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="form-box">
                    <h2>No Orders Yet</h2>
                    <p style="text-align:center;">Orders will appear here once customers place them.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

</body>
</html>