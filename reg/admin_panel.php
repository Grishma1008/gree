<?php
session_start();

$conn = new mysqli("localhost", "root", "", "gree");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Redirect if not logged in as admin
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.html");
    exit();
}

// Add category
if (isset($_POST["add_category"])) {
    $cat = trim($_POST["category_name"]);
    if (!empty($cat)) {
        $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
        $stmt->bind_param("s", $cat);
        $stmt->execute();
        $stmt->close();
    }
}

// Delete category
if (isset($_GET["delete_category"])) {
    $catId = intval($_GET["delete_category"]);
    $conn->query("DELETE FROM categories WHERE id = $catId");
}

// Add product
if (isset($_POST["add_product"])) {
    $categoryId = intval($_POST["category_id"]);
    $name = trim($_POST["product_name"]);
    $desc = trim($_POST["product_desc"]);
    $price = floatval($_POST["product_price"]);

    if (isset($_FILES["product_image"]) && $_FILES["product_image"]["error"] == 0) {
        $imgName = uniqid() . "_" . basename($_FILES["product_image"]["name"]);
        $target = "uploads/" . $imgName;
        if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $target)) {
            $stmt = $conn->prepare("INSERT INTO products (category_id, name, description, price, image) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issds", $categoryId, $name, $desc, $price, $imgName);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// Delete product
if (isset($_GET["delete_product"])) {
    $prodId = intval($_GET["delete_product"]);
    $res = $conn->query("SELECT image FROM products WHERE id=$prodId");
    if ($row = $res->fetch_assoc()) {
        $imgPath = "uploads/" . $row["image"];
        if (file_exists($imgPath)) unlink($imgPath);
    }
    $conn->query("DELETE FROM products WHERE id=$prodId");
}

// Update product
if (isset($_POST["update_product"])) {
    $prodId = intval($_POST["prod_id"]);
    $categoryId = intval($_POST["category_id"]);
    $name = trim($_POST["product_name"]);
    $desc = trim($_POST["product_desc"]);
    $price = floatval($_POST["product_price"]);
    $updateImage = "";

    if (isset($_FILES["product_image"]) && $_FILES["product_image"]["error"] == 0) {
        $imgName = uniqid() . "_" . basename($_FILES["product_image"]["name"]);
        $target = "uploads/" . $imgName;
        if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $target)) {
            $res = $conn->query("SELECT image FROM products WHERE id=$prodId");
            if ($row = $res->fetch_assoc()) {
                $oldPath = "uploads/" . $row["image"];
                if (file_exists($oldPath)) unlink($oldPath);
            }
            $updateImage = ", image='$imgName'";
        }
    }

    $conn->query("UPDATE products SET category_id=$categoryId, name='$name', description='$desc', price=$price $updateImage WHERE id=$prodId");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel</title>
    <style>
        body { font-family: Arial; margin: 40px; background: #f0f0f0; }
        h2, h3 { color: #333; }
        form, table { background: white; padding: 20px; margin-bottom: 40px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        input, select, textarea, button {
            width: 100%; margin: 10px 0; padding: 10px; border: 1px solid #ccc; border-radius: 5px;
        }
        button { background: #28a745; color: white; border: none; cursor: pointer; }
        button:hover { background: #218838; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; text-align: left; border: 1px solid #ddd; }
        img { max-height: 60px; }
        a { text-decoration: none; color: #dc3545; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>

<h2>Welcome Admin: <?php echo htmlspecialchars($_SESSION["admin_name"]); ?> | <a href="logout.php">Logout</a></h2>

<!-- CATEGORY MANAGEMENT -->
<h3>Add Category</h3>
<form method="POST">
    <input type="text" name="category_name" placeholder="Category Name" required>
    <button type="submit" name="add_category">Add Category</button>
</form>

<h3>Category List</h3>
<table>
    <tr><th>ID</th><th>Name</th><th>Action</th></tr>
    <?php
    $res = $conn->query("SELECT * FROM categories");
    while ($row = $res->fetch_assoc()) {
        echo "<tr><td>{$row['id']}</td><td>" . htmlspecialchars($row['name']) . "</td>
              <td><a href='?delete_category={$row['id']}' onclick=\"return confirm('Delete this category?')\">Delete</a></td></tr>";
    }
    ?>
</table>

<!-- PRODUCT ADD FORM -->
<h3>Add Product</h3>
<form method="POST" enctype="multipart/form-data">
    <select name="category_id" required>
        <option value="">Select Category</option>
        <?php
        $res = $conn->query("SELECT id, name FROM categories");
        while ($row = $res->fetch_assoc()) {
            echo "<option value='{$row['id']}'>" . htmlspecialchars($row['name']) . "</option>";
        }
        ?>
    </select>
    <input type="text" name="product_name" placeholder="Product Name" required>
    <textarea name="product_desc" placeholder="Description" rows="3" required></textarea>
    <input type="number" name="product_price" step="0.01" placeholder="Price" required>
    <input type="file" name="product_image" accept="image/*" required>
    <button type="submit" name="add_product">Add Product</button>
</form>

<!-- PRODUCT EDIT FORM -->
<?php
if (isset($_GET["edit_product"])) {
    $id = intval($_GET["edit_product"]);
    $res = $conn->query("SELECT * FROM products WHERE id=$id");
    if ($row = $res->fetch_assoc()) {
?>
<h3>Edit Product ID: <?php echo $id; ?></h3>
<form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="prod_id" value="<?php echo $id; ?>">
    <select name="category_id" required>
        <?php
        $cats = $conn->query("SELECT * FROM categories");
        while ($cat = $cats->fetch_assoc()) {
            $sel = ($cat["id"] == $row["category_id"]) ? "selected" : "";
            echo "<option value='{$cat['id']}' $sel>" . htmlspecialchars($cat["name"]) . "</option>";
        }
        ?>
    </select>
    <input type="text" name="product_name" value="<?php echo htmlspecialchars($row["name"]); ?>" required>
    <textarea name="product_desc" rows="3" required><?php echo htmlspecialchars($row["description"]); ?></textarea>
    <input type="number" name="product_price" step="0.01" value="<?php echo $row["price"]; ?>" required>
    <input type="file" name="product_image" accept="image/*">
    <button type="submit" name="update_product">Update Product</button>
</form>
<?php } } ?>

<!-- PRODUCT LIST -->
<h3>Product List</h3>
<table>
    <tr>
        <th>ID</th><th>Image</th><th>Category</th><th>Name</th><th>Description</th><th>Price</th><th>Actions</th>
    </tr>
    <?php
    $res = $conn->query("SELECT p.*, c.name AS category FROM products p JOIN categories c ON p.category_id = c.id");
    while ($row = $res->fetch_assoc()) {
        echo "<tr>
            <td>{$row['id']}</td>
            <td><img src='uploads/" . htmlspecialchars($row['image']) . "'></td>
            <td>" . htmlspecialchars($row['category']) . "</td>
            <td>" . htmlspecialchars($row['name']) . "</td>
            <td>" . htmlspecialchars($row['description']) . "</td>
            <td>₹" . number_format($row['price'], 2) . "</td>
            <td>
                <a href='?edit_product={$row['id']}'>Edit</a> |
                <a href='?delete_product={$row['id']}' onclick=\"return confirm('Delete product?')\">Delete</a>
            </td>
        </tr>";
    }
    ?>
</table>

</body>
</html>
