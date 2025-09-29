<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "gree");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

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
    header("Location: shop.php");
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
    
    header("Location: shop.php");
    exit;
}

// Fetch all products (ignore category filtering for now)
$result = $conn->query("SELECT p.*, c.name as category_name FROM products p 
                        LEFT JOIN categories c ON p.category_id = c.id");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Shop</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background: #f9f9f9;
        }
        header {
            background: #232f3e;
            color: white;
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        header h1 { margin: 0; }
        nav a {
            color: white;
            text-decoration: none;
            margin-left: 20px;
            font-weight: bold;
        }
        nav a:hover { color: #ff9900; }
        .message {
            background: #d4edda;
            color: #155724;
            padding: 10px 20px;
            margin: 10px 30px;
            border-radius: 5px;
            border: 1px solid #c3e6cb;
        }
        .products {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 25px;
            padding: 30px;
        }
        .product {
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 8px rgba(0,0,0,0.1);
            padding: 15px;
            text-align: center;
            transition: 0.3s;
        }
        .product:hover { transform: translateY(-5px); }
        .product img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 12px;
        }
        .product h3 {
            font-size: 18px;
            margin: 10px 0;
            color: #232f3e;
        }
        .product p {
            font-size: 14px;
            color: #555;
            margin: 5px 0;
            text-align: justify;
            height: 60px;
            overflow: hidden;
        }
        .price {
            font-size: 18px;
            font-weight: bold;
            color: #b12704;
            margin: 10px 0;
        }
        .btn {
            display: inline-block;
            margin: 5px;
            padding: 10px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: 0.3s;
        }
        .btn-cart {
            background: #ff9900;
            color: white;
        }
        .btn-cart:hover { background: #e68a00; }
        .btn-wishlist {
            background: #007185;
            color: white;
        }
        .btn-wishlist:hover { background: #005f63; }
    </style>
</head>
<body>
    <header>
        <h1>My E-Shop</h1>
        <nav>
            <a href="shop.php">Shop</a>
            <a href="cart.php">Cart</a>
            <a href="wishlist.php">Wishlist</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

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

    <div class="products">
        <?php while($row = $result->fetch_assoc()) { ?>
            <div class="product">
                <img src="uploads/<?php echo htmlspecialchars($row['image']); ?>" alt="Product">
                <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                <p><?php echo htmlspecialchars($row['description']); ?></p>
                <div class="price">₹<?php echo $row['price']; ?></div>
                <small>Category: <?php echo htmlspecialchars($row['category_name']); ?></small><br>

                <!-- Add to Cart -->
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                    <button type="submit" name="add_to_cart" class="btn btn-cart">Add to Cart</button>
                </form>

                <!-- Add to Wishlist -->
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="product_id" value="<?= $row['id']; ?>">
                    <button type="submit" name="add_to_wishlist" class="btn btn-wishlist">Add to Wishlist</button>
                </form>
            </div>
        <?php } ?>
    </div>
</body>
</html>