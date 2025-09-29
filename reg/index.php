<?php
$conn = new mysqli("localhost", "root","", "gree");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch categories
$result = $conn->query("SELECT * FROM categories");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Shop - Categories</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Shop Categories</h1>
    <div class="categories">
        <?php while($row = $result->fetch_assoc()) { ?>
            <div class="category">
                <a href="products.php?cat_id=<?php echo $row['id']; ?>">
                    <?php echo htmlspecialchars($row['name']); ?>
                </a>
            </div>
        <?php } ?>
    </div>
</body>
</html>
