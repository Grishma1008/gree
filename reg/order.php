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

// Fetch user's orders
$orders_result = $conn->query("
    SELECT o.*, 
           COUNT(oi.id) as item_count,
           SUM(oi.quantity) as total_items
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.user_id = $user_id
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Orders - My E-Shop</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f2f3f7; margin:0; }
        header { background:#232f3e; padding:15px 40px; color:#fff; display:flex; justify-content:space-between; align-items:center; }
        header h1 { margin:0; font-size:22px; }
        nav a { color:white; margin-left:20px; text-decoration:none; font-weight:bold; }
        nav a:hover { color:#ff9900; }

        .orders-container { padding:30px; max-width:1000px; margin:auto; }
        h2 { color:#232f3e; margin-bottom:25px; }

        .order-card { 
            background:white; border-radius:10px; padding:25px; margin-bottom:20px; 
            box-shadow:0 4px 12px rgba(0,0,0,0.1); transition:0.3s;
        }
        .order-card:hover { transform:translateY(-2px); }

        .order-header { 
            display:flex; justify-content:space-between; align-items:center; 
            margin-bottom:15px; padding-bottom:15px; border-bottom:1px solid #eee;
        }
        .order-info { display:flex; align-items:center; gap:20px; }
        .order-id { font-weight:bold; color:#232f3e; font-size:18px; }
        .order-date { color:#666; font-size:14px; }
        .order-items-count { color:#666; font-size:14px; }

        .status-badge { 
            padding:6px 12px; border-radius:15px; font-size:12px; 
            font-weight:bold; text-transform:uppercase;
        }
        .status-pending { background:#fff3cd; color:#856404; }
        .status-processing { background:#cce7ff; color:#004085; }
        .status-shipped { background:#d4edda; color:#155724; }
        .status-delivered { background:#d1ecf1; color:#0c5460; }
        .status-cancelled { background:#f8d7da; color:#721c24; }

        .order-details { display:grid; grid-template-columns: 2fr 1fr; gap:20px; }
        .order-summary { }
        .order-actions { text-align:right; }

        .summary-item { display:flex; justify-content:space-between; margin:5px 0; }
        .total-amount { 
            font-weight:bold; color:#b12704; font-size:18px; 
            margin-top:10px; padding-top:10px; border-top:1px solid #eee;
        }

        .btn { 
            display:inline-block; padding:8px 16px; margin:5px; 
            border:none; border-radius:6px; font-size:14px; font-weight:bold; 
            text-decoration:none; cursor:pointer; transition:0.3s;
        }
        .btn-primary { background:#ff9900; color:white; }
        .btn-primary:hover { background:#e68a00; }
        .btn-secondary { background:#007185; color:white; }
        .btn-secondary:hover { background:#005f63; }

        .empty-orders { 
            text-align:center; background:white; padding:60px 20px; 
            border-radius:10px; box-shadow:0 4px 12px rgba(0,0,0,0.1);
        }
        .empty-orders h3 { color:#666; margin-bottom:15px; }
        .empty-orders a { 
            display:inline-block; background:#ff9900; color:white; 
            padding:12px 24px; text-decoration:none; border-radius:6px; 
            font-weight:bold; transition:0.3s;
        }
        .empty-orders a:hover { background:#e68a00; }

        @media (max-width: 768px) {
            .orders-container { padding:15px; }
            .order-header { flex-direction:column; align-items:flex-start; gap:10px; }
            .order-info { flex-direction:column; align-items:flex-start; gap:5px; }
            .order-details { grid-template-columns:1fr; gap:15px; }
            .order-actions { text-align:left; }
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
            <a href="wishlist.php">Wishlist</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <div class="orders-container">
        <h2>My Orders</h2>

        <?php if ($orders_result->num_rows > 0): ?>
            <?php while($order = $orders_result->fetch_assoc()): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div class="order-info">
                            <div class="order-id">Order #<?= $order['id']; ?></div>
                            <div class="order-date">
                                Placed on <?= date('M j, Y', strtotime($order['created_at'])); ?>
                            </div>
                            <div class="order-items-count">
                                <?= $order['total_items']; ?> item<?= $order['total_items'] > 1 ? 's' : ''; ?>
                            </div>
                        </div>
                        <div class="status-badge status-<?= strtolower($order['status']); ?>">
                            <?= $order['status']; ?>
                        </div>
                    </div>

                    <div class="order-details">
                        <div class="order-summary">
                            <div class="summary-item">
                                <span>Payment Method:</span>
                                <span>
                                    <?php if ($order['payment_method'] == 'cod'): ?>
                                        💰 Cash on Delivery
                                    <?php else: ?>
                                        💳 <?= ucfirst($order['payment_method']); ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="summary-item">
                                <span>Phone:</span>
                                <span><?= htmlspecialchars($order['phone']); ?></span>
                            </div>
                            <div class="summary-item">
                                <span>Delivery Address:</span>
                                <span style="font-size:12px;">
                                    <?= htmlspecialchars(substr($order['shipping_address'], 0, 50)) . '...'; ?>
                                </span>
                            </div>
                            <div class="summary-item total-amount">
                                <span>Total Amount:</span>
                                <span>₹<?= number_format($order['total_amount']); ?></span>
                            </div>
                        </div>

                        <div class="order-actions">
                            <a href="order_details.php?id=<?= $order['id']; ?>" class="btn btn-primary">
                                View Details
                            </a>
                            <?php if ($order['status'] == 'Pending'): ?>
                                <a href="cancel_order.php?id=<?= $order['id']; ?>" class="btn btn-secondary"
                                   onclick="return confirm('Are you sure you want to cancel this order?')">
                                    Cancel Order
                                </a>
                            <?php endif; ?>
                            <?php if ($order['status'] == 'Delivered'): ?>
                                <a href="reorder.php?id=<?= $order['id']; ?>" class="btn btn-secondary">
                                    Reorder
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-orders">
                <h3>No orders yet! 📦</h3>
                <p>You haven't placed any orders yet. Start shopping to see your orders here.</p>
                <a href="shop.php">Start Shopping</a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Auto-refresh orders every 60 seconds to check for status updates
        setInterval(function() {
            // You can add AJAX call here to refresh order statuses without page reload
            // For now, we'll just reload the page if there are pending orders
            const pendingOrders = document.querySelectorAll('.status-pending, .status-processing');
            if (pendingOrders.length > 0) {
                // Uncomment the line below if you want auto-refresh
                // location.reload();
            }
        }, 60000);
    </script>
</body>
</html>