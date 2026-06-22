<?php
session_start();
include("config/db.php");

$is_logged_in = isset($_SESSION['user']);
$username = $is_logged_in ? $_SESSION['user'] : '';
$user_role = $is_logged_in ? $_SESSION['role'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nexus Premium Storefront</title>
    <link rel="stylesheet" href="style.css">
    <!-- FontAwesome for Premium Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- Glassmorphism Navbar -->
    <nav class="navbar">
        <a href="index.php" class="navbar-brand">
            <i class="fa-solid fa-cube"></i> <span>NEXUS</span>
        </a>
        <div class="navbar-menu">
            <a href="index.php" class="navbar-link active">Catalog</a>
            
            <?php if ($is_logged_in): ?>
                <?php if ($user_role === 'admin'): ?>
                    <a href="admin/dashboard.php" class="navbar-link">Admin Dashboard</a>
                <?php else: ?>
                    <a href="orders.php" class="navbar-link">Order History</a>
                <?php endif; ?>
                <span class="navbar-link" style="cursor: default; color: var(--text-primary);">
                    <i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($username); ?>
                </span>
                <a href="auth/logout.php" class="navbar-link"><i class="fa-solid fa-sign-out-alt"></i> Logout</a>
            <?php else: ?>
                <a href="auth/login.php" class="navbar-link"><i class="fa-solid fa-sign-in-alt"></i> Login</a>
                <a href="auth/register.php" class="navbar-link">Register</a>
            <?php endif; ?>

            <button class="cart-icon-btn" id="openCartBtn">
                <i class="fa-solid fa-shopping-bag fa-lg"></i>
                <span class="cart-badge" id="cartBadgeCount">0</span>
            </button>
        </div>
    </nav>

    <!-- Hero Banner -->
    <header class="hero">
        <h1>Discover Premium Essentials</h1>
        <p>Explore our carefully curated collection of luxury gear, state-of-the-art tech accessories, and ergonomic workspace designs.</p>
    </header>

    <!-- Page Content Container -->
    <main class="container">
        
        <!-- Controls: Search & Category Filter -->
        <div class="controls-row">
            <div class="search-wrapper">
                <i class="fa-solid fa-magnifying-glass search-icon"></i>
                <input type="text" id="searchInput" class="search-input" placeholder="Search catalog for products...">
            </div>
            
            <div class="filter-tabs" id="filterTabs">
                <button class="filter-tab active" data-category="All">All Items</button>
                <button class="filter-tab" data-category="Electronics">Electronics</button>
                <button class="filter-tab" data-category="Apparel">Apparel</button>
                <button class="filter-tab" data-category="Home & Living">Home & Living</button>
            </div>
        </div>

        <!-- Product Grid -->
        <section class="product-grid" id="productGrid">
            <!-- Loaded dynamically via JavaScript -->
        </section>

    </main>

    <!-- Cart Drawer Slider -->
    <div class="cart-drawer-overlay" id="cartOverlay"></div>
    <div class="cart-drawer" id="cartDrawer">
        <div class="cart-header">
            <h3 class="cart-title">Your Cart</h3>
            <button class="close-drawer-btn" id="closeCartBtn">&times;</button>
        </div>
        <div class="cart-items" id="cartItemsContainer">
            <!-- Loaded dynamically via JavaScript -->
        </div>
        <div class="cart-footer">
            <div class="cart-total-row">
                <span>Subtotal:</span>
                <span class="cart-total-val" id="cartSubtotal">$0.00</span>
            </div>
            <button class="btn btn-accent" style="width: 100%;" id="checkoutBtn">
                Proceed to Checkout <i class="fa-solid fa-arrow-right"></i>
            </button>
        </div>
    </div>

    <!-- Product Detail Quick-View Modal -->
    <div class="modal-overlay" id="detailModal">
        <div class="modal-content">
            <button class="close-modal-btn" id="closeModalBtn">&times;</button>
            <div class="modal-body" id="modalBodyContent">
                <!-- Loaded dynamically via JavaScript -->
            </div>
        </div>
    </div>

    <footer>
        <p>&copy; 2026 Nexus E-Commerce. Built with premium design tokens.</p>
    </footer>

    <!-- JavaScript logic connecting storefront with backend APIs -->
    <script>
        // State variables
        let products = [];
        let cart = { items: [], total: 0, count: 0 };
        let activeCategory = 'All';
        let searchQuery = '';

        // DOM elements
        const productGrid = document.getElementById('productGrid');
        const searchInput = document.getElementById('searchInput');
        const filterTabs = document.getElementById('filterTabs');
        const cartOverlay = document.getElementById('cartOverlay');
        const cartDrawer = document.getElementById('cartDrawer');
        const openCartBtn = document.getElementById('openCartBtn');
        const closeCartBtn = document.getElementById('closeCartBtn');
        const cartBadgeCount = document.getElementById('cartBadgeCount');
        const cartItemsContainer = document.getElementById('cartItemsContainer');
        const cartSubtotal = document.getElementById('cartSubtotal');
        const checkoutBtn = document.getElementById('checkoutBtn');
        const detailModal = document.getElementById('detailModal');
        const closeModalBtn = document.getElementById('closeModalBtn');
        const modalBodyContent = document.getElementById('modalBodyContent');

        // Fetch products from API
        async function fetchProducts() {
            try {
                const response = await fetch(`api/products.php?category=${encodeURIComponent(activeCategory)}&search=${encodeURIComponent(searchQuery)}`);
                products = await response.json();
                renderProducts();
            } catch (err) {
                console.error("Error fetching products:", err);
            }
        }

        // Fetch cart items from API
        async function fetchCart() {
            try {
                const response = await fetch('api/cart.php');
                cart = await response.json();
                renderCart();
            } catch (err) {
                console.error("Error fetching cart:", err);
            }
        }

        // Render product catalog grid
        function renderProducts() {
            if (products.length === 0) {
                productGrid.innerHTML = `
                    <div style="grid-column: 1/-1; text-align: center; padding: 3rem; color: var(--text-secondary);">
                        <i class="fa-regular fa-folder-open fa-3x" style="margin-bottom: 1rem; color: var(--text-muted);"></i>
                        <p>No products matching your search criteria.</p>
                    </div>
                `;
                return;
            }

            productGrid.innerHTML = products.map(prod => {
                const isOutOfStock = prod.stock <= 0;
                return `
                    <div class="product-card">
                        <div class="product-image-container">
                            <span class="product-badge">${prod.category}</span>
                            ${prod.image_url.startsWith('data:') ? prod.image_url : `<img src="${prod.image_url}" alt="${prod.name}">`}
                        </div>
                        <div class="product-info">
                            <h4 class="product-title">${prod.name}</h4>
                            <p class="product-desc">${prod.description}</p>
                            <div class="product-price-row">
                                <span class="product-price">$${prod.price.toFixed(2)}</span>
                                <div style="display: flex; gap: 0.5rem;">
                                    <button class="btn btn-secondary btn-sm" onclick="quickView(${prod.id})" title="Quick View">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                    <button class="btn btn-primary btn-sm" onclick="addToCart(${prod.id})" ${isOutOfStock ? 'disabled' : ''}>
                                        ${isOutOfStock ? 'Sold Out' : '<i class="fa-solid fa-cart-plus"></i> Add'}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Render Cart items in drawer
        function renderCart() {
            cartBadgeCount.textContent = cart.count;
            cartSubtotal.textContent = `$${cart.total.toFixed(2)}`;

            if (cart.items.length === 0) {
                cartItemsContainer.innerHTML = `
                    <div style="text-align: center; margin-top: 5rem; color: var(--text-secondary);">
                        <i class="fa-solid fa-cart-shopping fa-3x" style="margin-bottom: 1.5rem; color: var(--text-muted);"></i>
                        <p>Your cart is empty.</p>
                    </div>
                `;
                return;
            }

            cartItemsContainer.innerHTML = cart.items.map(item => `
                <div class="cart-item">
                    <div class="cart-item-img">
                        ${item.image_url.startsWith('data:') ? item.image_url : `<img src="${item.image_url}">`}
                    </div>
                    <div class="cart-item-details">
                        <div class="cart-item-name">${item.name}</div>
                        <div class="cart-item-price">$${item.price.toFixed(2)}</div>
                        <div class="cart-qty-ctrl">
                            <button class="cart-qty-btn" onclick="updateCartQty(${item.id}, ${item.quantity - 1})">-</button>
                            <span class="cart-qty-val">${item.quantity}</span>
                            <button class="cart-qty-btn" onclick="updateCartQty(${item.id}, ${item.quantity + 1})">+</button>
                        </div>
                    </div>
                    <button class="cart-item-remove" onclick="removeCartItem(${item.id})">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </div>
            `).join('');
        }

        // Add to Cart helper
        async function addToCart(productId) {
            try {
                const response = await fetch('api/cart.php?action=add', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ product_id: productId, quantity: 1 })
                });
                const result = await response.json();
                
                if (result.success) {
                    cart = result.cart;
                    renderCart();
                    openCart(); // Show drawer immediately for confirmation
                } else {
                    alert(result.message);
                }
            } catch (err) {
                console.error("Error adding to cart:", err);
            }
        }

        // Update item quantity
        async function updateCartQty(productId, quantity) {
            if (quantity <= 0) {
                removeCartItem(productId);
                return;
            }
            try {
                const response = await fetch('api/cart.php?action=update', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ product_id: productId, quantity: quantity })
                });
                const result = await response.json();
                
                if (result.success) {
                    cart = result.cart;
                    renderCart();
                } else {
                    alert(result.message);
                }
            } catch (err) {
                console.error("Error updating cart quantity:", err);
            }
        }

        // Remove item from cart
        async function removeCartItem(productId) {
            try {
                const response = await fetch('api/cart.php?action=remove', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ product_id: productId })
                });
                const result = await response.json();
                
                if (result.success) {
                    cart = result.cart;
                    renderCart();
                }
            } catch (err) {
                console.error("Error removing cart item:", err);
            }
        }

        // Open/Close Cart Drawer
        function openCart() {
            cartOverlay.classList.add('open');
            cartDrawer.classList.add('open');
        }

        function closeCart() {
            cartOverlay.classList.remove('open');
            cartDrawer.classList.remove('open');
        }

        // Quick View Modal logic
        function quickView(productId) {
            const prod = products.find(p => p.id === productId);
            if (!prod) return;

            const isOutOfStock = prod.stock <= 0;
            modalBodyContent.innerHTML = `
                <div class="prod-detail-grid">
                    <div class="prod-detail-img">
                        ${prod.image_url.startsWith('data:') ? prod.image_url : `<img src="${prod.image_url}">`}
                    </div>
                    <div class="prod-detail-info">
                        <span class="prod-detail-cat">${prod.category}</span>
                        <h2 class="prod-detail-title">${prod.name}</h2>
                        <p class="prod-detail-desc">${prod.description}</p>
                        
                        <div class="prod-detail-meta">
                            <div class="prod-detail-price">$${prod.price.toFixed(2)}</div>
                            <div class="prod-detail-stock">
                                Availability: 
                                ${isOutOfStock 
                                    ? '<span class="stock-out"><i class="fa-solid fa-circle-xmark"></i> Out of Stock</span>' 
                                    : `<span class="stock-in"><i class="fa-solid fa-circle-check"></i> In Stock (${prod.stock} left)</span>`
                                }
                            </div>
                        </div>

                        <button class="btn btn-primary" onclick="addToCart(${prod.id}); closeDetailModal();" ${isOutOfStock ? 'disabled' : ''}>
                            <i class="fa-solid fa-cart-plus"></i> Add to Shopping Cart
                        </button>
                    </div>
                </div>
            `;
            detailModal.classList.add('open');
        }

        function closeDetailModal() {
            detailModal.classList.remove('open');
        }

        // Event listeners
        openCartBtn.addEventListener('click', openCart);
        closeCartBtn.addEventListener('click', closeCart);
        cartOverlay.addEventListener('click', closeCart);
        closeModalBtn.addEventListener('click', closeDetailModal);
        
        detailModal.addEventListener('click', (e) => {
            if (e.target === detailModal) closeDetailModal();
        });

        // Search Input debounce
        let searchTimeout;
        searchInput.addEventListener('input', (e) => {
            clearTimeout(searchTimeout);
            searchQuery = e.target.value;
            searchTimeout = setTimeout(fetchProducts, 300);
        });

        // Filter Category Tabs
        filterTabs.addEventListener('click', (e) => {
            if (e.target.classList.contains('filter-tab')) {
                document.querySelectorAll('.filter-tab').forEach(tab => tab.classList.remove('active'));
                e.target.classList.add('active');
                activeCategory = e.target.getAttribute('data-category');
                fetchProducts();
            }
        });

        // Checkout button route logic
        checkoutBtn.addEventListener('click', () => {
            if (cart.items.length === 0) {
                alert("Your cart is empty!");
                return;
            }
            // Route to checkout
            window.location.href = 'checkout.php';
        });

        // Initial setup
        fetchProducts();
        fetchCart();
    </script>
</body>
</html>