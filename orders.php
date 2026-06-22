<?php
session_start();
include("../config/db.php");

header("Content-Type: application/json");

// Verify authentication for all order operations
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please login.']);
    exit();
}

$username = $_SESSION['user'];
$user_role = $_SESSION['role'];

// Helper to get user ID
$user_res = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
if (mysqli_num_rows($user_res) === 0) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit();
}
$user_row = mysqli_fetch_assoc($user_res);
$user_id = intval($user_row['id']);

$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. GET Orders: Customer gets their own, Admin gets all
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($user_role === 'admin') {
        $sql = "SELECT o.*, u.username FROM orders o 
                JOIN users u ON o.user_id = u.id 
                ORDER BY o.created_at DESC";
    } else {
        $sql = "SELECT o.*, '$username' as username FROM orders o 
                WHERE o.user_id = $user_id 
                ORDER BY o.created_at DESC";
    }

    $result = mysqli_query($conn, $sql);
    $orders = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $order_id = intval($row['id']);
        
        // Fetch items for this order
        $items_sql = "SELECT oi.*, p.name as product_name, p.image_url FROM order_items oi 
                      JOIN products p ON oi.product_id = p.id 
                      WHERE oi.order_id = $order_id";
        $items_res = mysqli_query($conn, $items_sql);
        $items = [];
        
        while ($item_row = mysqli_fetch_assoc($items_res)) {
            $items[] = [
                'id' => intval($item_row['id']),
                'product_id' => intval($item_row['product_id']),
                'product_name' => $item_row['product_name'],
                'image_url' => $item_row['image_url'],
                'quantity' => intval($item_row['quantity']),
                'price' => floatval($item_row['price']),
                'subtotal' => floatval($item_row['price']) * intval($item_row['quantity'])
            ];
        }

        $orders[] = [
            'id' => $order_id,
            'user_id' => intval($row['user_id']),
            'username' => $row['username'],
            'total_amount' => floatval($row['total_amount']),
            'status' => $row['status'],
            'shipping_address' => $row['shipping_address'],
            'payment_method' => $row['payment_method'],
            'created_at' => $row['created_at'],
            'items' => $items
        ];
    }

    echo json_encode($orders);
    exit();
}

// 2. POST Orders: Create or Update Status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    // Update Status (Admin Only)
    if ($action === 'update_status') {
        if ($user_role !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden. Admin access required.']);
            exit();
        }

        $order_id = isset($input['order_id']) ? intval($input['order_id']) : (isset($_POST['order_id']) ? intval($_POST['order_id']) : 0);
        $status = isset($input['status']) ? $input['status'] : (isset($_POST['status']) ? $_POST['status'] : '');

        if ($order_id <= 0 || !in_array($status, ['Pending', 'Shipped', 'Delivered'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid parameters. Status must be Pending, Shipped, or Delivered.']);
            exit();
        }

        $status_esc = mysqli_real_escape_string($conn, $status);
        $sql = "UPDATE orders SET status = '$status_esc' WHERE id = $order_id";
        
        if (mysqli_query($conn, $sql)) {
            echo json_encode(['success' => true, 'message' => 'Order status updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
        }
        exit();
    }

    // Place Order (Authenticated Customer/Admin as well)
    $shipping_address = isset($input['shipping_address']) ? $input['shipping_address'] : (isset($_POST['shipping_address']) ? $_POST['shipping_address'] : '');
    $payment_method = isset($input['payment_method']) ? $input['payment_method'] : (isset($_POST['payment_method']) ? $_POST['payment_method'] : '');

    if (empty($_SESSION['cart'])) {
        echo json_encode(['success' => false, 'message' => 'Your shopping cart is empty']);
        exit();
    }

    if (empty($shipping_address) || empty($payment_method)) {
        echo json_encode(['success' => false, 'message' => 'Shipping address and payment method are required']);
        exit();
    }

    // Begin Transaction (simulated/actual manually)
    mysqli_begin_transaction($conn);

    try {
        $total_amount = 0;
        $order_items_to_insert = [];

        // 1. Validate all cart items and stock levels
        foreach ($_SESSION['cart'] as $pid => $qty) {
            $pid = intval($pid);
            $qty = intval($qty);

            $sql = "SELECT name, price, stock FROM products WHERE id = $pid FOR UPDATE";
            $res = mysqli_query($conn, $sql);
            if (mysqli_num_rows($res) === 0) {
                throw new Exception("Product ID $pid not found");
            }

            $prod = mysqli_fetch_assoc($res);
            if ($prod['stock'] < $qty) {
                throw new Exception("Insufficient stock for product: " . $prod['name'] . ". Only " . $prod['stock'] . " remaining.");
            }

            $price = floatval($prod['price']);
            $total_amount += $price * $qty;

            $order_items_to_insert[] = [
                'product_id' => $pid,
                'quantity' => $qty,
                'price' => $price
            ];
        }

        // 2. Insert order
        $addr_esc = mysqli_real_escape_string($conn, $shipping_address);
        $pay_esc = mysqli_real_escape_string($conn, $payment_method);
        
        $order_sql = "INSERT INTO orders (user_id, total_amount, status, shipping_address, payment_method) 
                      VALUES ($user_id, $total_amount, 'Pending', '$addr_esc', '$pay_esc')";
        
        if (!mysqli_query($conn, $order_sql)) {
            throw new Exception("Failed to insert order: " . mysqli_error($conn));
        }
        $order_id = mysqli_insert_id($conn);

        // 3. Insert order items & update product stock
        foreach ($order_items_to_insert as $item) {
            $pid = $item['product_id'];
            $qty = $item['quantity'];
            $price = $item['price'];

            // Insert item
            $item_sql = "INSERT INTO order_items (order_id, product_id, quantity, price) 
                         VALUES ($order_id, $pid, $qty, $price)";
            if (!mysqli_query($conn, $item_sql)) {
                throw new Exception("Failed to insert order item: " . mysqli_error($conn));
            }

            // Update stock
            $stock_sql = "UPDATE products SET stock = stock - $qty WHERE id = $pid";
            if (!mysqli_query($conn, $stock_sql)) {
                throw new Exception("Failed to update product stock: " . mysqli_error($conn));
            }
        }

        // 4. Commit Transaction
        mysqli_commit($conn);

        // Clear cart
        $_SESSION['cart'] = [];

        echo json_encode([
            'success' => true, 
            'message' => 'Order placed successfully!', 
            'order_id' => $order_id
        ]);
        exit();

    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
}

echo json_encode(['success' => false, 'message' => 'Unsupported operation or request method']);
?>
