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

// Handle Add/Update/Remove
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['remove'])) {
        $pid = (int)$_POST['remove'];
        $conn->query("DELETE FROM cart WHERE user_id=$user_id AND product_id=$pid");
    } elseif (isset($_POST['update_qty'])) {
        $pid = (int)$_POST['product_id'];
        $qty = max(1, (int)$_POST['quantity']);
        $conn->query("UPDATE cart SET quantity=$qty WHERE user_id=$user_id AND product_id=$pid");
    } elseif (isset($_POST['product_id']) && !isset($_POST['update_qty']) && !isset($_POST['remove'])) {
        // Handle Add to Cart from other pages
        $pid = (int)$_POST['product_id'];
        
        // Check if product already exists in cart
        $check = $conn->query("SELECT quantity FROM cart WHERE user_id=$user_id AND product_id=$pid");
        
        if ($check->num_rows > 0) {
            // Product exists, increment quantity
            $conn->query("UPDATE cart SET quantity = quantity + 1 WHERE user_id=$user_id AND product_id=$pid");
        } else {
            // Product doesn't exist, add new entry
            $conn->query("INSERT INTO cart (user_id, product_id, quantity) VALUES ($user_id, $pid, 1)");
        }
        
        // Redirect back to cart page to show updated cart
        header("Location: cart.php");
        exit;
    }
}

// Fetch cart items
$result = $conn->query("
    SELECT p.id, p.name, p.price, p.image, c.quantity 
    FROM cart c
    INNER JOIN products p ON c.product_id = p.id
    WHERE c.user_id = $user_id
");

// Calculate totals
$grand_total = 0;
$total_items = 0;
$cart_items = [];
while($row = $result->fetch_assoc()) {
    $cart_items[] = $row;
    $grand_total += $row['price'] * $row['quantity'];
    $total_items += $row['quantity'];
}

// Calculate additional charges
$shipping_charge = $grand_total > 500 ? 0 : 50; // Free shipping above ₹500
$tax_rate = 0.18; // 18% GST
$tax_amount = $grand_total * $tax_rate;
$final_total = $grand_total + $shipping_charge + $tax_amount;
?>
<!DOCTYPE html>
<html>
<head>
    <title>Your Cart</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f2f3f7; margin:0; }
        header { background:#232f3e; padding:15px 40px; color:#fff; display:flex; justify-content:space-between; align-items:center; }
        header h1 { margin:0; font-size:22px; }
        nav a { color:white; margin-left:20px; text-decoration:none; font-weight:bold; }
        nav a:hover { color:#ff9900; }

        .cart-container { padding:30px; max-width:1200px; margin:auto; display:grid; grid-template-columns: 2fr 1fr; gap:30px; }
        .cart-items { background:white; border-radius:10px; padding:20px; }
        .cart-summary { background:white; border-radius:10px; padding:20px; height:fit-content; }

        h2 { color:#232f3e; margin-bottom:20px; }

        table { width:100%; border-collapse: collapse; }
        th, td { padding:15px; text-align:center; border-bottom:1px solid #ddd; }
        th { background:#ff9900; color:white; font-size:15px; }
        tr:hover { background:#fafafa; }

        img { width:80px; height:80px; object-fit:cover; border-radius:8px; }
        .price { color:#b12704; font-weight:bold; }

        .btn { padding:8px 12px; border:none; border-radius:6px; cursor:pointer; font-size:14px; }
        .btn-remove { background:#d9534f; color:white; }
        .btn-remove:hover { background:#b52b27; }
        .btn-update { background:#007185; color:white; }
        .btn-update:hover { background:#005f63; }

        .summary-row { display:flex; justify-content:space-between; margin:10px 0; padding:5px 0; }
        .summary-row.total { border-top:2px solid #ddd; margin-top:15px; padding-top:15px; font-weight:bold; font-size:18px; }
        
        .checkout-section { margin-top:20px; }
        .payment-options { margin:15px 0; }
        .payment-option { 
            display:flex; align-items:center; padding:12px; border:2px solid #ddd; 
            border-radius:8px; margin:8px 0; cursor:pointer; transition:0.3s;
        }
        .payment-option:hover { border-color:#ff9900; }
        .payment-option.selected { border-color:#ff9900; background:#fff8f0; }
        .payment-option input[type="radio"] { margin-right:10px; }
        .payment-option .payment-info { flex:1; }
        .payment-option .payment-title { font-weight:bold; color:#232f3e; }
        .payment-option .payment-desc { font-size:12px; color:#666; margin-top:3px; }

        .checkout-btn { 
            width:100%; background:#ff9900; color:white; padding:15px; 
            border:none; border-radius:8px; font-size:16px; font-weight:bold; 
            cursor:pointer; transition:0.3s; margin-top:15px;
        }
        .checkout-btn:hover { background:#e68a00; }
        .checkout-btn:disabled { background:#ccc; cursor:not-allowed; }

        .empty { background:white; padding:40px; border-radius:10px; text-align:center; color:#666; font-size:18px; grid-column:1/-1; }

        .mobile-responsive { display:none; }
        
        @media (max-width: 768px) {
            .cart-container { grid-template-columns: 1fr; gap:20px; padding:15px; }
            table, thead, tbody, th, td, tr { display: block; }
            thead tr { position: absolute; top: -9999px; left: -9999px; }
            tr { margin-bottom: 15px; border: 1px solid #ccc; border-radius: 8px; padding: 10px; }
            td { border: none; position: relative; padding-left: 50%; text-align: right; }
            td:before { 
                content: attr(data-label) ": "; 
                position: absolute; left: 6px; width: 45%; 
                padding-right: 10px; white-space: nowrap; 
                font-weight: bold; text-align: left;
            }
            .mobile-responsive { display: block; }
        }
    </style>
</head>
<body>
    <header>
        <h1>My E-Shop</h1>
        <nav>
            <a href="shop.php">Shop</a>
            <a href="products.php">Products</a>
            <a href="wishlist.php">Wishlist</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <div class="cart-container">
        <?php if (empty($cart_items)): ?>
            <div class="empty">
                <p>Your cart is empty 😕</p>
                <a href="products.php" style="color:#ff9900; font-weight:bold;">Continue Shopping</a>
            </div>
        <?php else: ?>
            <!-- Cart Items Section -->
            <div class="cart-items">
                <h2>Shopping Cart (<?= $total_items; ?> items)</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Product</th>
                            <th>Price (₹)</th>
                            <th>Quantity</th>
                            <th>Total</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($cart_items as $row): 
                            $item_total = $row['price'] * $row['quantity'];
                        ?>
                        <tr>
                            <td data-label="Image">
                                <img src="uploads/<?= htmlspecialchars($row['image']); ?>" alt="<?= htmlspecialchars($row['name']); ?>">
                            </td>
                            <td data-label="Product"><?= htmlspecialchars($row['name']); ?></td>
                            <td data-label="Price" class="price">₹<?= number_format($row['price']); ?></td>
                            <td data-label="Quantity">
                                <form method="POST" style="display:inline-flex; gap:5px; justify-content:center;">
                                    <input type="hidden" name="product_id" value="<?= $row['id']; ?>">
                                    <input type="number" name="quantity" value="<?= $row['quantity']; ?>" min="1" max="10" style="width:60px; text-align:center; border:1px solid #ddd; border-radius:4px; padding:5px;">
                                    <button type="submit" name="update_qty" class="btn btn-update">Update</button>
                                </form>
                            </td>
                            <td data-label="Total" class="price">₹<?= number_format($item_total); ?></td>
                            <td data-label="Action">
                                <form method="POST">
                                    <button type="submit" name="remove" value="<?= $row['id']; ?>" class="btn btn-remove" 
                                            onclick="return confirm('Remove this item from cart?')">Remove</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Cart Summary & Checkout Section -->
            <div class="cart-summary">
                <h2>Order Summary</h2>
                
                <div class="summary-row">
                    <span>Subtotal (<?= $total_items; ?> items):</span>
                    <span class="price">₹<?= number_format($grand_total); ?></span>
                </div>
                
                <div class="summary-row">
                    <span>Shipping Charge:</span>
                    <span class="price">
                        <?php if ($shipping_charge == 0): ?>
                            <span style="color:#28a745;">FREE</span>
                        <?php else: ?>
                            ₹<?= number_format($shipping_charge); ?>
                        <?php endif; ?>
                    </span>
                </div>
                
                <div class="summary-row">
                    <span>GST (18%):</span>
                    <span class="price">₹<?= number_format($tax_amount); ?></span>
                </div>
                
                <div class="summary-row total">
                    <span>Total Amount:</span>
                    <span class="price">₹<?= number_format($final_total); ?></span>
                </div>

                <?php if ($grand_total < 500): ?>
                    <p style="color:#28a745; font-size:12px; text-align:center; margin:10px 0;">
                        Add ₹<?= number_format(500 - $grand_total); ?> more for FREE shipping!
                    </p>
                <?php endif; ?>

                <div class="checkout-section">
                    <h3>Select Payment Method</h3>
                    <form action="checkout.php" method="POST" id="checkoutForm">
                        <div class="payment-options">
                            <div class="payment-option selected" onclick="selectPayment(this)">
                                <input type="radio" name="payment_method" value="cod" checked required>
                                <div class="payment-info">
                                    <div class="payment-title">💰 Cash on Delivery</div>
                                    <div class="payment-desc">Pay when your order arrives at your doorstep</div>
                                </div>
                            </div>
                            
                            <div class="payment-option" onclick="selectPayment(this)" style="opacity:0.6;">
                                <input type="radio" name="payment_method" value="online" disabled>
                                <div class="payment-info">
                                    <div class="payment-title">💳 Online Payment</div>
                                    <div class="payment-desc">Credit/Debit Card, UPI, Net Banking (Coming Soon)</div>
                                </div>
                            </div>
                            
                            <div class="payment-option" onclick="selectPayment(this)" style="opacity:0.6;">
                                <input type="radio" name="payment_method" value="wallet" disabled>
                                <div class="payment-info">
                                    <div class="payment-title">📱 Digital Wallet</div>
                                    <div class="payment-desc">PhonePe, Google Pay, Paytm (Coming Soon)</div>
                                </div>
                            </div>
                        </div>

                        <input type="hidden" name="subtotal" value="<?= $grand_total; ?>">
                        <input type="hidden" name="shipping" value="<?= $shipping_charge; ?>">
                        <input type="hidden" name="tax" value="<?= $tax_amount; ?>">
                        <input type="hidden" name="total" value="<?= $final_total; ?>">
                        
                        <button type="submit" class="checkout-btn">
                            Proceed to Checkout - ₹<?= number_format($final_total); ?>
                        </button>
                    </form>
                </div>
                
                <div style="text-align:center; margin-top:15px;">
                    <a href="shop.php" style="color:#007185; text-decoration:none; font-size:14px;">
                        ← Continue Shopping
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function selectPayment(element) {
            // Remove selected class from all options
            document.querySelectorAll('.payment-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            // Add selected class to clicked option
            element.classList.add('selected');
            
            // Check the radio button
            const radio = element.querySelector('input[type="radio"]');
            if (!radio.disabled) {
                radio.checked = true;
            }
        }
    </script>
</body>
</html>