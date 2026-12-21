<?php
// Product management
require_once "../includes/auth.php";
require_login("admin");
require_once "../includes/db.php";

// Form errors and old values
$errors = $errors ?? [];
$old = $old ?? [];

$categories = ["Television", "Refrigerator", "Washing Machine", "Air Conditioner", "Laptop", "Mobile Phone", "Other"];

// Load product for editing
if (count($old) == 0 && isset($_GET["edit"])) {
    $edit_id = filter_var($_GET["edit"], FILTER_VALIDATE_INT);
    if ($edit_id !== false) {
        $stmt = $conn->prepare("SELECT * FROM products WHERE product_id = ?");
        $stmt->bind_param("i", $edit_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row !== null) {
            $old = [
                "product_id" => $row["product_id"],
                "name"       => $row["name"],
                "brand"      => $row["brand"],
                "model"      => $row["model"],
                "category"   => $row["category"],
                "price"      => $row["price"],
                "months"     => $row["default_warranty_months"]
            ];
        }
    }
}

// Check edit mode
$editing = ($old["product_id"] ?? "") !== "";

// Products and warranty counts
$products = $conn->query(
    "SELECT p.*, COUNT(w.warranty_id) AS used
     FROM products p
     LEFT JOIN warranties w ON w.product_id = p.product_id
     GROUP BY p.product_id
     ORDER BY p.product_id"
);

$page_title = "Product Catalogue";
$active_menu = "products";
include "../includes/admin_header.php";
?>

      <div class="page-title">
        <div>
          <h1>Product Catalogue</h1>
          <p class="admin-subtitle">Products and their default warranty policy (duration in months)</p>
        </div>
      </div>

      <!-- Add / edit form -->
      <div class="box">
        <h2>
          <?php
          if ($editing) {
              echo "Edit product (P-" . str_pad($old["product_id"], 3, "0", STR_PAD_LEFT) . ")";
          } else {
              echo "Add product";
          }
          ?>
        </h2>

        <form id="productForm" action="admin_products_process.php" method="POST" novalidate>
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($old["product_id"] ?? ""); ?>">

          <div class="admin-form-grid">
            <div class="form-row">
              <label for="productName">Product name</label>
              <input type="text" id="productName" name="name" placeholder="e.g. Samsung 55&quot; QLED TV"
                     value="<?php echo htmlspecialchars($old["name"] ?? ""); ?>">
              <span class="admin-error" id="productNameError"><?php echo $errors["name"] ?? ""; ?></span>
            </div>

            <div class="form-row">
              <label for="productBrand">Brand</label>
              <input type="text" id="productBrand" name="brand" placeholder="e.g. Samsung"
                     value="<?php echo htmlspecialchars($old["brand"] ?? ""); ?>">
              <span class="admin-error" id="productBrandError"><?php echo $errors["brand"] ?? ""; ?></span>
            </div>

            <div class="form-row">
              <label for="productModel">Model</label>
              <input type="text" id="productModel" name="model" placeholder="e.g. QN55Q60D"
                     value="<?php echo htmlspecialchars($old["model"] ?? ""); ?>">
              <span class="admin-error" id="productModelError"><?php echo $errors["model"] ?? ""; ?></span>
            </div>

            <div class="form-row">
              <label for="productCategory">Category</label>
              <select id="productCategory" name="category">
                <option value="">-- Select category --</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?php echo $c; ?>" <?php if (($old["category"] ?? "") == $c) echo "selected"; ?>><?php echo $c; ?></option>
                <?php endforeach; ?>
              </select>
              <span class="admin-error" id="productCategoryError"><?php echo $errors["category"] ?? ""; ?></span>
            </div>

            <div class="form-row">
              <label for="productPrice">Price (BDT)</label>
              <input type="text" id="productPrice" name="price" placeholder="e.g. 89500"
                     value="<?php echo htmlspecialchars($old["price"] ?? ""); ?>">
              <span class="admin-error" id="productPriceError"><?php echo $errors["price"] ?? ""; ?></span>
            </div>

            <div class="form-row">
              <label for="productMonths">Default warranty (months)</label>
              <input type="text" id="productMonths" name="months" placeholder="e.g. 24"
                     value="<?php echo htmlspecialchars($old["months"] ?? ""); ?>">
              <span class="admin-error" id="productMonthsError"><?php echo $errors["months"] ?? ""; ?></span>
            </div>
          </div>

          <div class="admin-form-buttons">
            <button type="submit" class="btn"><?php echo $editing ? "Update Product" : "Add Product"; ?></button>
            <a href="admin_products.php" class="btn btn-gray">Cancel</a>
          </div>
        </form>
      </div>

      <!-- Product list -->
      <div class="box">
        <h2>All products</h2>

        <!-- Search and filters -->
        <div class="admin-toolbar" data-table="productsTable">
          <div class="admin-search-box">
            <input type="text" class="admin-search" data-suggest="products" placeholder="Search by name, brand or model" autocomplete="off">
            <div class="admin-suggest"></div>
          </div>
          <select data-col="4">
            <option value="">All categories</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?php echo $c; ?>"><?php echo $c; ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Products table -->
        <div class="table-wrap">
          <table id="productsTable">
            <thead>
              <tr>
                <th>ID</th><th>Name</th><th>Brand</th><th>Model</th><th>Category</th>
                <th>Price</th><th>Default Warranty</th><th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($p = $products->fetch_assoc()): ?>
                <tr>
                  <td>P-<?php echo str_pad($p["product_id"], 3, "0", STR_PAD_LEFT); ?></td>
                  <td><?php echo htmlspecialchars($p["name"]); ?></td>
                  <td><?php echo htmlspecialchars($p["brand"]); ?></td>
                  <td><?php echo htmlspecialchars($p["model"]); ?></td>
                  <td><?php echo htmlspecialchars($p["category"]); ?></td>
                  <td>৳ <?php echo number_format($p["price"], 2); ?></td>
                  <td><?php echo $p["default_warranty_months"]; ?> months</td>
                  <td class="admin-actions">
                    <a href="admin_products.php?edit=<?php echo $p["product_id"]; ?>" class="btn btn-small">Edit</a>

                    <form action="admin_products_process.php" method="POST"
                          onsubmit="return confirm('Delete this product from the catalogue?');">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="product_id" value="<?php echo $p["product_id"]; ?>">
                      <button type="submit" class="btn btn-small admin-btn-danger">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
        <p class="form-note">A product that is used by a warranty cannot be deleted.</p>
      </div>

<?php include "../includes/admin_footer.php"; ?>
