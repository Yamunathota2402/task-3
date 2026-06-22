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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Nexus Store</title>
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
                <a href="orders.php" class="navbar-link active">Order History</a>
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
            <i class="fa-solid fa-receipt" style="color: var(--primary);"></i> Order History & Tracking
        </h2>

        <!-- Order List Container -->
        <div id="ordersContainer">
            <div style="text-align: center; padding: 3rem; color: var(--text-secondary);">
                <i class="fa-solid fa-circle-notch fa-spin fa-2x" style="color: var(--primary); margin-bottom: 1rem;"></i>
                <p>Loading your order history...</p>
            </div>
        </div>

    </main>

    <footer>
        <p>&copy; 2026 Nexus E-Commerce. All rights reserved.</p>
    </footer>

    <script>
        // Fetch order history from API on mount
        async function loadOrderHistory() {
            const container = document.getElementById('ordersContainer');
            try {
                const response = await fetch('api/orders.php');
                const orders = await response.json();

                if (orders.length === 0) {
                    container.innerHTML = `
                        <div class="checkout-card" style="text-align: center; padding: 4rem 2rem;">
                            <i class="fa-solid fa-box-open fa-4x" style="margin-bottom: 1.5rem; color: var(--text-muted);"></i>
                            <h3 style="font-size: 1.5rem; font-weight: 700; margin-bottom: 0.5rem;">No Orders Yet</h3>
                            <p style="color: var(--text-secondary); margin-bottom: 2rem;">You haven't placed any orders yet. Visit our catalog to add products!</p>
                            <a href="index.php" class="btn btn-primary">Start Shopping</a>
                        </div>
                    `;
                    return;
                }

                container.innerHTML = orders.map(order => {
                    // Determine stepper active states
                    let step1Class = 'completed'; // Pending is always at least completed/active
                    let step2Class = '';
                    let step3Class = '';
                    let progressWidth = '10%';

                    if (order.status === 'Pending') {
                        step1Class = 'active';
                        progressWidth = '10%';
                    } else if (order.status === 'Shipped') {
                        step1Class = 'completed';
                        step2Class = 'active';
                        progressWidth = '50%';
                    } else if (order.status === 'Delivered') {
                        step1Class = 'completed';
                        step2Class = 'completed';
                        step3Class = 'completed';
                        progressWidth = '100%';
                    }

                    // Format date
                    const orderDate = new Date(order.created_at).toLocaleDateString('en-US', {
                        year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit'
                    });

                    // Build items rows
                    const itemsRows = order.items.map(item => `
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 1rem;">
                                    <div class="table-img" style="width: 36px; height: 36px; border: 1px solid var(--border);">
                                        ${item.image_url.startsWith('data:') ? item.image_url : `<img src="${item.image_url}">`}
                                    </div>
                                    <span style="font-weight: 600;">${item.product_name}</span>
                                </div>
                            </td>
                            <td>$${item.price.toFixed(2)}</td>
                            <td>${item.quantity}</td>
                            <td style="text-align: right; font-weight: 700; color: var(--text-primary);">$${item.subtotal.toFixed(2)}</td>
                        </tr>
                    `).join('');

                    return `
                        <div class="order-card">
                            <div class="order-card-header">
                                <div class="order-meta-info">
                                    <div class="order-meta-field">
                                        <span class="order-meta-label">Order Number</span>
                                        <span class="order-meta-val" style="color: var(--primary);">#NEX-${10000 + order.id}</span>
                                    </div>
                                    <div class="order-meta-field">
                                        <span class="order-meta-label">Date Placed</span>
                                        <span class="order-meta-val">${orderDate}</span>
                                    </div>
                                    <div class="order-meta-field">
                                        <span class="order-meta-label">Total Amount</span>
                                        <span class="order-meta-val" style="color: var(--accent); font-weight: 700;">$${order.total_amount.toFixed(2)}</span>
                                    </div>
                                </div>
                                <div class="order-meta-field">
                                    <span class="order-meta-label">Payment Method</span>
                                    <span class="order-meta-val"><i class="fa-solid fa-credit-card"></i> ${order.payment_method}</span>
                                </div>
                            </div>
                            
                            <div class="order-body">
                                <!-- Stepper Progress Tracker -->
                                <div class="order-tracker-stepper">
                                    <div class="order-tracker-progress" style="width: ${progressWidth};"></div>
                                    
                                    <div class="order-step ${step1Class}">
                                        <div class="order-step-dot">
                                            ${order.status === 'Pending' ? '<i class="fa-solid fa-spinner fa-spin"></i>' : '1'}
                                        </div>
                                        <span class="order-step-label">Placed</span>
                                    </div>
                                    
                                    <div class="order-step ${step2Class}">
                                        <div class="order-step-dot">
                                            ${order.status === 'Shipped' ? '<i class="fa-solid fa-truck-ramp-box fa-bounce"></i>' : '2'}
                                        </div>
                                        <span class="order-step-label">Shipped</span>
                                    </div>
                                    
                                    <div class="order-step ${step3Class}">
                                        <div class="order-step-dot">
                                            ${order.status === 'Delivered' ? '<i class="fa-solid fa-house-circle-check"></i>' : '3'}
                                        </div>
                                        <span class="order-step-label">Delivered</span>
                                    </div>
                                </div>
                                
                                <div style="font-size: 0.85rem; border-top: 1px solid var(--border); padding-top: 1.25rem; margin-top: 1.5rem;">
                                    <p style="color: var(--text-muted); margin-bottom: 0.5rem; font-weight: 600; text-transform: uppercase; font-size: 0.75rem;">Shipping Destination</p>
                                    <p style="font-weight: 500; color: var(--text-secondary);"><i class="fa-solid fa-location-dot"></i> ${order.shipping_address}</p>
                                </div>

                                <!-- Items List Table -->
                                <table class="order-items-table">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Price</th>
                                            <th>Quantity</th>
                                            <th style="text-align: right;">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${itemsRows}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    `;
                }).join('');

            } catch (err) {
                console.error("Error loading order history:", err);
                container.innerHTML = `
                    <div class="alert alert-danger" style="text-align: center; padding: 2rem;">
                        <i class="fa-solid fa-triangle-exclamation"></i> Failed to connect to server. Please try refreshing.
                    </div>
                `;
            }
        }

        // Initialize loading
        loadOrderHistory();
    </script>
</body>
</html>
