<?php
require_once "../includes/connect.php";
require_once "../includes/auth.php";
requireAdmin();

$booksCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM books"))["total"];
$ordersCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders"))["total"];
$usersCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role='customer'"))["total"];
$pendingOrders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status='pending'"))["total"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Book Haven</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="topbar">Book Haven Admin Panel</div>

<nav class="navbar">
    <div class="container nav-flex">
        <div class="logo-box">
            <img src="../assets/images/logo.png" alt="Book Haven Logo">
            <div class="logo-text">
                <h1>Admin Dashboard</h1>
                <p>Welcome, <?php echo htmlspecialchars($_SESSION["user_name"]); ?></p>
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
            <h3>Overview</h3>
            <p>Manage your bookstore from here</p>
        </div>

        <div class="categories">
            <div class="category-card">
                <h4>Total Books</h4>
                <p><?php echo $booksCount; ?></p>
            </div>

            <div class="category-card">
                <h4>Total Orders</h4>
                <p><?php echo $ordersCount; ?></p>
            </div>

            <div class="category-card">
                <h4>Customers</h4>
                <p><?php echo $usersCount; ?></p>
            </div>

            <div class="category-card">
                <h4>Pending Orders</h4>
                <p><?php echo $pendingOrders; ?></p>
            </div>
        </div>
    </div>
</section>

</body>
</html>