<?php
session_start();
include("../config/db.php");

header("Content-Type: application/json");

$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. Handle GET request: read products
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
    $category = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : '';

    $where = [];
    if (!empty($search)) {
        $where[] = "(name LIKE '%$search%' OR description LIKE '%$search%')";
    }
    if (!empty($category) && $category !== 'All') {
        $where[] = "category = '$category'";
    }

    $where_clause = "";
    if (count($where) > 0) {
        $where_clause = "WHERE " . implode(" AND ", $where);
    }

    $sql = "SELECT * FROM products $where_clause ORDER BY id DESC";
    $result = mysqli_query($conn, $sql);

    $products = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = [
            'id' => intval($row['id']),
            'name' => $row['name'],
            'description' => $row['description'],
            'price' => floatval($row['price']),
            'stock' => intval($row['stock']),
            'category' => $row['category'],
            'image_url' => $row['image_url'],
            'created_at' => $row['created_at']
        ];
    }

    echo json_encode($products);
    exit();
}

// 2. Handle POST requests: write/modify products (Admin Only)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Forbidden. Admin access required.']);
        exit();
    }

    $input = json_decode(file_get_contents('php://input'), true);
    
    // Fallback to $_POST if JSON reading is empty
    $name = isset($input['name']) ? $input['name'] : (isset($_POST['name']) ? $_POST['name'] : '');
    $description = isset($input['description']) ? $input['description'] : (isset($_POST['description']) ? $_POST['description'] : '');
    $price = isset($input['price']) ? floatval($input['price']) : (isset($_POST['price']) ? floatval($_POST['price']) : 0.0);
    $stock = isset($input['stock']) ? intval($input['stock']) : (isset($_POST['stock']) ? intval($_POST['stock']) : 0);
    $category = isset($input['category']) ? $input['category'] : (isset($_POST['category']) ? $_POST['category'] : 'General');
    $image_url = isset($input['image_url']) ? $input['image_url'] : (isset($_POST['image_url']) ? $_POST['image_url'] : '');
    $product_id = isset($input['id']) ? intval($input['id']) : (isset($_POST['id']) ? intval($_POST['id']) : 0);

    // Add Product
    if ($action === 'create' || empty($action)) {
        if (empty($name) || $price <= 0 || empty($image_url)) {
            echo json_encode(['success' => false, 'message' => 'Please provide valid product name, price, and image.']);
            exit();
        }

        $name_esc = mysqli_real_escape_string($conn, $name);
        $desc_esc = mysqli_real_escape_string($conn, $description);
        $cat_esc = mysqli_real_escape_string($conn, $category);
        $img_esc = mysqli_real_escape_string($conn, $image_url);

        $sql = "INSERT INTO products (name, description, price, stock, category, image_url) 
                VALUES ('$name_esc', '$desc_esc', $price, $stock, '$cat_esc', '$img_esc')";
        
        if (mysqli_query($conn, $sql)) {
            echo json_encode(['success' => true, 'message' => 'Product created successfully', 'product_id' => mysqli_insert_id($conn)]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
        }
        exit();
    }

    // Update Product
    if ($action === 'update') {
        if ($product_id <= 0 || empty($name) || $price <= 0 || empty($image_url)) {
            echo json_encode(['success' => false, 'message' => 'Please provide valid product ID, name, price, and image.']);
            exit();
        }

        $name_esc = mysqli_real_escape_string($conn, $name);
        $desc_esc = mysqli_real_escape_string($conn, $description);
        $cat_esc = mysqli_real_escape_string($conn, $category);
        $img_esc = mysqli_real_escape_string($conn, $image_url);

        $sql = "UPDATE products SET 
                name = '$name_esc', 
                description = '$desc_esc', 
                price = $price, 
                stock = $stock, 
                category = '$cat_esc', 
                image_url = '$img_esc' 
                WHERE id = $product_id";

        if (mysqli_query($conn, $sql)) {
            echo json_encode(['success' => true, 'message' => 'Product updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
        }
        exit();
    }

    // Delete Product
    if ($action === 'delete') {
        if ($product_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
            exit();
        }

        $sql = "DELETE FROM products WHERE id = $product_id";
        if (mysqli_query($conn, $sql)) {
            echo json_encode(['success' => true, 'message' => 'Product deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
        }
        exit();
    }
}

echo json_encode(['success' => false, 'message' => 'Unsupported operation or request method']);
?>
