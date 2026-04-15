<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Haven</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="topbar">
    Welcome to Book Haven — Your cozy place for beautiful books
</div>

<nav class="navbar">
    <div class="container nav-flex">
        <div class="logo-box">
            <img src="assets/images/logo.png" alt="Book Haven Logo">
            <div class="logo-text">
                <h1>Book Haven</h1>
                <p>Books with warmth and elegance</p>
            </div>
        </div>

        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="books.php">Books</a>
            <a href="contact.php">Contact</a>

            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="cart.php">Cart</a>
                <a href="my_orders.php">My Orders</a>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="signup.php" class="btn">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</nav>