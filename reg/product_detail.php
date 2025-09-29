<?php
session_start();
$conn = new mysqli("localhost", "root", "", "gree");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get product ID from URL
if (!isset($_GET['id'])) {
    die("Product not found!");
}
$id = intval($_GET['id']);

$result = $conn->query("SELECT * FROM products WHERE id = $id");
if ($result->num_rows == 0) {
    die("Product not found!");
}
$product = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($product['name']); ?> - Product Detail</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(to right, #6a11cb, #2575fc);
            color: #fff;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 900px;
            margin: 40px auto;
            background: #fff;
            color: #333;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        .product-img {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
        }
        .product-info {
            margin-top: 20px;
        }
        .product-info h2 {
            margin: 10px 0;
        }
        .price {
            font-size: 20px;
            font-weight: bold;
            color: #007bff;
        }
        .buttons {
            margin-top: 20px;
        }
        .buttons button {
            background: #2575fc;
            border: none;
            color: #fff;
            padding: 12px 20px;
            margin-right: 10px;
            font-size: 16px;
            cursor: pointer;
            border-radius: 8px;
            transition: 0.3s;
        }
        .buttons button:hover {
            background: #6a11cb;
        }
        a.back {
            display: inline-block;
            margin-top: 20px;
            color: #2575fc;
            text-decoration: none;
        }
        a.back:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>" class="product-img" alt="Product Image">
        
        <div class="product-info">
            <h2><?php echo htmlspecialchars($product['name']); ?></h2>
            <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
            <p class="price">₹<?php echo number_format($product['price'], 2); ?></p>
        </div>

        <div class="buttons">
            <button onclick="alert('Added to Cart!')">🛒 Add to Cart</button>
            <button onclick="alert('Added to Wishlist!')">❤️ Add to Wishlist</button>
        </div>

        <a href="index.php" class="back">← Back to Categories</a>
    </div>
</body>
</html>
