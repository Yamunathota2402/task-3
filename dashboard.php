<?php
session_start();
include("../config/db.php");

// Auth Guard: Admin Only
$is_logged_in = isset($_SESSION['user']);
$user_role = $is_logged_in ? $_SESSION['role'] : '';

if (!$is_logged_in || $user_role !== 'admin') {
    http_response_code(403);
    echo "<div style='color:#ef4444; font-family:sans-serif; text-align:center; margin-top:5rem;'><h2>403 Forbidden</h2><p>Access denied. Administrators only.</p><a href='../index.php'>Go back to Storefront</a></div>";
    exit();
}

$username = $_SESSION['user'];

// Gather dashboard stats
$rev_res = mysqli_query($conn, "SELECT SUM(total_amount) as total FROM orders");
$rev_row = mysqli_fetch_assoc($rev_res);
$total_revenue = isset($rev_row['total']) ? floatval($rev_row['total']) : 0.00;

$order_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM orders");
$order_row = mysqli_fetch_assoc($order_res);
$total_orders = intval($order_row['total']);

$prod_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM products");
$prod_row = mysqli_fetch_assoc($prod_res);
$total_products = intval($prod_row['total']);

$user_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
$user_row = mysqli_fetch_assoc($user_res);
$total_users = intval($user_row['total']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Nexus Management</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- Glassmorphism Navbar -->
    <nav class="navbar">
        <a href="../index.php" class="navbar-brand">
            <i class="fa-solid fa-cube"></i> <span>NEXUS ADMIN</span>
        </a>
        <div class="navbar-menu">
            <a href="../index.php" class="navbar-link">View Storefront</a>
            <span class="navbar-link active" style="cursor: default;">
                <i class="fa-solid fa-user-shield"></i> <?php echo htmlspecialchars($username); ?> (Admin)
            </span>
            <a href="../auth/logout.php" class="navbar-link"><i class="fa-solid fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <!-- Main Container -->
    <main class="container">
        
        <h2 style="font-size: 2rem; font-weight: 700; margin-bottom: 2rem; display: flex; align-items: center; gap: 0.75rem;">
            <i class="fa-solid fa-gauge-high" style="color: var(--primary);"></i> Control Dashboard
        </h2>

        <!-- Admin Stats Grid -->
        <section class="admin-stats-grid">
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-val">$<?php echo number_format($total_revenue, 2); ?></span>
                    <span class="stat-label">Total Revenue</span>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon accent">
                    <i class="fa-solid fa-truck-fast"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-val"><?php echo $total_orders; ?></span>
                    <span class="stat-label">Total Orders</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon warning">
                    <i class="fa-solid fa-cubes"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-val"><?php echo $total_products; ?></span>
                    <span class="stat-label">Products Active</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(99, 102, 241, 0.1); color: #818cf8;">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-val"><?php echo $total_users; ?></span>
                    <span class="stat-label">Registered Users</span>
                </div>
            </div>
        </section>

        <!-- Admin Control Tabs -->
        <div class="admin-tabs">
            <button class="admin-tab active" id="tabProductsBtn" onclick="switchTab('products')">
                <i class="fa-solid fa-boxes-packing"></i> Product Inventory
            </button>
            <button class="admin-tab" id="tabOrdersBtn" onclick="switchTab('orders')">
                <i class="fa-solid fa-file-invoice-dollar"></i> Order CRM
            </button>
        </div>

        <!-- Tab 1: Products Panel -->
        <div class="admin-panel active" id="panelProducts">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3 style="font-size: 1.25rem; font-weight: 700;">Inventory Records</h3>
                <button class="btn btn-primary btn-sm" onclick="openProductModal('create')">
                    <i class="fa-solid fa-plus"></i> Add New Product
                </button>
            </div>
            
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="adminProductsTableBody">
                        <!-- Loaded dynamically via JavaScript -->
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab 2: Orders Panel -->
        <div class="admin-panel" id="panelOrders">
            <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1.5rem;">Customer Purchases</h3>
            
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Address</th>
                            <th>Payment</th>
                            <th>Date</th>
                            <th>Total Amount</th>
                            <th>Status Tracking</th>
                        </tr>
                    </thead>
                    <tbody id="adminOrdersTableBody">
                        <!-- Loaded dynamically via JavaScript -->
                    </tbody>
                </table>
            </div>
        </div>

    </main>

    <!-- Product Creation / Editing Modal -->
    <div class="modal-overlay" id="productModal">
        <div class="modal-content" style="max-width: 500px;">
            <button class="close-modal-btn" onclick="closeProductModal()">&times;</button>
            <div class="modal-body">
                <h3 style="font-size: 1.5rem; font-weight: 700; margin-bottom: 1.5rem;" id="modalFormTitle">Add New Product</h3>
                
                <form id="productForm">
                    <input type="hidden" id="prodIdInput">
                    
                    <div class="form-group">
                        <label class="form-label" for="prodName">Product Name</label>
                        <input class="form-input" type="text" id="prodName" required placeholder="e.g. Mechanical Keyboard">
                    </div>

                    <div class="form-row form-row-2">
                        <div class="form-group">
                            <label class="form-label" for="prodCategory">Category</label>
                            <select class="form-select" id="prodCategory" required>
                                <option value="Electronics">Electronics</option>
                                <option value="Apparel">Apparel</option>
                                <option value="Home & Living">Home & Living</option>
                                <option value="General">General</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="prodPrice">Price ($)</label>
                            <input class="form-input" type="number" id="prodPrice" step="0.01" min="0.01" required placeholder="99.99">
                        </div>
                    </div>

                    <div class="form-row form-row-2">
                        <div class="form-group">
                            <label class="form-label" for="prodStock">Stock Units</label>
                            <input class="form-input" type="number" id="prodStock" min="0" required placeholder="10">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="prodImageSelect">Image Template</label>
                            <select class="form-select" id="prodImageSelect" onchange="updateImagePreview()">
                                <option value="laptop">ZenBook Laptop (SVG)</option>
                                <option value="headphones">AeroSound Headphones (SVG)</option>
                                <option value="wallet">LuxWallet (SVG)</option>
                                <option value="chair">ErgoSeat Chair (SVG)</option>
                                <option value="watch">FitBand Pro Watch (SVG)</option>
                                <option value="custom">Custom Image Link...</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group" id="customImageWrapper" style="display: none;">
                        <label class="form-label" for="prodImageUrl">Image URL Link</label>
                        <input class="form-input" type="text" id="prodImageUrl" placeholder="https://example.com/image.png">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="prodDesc">Product Description</label>
                        <textarea class="form-input" id="prodDesc" style="height: 80px;" required placeholder="Detailed specifications or design features..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;" id="saveProductBtn">Save Product</button>
                </form>
            </div>
        </div>
    </div>

    <footer>
        <p>&copy; 2026 Nexus Admin Dashboard. Restricted operations portal.</p>
    </footer>

    <script>
        // Data states
        let adminProducts = [];
        let adminOrders = [];
        let modalMode = 'create'; // create or edit

        // DOM elements
        const adminProductsTableBody = document.getElementById('adminProductsTableBody');
        const adminOrdersTableBody = document.getElementById('adminOrdersTableBody');
        const productModal = document.getElementById('productModal');
        const productForm = document.getElementById('productForm');
        
        // Modal inputs
        const prodIdInput = document.getElementById('prodIdInput');
        const prodName = document.getElementById('prodName');
        const prodCategory = document.getElementById('prodCategory');
        const prodPrice = document.getElementById('prodPrice');
        const prodStock = document.getElementById('prodStock');
        const prodImageSelect = document.getElementById('prodImageSelect');
        const prodImageUrl = document.getElementById('prodImageUrl');
        const customImageWrapper = document.getElementById('customImageWrapper');
        const prodDesc = document.getElementById('prodDesc');
        const modalFormTitle = document.getElementById('modalFormTitle');

        // Pre-packaged gorgeous inline SVGs matching db seeds
        const svgTemplates = {
            laptop: "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 300' fill='none'><rect width='400' height='300' rx='20' fill='url(%23lapGrad)'/><path d='M80 70h240v130H80z' fill='%231e293b' rx='8'/><rect x='90' y='80' width='220' height='110' rx='4' fill='%230f172a'/><path d='M50 200h300l15 20H35z' fill='%23cbd5e1'/><path d='M170 200h60v6h-60z' fill='%2394a3b8'/><text x='110' y='140' fill='%23818cf8' font-family='sans-serif' font-weight='bold' font-size='22'>ZenBook Pro</text><defs><linearGradient id='lapGrad' x1='0' y1='0' x2='400' y2='300' gradientUnits='userSpaceOnUse'><stop stop-color='%233b82f6'/><stop offset='1' stop-color='%231d4ed8'/></linearGradient></defs></svg>",
            headphones: "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 300' fill='none'><rect width='400' height='300' rx='20' fill='url(%23headGrad)'/><circle cx='130' cy='160' r='35' fill='%231e293b'/><circle cx='270' cy='160' r='35' fill='%231e293b'/><path d='M130 160c0-60 140-60 140 0' stroke='%231e293b' stroke-width='16' stroke-linecap='round' fill='none'/><text x='110' y='245' fill='%23f472b6' font-family='sans-serif' font-weight='bold' font-size='22'>AeroSound</text><defs><linearGradient id='headGrad' x1='0' y1='0' x2='400' y2='300' gradientUnits='userSpaceOnUse'><stop stop-color='%23ec4899'/><stop offset='1' stop-color='%23be185d'/></linearGradient></defs></svg>",
            wallet: "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 300' fill='none'><rect width='400' height='300' rx='20' fill='url(%23walGrad)'/><rect x='100' y='80' width='200' height='130' rx='10' fill='%2378350f'/><path d='M100 120h200v90H100z' fill='%23451a03' rx='5'/><circle cx='260' cy='155' r='10' fill='%23f59e0b'/><text x='130' y='260' fill='%23fbbf24' font-family='sans-serif' font-weight='bold' font-size='22'>LuxWallet</text><defs><linearGradient id='walGrad' x1='0' y1='0' x2='400' y2='300' gradientUnits='userSpaceOnUse'><stop stop-color='%23f59e0b'/><stop offset='1' stop-color='%23d97706'/></linearGradient></defs></svg>",
            chair: "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 300' fill='none'><rect width='400' height='300' rx='20' fill='url(%23chairGrad)'/><path d='M150 70h100v90H150z' fill='%230f172a' rx='8'/><rect x='130' y='160' width='140' height='15' rx='5' fill='%23334155'/><path d='M195 175h10v60h-10z' fill='%2364748b'/><path d='M150 235h100M170 235l-15 25M230 235l15 25' stroke='%2364748b' stroke-width='8' stroke-linecap='round'/><text x='135' y='50' fill='%2334d399' font-family='sans-serif' font-weight='bold' font-size='22'>ErgoSeat</text><defs><linearGradient id='chairGrad' x1='0' y1='0' x2='400' y2='300' gradientUnits='userSpaceOnUse'><stop stop-color='%2310b981'/><stop offset='1' stop-color='%23047857'/></linearGradient></defs></svg>",
            watch: "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 300' fill='none'><rect width='400' height='300' rx='20' fill='url(%23watchGrad)'/><rect x='170' y='40' width='60' height='220' rx='10' fill='%231e293b'/><circle cx='200' cy='150' r='50' fill='%230f172a' stroke='%2338bdf8' stroke-width='6'/><path d='M175 150h15l10-15 10 30 10-20 15 5' stroke='%2322c55e' stroke-width='4' fill='none' stroke-linejoin='round'/><text x='130' y='275' fill='%2338bdf8' font-family='sans-serif' font-weight='bold' font-size='22'>FitBand Pro</text><defs><linearGradient id='watchGrad' x1='0' y1='0' x2='400' y2='300' gradientUnits='userSpaceOnUse'><stop stop-color='%2306b6d4'/><stop offset='1' stop-color='%230891b2'/></linearGradient></defs></svg>"
        };

        // Switch Tabs (Products vs Orders)
        function switchTab(tabName) {
            document.querySelectorAll('.admin-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.admin-panel').forEach(p => p.classList.remove('active'));

            if (tabName === 'products') {
                document.getElementById('tabProductsBtn').classList.add('active');
                document.getElementById('panelProducts').classList.add('active');
            } else {
                document.getElementById('tabOrdersBtn').classList.add('active');
                document.getElementById('panelOrders').classList.add('active');
            }
        }

        // Fetch products and orders
        async function loadDashboardData() {
            try {
                // Fetch products
                const prodRes = await fetch('../api/products.php');
                adminProducts = await prodRes.json();
                renderProductsTable();

                // Fetch orders
                const orderRes = await fetch('../api/orders.php');
                adminOrders = await orderRes.json();
                renderOrdersTable();

            } catch (err) {
                console.error("Error loading dashboard data:", err);
            }
        }

        // Render product rows in inventory table
        function renderProductsTable() {
            if (adminProducts.length === 0) {
                adminProductsTableBody.innerHTML = `<tr><td colspan="7" style="text-align:center; padding: 2rem; color: var(--text-secondary);">No products in inventory.</td></tr>`;
                return;
            }

            adminProductsTableBody.innerHTML = adminProducts.map(prod => `
                <tr>
                    <td>#PROD-${1000 + prod.id}</td>
                    <td>
                        <div class="table-img">
                            ${prod.image_url.startsWith('data:') ? prod.image_url : `<img src="${prod.image_url}">`}
                        </div>
                    </td>
                    <td style="font-weight:600;">${prod.name}</td>
                    <td><span class="badge-role badge-role-user">${prod.category}</span></td>
                    <td style="font-weight: 700; color: var(--accent);">$${prod.price.toFixed(2)}</td>
                    <td style="font-weight: 600;">
                        ${prod.stock > 0 
                            ? `<span class="stock-in">${prod.stock} units</span>` 
                            : `<span class="stock-out">Out of Stock</span>`
                        }
                    </td>
                    <td style="text-align: right;">
                        <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                            <button class="btn btn-secondary btn-sm" onclick="openProductModal('edit', ${prod.id})" title="Edit Product">
                                <i class="fa-solid fa-edit"></i>
                            </button>
                            <button class="btn btn-danger btn-sm" onclick="deleteProduct(${prod.id})" title="Delete Product">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        // Render order rows in order CRM table
        function renderOrdersTable() {
            if (adminOrders.length === 0) {
                adminOrdersTableBody.innerHTML = `<tr><td colspan="7" style="text-align:center; padding: 2rem; color: var(--text-secondary);">No client orders placed.</td></tr>`;
                return;
            }

            adminOrdersTableBody.innerHTML = adminOrders.map(order => {
                const dateObj = new Date(order.created_at).toLocaleDateString('en-US', {
                    month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'
                });

                // Detail collapsible list of items in the table cell
                const itemsList = order.items.map(item => `
                    <div style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 0.25rem;">
                        &bull; ${item.product_name} <strong>x${item.quantity}</strong> ($${item.price.toFixed(2)})
                    </div>
                `).join('');

                return `
                    <tr>
                        <td style="vertical-align: top;">
                            <span style="color: var(--primary); font-weight:700;">#NEX-${10000 + order.id}</span>
                        </td>
                        <td style="font-weight:600; vertical-align: top;">
                            ${order.username} <span class="badge-role badge-role-user" style="font-size: 0.65rem; padding: 1px 4px;">User</span>
                        </td>
                        <td style="font-size: 0.8rem; color: var(--text-secondary); max-width: 200px; vertical-align: top;">
                            ${order.shipping_address}
                        </td>
                        <td style="vertical-align: top; font-size: 0.85rem;"><i class="fa-solid fa-wallet"></i> ${order.payment_method}</td>
                        <td style="vertical-align: top; font-size: 0.85rem;">${dateObj}</td>
                        <td style="font-weight:700; color: var(--accent); vertical-align: top;">$${order.total_amount.toFixed(2)}</td>
                        <td style="vertical-align: top;">
                            <select class="status-select" onchange="updateOrderStatus(${order.id}, this.value)">
                                <option value="Pending" ${order.status === 'Pending' ? 'selected' : ''}>Pending</option>
                                <option value="Shipped" ${order.status === 'Shipped' ? 'selected' : ''}>Shipped</option>
                                <option value="Delivered" ${order.status === 'Delivered' ? 'selected' : ''}>Delivered</option>
                            </select>
                            <div style="margin-top: 0.75rem; border-top: 1px dashed var(--border); padding-top: 0.5rem;">
                                ${itemsList}
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        // Toggle custom image inputs based on template selection
        function updateImagePreview() {
            if (prodImageSelect.value === 'custom') {
                customImageWrapper.style.display = 'block';
                prodImageUrl.setAttribute('required', '');
            } else {
                customImageWrapper.style.display = 'none';
                prodImageUrl.removeAttribute('required');
            }
        }

        // Open Add/Edit Product Modal
        function openProductModal(mode, id = null) {
            modalMode = mode;
            productForm.reset();
            customImageWrapper.style.display = 'none';
            prodImageUrl.removeAttribute('required');

            if (mode === 'create') {
                modalFormTitle.textContent = "Add New Product";
                prodIdInput.value = "";
            } else {
                modalFormTitle.textContent = "Edit Product Details";
                const prod = adminProducts.find(p => p.id === id);
                if (!prod) return;

                prodIdInput.value = prod.id;
                prodName.value = prod.name;
                prodCategory.value = prod.category;
                prodPrice.value = prod.price;
                prodStock.value = prod.stock;
                prodDesc.value = prod.description;

                // Match with templates or set to custom
                let foundTemplate = false;
                for (const key in svgTemplates) {
                    if (svgTemplates[key] === prod.image_url) {
                        prodImageSelect.value = key;
                        foundTemplate = true;
                        break;
                    }
                }

                if (!foundTemplate) {
                    prodImageSelect.value = 'custom';
                    customImageWrapper.style.display = 'block';
                    prodImageUrl.value = prod.image_url;
                    prodImageUrl.setAttribute('required', '');
                }
            }
            productModal.classList.add('open');
        }

        // Close Product Modal
        function closeProductModal() {
            productModal.classList.remove('open');
        }

        // Save (Add or Update) product
        productForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            // Choose image URL: template value or input value
            let imageValue = "";
            if (prodImageSelect.value === 'custom') {
                imageValue = prodImageUrl.value;
            } else {
                imageValue = svgTemplates[prodImageSelect.value];
            }

            const payload = {
                name: prodName.value,
                category: prodCategory.value,
                price: parseFloat(prodPrice.value),
                stock: parseInt(prodStock.value),
                description: prodDesc.value,
                image_url: imageValue
            };

            let endpoint = '../api/products.php';
            if (modalMode === 'edit') {
                payload.id = parseInt(prodIdInput.value);
                endpoint = '../api/products.php?action=update';
            } else {
                endpoint = '../api/products.php?action=create';
            }

            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const result = await response.json();

                if (result.success) {
                    closeProductModal();
                    loadDashboardData();
                    // Optional reload stats or let browser keep current counts
                    // Since it's clean and easy, a minor page refresh is fine or we just fetch lists
                } else {
                    alert(result.message);
                }
            } catch (err) {
                console.error("Error saving product:", err);
            }
        });

        // Delete Product
        async function deleteProduct(id) {
            if (!confirm("Are you sure you want to delete this product from database inventory? This action is permanent!")) return;

            try {
                const response = await fetch('../api/products.php?action=delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                });
                const result = await response.json();

                if (result.success) {
                    loadDashboardData();
                } else {
                    alert(result.message);
                }
            } catch (err) {
                console.error("Error deleting product:", err);
            }
        }

        // Update Order Status dropdown
        async function updateOrderStatus(orderId, newStatus) {
            try {
                const response = await fetch('../api/orders.php?action=update_status', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order_id: orderId, status: newStatus })
                });
                const result = await response.json();

                if (result.success) {
                    loadDashboardData();
                } else {
                    alert(result.message);
                }
            } catch (err) {
                console.error("Error updating order status:", err);
            }
        }

        // Initialize loading
        loadDashboardData();
    </script>
</body>
</html>
