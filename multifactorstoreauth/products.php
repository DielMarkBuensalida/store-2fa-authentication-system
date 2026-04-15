<?php
session_start();
include 'db.php';

// Add Product
if(isset($_POST['add'])){
    $product_id = $_POST['product_id'];
    $name = $_POST['name'];
    $category = $_POST['category'];
    $srp = $_POST['srp'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];

    $stmt = $conn->prepare("INSERT INTO products (product_id, name, category, srp, price, stock) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssddi", $product_id, $name, $category, $srp, $price, $stock);
    $stmt->execute();
}

// Delete Product
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    $conn->query("DELETE FROM products WHERE id=$id");
}

// Update Product
if(isset($_POST['update'])){
    $id = $_POST['id'];
    $product_id = $_POST['product_id'];
    $name = $_POST['name'];
    $category = $_POST['category'];
    $srp = $_POST['srp'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];

    $stmt = $conn->prepare("UPDATE products SET product_id=?, name=?, category=?, srp=?, price=?, stock=? WHERE id=?");
    $stmt->bind_param("sssddii", $product_id, $name, $category, $srp, $price, $stock, $id);
    $stmt->execute();
}

// Fetch Products
$result = $conn->query("SELECT * FROM products ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Products - Sari Sari Store</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-4">
    <h2>Products Inventory</h2>

    <!-- Add Product Form -->
    <form method="POST" class="row g-3 mb-4">
        <div class="col-md-2">
            <input type="text" name="product_id" class="form-control" placeholder="Product ID" required>
        </div>
        <div class="col-md-2">
            <input type="text" name="name" class="form-control" placeholder="Product Name" required>
        </div>
        <div class="col-md-2">
            <input type="text" name="category" class="form-control" placeholder="Category">
        </div>
        <div class="col-md-2">
            <input type="number" step="0.01" name="srp" class="form-control" placeholder="SRP" required>
        </div>
        <div class="col-md-2">
            <input type="number" step="0.01" name="price" class="form-control" placeholder="Cost Price" required>
        </div>
        <div class="col-md-2">
            <input type="number" name="stock" class="form-control" placeholder="Stock" required>
        </div>
        <div class="col-md-12">
            <button type="submit" name="add" class="btn btn-primary w-100">Add Product</button>
        </div>
    </form>

    <!-- Products Table -->
    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>ID</th><th>Product ID</th><th>Name</th><th>Category</th><th>SRP</th><th>Cost Price</th><th>Stock</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr class="<?php echo ($row['stock'] < 5) ? 'table-danger' : ''; ?>">
                <td><?php echo $row['id']; ?></td>
                <td><?php echo $row['product_id']; ?></td>
                <td><?php echo $row['name']; ?></td>
                <td><?php echo $row['category']; ?></td>
                <td><?php echo $row['srp']; ?></td>
                <td><?php echo $row['price']; ?></td>
                <td><?php echo $row['stock']; ?></td>
                <td>
                    <!-- Edit Form -->
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                        <input type="text" name="product_id" value="<?php echo $row['product_id']; ?>" required>
                        <input type="text" name="name" value="<?php echo $row['name']; ?>" required>
                        <input type="text" name="category" value="<?php echo $row['category']; ?>">
                        <input type="number" step="0.01" name="srp" value="<?php echo $row['srp']; ?>" required>
                        <input type="number" step="0.01" name="price" value="<?php echo $row['price']; ?>" required>
                        <input type="number" name="stock" value="<?php echo $row['stock']; ?>" required>
                        <button type="submit" name="update" class="btn btn-sm btn-success">Update</button>
                    </form>
                    <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
</body>
</html>
