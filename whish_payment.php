<?php
require_once("includes/connect.php");
require_once("includes/auth.php");

requireLogin();

if (!isset($_GET["order_id"]) || !is_numeric($_GET["order_id"])) {
    header("Location: /book_haven/index.php");
    exit();
}

$order_id = (int)$_GET["order_id"];
$user_id = $_SESSION["user_id"];
$message = "";
$messageType = "";

/* Check order */
$stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($result);

if (!$order) {
    header("Location: /book_haven/index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $whish_sender_number = trim($_POST["whish_sender_number"]);
    $whish_note = trim($_POST["whish_note"]);

    if (empty($whish_sender_number)) {
        $message = "Please enter the sender phone number.";
        $messageType = "error";
    } elseif (!isset($_FILES["proof_image"]) || $_FILES["proof_image"]["error"] !== 0) {
        $message = "Please upload a payment proof image.";
        $messageType = "error";
    } else {
        $uploadDir = "uploads/whish_proofs/";

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = $_FILES["proof_image"]["name"];
        $tmpName = $_FILES["proof_image"]["tmp_name"];
        $fileSize = $_FILES["proof_image"]["size"];
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowedExtensions = ["jpg", "jpeg", "png", "webp"];

        if (!in_array($extension, $allowedExtensions)) {
            $message = "Only JPG, JPEG, PNG, and WEBP files are allowed.";
            $messageType = "error";
        } elseif ($fileSize > 5 * 1024 * 1024) {
            $message = "Image size must be less than 5MB.";
            $messageType = "error";
        } else {
            $newFileName = "whish_" . $order_id . "_" . time() . "." . $extension;
            $filePath = $uploadDir . $newFileName;

            if (move_uploaded_file($tmpName, $filePath)) {
                $paymentStatusValue = "Waiting Verification";

                $hasPaymentStatus = false;
                $checkPaymentStatus = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'payment_status'");
                if ($checkPaymentStatus && mysqli_num_rows($checkPaymentStatus) > 0) {
                    $hasPaymentStatus = true;
                }

                if ($hasPaymentStatus) {
                    $update = mysqli_prepare($conn, "
                        UPDATE orders
                        SET whish_sender_number = ?, whish_note = ?, proof_image = ?, payment_status = ?
                        WHERE id = ? AND user_id = ?
                    ");
                    mysqli_stmt_bind_param(
                        $update,
                        "ssssii",
                        $whish_sender_number,
                        $whish_note,
                        $filePath,
                        $paymentStatusValue,
                        $order_id,
                        $user_id
                    );
                } else {
                    $update = mysqli_prepare($conn, "
                        UPDATE orders
                        SET whish_sender_number = ?, whish_note = ?, proof_image = ?
                        WHERE id = ? AND user_id = ?
                    ");
                    mysqli_stmt_bind_param(
                        $update,
                        "sssii",
                        $whish_sender_number,
                        $whish_note,
                        $filePath,
                        $order_id,
                        $user_id
                    );
                }

                if (mysqli_stmt_execute($update)) {
                    header("Location: /book_haven/order_success.php?order_id=" . $order_id);
                    exit();
                } else {
                    $message = "Could not save payment proof.";
                    $messageType = "error";
                }
            } else {
                $message = "Could not upload the image.";
                $messageType = "error";
            }
        }
    }
}

include("includes/header.php");
?>

<section class="section">
    <div class="container">
        <div class="section-title">
            <h3>Whish Payment</h3>
            <p>Complete your payment and upload proof</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:30px;">
            <div class="form-box" style="max-width:100%; margin:0;">
                <h2>Payment Instructions</h2>
                <p><strong>Order ID:</strong> <?php echo (int)$order["id"]; ?></p>
                <p><strong>Total Amount:</strong> $<?php echo number_format((float)$order["total_amount"], 2); ?></p>
                <p><strong>Send payment to Whish number:</strong> 96181366357</p>

                <div style="margin-top:18px; color:#555;">
                    <p>1. Open your Whish app.</p>
                    <p>2. Send the exact amount to <strong>96181366357</strong>.</p>
                    <p>3. Take a screenshot of the successful transfer.</p>
                    <p>4. Upload the proof on this page.</p>
                </div>
            </div>

            <div class="form-box" style="max-width:100%; margin:0;">
                <h2>Upload Proof</h2>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Sender Phone Number</label>
                        <input type="text" name="whish_sender_number" required>
                    </div>

                    <div class="form-group">
                        <label>Transaction Note / Reference</label>
                        <input type="text" name="whish_note" placeholder="Optional">
                    </div>

                    <div class="form-group">
                        <label>Payment Proof Screenshot</label>
                        <input type="file" name="proof_image" accept=".jpg,.jpeg,.png,.webp" required>
                    </div>

                    <button type="submit" class="btn" style="width:100%;">
                        Submit Payment Proof
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php include("includes/footer.php"); ?>