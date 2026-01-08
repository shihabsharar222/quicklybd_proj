<?php
session_start();
require 'db.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_role'] !== 'superadmin') {
    header("Location: admin_login.php");
    exit;
}

// add new admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fullname'])) {
    $name = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    $stmt = $conn->prepare("INSERT INTO admin_data (fullname, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $password, $role);
    $stmt->execute();
    header("Location: manage_admins.php?added=1");
    exit;
}

// manual product search 
$searchResults = [];
if (isset($_GET['search_term'])) {
    $term = trim($_GET['search_term']);
    if ($term !== '') {
        $like = "%" . $term . "%";
        $stmt = $conn->prepare("SELECT * FROM sellers_post WHERE id = ? OR seller_id = ? OR product_name LIKE ?");
        $stmt->bind_param("iis", $term, $term, $like);
        $stmt->execute();
        $searchResults = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

// archive & mark product as deleted 
if (isset($_GET['delete_id'])) {
    $deleteId = intval($_GET['delete_id']);

    // copy product details into archive table
    $conn->query("INSERT INTO deleted_sellers_post SELECT * FROM sellers_post WHERE id = $deleteId");

    // mark as deleted in the main table 
    $stmt = $conn->prepare("UPDATE sellers_post SET is_deleted = 1 WHERE id = ?");
    $stmt->bind_param("i", $deleteId);
    $stmt->execute();

    // redirect with confirmation
    header("Location: manage_admins.php?archived=1");
    exit;
}

// restore product 
if (isset($_GET['restore_id'])) {
    $restoreId = intval($_GET['restore_id']);

    // mark as active again
    $stmt = $conn->prepare("UPDATE sellers_post SET is_deleted = 0 WHERE id = ?");
    $stmt->bind_param("i", $restoreId);
    $stmt->execute();

    // update archive to note restoration
    $conn->query("UPDATE deleted_sellers_post SET deleted_at = NOW() WHERE id = $restoreId");

    header("Location: manage_admins.php?restored=1");
    exit;
}


$admins = $conn->query("SELECT * FROM admin_data ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Admins</title>
    <link rel="icon" type="image/png" href="img/only-logo.png">
    <link rel="stylesheet" href="manage_admins.css?v=<?php echo time(); ?>">
</head>

<body>
    <h1>Manage Admins</h1>

    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Created</th>
        </tr>
        <?php while ($a = $admins->fetch_assoc()): ?>
            <tr>
                <td><?= $a['id'] ?></td>
                <td><?= htmlspecialchars($a['fullname']) ?></td>
                <td><?= htmlspecialchars($a['email']) ?></td>
                <td><?= $a['role'] ?></td>
                <td><?= $a['created_at'] ?></td>
            </tr>
        <?php endwhile; ?>
    </table>

    <form method="POST">
        <h3>Add New Admin</h3>
        <input name="fullname" placeholder="Full Name" required>
        <input name="email" placeholder="Email" type="email" required>
        <input name="password" placeholder="Password" required>
        <select name="role" required>
            <option value="admin">Admin</option>
            <option value="superadmin">Superadmin</option>
        </select>
        <button type="submit">Add Admin</button>
    </form>

    <div class="search-section">
        <h3>Manual Product Search (Live)</h3>
        
        <div class="search-bar-wrapper">
            <input type="text" id="live-search" placeholder="Type product ID, name, or seller ID..." autocomplete="off">
            <button type="button" class="clear-search-btn" onclick="clearSearch()">Clear</button>
        </div>
        
        <div id="live-results"></div>
    </div>

    <div class="search-section">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
            <h3>All Products</h3>
            <form method="get" style="margin:0; box-shadow:none; padding:0;">
                <label for="filter" style="margin-right:5px; font-weight:500;">Filter:</label>
                <select name="filter" id="filter" onchange="this.form.submit()" style="margin:0;">
                    <option value="active" <?= (!isset($_GET['filter']) || $_GET['filter'] == 'active') ? 'selected' : '' ?>>Active</option>
                    <option value="deleted" <?= (isset($_GET['filter']) && $_GET['filter'] == 'deleted') ? 'selected' : '' ?>>Deleted</option>
                    <option value="all" <?= (isset($_GET['filter']) && $_GET['filter'] == 'all') ? 'selected' : '' ?>>All</option>
                </select>
            </form>
        </div>

        <?php
        $filter = $_GET['filter'] ?? 'active';
        $where = "";

        if ($filter == 'active') {
            $where = "WHERE is_deleted = 0";
        } elseif ($filter == 'deleted') {
            $where = "WHERE is_deleted = 1";
        }

        $products = $conn->query("SELECT * FROM sellers_post $where ORDER BY id DESC LIMIT 100");
        ?>

        <?php if ($products && $products->num_rows > 0): ?>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Seller ID</th>
                    <th>Product Name</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

                <?php while ($row = $products->fetch_assoc()): ?>
                    <tr class="<?= $row['is_deleted'] == 1 ? 'deleted' : '' ?>">
                        <td><?= htmlspecialchars($row['id']) ?></td>
                        <td><?= htmlspecialchars($row['seller_id']) ?></td>
                        <td><?= htmlspecialchars($row['product_name']) ?></td>
                        <td>
                            <?php if ($row['is_deleted']): ?>
                                <span style="color:#dc3545; font-weight:bold;">Deleted</span>
                            <?php else: ?>
                                <span style="color:#28a745; font-weight:bold;">Active</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="view-btn" onclick='showPopup(<?= json_encode($row) ?>)'>View</button>
                            <?php if ($row['is_deleted'] == 1): ?>
                                <button class="view-btn" style="background:#6c757d" onclick="if(confirm('Restore this product?')) window.location='manage_admins.php?restore_id=<?= $row['id'] ?>'">
                                    Restore
                                </button>
                            <?php else: ?>
                                <button class="delete-btn" onclick="if(confirm('Archive this product?')) window.location='manage_admins.php?delete_id=<?= $row['id'] ?>'">
                                    Delete
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table>

        <?php else: ?>
            <p style="color:#777; font-style:italic;">No products found.</p>
        <?php endif; ?>
    </div>

    <div id="popup">
        <div class="popup-content" id="popup-content">
            <h3>Product Details</h3>
            <table id="popup-details" class="details-table"></table>
            
            <div style="font-size:12px; color:#888; margin-top:10px; font-weight:600;">IMAGES</div>
            <div class="popup-images" id="popup-images"></div>
            
            <div class="popup-actions" id="popup-actions"></div>
        </div>
    </div>

    <script>
        let selectedProduct = null;

        // map database columns to pretty names
        const fieldLabels = {
            id: 'Product ID',
            seller_id: 'Seller ID',
            product_name: 'Product Name',
            product_price: 'Price',
            discount_percent: 'Discount (%)',
            quantity: 'Stock Quantity',
            colors: 'Available Colors',
            sizes: 'Available Sizes',
            features: 'Features/Description',
            categories: 'Category',
            express_delivery: 'Express Delivery',
            approval_status: 'Approval Status',
            created_at: 'Date Created',
            is_deleted: 'Current Status'
        };

        function showPopup(product) {
            selectedProduct = product;
            const details = document.getElementById('popup-details');
            const imagesContainer = document.getElementById('popup-images');
            const actions = document.getElementById('popup-actions');
            
            details.innerHTML = '';
            imagesContainer.innerHTML = '';
            actions.innerHTML = '';

            // loop through user-friendly keys only
            for (const [key, label] of Object.entries(fieldLabels)) {
                if (product[key] !== undefined && product[key] !== null && product[key] !== '') {
                    let value = product[key];

                    // formatting specific fields
                    if (key === 'is_deleted') {
                        value = value == 1 ? '<span style="color:red;font-weight:bold;">Deleted</span>' : '<span style="color:green;font-weight:bold;">Active</span>';
                    }
                    else if (key === 'express_delivery') {
                        value = value == 1 ? 'Yes' : 'No';
                    }
                    else if (key === 'product_price') {
                        value = '৳ ' + value;
                    }

                    details.innerHTML += `<tr><td class="details-label">${label}</td><td class="details-value">${value}</td></tr>`;
                }
            }

            // handle images (parse json)
            if (product.images) {
                try {
                    const imgs = JSON.parse(product.images);
                    if (Array.isArray(imgs) && imgs.length > 0) {
                        imgs.forEach(img => {
                            imagesContainer.innerHTML += `<img src="${img}" alt="Product Image" onclick="window.open(this.src, '_blank')">`;
                        });
                    } else {
                        imagesContainer.innerHTML = '<span style="color:#aaa; font-style:italic;">No images uploaded</span>';
                    }
                } catch (e) {
                    imagesContainer.innerHTML = '<span style="color:red;">Error loading images</span>';
                }
            }

            // handle action buttons
            if (product.is_deleted == 1) {
                actions.innerHTML = `
                    <button class="view-btn" onclick="window.location='manage_admins.php?restore_id=${product.id}'">Restore Product</button>
                    <button class="cancel-btn" onclick="closePopup()">Close</button>
                `;
            } else {
                actions.innerHTML = `
                    <button class="delete-btn" onclick="confirmDelete(${product.id})">Delete Product</button>
                    <button class="cancel-btn" onclick="closePopup()">Close</button>
                `;
            }

            document.getElementById('popup').style.display = 'flex';
        }

        function confirmDelete(id) {
            if (confirm("Are you sure you want to delete this product? It will be archived.")) {
                window.location.href = `manage_admins.php?delete_id=${id}`;
            }
        }

        function closePopup() {
            document.getElementById('popup').style.display = 'none';
            selectedProduct = null;
        }
    </script>
    <script>
        const searchInput = document.getElementById('live-search');
        const resultsDiv = document.getElementById('live-results');
        let searchTimer;

        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimer);
            const term = this.value.trim();

            if (term === '') {
                resultsDiv.innerHTML = '';
                return;
            }

            // delay to avoid sending too many requests
            searchTimer = setTimeout(() => {
                fetch(`search_products.php?term=${encodeURIComponent(term)}`)
                    .then(res => res.text())
                    .then(html => {
                        resultsDiv.innerHTML = html;
                    })
                    .catch(err => {
                        resultsDiv.innerHTML = '<p style="color:red;">Error fetching results.</p>';
                    });
            }, 300);
        });

        function clearSearch() {
            searchInput.value = '';
            resultsDiv.innerHTML = '';
        }
    </script>

    <?php include 'scroll-button.php'; ?>
</body>

</html>