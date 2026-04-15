<?php
require_once "includes/connect.php";
include("includes/header.php");

$categories = mysqli_query($conn, "
    SELECT id, name
    FROM categories
    ORDER BY name ASC
");
?>

<section class="hero">
    <div class="container hero-flex">
        <div class="hero-text">
            <h2>Welcome to <span>Book Haven</span></h2>
            <p>
                Discover a beautiful collection of books for every reader.
                From novels and educational books to children’s stories and self-development,
                Book Haven brings warmth, elegance, and inspiration to your reading journey.
            </p>

            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <a href="books.php" class="btn">Browse Books</a>
            </div>
        </div>

        <div class="hero-image">
            <div class="hero-card">
                <img src="assets/images/logo.png" alt="Book Haven">
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-title">
            <h3>Our Categories</h3>
            <p>Choose from our thoughtfully selected collections</p>
        </div>

        <div class="categories">

            <?php if ($categories && mysqli_num_rows($categories) > 0): ?>
                <?php while ($category = mysqli_fetch_assoc($categories)): ?>
                    <a href="books.php?category=<?php echo $category['id']; ?>" class="category-card category-link">
                        <h4><?php echo htmlspecialchars($category["name"]); ?></h4>
                        <p>
                            Explore our <?php echo htmlspecialchars($category["name"]); ?> books collection.
                        </p>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="category-card">
                    <h4>No Categories Yet</h4>
                    <p>Categories will appear here once added by the admin.</p>
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-title">
            <h3>Why Choose Book Haven?</h3>
            <p>Because books deserve a home as beautiful as their stories</p>
        </div>

        <div class="categories">
            <div class="category-card">
                <h4>Carefully Chosen Books</h4>
                <p>We focus on meaningful, quality titles for every kind of reader.</p>
            </div>

            <div class="category-card">
                <h4>Elegant Experience</h4>
                <p>A calm and stylish shopping experience inspired by your brand.</p>
            </div>

            <div class="category-card">
                <h4>Easy Ordering</h4>
                <p>Simple checkout with cash on delivery or Whish payment options.</p>
            </div>
        </div>
    </div>
</section>

<?php include("includes/footer.php"); ?>