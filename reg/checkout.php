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

// Handle order submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['place_order'])) {
    $full_name = trim($_POST['full_name']);
    $shipping_address = trim($_POST['shipping_address']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $payment_method = $_POST['payment_method'];
    $subtotal = (float)$_POST['subtotal'];
    $shipping = (float)$_POST['shipping'];
    $tax = (float)$_POST['tax'];
    $total = (float)$_POST['total'];
    
    // Validate required fields
    if (empty($full_name) || empty($shipping_address) || empty($phone)) {
        $error = "Please fill in all required fields.";
    } else {
        // Get cart items
        $cart_result = $conn->query("
            SELECT p.id, p.name, p.price, c.quantity
            FROM cart c
            INNER JOIN products p ON c.product_id = p.id
            WHERE c.user_id = $user_id
        ");
        
        if ($cart_result->num_rows == 0) {
            $error = "Your cart is empty!";
        } else {
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // Insert order
                $order_stmt = $conn->prepare("
                    INSERT INTO orders (user_id, total_amount, shipping_address, phone, payment_method, status, created_at)
                    VALUES (?, ?, ?, ?, ?, 'Pending', NOW())
                ");
                $order_stmt->bind_param("idsss", $user_id, $total, $shipping_address, $phone, $payment_method);
                $order_stmt->execute();
                
                $order_id = $conn->insert_id;
                
                // Insert order items
                $order_item_stmt = $conn->prepare("
                    INSERT INTO order_items (order_id, product_id, product_name, price, quantity, total)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                
                while($item = $cart_result->fetch_assoc()) {
                    $item_total = $item['price'] * $item['quantity'];
                    $order_item_stmt->bind_param("iisdid", 
                        $order_id, $item['id'], $item['name'], 
                        $item['price'], $item['quantity'], $item_total
                    );
                    $order_item_stmt->execute();
                }
                
                // Clear cart
                $conn->query("DELETE FROM cart WHERE user_id = $user_id");
                
                // Commit transaction
                $conn->commit();
                
                // Redirect to order confirmation
                header("Location: order_confirmation.php?order_id=" . $order_id);
                exit;
                
            } catch (Exception $e) {
                // Rollback transaction
                $conn->rollback();
                $error = "Error placing order. Please try again.";
            }
        }
    }
}

// Get POST data from cart
$subtotal = isset($_POST['subtotal']) ? (float)$_POST['subtotal'] : 0;
$shipping = isset($_POST['shipping']) ? (float)$_POST['shipping'] : 0;
$tax = isset($_POST['tax']) ? (float)$_POST['tax'] : 0;
$total = isset($_POST['total']) ? (float)$_POST['total'] : 0;
$payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : 'cod';

// If no POST data, redirect to cart
if ($total == 0) {
    header("Location: cart.php");
    exit;
}

// Get cart items for display
$cart_result = $conn->query("
    SELECT p.id, p.name, p.price, p.image, c.quantity
    FROM cart c
    INNER JOIN products p ON c.product_id = p.id
    WHERE c.user_id = $user_id
");

$cart_items = [];
while($row = $cart_result->fetch_assoc()) {
    $cart_items[] = $row;
}

if (empty($cart_items)) {
    header("Location: cart.php");
    exit;
}

// Get user info for prefilling - compatible with your existing users table
$user_result = $conn->query("SELECT username, email FROM users WHERE id = $user_id");
$user = $user_result->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Checkout - My E-Shop</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f2f3f7; margin:0; }
        header { background:#232f3e; padding:15px 40px; color:#fff; display:flex; justify-content:space-between; align-items:center; }
        header h1 { margin:0; font-size:22px; }
        nav a { color:white; margin-left:20px; text-decoration:none; font-weight:bold; }
        nav a:hover { color:#ff9900; }

        .checkout-container { padding:30px; max-width:1200px; margin:auto; display:grid; grid-template-columns: 1fr 400px; gap:30px; }
        
        .checkout-form { background:white; border-radius:10px; padding:30px; }
        .order-summary { background:white; border-radius:10px; padding:25px; height:fit-content; }
        
        h2 { color:#232f3e; margin-bottom:20px; border-bottom:2px solid #ff9900; padding-bottom:10px; }
        
        .form-group { margin-bottom:20px; }
        .form-group label { display:block; margin-bottom:5px; font-weight:bold; color:#232f3e; }
        .form-group input, .form-group textarea, .form-group select { 
            width:100%; padding:12px; border:2px solid #ddd; border-radius:6px; 
            font-size:14px; box-sizing:border-box; transition:0.3s;
        }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus { 
            border-color:#ff9900; outline:none; 
        }
        .form-group textarea { height:80px; resize:vertical; }
        
        .required { color:#d9534f; }
        
        .error { background:#f8d7da; color:#721c24; padding:12px; border-radius:6px; margin-bottom:20px; }
        .success { background:#d4edda; color:#155724; padding:12px; border-radius:6px; margin-bottom:20px; }
        
        .payment-info { 
            background:#fff8f0; border:2px solid #ff9900; border-radius:8px; 
            padding:15px; margin:15px 0; display:flex; align-items:center;
        }
        .payment-info .icon { font-size:24px; margin-right:10px; }
        .payment-info .details { flex:1; }
        .payment-title { font-weight:bold; color:#232f3e; }
        .payment-desc { font-size:12px; color:#666; margin-top:3px; }
        
        .order-item { 
            display:flex; align-items:center; padding:12px 0; 
            border-bottom:1px solid #eee; 
        }
        .order-item:last-child { border-bottom:none; }
        .order-item img { width:50px; height:50px; object-fit:cover; border-radius:6px; margin-right:12px; }
        .item-details { flex:1; }
        .item-name { font-weight:bold; color:#232f3e; font-size:14px; }
        .item-price { color:#666; font-size:12px; }
        .item-total { font-weight:bold; color:#b12704; }
        
        .summary-row { display:flex; justify-content:space-between; margin:8px 0; padding:5px 0; }
        .summary-row.total { 
            border-top:2px solid #ddd; margin-top:15px; padding-top:15px; 
            font-weight:bold; font-size:18px; color:#b12704; 
        }
        
        .place-order-btn { 
            width:100%; background:#28a745; color:white; padding:15px; 
            border:none; border-radius:8px; font-size:16px; font-weight:bold; 
            cursor:pointer; transition:0.3s; margin-top:20px;
        }
        .place-order-btn:hover { background:#218838; }
        
        .back-link { 
            display:inline-block; color:#007185; text-decoration:none; 
            margin-bottom:20px; font-weight:bold;
        }
        .back-link:hover { color:#005f63; }
        
        @media (max-width: 768px) {
            .checkout-container { grid-template-columns: 1fr; gap:20px; padding:15px; }
        }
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

    <div class="checkout-container">
        <!-- Checkout Form -->
        <div class="checkout-form">
            <a href="cart.php" class="back-link">← Back to Cart</a>
            
            <h2>Checkout</h2>
            
            <?php if (isset($error)): ?>
                <div class="error"><?= $error; ?></div>
            <?php endif; ?>

            <form method="POST" id="checkoutForm">
                <!-- Shipping Information -->
                <h3 style="color:#232f3e; margin-bottom:15px;">Shipping Information</h3>
                
                <div class="form-group">
                    <label for="full_name">Full Name <span class="required">*</span></label>
                    <input type="text" id="full_name" name="full_name" 
                           value="<?= isset($user['username']) ? htmlspecialchars($user['username']) : ''; ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" 
                           value="<?= isset($user['email']) ? htmlspecialchars($user['email']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone Number <span class="required">*</span></label>
                    <input type="tel" id="phone" name="phone" 
                           placeholder="Enter your 10-digit phone number" 
                           pattern="[0-9]{10}" required>
                </div>
                
                <div class="form-group">
                    <label for="shipping_address">Shipping Address <span class="required">*</span></label>
                    <textarea id="shipping_address" name="shipping_address" 
                              placeholder="Enter your complete address including city, state, and PIN code" 
                              required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="order_notes">Order Notes (Optional)</label>
                    <textarea id="order_notes" name="order_notes" 
                              placeholder="Any special instructions for your order"></textarea>
                </div>

                <!-- Payment Method -->
                <h3 style="color:#232f3e; margin:25px 0 15px;">Payment Method</h3>
                
                <div class="payment-info">
                    <div class="icon">💰</div>
                    <div class="details">
                        <div class="payment-title">Cash on Delivery (COD)</div>
                        <div class="payment-desc">Pay when your order arrives at your doorstep. No advance payment required.</div>
                    </div>
                </div>
                
                <!-- Hidden fields -->
                <input type="hidden" name="payment_method" value="<?= $payment_method; ?>">
                <input type="hidden" name="subtotal" value="<?= $subtotal; ?>">
                <input type="hidden" name="shipping" value="<?= $shipping; ?>">
                <input type="hidden" name="tax" value="<?= $tax; ?>">
                <input type="hidden" name="total" value="<?= $total; ?>">
                
                <button type="submit" name="place_order" class="place-order-btn">
                    Place Order - ₹<?= number_format($total); ?>
                </button>
            </form>
        </div>

        <!-- Order Summary -->
        <div class="order-summary">
            <h2>Order Summary</h2>
            
            <div style="max-height:300px; overflow-y:auto; margin-bottom:20px;">
                <?php foreach($cart_items as $item): 
                    $item_total = $item['price'] * $item['quantity'];
                ?>
                <div class="order-item">
                    <img src="uploads/<?= htmlspecialchars($item['image']); ?>" alt="<?= htmlspecialchars($item['name']); ?>">
                    <div class="item-details">
                        <div class="item-name"><?= htmlspecialchars($item['name']); ?></div>
                        <div class="item-price">₹<?= number_format($item['price']); ?> × <?= $item['quantity']; ?></div>
                    </div>
                    <div class="item-total">₹<?= number_format($item_total); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="summary-row">
                <span>Subtotal:</span>
                <span>₹<?= number_format($subtotal); ?></span>
            </div>
            
            <div class="summary-row">
                <span>Shipping:</span>
                <span>
                    <?php if ($shipping == 0): ?>
                        <span style="color:#28a745;">FREE</span>
                    <?php else: ?>
                        ₹<?= number_format($shipping); ?>
                    <?php endif; ?>
                </span>
            </div>
            
            <div class="summary-row">
                <span>GST (18%):</span>
                <span>₹<?= number_format($tax); ?></span>
            </div>
            
            <div class="summary-row total">
                <span>Total Amount:</span>
                <span>₹<?= number_format($total); ?></span>
            </div>
            
            <div style="background:#f8f9fa; padding:15px; border-radius:6px; margin-top:15px; font-size:12px; color:#666;">
                <p><strong>🚚 Delivery Information:</strong></p>
                <ul style="margin:5px 0; padding-left:20px;">
                    <li>Standard delivery: 3-7 business days</li>
                    <li>Free shipping on orders above ₹500</li>
                    <li>Cash on Delivery available</li>
                </ul>
            </div>
        </div>
    </div>

    <script>
        // Phone number validation
        document.getElementById('phone').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);
        });

        // Form submission validation
        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            const phone = document.getElementById('phone').value;
            const address = document.getElementById('shipping_address').value;
            
            if (phone.length !== 10) {
                alert('Please enter a valid 10-digit phone number.');
                e.preventDefault();
                return false;
            }
            
            if (address.trim().length < 10) {
                alert('Please enter a complete shipping address.');
                e.preventDefault();
                return false;
            }
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.textContent = 'Processing Order...';
            submitBtn.disabled = true;
        });
    </script>
</body>
</html>