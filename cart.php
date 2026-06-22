<?php
session_start();
include("../config/db.php");

header("Content-Type: application/json");

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = []; // Schema: [product_id => quantity]
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

// Function to fetch products in cart with database details
function getCartDetails($conn) {
    $items = [];
    $total = 0;
    if (!empty($_SESSION['cart'])) {
        $ids = array_keys($_SESSION['cart']);
        $ids_str = implode(",", array_map('intval', $ids));
        
        $sql = "SELECT * FROM products WHERE id IN ($ids_str)";
        $result = mysqli_query($conn, $sql);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $id = $row['id'];
            $qty = $_SESSION['cart'][$id];
            $subtotal = $row['price'] * $qty;
            $total += $subtotal;
            
            $items[] = [
                'id' => $id,
                'name' => $row['name'],
                'price' => floatval($row['price']),
                'image_url' => $row['image_url'],
                'stock' => intval($row['stock']),
                'category' => $row['category'],
                'quantity' => $qty,
                'subtotal' => $subtotal
            ];
        }
    }
    return [
        'items' => $items,
        'total' => $total,
        'count' => array_sum($_SESSION['cart'])
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(getCartDetails($conn));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read JSON payload if available, else use $_POST
    $input = json_decode(file_get_contents('php://input'), true);
    $product_id = isset($input['product_id']) ? intval($input['product_id']) : (isset($_POST['product_id']) ? intval($_POST['product_id']) : 0);
    $quantity = isset($input['quantity']) ? intval($input['quantity']) : (isset($_POST['quantity']) ? intval($_POST['quantity']) : 1);

    if ($action === 'add') {
        if ($product_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
            exit();
        }

        // Check stock in DB
        $sql = "SELECT stock FROM products WHERE id = $product_id";
        $result = mysqli_query($conn, $sql);
        if (mysqli_num_rows($result) === 0) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit();
        }

        $product = mysqli_fetch_assoc($result);
        $current_in_cart = isset($_SESSION['cart'][$product_id]) ? $_SESSION['cart'][$product_id] : 0;
        $new_qty = $current_in_cart + $quantity;

        if ($new_qty > $product['stock']) {
            echo json_encode(['success' => false, 'message' => 'Cannot add more. Insufficient stock! Only ' . $product['stock'] . ' available.']);
            exit();
        }

        $_SESSION['cart'][$product_id] = $new_qty;
        echo json_encode(['success' => true, 'message' => 'Product added to cart', 'cart' => getCartDetails($conn)]);
        exit();
    }

    if ($action === 'update') {
        if ($product_id <= 0 || $quantity <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            exit();
        }

        // Check stock in DB
        $sql = "SELECT stock FROM products WHERE id = $product_id";
        $result = mysqli_query($conn, $sql);
        if (mysqli_num_rows($result) === 0) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit();
        }

        $product = mysqli_fetch_assoc($result);
        if ($quantity > $product['stock']) {
            echo json_encode(['success' => false, 'message' => 'Only ' . $product['stock'] . ' units available in stock']);
            exit();
        }

        $_SESSION['cart'][$product_id] = $quantity;
        echo json_encode(['success' => true, 'message' => 'Cart updated', 'cart' => getCartDetails($conn)]);
        exit();
    }

    if ($action === 'remove') {
        if ($product_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
            exit();
        }

        if (isset($_SESSION['cart'][$product_id])) {
            unset($_SESSION['cart'][$product_id]);
        }
        echo json_encode(['success' => true, 'message' => 'Product removed from cart', 'cart' => getCartDetails($conn)]);
        exit();
    }

    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        echo json_encode(['success' => true, 'message' => 'Cart cleared', 'cart' => getCartDetails($conn)]);
        exit();
    }
}

echo json_encode(['success' => false, 'message' => 'Unsupported action or request method']);
?>
