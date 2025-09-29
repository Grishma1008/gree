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
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

// Fetch order details
$order_result = $conn->query("
    SELECT o.*, u.name as user_name, u.email
    FROM orders o
    INNER JOIN users u ON o.user_id = u.id
    WHERE o.id = $order_id AND o.user_id = $user_id
");

if ($order_result->num_rows == 0) {
    header("Location: cart.php");
    exit;
}

$order = $order_result->fetch_assoc();

// Fetch order items
$items_result = $conn->query("
    SELECT * FROM order_items 
    WHERE order_id = $order_id
    ORDER BY id
");

$order_items = [];
$total_items = 0;
while($item = $items_result->fetch_assoc()) {
    $order_items[] = $item;
    $total_items += $item['quantity'];
}

// Calculate breakdown
$subtotal = 0;
foreach($order_items as $item) {
    $subtotal += $item['total'];
}
$tax_rate = 0.18;
$shipping = $order['total_amount'] > 500 ? 0 : 50;
$tax = $subtotal * $tax_rate;
?>
<!DOCTYPE html>
<html>
<head>
    <title>Order Confirmation - My E-Shop</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f2f3f7; margin:0; }
        header { background:#232f3e; padding:15px 40px; color:#fff; display:flex; justify-content:space-between; align-items:center; }
        header h1 { margin:0; font-size:22px; }
        nav a { color:white; margin-left:20px; text-decoration:none; font-weight:bold; }
        nav a:hover { color:#ff9900; }

        .confirmation-container { padding:30px; max-width:800px; margin:auto; }
        
        .success-header { 
            background:white; border-radius:10px; padding:40px; 
            text-align:center; margin-bottom:30px; 
            box-shadow:0 4px 12px rgba(0,0,0,0.1);
        }
        .success-icon { font-size:64px; color:#28a745; margin-bottom:20px; }
        .success-title { color:#28a745; font-size:24px; font-weight:bold; margin-bottom:10px; }
        .order-number { color:#232f3e; font-size:18px; margin-bottom:20px; }
        .success-message { color:#666; font-size:14px; line-height:1.6; }
        
        .order-details { background:white; border-radius:10px; padding:30px; margin-bottom:30px; }
        .section-title { color:#232f3e; font-size:18px; font-weight:bold; margin-bottom:15px; border-bottom:2px solid #ff9900; padding-bottom:5px; }
        
        .info-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap:20px; margin-bottom:25px; }
        .info-card { background:#f8f9fa; padding:15px; border-radius:8px; }
        .info-label { font-weight:bold; color:#232f3e; font-size:14px; margin-bottom:5px; }
        .info-value { color:#666; font-size:14px; line-height:1.4; }
        
        .order-items { margin:20px 0; }
        .item { 
            display:flex; align-items:center; padding:15px 0; 
            border-bottom:1px solid #eee; 
        }
        .item:last-child { border-bottom:none; }
        .item-info { flex:1; }
        .item-name { font-weight:bold; color:#232f3e; margin-bottom:3px; }
        .item-details { color:#666; font-size:12px; }
        .item-total { font-weight:bold; color:#b12704; }
        
        .price-breakdown { background:#f8f9fa; border-radius:8px; padding:20px; margin:20px 0; }
        .price-row { display:flex; justify-content:space-between; margin:8px 0; }
        .price-row.total { 
            border-top:2px solid #ddd; margin-top:15px; padding-top:15px; 
            font-weight:bold; font-size:18px; color:#b12704; 
        }
        
        .status-badge { 
            display:inline-block; background:#ffc107; color:#856404; 
            padding:6px 12px; border-radius:15px; font-size:12px; 
            font-weight:bold; text-transform:uppercase;
        }
        
        .action-buttons { text-align:center; margin-top:30px; }
        .btn { 
            display:inline-block; padding:12px 24px; margin:0 10px; 
            border:none; border-radius:6px; font-size:14px; font-weight:bold; 
            text-decoration:none; cursor:pointer; transition:0.3s;
        }
        .btn-primary { background:#ff9900; color:white; }
        .btn-primary:hover { background:#e68a00; }
        .btn-secondary { background:#007185; color:white; }
        .btn-secondary:hover { background:#005f63; }
        
        .timeline { margin:20px 0; }
        .timeline-item { 
            display:flex; align-items:center; margin:15px 0; 
            padding:15px; background:#f8f9fa; border-radius:8px;
        }
        .timeline-icon { 
            width:40px; height:40px; border-radius:50%; 
            display:flex; align-items:center; justify-content:center; 
            margin-right:15px; font-size:16px;
        }
        .timeline-icon.active { background:#28a745; color:white; }
        .timeline-icon.pending { background:#ffc107; color:#856404; }
        .timeline-icon.inactive { background:#e9ecef; color:#6c757d; }
        .timeline-content { flex:1; }
        .timeline-title { font-weight:bold; color:#232f3e; margin-bottom:3px; }
        .timeline-desc { color:#666; font-size:12px; }
        
        @media (max-width: 768px) {
            .confirmation-container { padding:15px; }
            .info-grid { grid-template-columns: 1fr; gap:15px; }
            .item { flex-direction:column; align-items:flex-start; }
            .item-total { margin-top:5px; }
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

    <div class="confirmation-container">
        <!-- Success Header -->
        <div class="success-header">
            <div class="success-icon">✅</div>
            <div class="success-title">Order Placed Successfully!</div>
            <div class="order-number">Order #<?= $order['id']; ?></div>
            <div class="success-message">
                Thank you for your order! We've received your order and will start processing it soon.
                You'll receive email updates about your order status.
            </div>
        </div>

        <!-- Order Details -->
        <div class="order-details">
            <div class="section-title">Order Information</div>
            
            <div class="info-grid">
                <div class="info-card">
                    <div class="info-label">Order Date</div>
                    <div class="info-value"><?= date('F j, Y \a\t g:i A', strtotime($order['created_at'])); ?></div>
                </div>
                <div class="info-card">
                    <div class="info-label">Order Status</div>
                    <div class="info-value">
                        <span class="status-badge"><?= $order['status']; ?></span>
                    </div>
                </div>
                <div class="info-card">
                    <div class="info-label">Payment Method</div>
                    <div class="info-value">
                        <?php if ($order['payment_method'] == 'cod'): ?>
                            💰 Cash on Delivery
                        <?php else: ?>
                            💳 <?= ucfirst($order['payment_method']); ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="info-card">
                    <div class="info-label">Total Amount</div>
                    <div class="info-value" style="font-weight:bold; color:#b12704; font-size:16px;">
                        ₹<?= number_format($order['total_amount']); ?>
                    </div>
                </div>
            </div>

            <!-- Shipping Address -->
            <div class="info-card">
                <div class="info-label">Shipping Address</div>
                <div class="info-value"><?= nl2br(htmlspecialchars($order['shipping_address'])); ?></div>
            </div>

            <!-- Order Items -->
            <div class="section-title" style="margin-top:25px;">Order Items (<?= $total_items; ?> items)</div>
            <div class="order-items">
                <?php foreach($order_items as $item): ?>
                <div class="item">
                    <div class="item-info">
                        <div class="item-name"><?= htmlspecialchars($item['product_name']); ?></div>
                        <div class="item-details">₹<?= number_format($item['price']); ?> × <?= $item['quantity']; ?></div>
                    </div>
                    <div class="item-total">₹<?= number_format($item['total']); ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Price Breakdown -->
            <div class="price-breakdown">
                <div class="price-row">
                    <span>Subtotal:</span>
                    <span>₹<?= number_format($subtotal); ?></span>
                </div>
                <div class="price-row">
                    <span>Shipping:</span>
                    <span>
                        <?php if ($shipping == 0): ?>
                            <span style="color:#28a745;">FREE</span>
                        <?php else: ?>
                            ₹<?= number_format($shipping); ?>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="price-row">
                    <span>GST (18%):</span>
                    <span>₹<?= number_format($tax); ?></span>
                </div>
                <div class="price-row total">
                    <span>Total Amount:</span>
                    <span>₹<?= number_format($order['total_amount']); ?></span>
                </div>
            </div>
        </div>

        <!-- Order Timeline -->
        <div class="order-details">
            <div class="section-title">Order Timeline</div>
            <div class="timeline">
                <div class="timeline-item">
                    <div class="timeline-icon active">✓</div>
                    <div class="timeline-content">
                        <div class="timeline-title">Order Placed</div>
                        <div class="timeline-desc"><?= date('M j, Y \a\t g:i A', strtotime($order['created_at'])); ?></div>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-icon pending">📦</div>
                    <div class="timeline-content">
                        <div class="timeline-title">Processing</div>
                        <div class="timeline-desc">We're preparing your order</div>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-icon inactive">🚚</div>
                    <div class="timeline-content">
                        <div class="timeline-title">Shipped</div>
                        <div class="timeline-desc">Your order is on the way</div>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-icon inactive">🎉</div>
                    <div class="timeline-content">
                        <div class="timeline-title">Delivered</div>
                        <div class="timeline-desc">Order delivered successfully</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="shop.php" class="btn btn-primary">Continue Shopping</a>
            <a href="orders.php" class="btn btn-secondary">View All Orders</a>
        </div>
    </div>

    <script>
        // Auto-refresh page after 30 seconds to show any status updates
        setTimeout(function() {
            // Could add AJAX call here to check for status updates
        }, 30000);
    </script>
</body>
</html>