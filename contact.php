<?php include("includes/header.php"); ?>

<section class="section">
    <div class="container">
        <div class="section-title">
            <h3>Contact Us</h3>
            <p>We would love to hear from you</p>
        </div>

        <div class="contact-grid">
            <div class="form-box contact-info-box" style="max-width: 100%; margin: 0;">
                <h2>Book Haven</h2>
                <p><strong>Phone:</strong> +961 81 366 357</p>
                <p><strong>Email:</strong> info@bookhaven.com</p>
                <p><strong>Location:</strong> Lebanon</p>
                <p style="margin-top: 20px;">
                    For orders, questions, or book requests, contact us directly on WhatsApp.
                </p>

                <a 
                    href="https://wa.me/96181366357?text=Hello%20Book%20Haven%2C%20I%20would%20like%20to%20ask%20about%20a%20book."
                    target="_blank"
                    class="btn"
                    style="margin-top: 18px; width: 100%; text-align: center;"
                >
                    Contact on WhatsApp
                </a>
            </div>

            <div class="form-box" style="max-width: 100%; margin: 0;">
                <h2>Send a Message</h2>

                <form id="whatsappForm">
                    <div class="form-group">
                        <label>Your Name</label>
                        <input type="text" id="contact_name" placeholder="Enter your name">
                    </div>

                    <div class="form-group">
                        <label>Your Email</label>
                        <input type="email" id="contact_email" placeholder="Enter your email">
                    </div>

                    <div class="form-group">
                        <label>Message</label>
                        <textarea id="contact_message" rows="5" placeholder="Write your message"></textarea>
                    </div>

                    <button type="button" class="btn" style="width: 100%;" onclick="sendToWhatsApp()">
                        Chat on WhatsApp
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<script>
function sendToWhatsApp() {
    var name = document.getElementById("contact_name").value.trim();
    var email = document.getElementById("contact_email").value.trim();
    var message = document.getElementById("contact_message").value.trim();

    var text = "Hello Book Haven,%0A%0A";

    if (name !== "") {
        text += "Name: " + encodeURIComponent(name) + "%0A";
    }

    if (email !== "") {
        text += "Email: " + encodeURIComponent(email) + "%0A";
    }

    if (message !== "") {
        text += "Message: " + encodeURIComponent(message) + "%0A";
    }

    if (name === "" && email === "" && message === "") {
        text += "I would like to ask about a book.";
    }

    var url = "https://wa.me/96181366357?text=" + text;
    window.open(url, "_blank");
}
</script>

<?php include("includes/footer.php"); ?>