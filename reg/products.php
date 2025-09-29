<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "gree");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Handle Add to Cart
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_to_cart'])) {
    $user_id = (int)$_SESSION['user_id'];
    $product_id = (int)$_POST['product_id'];
    
    // Check if product already exists in cart
    $check = $conn->query("SELECT quantity FROM cart WHERE user_id=$user_id AND product_id=$product_id");
    
    if ($check->num_rows > 0) {
        // Product exists, increment quantity
        $conn->query("UPDATE cart SET quantity = quantity + 1 WHERE user_id=$user_id AND product_id=$product_id");
    } else {
        // Product doesn't exist, add new entry
        $conn->query("INSERT INTO cart (user_id, product_id, quantity) VALUES ($user_id, $product_id, 1)");
    }
    
    // Set success message
    $_SESSION['cart_message'] = "Product added to cart successfully!";
    header("Location: products.php");
    exit;
}

// Handle Add to Wishlist
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_to_wishlist'])) {
    $user_id = (int)$_SESSION['user_id'];
    $product_id = (int)$_POST['product_id'];
    
    // Check if product already exists in wishlist
    $check = $conn->query("SELECT id FROM wishlist WHERE user_id=$user_id AND product_id=$product_id");
    
    if ($check->num_rows == 0) {
        // Product doesn't exist in wishlist, add it
        $conn->query("INSERT INTO wishlist (user_id, product_id) VALUES ($user_id, $product_id)");
        $_SESSION['wishlist_message'] = "Product added to wishlist successfully!";
    } else {
        $_SESSION['wishlist_message'] = "Product already in wishlist!";
    }
    
    header("Location: products.php");
    exit;
}

// fetch all products
$result = $conn->query("SELECT * FROM products");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Products</title>
    <style>
        body { font-family: Arial; background:#f9f9f9; }
        .message {
            background: #d4edda;
            color: #155724;
            padding: 10px 20px;
            margin: 10px 20px;
            border-radius: 5px;
            border: 1px solid #c3e6cb;
        }
        .product-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap:20px; padding:20px; }
        .product { background:#fff; padding:15px; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.1); text-align:center; }
        .product img { max-width:100%; height:200px; object-fit:cover; border-radius:5px; }
        .btn { margin:5px; padding:8px 12px; border:none; border-radius:5px; cursor:pointer; }
        .cart { background:#28a745; color:white; }
        .wishlist { background:#ff4081; color:white; }
    </style>
</head>
<body>
    <h1 style="text-align:center;">All Products</h1>
    
    <?php if (isset($_SESSION['cart_message'])): ?>
        <div class="message">
            <?= $_SESSION['cart_message']; ?>
            <?php unset($_SESSION['cart_message']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['wishlist_message'])): ?>
        <div class="message">
            <?= $_SESSION['wishlist_message']; ?>
            <?php unset($_SESSION['wishlist_message']); ?>
        </div>
    <?php endif; ?>
    
    <div class="product-grid">
        <?php while($row = $result->fetch_assoc()): ?>
            <div class="product">
                <img src="uploads/<?= htmlspecialchars($row['image']); ?>" alt="<?= htmlspecialchars($row['name']); ?>">
                <h3><?= htmlspecialchars($row['name']); ?></h3>
                <p><?= htmlspecialchars($row['description']); ?></p>
                <p><b>₹<?= $row['price']; ?></b></p>

                <!-- Add to Cart -->
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="product_id" value="<?= $row['id']; ?>">
                    <button type="submit" name="add_to_cart" class="btn cart">Add to Cart</button>
                </form>

                <!-- Add to Wishlist -->
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="product_id" value="<?= $row['id']; ?>">
                    <button type="submit" name="add_to_wishlist" class="btn wishlist">Add to Wishlist</button>
                </form>
            </div>
        <?php endwhile; ?>
    </div>
</body>
</html>