<link rel="stylesheet" href="./Assets/Css/main.css">

<style>
    /* Modal Overlay */
    .modal {
        display: none; /* Hidden by default */
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0, 0, 0, 0.7);
        justify-content: center;
        align-items: center;
        animation: fadeIn 0.3s ease-in-out;
    }

    /* Modal Content Box */
    .modal-content {
        background-color: #1c1c2e;
        margin: auto;
        padding: 30px;
        border-radius: 15px;
        width: 90%;
        max-width: 600px;
        position: relative;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        animation: slideIn 0.4s ease-in-out;
    }

    /* Modal Header */
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid #2e2e4d;
        padding-bottom: 15px;
        margin-bottom: 20px;
    }
    .modal-header h2 {
        color: #f0f0f0;
        margin: 0;
    }

    /* The Close Button (X) */
    .close-button {
        color: #a0a0c0;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        transition: color 0.3s ease;
    }
    .close-button:hover,
    .close-button:focus {
        color: #fff;
    }
    
    /* Modal Body Styling */
    .modal-body p {
        color: #a0a0c0;
        margin-bottom: 20px;
        line-height: 1.6;
    }
    .modal-body h3 {
        color: #6a5af9; /* Accent color for subheadings */
        margin-top: 25px;
        margin-bottom: 10px;
    }

    /* FAQ Specific Styles */
    .faq-item {
        margin-bottom: 20px;
    }
    .faq-item h4 {
        color: #f0f0f0;
        margin-bottom: 8px;
        font-weight: 600;
    }

    /* Table Styling */
    .size-guide-table {
        width: 100%;
        border-collapse: collapse;
        color: #f0f0f0;
    }
    .size-guide-table th, .size-guide-table td {
        padding: 12px 15px;
        text-align: center;
        border-bottom: 1px solid #2e2e4d;
    }
    .size-guide-table thead th {
        background-color: #121223;
        color: #fff;
        font-weight: 600;
    }
    .size-guide-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* Animations */
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    @keyframes slideIn {
        from { transform: translateY(-50px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    
    /* Make Footer links clickable */
    .footer-links li a#openSizeGuide,
    .footer-links li a#openReturnPolicy,
    .footer-links li a#openFaq {
        cursor: pointer;
    }
</style>


<footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>StyleHub</h3>
                <p>Your premier destination for fashion-forward clothing and accessories.</p>
                <div class="social-links">
                    <a href="#" title="Facebook">📘</a>
                    <a href="#" title="Twitter">🐦</a>
                    <a href="#" title="Instagram">📷</a>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>QUICK LINKS</h3>
                <ul class="footer-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About</a></li>
                    <li><a href="shop.php">Shop</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>CUSTOMER SERVICE</h3>
                <ul class="footer-links">
                    <li><a href="#" id="openSizeGuide">Size Guide</a></li>
                    <li><a href="#shipping">Shipping Info</a></li>
                    <li><a href="#" id="openReturnPolicy">Returns</a></li>
                    <li><a href="#" id="openFaq">FAQ</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>CONTACT INFO</h3>
                <p>📍 123 Fashion Street, NY 10001</p>
                <p>📞 +1 (555) 123-4567</p>
                <p>✉️ info@stylehub.com</p>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p style="color: white;">© 2025 StyleHub. All rights reserved. | <a style="color: white;" href="#privacy">Privacy Policy</a> | <a style="color: white;" href="#terms">Terms of Service</a></p>
        </div>
</footer>

<div id="sizeGuideModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Size Guide</h2>
            <span class="close-button">&times;</span>
        </div>
        <div class="modal-body">
            <p>All measurements are in inches. This is a general guide, and sizes may vary between styles.</p>
            <table class="size-guide-table">
                 <thead><tr><th>Size</th><th>Bust (in)</th><th>Waist (in)</th><th>Hips (in)</th></tr></thead><tbody><tr><td>XS</td><td>32-33</td><td>24-25</td><td>34-35</td></tr><tr><td>S</td><td>34-35</td><td>26-27</td><td>36-37</td></tr><tr><td>M</td><td>36-37</td><td>28-29</td><td>38-39</td></tr><tr><td>L</td><td>38-40</td><td>30-32</td><td>40-42</td></tr><tr><td>XL</td><td>41-43</td><td>33-35</td><td>43-45</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<div id="returnPolicyModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Return Policy</h2>
            <span class="close-button">&times;</span>
        </div>
        <div class="modal-body">
            <p>We want you to love your purchase! If you're not completely satisfied, we're here to help.</p>
            <h3>7-Day Returns</h3><p>You have <strong>7 days</strong> from the date of delivery to request a return for any eligible item.</p>
            <h3>2-Day Refunds</h3><p>Once your return is received and inspected, we will process your refund within <strong>2 business days</strong>. The refund will be credited back to your original method of payment.</p>
            <h3>Eligibility Criteria</h3><p>To be eligible for a return, your item must be unworn, unwashed, with all original tags attached, and in its original packaging.</p>
            <h3>How to Initiate a Return</h3><p>To start a return, please visit our 'My Orders' page or contact our customer support team at <strong>info@stylehub.com</strong> with your order number.</p>
        </div>
    </div>
</div>

<div id="faqModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Frequently Asked Questions</h2>
            <span class="close-button">&times;</span>
        </div>
        <div class="modal-body">
            <div class="faq-item">
                <h4>1. What is the payment method?</h4>
                <p>We only accept <strong>Cash On Delivery (COD)</strong>. You can't use any other payment method at this time. COD only.</p>
            </div>
            <div class="faq-item">
                <h4>2. How do I know which size to choose?</h4>
                <p>We recommend checking our <strong>Size Guide</strong> for detailed measurements. If you're between sizes, we suggest sizing up for a more comfortable fit.</p>
            </div>
             <div class="faq-item">
                <h4>3. How should I care for my garments?</h4>
                <p>To ensure longevity, please follow the care instructions on the garment's label. Generally, we recommend a gentle machine wash or hand washing for delicate items and laying them flat to dry.</p>
            </div>
            <div class="faq-item">
                <h4>4. How can I track my order?</h4>
                <p>Once your order has shipped, you will receive an email and an SMS with a tracking number and a link to the courier's website to track your package.</p>
            </div>
            <div class="faq-item">
                <h4>5. Do you ship all over India?</h4>
                <p>Yes, we ship to most pin codes across India. Delivery times may vary depending on your location, but we typically deliver within 5-7 business days.</p>
            </div>
            <div class="faq-item">
                <h4>6. What if I receive a damaged item?</h4>
                <p>We're sorry to hear that! Please contact our customer service within 48 hours of delivery with your order number and a photo of the damaged item. We will arrange for a replacement or a full refund.</p>
            </div>
        </div>
    </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function() {
    // A reusable function to set up any modal
    function setupModal(triggerId, modalId) {
        const trigger = document.getElementById(triggerId);
        const modal = document.getElementById(modalId);

        if (!trigger || !modal) {
            return;
        }

        const closeButton = modal.querySelector('.close-button');

        trigger.addEventListener('click', function(event) {
            event.preventDefault();
            modal.style.display = 'flex';
        });

        closeButton.addEventListener('click', function() {
            modal.style.display = 'none';
        });
    }

    // Set up all three modals
    setupModal('openSizeGuide', 'sizeGuideModal');
    setupModal('openReturnPolicy', 'returnPolicyModal');
    setupModal('openFaq', 'faqModal'); // Added FAQ modal setup

    // Add a single event listener to the window to close any open modal
    window.addEventListener('click', function(event) {
        // Find all modals on the page
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        });
    });
});
</script>