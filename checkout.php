<?php
session_start();
include("config/db.php");

$is_logged_in = isset($_SESSION['user']);
if (!$is_logged_in) {
    header("Location: auth/login.php");
    exit();
}

$username = $_SESSION['user'];
$user_role = $_SESSION['role'];

// If cart is empty, redirect to index
if (empty($_SESSION['cart'])) {
    header("Location: index.php");
    exit();
}

// Fetch items details from DB for order review
$ids = array_keys($_SESSION['cart']);
$ids_str = implode(",", array_map('intval', $ids));
$sql = "SELECT * FROM products WHERE id IN ($ids_str)";
$result = mysqli_query($conn, $sql);

$cart_items = [];
$subtotal = 0;
while ($row = mysqli_fetch_assoc($result)) {
    $qty = $_SESSION['cart'][$row['id']];
    $item_sub = $row['price'] * $qty;
    $subtotal += $item_sub;
    $cart_items[] = [
        'id' => $row['id'],
        'name' => $row['name'],
        'price' => floatval($row['price']),
        'quantity' => $qty,
        'image_url' => $row['image_url'],
        'subtotal' => $item_sub
    ];
}

$tax = $subtotal * 0.05; // 5% tax
$shipping = $subtotal > 200 ? 0.00 : 15.00; // Free shipping over $200
$grand_total = $subtotal + $tax + $shipping;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Checkout - Nexus Store</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- Glassmorphism Navbar -->
    <nav class="navbar">
        <a href="index.php" class="navbar-brand">
            <i class="fa-solid fa-cube"></i> <span>NEXUS</span>
        </a>
        <div class="navbar-menu">
            <a href="index.php" class="navbar-link">Catalog</a>
            <?php if ($user_role === 'admin'): ?>
                <a href="admin/dashboard.php" class="navbar-link">Admin Dashboard</a>
            <?php else: ?>
                <a href="orders.php" class="navbar-link">Order History</a>
            <?php endif; ?>
            <span class="navbar-link" style="cursor: default; color: var(--text-primary);">
                <i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($username); ?>
            </span>
            <a href="auth/logout.php" class="navbar-link"><i class="fa-solid fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <!-- Main Container -->
    <main class="container">
        
        <h2 style="font-size: 2rem; font-weight: 700; margin-bottom: 2rem; display: flex; align-items: center; gap: 0.75rem;">
            <i class="fa-solid fa-shield-halved" style="color: var(--primary);"></i> Secure Checkout
        </h2>

        <div class="checkout-grid">
            
            <!-- Left Column: Shipping & Payment -->
            <div class="checkout-card">
                <form id="checkoutForm">
                    
                    <h3 class="checkout-section-title">
                        <i class="fa-solid fa-truck"></i> Shipping Information
                    </h3>
                    
                    <div class="form-row form-row-2">
                        <div class="form-group">
                            <label class="form-label" for="fullName">Full Name</label>
                            <input class="form-input" type="text" id="fullName" placeholder="John Doe" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="email">Email Address</label>
                            <input class="form-input" type="email" id="email" placeholder="john@example.com" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="address">Delivery Address</label>
                        <input class="form-input" type="text" id="address" placeholder="123 Main St, Apartment 4B" required>
                    </div>

                    <div class="form-row form-row-3" style="margin-bottom: 2rem;">
                        <div class="form-group">
                            <label class="form-label" for="city">City</label>
                            <input class="form-input" type="text" id="city" placeholder="New York" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="state">State</label>
                            <input class="form-input" type="text" id="state" placeholder="NY" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="zip">ZIP Code</label>
                            <input class="form-input" type="text" id="zip" placeholder="10001" required>
                        </div>
                    </div>

                    <h3 class="checkout-section-title">
                        <i class="fa-solid fa-credit-card"></i> Payment Details
                    </h3>

                    <div class="payment-options">
                        <label class="payment-option-label active">
                            <input type="radio" name="payment_method" value="Credit Card" checked>
                            <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                                <span style="font-weight: 600;"><i class="fa-solid fa-credit-card"></i> Credit / Debit Card</span>
                                <div style="display: flex; gap: 0.5rem; color: var(--text-muted);">
                                    <i class="fa-brands fa-cc-visa fa-lg"></i>
                                    <i class="fa-brands fa-cc-mastercard fa-lg"></i>
                                    <i class="fa-brands fa-cc-amex fa-lg"></i>
                                </div>
                            </div>
                        </label>
                        
                        <label class="payment-option-label">
                            <input type="radio" name="payment_method" value="PayPal">
                            <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                                <span style="font-weight: 600;"><i class="fa-brands fa-paypal"></i> PayPal Account</span>
                                <i class="fa-brands fa-paypal fa-lg" style="color: #2563eb;"></i>
                            </div>
                        </label>
                        
                        <label class="payment-option-label">
                            <input type="radio" name="payment_method" value="Cash on Delivery">
                            <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                                <span style="font-weight: 600;"><i class="fa-solid fa-hand-holding-dollar"></i> Cash on Delivery</span>
                                <i class="fa-solid fa-money-bill-1 fa-lg" style="color: var(--accent);"></i>
                            </div>
                        </label>
                    </div>

                    <!-- Extra Interactive Card fields (only if Credit Card is selected) -->
                    <div id="creditCardDetails" style="animation: fadeIn 0.3s ease;">
                        <div class="form-group">
                            <label class="form-label" for="cardNumber">Card Number</label>
                            <input class="form-input" type="text" id="cardNumber" placeholder="4111 2222 3333 4444" pattern="^[0-9\s]{13,19}$">
                        </div>
                        <div class="form-row form-row-2">
                            <div class="form-group">
                                <label class="form-label" for="cardExpiry">Expiration Date</label>
                                <input class="form-input" type="text" id="cardExpiry" placeholder="MM/YY" pattern="^(0[1-9]|1[0-2])\/?([0-9]{2})$">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="cardCvv">CVV Code</label>
                                <input class="form-input" type="password" id="cardCvv" placeholder="123" pattern="^[0-9]{3,4}$">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-accent" style="width: 100%; margin-top: 2rem; font-size: 1.1rem; padding: 1rem;" id="submitOrderBtn">
                        <i class="fa-solid fa-lock"></i> Pay $<?php echo number_format($grand_total, 2); ?> & Place Order
                    </button>

                </form>
            </div>

            <!-- Right Column: Order Review -->
            <div class="checkout-card" style="height: fit-content;">
                <h3 class="checkout-section-title">
                    <i class="fa-solid fa-bag-shopping"></i> Order Summary
                </h3>

                <div style="display: flex; flex-direction: column; gap: 1.25rem; margin-bottom: 2rem;">
                    <?php foreach ($cart_items as $item): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem;">
                            <div style="display: flex; align-items: center; gap: 1rem;">
                                <div style="width: 50px; height: 50px; background: var(--bg-main); border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; overflow: hidden; border: 1px solid var(--border);">
                                    <?php if (str_starts_with($item['image_url'], 'data:')): ?>
                                        <?php echo $item['image_url']; ?>
                                    <?php else: ?>
                                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>" style="max-width: 90%; max-height: 90%;">
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div style="font-weight: 600; font-size: 0.9rem;"><?php echo htmlspecialchars($item['name']); ?></div>
                                    <div style="color: var(--text-muted); font-size: 0.8rem;">Qty: <?php echo $item['quantity']; ?> @ $<?php echo number_format($item['price'], 2); ?></div>
                                </div>
                            </div>
                            <div style="font-weight: 700; font-size: 0.95rem; color: var(--text-primary);">$<?php echo number_format($item['subtotal'], 2); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="checkout-summary-divider"></div>

                <div class="checkout-summary-item">
                    <span style="color: var(--text-secondary);">Items Subtotal</span>
                    <span style="font-weight: 600;">$<?php echo number_format($subtotal, 2); ?></span>
                </div>

                <div class="checkout-summary-item">
                    <span style="color: var(--text-secondary);">Estimated Tax (5%)</span>
                    <span style="font-weight: 600;">$<?php echo number_format($tax, 2); ?></span>
                </div>

                <div class="checkout-summary-item">
                    <span style="color: var(--text-secondary);">Shipping Cost</span>
                    <span style="font-weight: 600; color: <?php echo $shipping === 0.0 ? 'var(--accent)' : 'inherit'; ?>;">
                        <?php echo $shipping === 0.0 ? 'FREE' : '$' . number_format($shipping, 2); ?>
                    </span>
                </div>

                <div class="checkout-summary-divider"></div>

                <div class="checkout-summary-total">
                    <span>Grand Total</span>
                    <span>$<?php echo number_format($grand_total, 2); ?></span>
                </div>
            </div>

        </div>

    </main>

    <!-- Success Modal Overlay -->
    <div class="modal-overlay" id="successModal">
        <div class="modal-content" style="max-width: 450px;">
            <div class="checkout-success-view">
                <div class="checkout-success-icon">
                    <i class="fa-solid fa-check"></i>
                </div>
                <h2 style="font-size: 1.75rem; font-weight: 700; margin-bottom: 0.75rem;">Payment Successful!</h2>
                <p style="color: var(--text-secondary); margin-bottom: 2rem; font-size: 0.95rem;">
                    Thank you for your purchase. Your order has been registered and is now in processing.
                </p>
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <a href="orders.php" class="btn btn-primary">
                        <i class="fa-solid fa-receipt"></i> Track Your Order
                    </a>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fa-solid fa-store"></i> Back to Store
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Spinner Loading Overlay -->
    <div class="modal-overlay" id="loadingModal">
        <div style="text-align: center; color: white;">
            <i class="fa-solid fa-circle-notch fa-spin fa-3x" style="color: var(--primary); margin-bottom: 1rem;"></i>
            <p style="font-weight: 600; font-size: 1.1rem;">Verifying Transaction Details...</p>
        </div>
    </div>

    <footer>
        <p>&copy; 2026 Nexus E-Commerce. Secured via SSL encryption.</p>
    </footer>

    <script>
        // Checkboxes & payment options visual styling toggler
        const paymentLabels = document.querySelectorAll('.payment-option-label');
        const ccDetails = document.getElementById('creditCardDetails');
        const ccInputs = ccDetails.querySelectorAll('input');

        paymentLabels.forEach(label => {
            const radio = label.querySelector('input[type="radio"]');
            radio.addEventListener('change', () => {
                paymentLabels.forEach(l => l.classList.remove('active'));
                if (radio.checked) {
                    label.classList.add('active');
                    
                    // Show or hide credit card inputs
                    if (radio.value === 'Credit Card') {
                        ccDetails.style.display = 'block';
                        ccInputs.forEach(i => i.setAttribute('required', ''));
                    } else {
                        ccDetails.style.display = 'none';
                        ccInputs.forEach(i => i.removeAttribute('required'));
                    }
                }
            });
        });

        // Set card inputs as required by default
        ccInputs.forEach(i => i.setAttribute('required', ''));

        // Handle order placement form submission
        const checkoutForm = document.getElementById('checkoutForm');
        const loadingModal = document.getElementById('loadingModal');
        const successModal = document.getElementById('successModal');
        const addressInput = document.getElementById('address');
        const cityInput = document.getElementById('city');
        const stateInput = document.getElementById('state');
        const zipInput = document.getElementById('zip');

        checkoutForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            // Collect shipping address
            const fullAddress = `${addressInput.value}, ${cityInput.value}, ${stateInput.value} ${zipInput.value}`;
            const selectedPayment = document.querySelector('input[name="payment_method"]:checked').value;

            // Show loading spinner
            loadingModal.classList.add('open');

            // Simulate credit card authorization / order processing for 2 seconds
            setTimeout(async () => {
                try {
                    const response = await fetch('api/orders.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            shipping_address: fullAddress,
                            payment_method: selectedPayment
                        })
                    });

                    const result = await response.json();
                    loadingModal.classList.remove('open');

                    if (result.success) {
                        // Open success confirmation modal
                        successModal.classList.add('open');
                    } else {
                        alert(result.message || "Failed to process order. Please try again.");
                    }
                } catch (err) {
                    loadingModal.classList.remove('open');
                    console.error("Error creating order:", err);
                    alert("A network error occurred. Please try again.");
                }
            }, 1800);
        });
    </script>
</body>
</html>
