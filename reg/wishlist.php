<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "gree");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_id = (int)$_SESSION['user_id'];

// Handle Add/Remove/Move to Cart
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_to_wishlist'])) {
        $pid = (int)$_POST['product_id'];
        // Check if product already exists in wishlist
        $check = $conn->query("SELECT id FROM wishlist WHERE user_id=$user_id AND product_id=$pid");
        
        if ($check->num_rows == 0) {
            $conn->query("INSERT INTO wishlist (user_id, product_id) VALUES ($user_id, $pid)");
            $_SESSION['wishlist_message'] = "Product added to wishlist successfully!";
        } else {
            $_SESSION['wishlist_message'] = "Product already in your wishlist!";
        }
        
        header("Location: wishlist.php");
        exit;
        
    } elseif (isset($_POST['remove'])) {
        $pid = (int)$_POST['remove'];
        $conn->query("DELETE FROM wishlist WHERE user_id=$user_id AND product_id=$pid");
        $_SESSION['wishlist_message'] = "Product removed from wishlist!";
        
        header("Location: wishlist.php");
        exit;
        
    } elseif (isset($_POST['move_to_cart'])) {
        $pid = (int)$_POST['product_id'];
        
        // Check if product already exists in cart
        $check = $conn->query("SELECT quantity FROM cart WHERE user_id=$user_id AND product_id=$pid");
        
        if ($check->num_rows > 0) {
            // Product exists in cart, increment quantity
            $conn->query("UPDATE cart SET quantity = quantity + 1 WHERE user_id=$user_id AND product_id=$pid");
        } else {
            // Product doesn't exist in cart, add new entry
            $conn->query("INSERT INTO cart (user_id, product_id, quantity) VALUES ($user_id, $pid, 1)");
        }
        
        // Remove from wishlist
        $conn->query("DELETE FROM wishlist WHERE user_id=$user_id AND product_id=$pid");
        
        $_SESSION['wishlist_message'] = "Product moved to cart successfully!";
        header("Location: wishlist.php");
        exit;
    }
}

// Fetch wishlist items
$result = $conn->query("
    SELECT p.id, p.name, p.price, p.image, p.description
    FROM wishlist w
    INNER JOIN products p ON w.product_id = p.id
    WHERE w.user_id = $user_id
    ORDER BY w.id DESC
");

$wishlist_count = $result->num_rows;
?>
<!DOCTYPE html>
<html>
<head>
    <title>Your Wishlist</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f9f9f9; margin:0; }
        header { background:#232f3e; padding:15px 40px; color:#fff; display:flex; justify-content:space-between; align-items:center; }
        header h1 { margin:0; }
        nav a { color:white; margin-left:20px; text-decoration:none; font-weight:bold; }
        nav a:hover { color:#ff9900; }

        .message {
            background: #d4edda;
            color: #155724;
            padding: 10px 20px;
            margin: 10px 30px;
            border-radius: 5px;
            border: 1px solid #c3e6cb;
        }

        .wishlist-container { padding:30px; max-width:1200px; margin:auto; }
        .header-section { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        h2 { color:#232f3e; margin: 0; }
        .wishlist-count { background: #ff9900; color: white; padding: 5px 12px; border-radius: 15px; font-size: 14px; }

        .grid { display:grid; grid-template-columns: repeat(auto-fill,minmax(280px,1fr)); gap:25px; }
        .card { 
            background:white; 
            border-radius:12px; 
            box-shadow:0 4px 12px rgba(0,0,0,0.1); 
            padding:20px; 
            text-align:center;
            transition: transform 0.3s ease;
        }
        .card:hover { transform: translateY(-5px); }
        .card img { width:100%; height:200px; object-fit:cover; border-radius:8px; margin-bottom: 15px; }
        .card h3 { margin:10px 0; color: #232f3e; font-size: 18px; }
        .card p { color: #666; font-size: 14px; margin: 10px 0; text-align: left; }
        .price { color:#b12704; font-weight:bold; font-size: 20px; margin: 15px 0; }
        
        .btn { margin:5px; padding:10px 15px; border:none; border-radius:6px; cursor:pointer; font-size:14px; font-weight: bold; transition: 0.3s; }
        .btn-remove { background:#dc3545; color:white; }
        .btn-remove:hover { background:#c82333; }
        .btn-cart { background:#28a745; color:white; }
        .btn-cart:hover { background:#218838; }
        
        .empty-wishlist { 
            text-align: center; 
            padding: 60px 20px; 
            background: white; 
            border-radius: 12px; 
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .empty-wishlist h3 { color: #666; margin-bottom: 15px; }
        .empty-wishlist a { 
            display: inline-block; 
            background: #ff9900; 
            color: white; 
            padding: 12px 24px; 
            text-decoration: none; 
            border-radius: 6px; 
            font-weight: bold;
            transition: 0.3s;
        }
        .empty-wishlist a:hover { background: #e68a00; }

        .actions { margin-top: 15px; }
        .actions form { display: inline-block; margin: 0 3px; }
    </style>
</head>
<body>
    <header>
        <h1>My E-Shop</h1>
        <nav>
            <a href="shop.php">Shop</a>
            <a href="products.php">Products</a>
            <a href="cart.php">Cart</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <?php if (isset($_SESSION['wishlist_message'])): ?>
        <div class="message">
            <?= $_SESSION['wishlist_message']; ?>
            <?php unset($_SESSION['wishlist_message']); ?>
        </div>
    <?php endif; ?>

    <div class="wishlist-container">
        <div class="header-section">
            <h2>Your Wishlist</h2>
            <?php if ($wishlist_count > 0): ?>
                <span class="wishlist-count"><?= $wishlist_count; ?> item<?= $wishlist_count > 1 ? 's' : ''; ?></span>
            <?php endif; ?>
        </div>

        <?php if ($wishlist_count > 0): ?>
            <div class="grid">
                <?php while($row = $result->fetch_assoc()): ?>
                    <div class="card">
                        <img src="uploads/<?= htmlspecialchars($row['image']); ?>" alt="<?= htmlspecialchars($row['name']); ?>">
                        <h3><?= htmlspecialchars($row['name']); ?></h3>
                        <p><?= htmlspecialchars(substr($row['description'], 0, 100)) . (strlen($row['description']) > 100 ? '...' : ''); ?></p>
                        <div class="price">₹<?= number_format($row['price']); ?></div>
                        
                        <div class="actions">
                            <!-- Move to Cart -->
                            <form method="POST">
                                <input type="hidden" name="product_id" value="<?= $row['id']; ?>">
                                <button type="submit" name="move_to_cart" class="btn btn-cart">Move to Cart</button>
                            </form>
                            
                            <!-- Remove from Wishlist -->
                            <form method="POST">
                                <button type="submit" name="remove" value="<?= $row['id']; ?>" class="btn btn-remove" 
                                        onclick="return confirm('Are you sure you want to remove this item from your wishlist?')">Remove</button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-wishlist">
                <h3>Your wishlist is empty! 💝</h3>
                <p>Start adding products you love to keep track of them.</p>
                <a href="shop.php">Continue Shopping</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>