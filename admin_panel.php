<?php
session_start();
require 'db.php';
header('Content-Type: text/html; charset=utf-8');

// check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// api logic
if (isset($_GET['action'])) {
    
    // csv export action 
    if ($_GET['action'] === 'export_csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=orders_export_' . date('Y-m-d') . '.csv');
        $output = fopen('php://output', 'w');
        
        // csv headers
        fputcsv($output, ['Order ID', 'Date', 'Customer Name', 'Shop Name', 'Product', 'Qty', 'Price', 'Status', 'Delivery Type', 'Address']);

        $ids = $_GET['ids'] ?? '';
        $whereClause = "WHERE 1=1";
        
        if (!empty($ids)) {
            $idArray = array_map('intval', explode(',', $ids));
            if(count($idArray)) {
                $whereClause = "WHERE o.id IN (" . implode(',', $idArray) . ")";
            }
        }

        $sql = "SELECT o.id, o.order_date, u.fullname, s.shop_name, p.product_name, o.quantity, o.total_price, o.order_status, o.delivery_type, o.delivery_address 
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.id
                LEFT JOIN sellers_post p ON o.product_id = p.id
                LEFT JOIN sellers s ON p.seller_id = s.id
                $whereClause ORDER BY o.id DESC";

        $res = $conn->query($sql);
        while ($row = $res->fetch_assoc()) {
            fputcsv($output, $row);
        }
        fclose($output);
        exit;
    }

    // print delivery memo action
    if ($_GET['action'] === 'print_delivery_memo') {
        require 'admin_print_memo.php';
        exit;
    }

    // json api response
    header('Content-Type: application/json; charset=utf-8');
    $action = $_GET['action'];
    $tab = isset($_GET['tab']) ? $_GET['tab'] : 'orders';

    // fetch data
    if ($action === 'fetch') {
        
        // orders tab
        if ($tab === 'orders') {
            $sort = $_GET['sort'] ?? 'id';
            $statusFilter = $_GET['status_filter'] ?? '';
            $userFilter = $_GET['user_filter'] ?? '';
            $q = $_GET['q'] ?? '';

            $where = [];
            if ($q !== '') {
                $e_q = $conn->real_escape_string($q);
                if (ctype_digit($q)) {
                    $id = intval($q);
                    $where[] = "(o.id = $id OR o.user_id = $id)";
                } else {
                    $where[] = "(u.fullname LIKE '%$e_q%' OR p.product_name LIKE '%$e_q%')";
                }
            }
            if ($statusFilter !== '') {
                $where[] = "o.order_status = '" . $conn->real_escape_string($statusFilter) . "'";
            }
            if ($userFilter !== '') {
                $where[] = "o.user_id = " . intval($userFilter);
            }

            $whereSQL = count($where) ? "WHERE " . implode(" AND ", $where) : "";
            
            $orderBy = "ORDER BY o.id DESC";
            if ($sort === 'status') $orderBy = "ORDER BY o.order_status ASC, o.id DESC";
            if ($sort === 'user_id') $orderBy = "ORDER BY o.user_id ASC, o.id DESC";

            $sql = "SELECT o.*, u.fullname, p.product_name, p.images, da.fullname as agent_name
                    FROM orders o
                    LEFT JOIN users u ON o.user_id = u.id
                    LEFT JOIN sellers_post p ON o.product_id = p.id
                    LEFT JOIN delivery_agents da ON o.delivery_agent_id = da.id
                    $whereSQL $orderBy LIMIT 300";

            $res = $conn->query($sql);
            $out = [];
            while ($row = $res->fetch_assoc()) { $out[] = $row; }
            echo json_encode(['ok' => true, 'orders' => $out]);
            exit;
        }

        // express monitoring tab
        if ($tab === 'express_monitoring') {
            $q = $_GET['q'] ?? '';
            $statusFilter = $_GET['status_filter'] ?? '';
            
            $where = ["o.delivery_type = 'express'"];
            
            // search logic
            if ($q !== '') {
                $e_q = $conn->real_escape_string($q);
                if (ctype_digit($q)) {
                    $where[] = "o.id = " . intval($q);
                } else {
                    $where[] = "(u.fullname LIKE '%$e_q%' OR p.product_name LIKE '%$e_q%')";
                }
            }

            // filter logic
            if ($statusFilter !== '') {
                $where[] = "o.express_status = '" . $conn->real_escape_string($statusFilter) . "'";
            } else {
                // default view: exclude delivered to focus on active tasks
                $where[] = "o.express_status != 'delivered'";
            }

            $whereSQL = "WHERE " . implode(" AND ", $where);

            $sql = "SELECT o.*, u.fullname, p.product_name, p.images, da.fullname as agent_name
                    FROM orders o
                    LEFT JOIN users u ON o.user_id = u.id
                    LEFT JOIN sellers_post p ON o.product_id = p.id
                    LEFT JOIN delivery_agents da ON o.delivery_agent_id = da.id
                    $whereSQL
                    ORDER BY o.id DESC";
            
            $res = $conn->query($sql);
            $out = [];
            while ($row = $res->fetch_assoc()) { $out[] = $row; }

            // online agents for dropdown
            $agentsRaw = $conn->query("SELECT id, fullname, city FROM delivery_agents WHERE is_online = 1 AND is_active = 1");
            $agents = [];
            while ($a = $agentsRaw->fetch_assoc()) { $agents[] = $a; }

            echo json_encode(['ok' => true, 'express' => $out, 'online_agents' => $agents]);
            exit;
        }

        // regular delivery monitoring tab
        if ($tab === 'regular_monitoring') {
            $q = $_GET['q'] ?? '';
            $statusFilter = $_GET['status_filter'] ?? '';
            
            $where = ["o.delivery_type = 'regular'"];
            
            // search logic
            if ($q !== '') {
                $e_q = $conn->real_escape_string($q);
                if (ctype_digit($q)) {
                    $where[] = "o.id = " . intval($q);
                } else {
                    $where[] = "(u.fullname LIKE '%$e_q%' OR p.product_name LIKE '%$e_q%')";
                }
            }

            // filter logic
            if ($statusFilter !== '') {
                $where[] = "o.regular_status = '" . $conn->real_escape_string($statusFilter) . "'";
            } else {
                $where[] = "o.regular_status != 'delivered'";
                $where[] = "o.regular_status != 'failed_attempt'";
            }

            $whereSQL = "WHERE " . implode(" AND ", $where);

            $sql = "SELECT o.*, u.fullname, p.product_name, p.images, da.fullname as agent_name
                    FROM orders o
                    LEFT JOIN users u ON o.user_id = u.id
                    LEFT JOIN sellers_post p ON o.product_id = p.id
                    LEFT JOIN delivery_agents da ON o.delivery_agent_id = da.id
                    $whereSQL
                    ORDER BY o.id DESC";
            
            $res = $conn->query($sql);
            $out = [];
            while ($row = $res->fetch_assoc()) { $out[] = $row; }

            // Online Agents for dropdown
            $agentsRaw = $conn->query("SELECT id, fullname, city FROM delivery_agents WHERE is_online = 1 AND is_active = 1");
            $agents = [];
            while ($a = $agentsRaw->fetch_assoc()) { $agents[] = $a; }

            echo json_encode(['ok' => true, 'regular' => $out, 'online_agents' => $agents]);
            exit;
        }

        // delete requests tab
        if ($tab === 'delete_requests') {
            if ($_SESSION['admin_role'] !== 'superadmin') { echo json_encode(['ok'=>false,'error'=>'Unauthorized']); exit; }

            $statusFilter = $_GET['status_filter'] ?? '';
            $q = $_GET['q'] ?? '';
            
            $whereParts = [];
            if ($statusFilter !== '') $whereParts[] = "dr.status = '" . $conn->real_escape_string($statusFilter) . "'";
            if ($q !== '') {
                 $e_q = $conn->real_escape_string($q);
                 $whereParts[] = "(s.fullname LIKE '%$e_q%' OR sp.product_name LIKE '%$e_q%')";
            }

            $whereSQL = count($whereParts) ? "WHERE " . implode(" AND ", $whereParts) : "";
            $sql = "SELECT dr.*, s.fullname AS seller_name, sp.product_name, sp.images
                    FROM delete_requests dr
                    LEFT JOIN sellers s ON dr.seller_id = s.id
                    LEFT JOIN sellers_post sp ON dr.post_id = sp.id
                    $whereSQL ORDER BY dr.id DESC LIMIT 200";

            $res = $conn->query($sql);
            $out = [];
            while ($r = $res->fetch_assoc()) {
                $histStmt = $conn->prepare("SELECT * FROM delete_requests WHERE post_id = ? AND id != ? ORDER BY id DESC LIMIT 10");
                $histStmt->bind_param('ii', $r['post_id'], $r['id']);
                $histStmt->execute();
                $r['history'] = $histStmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $out[] = $r;
            }
            echo json_encode(['ok' => true, 'requests' => $out]);
            exit;
        }

        // post approvals tab
        if ($tab === 'post_approvals') {
            if ($_SESSION['admin_role'] !== 'superadmin') { echo json_encode(['ok'=>false,'error'=>'Unauthorized']); exit; }
            $statusFilter = $_GET['status_filter'] ?? 'pending';

            $whereSQL = "WHERE pr.status = ?";
            $bindType = "s";
            $bindVal = $statusFilter;

            if ($statusFilter === 'all') {
                $whereSQL = "";
                $bindType = "";
            } elseif ($statusFilter === 'recent') {
                // show requests from the last 7 days
                $whereSQL = "WHERE pr.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                $bindType = "";
            }

            $sql = "SELECT pr.*, s.fullname AS seller_name, 
                           sp.product_name AS current_product_name, 
                           sp.product_price AS current_product_price,
                           sp.quantity AS current_quantity, 
                           sp.discount_percent AS current_discount_percent,
                           sp.images AS current_images, 
                           sp.colors AS current_colors,
                           sp.sizes AS current_sizes, 
                           sp.categories AS current_categories,
                           sp.features AS current_features, 
                           sp.express_delivery AS current_express_delivery
                    FROM post_requests pr
                    LEFT JOIN sellers s ON pr.seller_id = s.id
                    LEFT JOIN sellers_post sp ON pr.post_id = sp.id
                    $whereSQL ORDER BY pr.created_at DESC";
            
            $stmt = $conn->prepare($sql);
            if ($bindType) {
                $stmt->bind_param($bindType, $bindVal);
            }
            $stmt->execute();
            $res = $stmt->get_result();
            $out = [];
            while ($r = $res->fetch_assoc()) {
                $r['payload_data'] = json_decode($r['payload']);
                $out[] = $r;
            }
            echo json_encode(['ok' => true, 'approvals' => $out]);
            exit;
        }

        // users & sellers tab
        if ($tab === 'users_sellers') {
            $type = $_GET['type'] ?? 'user'; // user or seller
            $q = $_GET['q'] ?? '';
            $e_q = $conn->real_escape_string($q);
            
            $out = [];
            if ($type === 'seller') {
                $where = "WHERE 1=1";
                if($q !== '') {
                    if(ctype_digit($q)) $where .= " AND id = ".intval($q);
                    else $where .= " AND (fullname LIKE '%$e_q%' OR shop_name LIKE '%$e_q%' OR email LIKE '%$e_q%')";
                }
                $sql = "SELECT * FROM sellers $where ORDER BY id DESC LIMIT 100";
                $res = $conn->query($sql);
                while($row = $res->fetch_assoc()) { $row['entity_type'] = 'seller'; $out[] = $row; }
            } else {
                $where = "WHERE 1=1";
                if($q !== '') {
                    if(ctype_digit($q)) $where .= " AND id = ".intval($q);
                    else $where .= " AND (fullname LIKE '%$e_q%' OR email LIKE '%$e_q%')";
                }
                $sql = "SELECT * FROM users $where ORDER BY id DESC LIMIT 100";
                $res = $conn->query($sql);
                while($row = $res->fetch_assoc()) { $row['entity_type'] = 'user'; $out[] = $row; }
            }
            echo json_encode(['ok'=>true, 'entities'=>$out]);
            exit;
        }

        // reviews tab
        if ($tab === 'reviews') {
            $q = $_GET['q'] ?? '';
            $where = [];
            
            if ($q !== '') {
                $e_q = $conn->real_escape_string($q);
                $searchLogic = "u.fullname LIKE '%$e_q%' OR p.product_name LIKE '%$e_q%' OR pr.review_text LIKE '%$e_q%'";
                if (ctype_digit($q)) {
                    $id = intval($q);
                    $searchLogic .= " OR pr.product_id = $id";
                }
                $where[] = "($searchLogic)";
            }

            $whereSQL = count($where) ? "WHERE " . implode(" AND ", $where) : "";

            $sql = "SELECT pr.*, u.fullname AS user_name, p.product_name, p.images, pr.product_id 
                    FROM product_reviews pr
                    LEFT JOIN users u ON pr.user_id = u.id
                    LEFT JOIN sellers_post p ON pr.product_id = p.id
                    $whereSQL 
                    ORDER BY pr.created_at DESC LIMIT 100";

            $res = $conn->query($sql);
            $out = [];
            while ($row = $res->fetch_assoc()) {
                $out[] = $row;
            }
            echo json_encode(['ok' => true, 'reviews' => $out]);
            exit;
        }

        // stats tab
        if ($tab === 'stats') {
            $range = $_GET['range'] ?? 'all';
            $now = date('Y-m-d H:i:s');
            $whereDate = "";
            switch($range){
                case 'day': $whereDate = "WHERE o.order_date >= DATE_SUB('$now', INTERVAL 1 DAY)"; break;
                case '7days': $whereDate = "WHERE o.order_date >= DATE_SUB('$now', INTERVAL 7 DAY)"; break;
                case '30days': $whereDate = "WHERE o.order_date >= DATE_SUB('$now', INTERVAL 30 DAY)"; break;
                case '365days': $whereDate = "WHERE o.order_date >= DATE_SUB('$now', INTERVAL 365 DAY)"; break;
            }

            $totalSalesQuery = "SELECT COUNT(*) AS total_sales, SUM(o.total_price) AS total_sales_amount FROM orders o $whereDate";
            $res = $conn->query($totalSalesQuery);
            $totalData = $res->fetch_assoc();
            
            $totalSales = $totalData['total_sales'] ?? 0;
            $totalSalesAmount = $totalData['total_sales_amount'] ?? 0;
            $totalRevenue = $totalSalesAmount * 0.20;

            // fetch total users & sellers
            $userCount = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
            $sellerCount = $conn->query("SELECT COUNT(*) as c FROM sellers")->fetch_assoc()['c'];

            $statuses = ['pending','delivered','failed'];
            $ordersByStatus = [];
            foreach($statuses as $st){
                $q = "SELECT COUNT(*) AS cnt FROM orders o " . ($whereDate ? $whereDate . " AND o.order_status='$st'" : "WHERE o.order_status='$st'");
                $ordersByStatus[$st] = $conn->query($q)->fetch_assoc()['cnt'] ?? 0;
            }

            $tsQuery = "SELECT DATE(o.order_date) AS d, SUM(o.total_price) AS revenue, COUNT(*) AS orders
                        FROM orders o " . ($whereDate ? $whereDate . " " : "") . "
                        GROUP BY DATE(o.order_date) ORDER BY DATE(o.order_date) DESC LIMIT 30";
            $tsRes = $conn->query($tsQuery);
            $revenue_series = []; $orders_series = []; $labels = [];
            while ($row = $tsRes->fetch_assoc()) {
                $labels[] = $row['d'];
                $revenue_series[] = floatval($row['revenue']);
                $orders_series[] = intval($row['orders']);
            }

            echo json_encode([
                'ok'=>true, 'totalSales'=>$totalSales, 'totalSalesAmount'=>$totalSalesAmount,
                'totalRevenue'=>$totalRevenue, 'ordersByStatus'=>$ordersByStatus,
                'totalUsers'=>$userCount, 'totalSellers'=>$sellerCount,
                'labels'=>$labels, 'revenue_series'=>$revenue_series, 'orders_series'=>$orders_series
            ]);
            exit;
        }
    }

    // actions
    if ($action === 'search_products_for_promo') {
        header('Content-Type: application/json'); // force json header
        
        try {
            $filter = $_GET['filter'] ?? 'all'; 
            $val = trim($_GET['val'] ?? '');
            
            // base query: active, approved, in stock
            $where = "WHERE sp.is_deleted = 0 AND sp.approval_status = 'approved' AND sp.quantity > 0";
            $order = "ORDER BY sp.id DESC"; 
            
            // logic for tags / categories
            if ($filter === 'category' && !empty($val)) {
                $e_val = $conn->real_escape_string($val);
                // This searches the 'categories' column (your tags)
                $where .= " AND sp.categories LIKE '%$e_val%'";
            } 
            elseif ($filter === 'specific_seller' && !empty($val)) {
                $e_val = intval($val);
                $where .= " AND sp.seller_id = $e_val";
            }
            elseif ($filter === 'top_sold') {
                $order = "ORDER BY sold_count DESC"; 
            }

            // join products table to get sold count reliably
            $sql = "SELECT sp.id, sp.product_name, sp.product_price, sp.images, sp.categories, 
                           s.shop_name, 
                           COALESCE(p.sold, 0) as sold_count
                    FROM sellers_post sp
                    LEFT JOIN sellers s ON sp.seller_id = s.id
                    LEFT JOIN products p ON sp.id = p.post_id
                    $where 
                    $order 
                    LIMIT 50";

            $res = $conn->query($sql);
            
            if (!$res) {
                throw new Exception("SQL Error: " . $conn->error);
            }

            $out = [];
            while ($row = $res->fetch_assoc()) { 
                $row['images_array'] = json_decode($row['images'] ?? '[]');
                $out[] = $row; 
            }
            
            echo json_encode(['ok' => true, 'products' => $out], JSON_UNESCAPED_UNICODE);

        } catch (Exception $e) {
            echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'create_promotion') {
        if ($_SESSION['admin_role'] !== 'superadmin') { 
            echo json_encode(['ok'=>false, 'error'=>'Unauthorized']); 
            exit; 
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        $name = $conn->real_escape_string($data['name'] ?? '');
        $globalPercent = intval($data['percent'] ?? 0);
        $start = $conn->real_escape_string($data['start'] ?? '');
        $end = $conn->real_escape_string($data['end'] ?? '');
        $items = $data['items'] ?? []; 

        // server-side date validation
        date_default_timezone_set('Asia/Dhaka');
        $nowTs = time();
        $startTs = strtotime($start);
        $endTs = strtotime($end);

        if ($startTs < $nowTs) {
             echo json_encode(['ok'=>false, 'error'=>'Start date cannot be in the past.']); exit;
        }
        if ($endTs <= $startTs) {
             echo json_encode(['ok'=>false, 'error'=>'End date must be after start date.']); exit;
        }

        // data validation
        if (empty($items) || empty($name) || empty($start) || empty($end)) {
            echo json_encode(['ok'=>false, 'error'=>'Please fill all fields and select items.']); 
            exit;
        }

        $conn->begin_transaction();
        try {
            // create the master promotion record
            $conn->query("INSERT INTO promotions (name, admin_discount_percent, start_date, end_date) VALUES ('$name', $globalPercent, '$start', '$end')");
            $promoId = $conn->insert_id;

            // insert specific items with their specific percentages
            $stmt = $conn->prepare("INSERT INTO promotion_items (promotion_id, post_id, discount_percent) VALUES (?, ?, ?)");
            
            foreach ($items as $item) {
                $pid = intval($item['id']);
                // use specific item percent, otherwise fallback to global
                $pVal = intval($item['percent']); 
                if($pVal <= 0) $pVal = $globalPercent;

                $stmt->bind_param("iii", $promoId, $pid, $pVal);
                $stmt->execute();
            }
            
            $conn->commit();
            echo json_encode(['ok'=>true, 'message'=>'Promotion Active!']);
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['ok'=>false, 'error'=>$e->getMessage()]);
        }
        exit;
    }

    if ($action === 'fetch_promotions') {
        date_default_timezone_set('Asia/Dhaka');
        $now = date('Y-m-d H:i:s');
        
        // fetch promotions with item count and status logic
        $sql = "SELECT p.*, 
                (SELECT COUNT(*) FROM promotion_items WHERE promotion_id = p.id) as item_count,
                (CASE 
                    WHEN p.end_date < '$now' THEN 'expired' 
                    WHEN p.start_date > '$now' THEN 'upcoming' 
                    ELSE 'active' 
                 END) as status
                FROM promotions p 
                ORDER BY p.id DESC";
                
        $res = $conn->query($sql);
        $out = [];
        while($r = $res->fetch_assoc()){ $out[] = $r; }
        echo json_encode(['ok'=>true, 'promotions'=>$out]);
        exit;
    }

    // delete promotion
    if ($action === 'delete_promotion') {
        if ($_SESSION['admin_role'] !== 'superadmin') { 
            echo json_encode(['ok'=>false, 'error'=>'Unauthorized']); exit; 
        }
        $data = json_decode(file_get_contents('php://input'), true);
        $id = intval($data['id'] ?? 0);
        
        // items will auto-delete due to cascade in database schema
        $conn->query("DELETE FROM promotions WHERE id=$id");
        echo json_encode(['ok'=>true]);
        exit;
    }
 
    if ($action === 'update_order') {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = intval($data['id'] ?? 0);
        $status = trim($data['status'] ?? '');
        if ($id <= 0 || $status === '') { echo json_encode(['ok'=>false]); exit; }
        $conn->query("UPDATE orders SET order_status = '$status' WHERE id = $id");
        echo json_encode(['ok'=>true, 'message'=>'Status Updated']);
        exit;
    }

    if ($action === 'approve_delete') {
        if ($_SESSION['admin_role'] !== 'superadmin') { echo json_encode(['ok'=>false]); exit; }
        $data = json_decode(file_get_contents('php://input'), true);
        $reqId = intval($data['id'] ?? 0);

        $row = $conn->query("SELECT post_id FROM delete_requests WHERE id=$reqId")->fetch_assoc();
        if(!$row) { echo json_encode(['ok'=>false]); exit; }
        $postId = $row['post_id'];

        $conn->query("INSERT INTO deleted_sellers_post (id, seller_id, product_name, product_price, discount_percent, quantity, colors, sizes, features, images, banners, created_at, categories, delete_requested, express_delivery, approval_status, deleted_at) SELECT id, seller_id, product_name, product_price, discount_percent, quantity, colors, sizes, features, images, banners, created_at, categories, delete_requested, express_delivery, approval_status, NOW() FROM sellers_post WHERE id=$postId");
        $conn->query("UPDATE sellers_post SET is_deleted=1 WHERE id=$postId");
        $conn->query("UPDATE delete_requests SET status='approved' WHERE id=$reqId");
        echo json_encode(['ok'=>true,'message'=>'Approved & Archived']);
        exit;
    }

    if ($action === 'deny_delete') {
        if ($_SESSION['admin_role'] !== 'superadmin') { echo json_encode(['ok'=>false]); exit; }
        $data = json_decode(file_get_contents('php://input'), true);
        $reqId = intval($data['id'] ?? 0);
        $conn->query("UPDATE delete_requests SET status='denied' WHERE id=$reqId");
        echo json_encode(['ok'=>true]);
        exit;
    }

    if ($action === 'approve_post') {
        if ($_SESSION['admin_role'] !== 'superadmin') { echo json_encode(['ok'=>false, 'error'=>'Unauthorized']); exit; }
        $data = json_decode(file_get_contents('php://input'), true);
        $reqId = intval($data['id'] ?? 0);
        
        $req = $conn->query("SELECT * FROM post_requests WHERE id=$reqId")->fetch_assoc();
        if(!$req) { echo json_encode(['ok'=>false, 'error'=>'Request not found']); exit; }
        
        $payload = json_decode($req['payload'], true);
        $postId = $req['post_id'];
        
        $set = []; $types = ""; $vals = [];
        foreach($payload as $k=>$v) {
            if(in_array($k, ['product_name','product_price','discount_percent','quantity','colors','sizes','categories','features','express_delivery','images','banners'])) {
                $set[] = "$k=?";
                if(is_int($v)) $types.="i"; elseif(is_float($v)) $types.="d"; else $types.="s";
                $vals[] = $v;
            }
        }
        $set[] = "approval_status='approved'";
        $sql = "UPDATE sellers_post SET ".implode(", ",$set)." WHERE id=?";
        $types.="i"; $vals[] = $postId;
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$vals);
        if($stmt->execute()){
            $conn->query("UPDATE post_requests SET status='approved', reviewed_at=NOW() WHERE id=$reqId");
            echo json_encode(['ok'=>true,'message'=>'Post Approved']);
        } else {
            echo json_encode(['ok'=>false,'error'=>'DB Error']);
        }
        exit;
    }

    if ($action === 'deny_post') {
        if ($_SESSION['admin_role'] !== 'superadmin') { echo json_encode(['ok'=>false]); exit; }
        $data = json_decode(file_get_contents('php://input'), true);
        $id = intval($data['id'] ?? 0);
        $conn->query("UPDATE sellers_post SET approval_status='denied' WHERE id=$id");
        $conn->query("UPDATE post_requests SET status='denied' WHERE id=$id"); // also update request table status if available
        echo json_encode(['ok'=>true,'message'=>'Post Denied']);
        exit;
    }

    if ($action === 'delete_review') {
        if ($_SESSION['admin_role'] !== 'superadmin') { echo json_encode(['ok'=>false, 'error'=>'Unauthorized']); exit; }
        
        $data = json_decode(file_get_contents('php://input'), true);
        $id = intval($data['id'] ?? 0);
        
        if($id > 0) {
            $conn->query("DELETE FROM product_reviews WHERE id=$id");
            echo json_encode(['ok'=>true, 'message'=>'Review Deleted']);
        } else {
            echo json_encode(['ok'=>false]);
        }
        exit;
    }

    if ($action === 'update_review') {
        if ($_SESSION['admin_role'] !== 'superadmin') { echo json_encode(['ok'=>false, 'error'=>'Unauthorized']); exit; }
        
        $data = json_decode(file_get_contents('php://input'), true);
        $id = intval($data['id'] ?? 0);
        $text = $conn->real_escape_string($data['review_text'] ?? '');
        $rating = intval($data['rating'] ?? 5);

        if($id > 0) {
            $conn->query("UPDATE product_reviews SET review_text='$text', rating='$rating' WHERE id=$id");
            echo json_encode(['ok'=>true, 'message'=>'Review Updated']);
        } else {
            echo json_encode(['ok'=>false]);
        }
        exit;
    }

    if ($action === 'assign_agent') {
        if ($_SESSION['admin_role'] !== 'superadmin' && $_SESSION['admin_role'] !== 'admin') { 
            echo json_encode(['ok'=>false, 'error'=>'Unauthorized']); exit; 
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        $orderId = intval($data['order_id'] ?? 0);
        $agentId = intval($data['agent_id'] ?? 0);

        if($orderId > 0 && $agentId > 0) {
            $stmt = $conn->prepare("UPDATE orders SET delivery_agent_id = ? WHERE id = ?");
            $stmt->bind_param("ii", $agentId, $orderId);
            
            if($stmt->execute()){
                echo json_encode(['ok'=>true, 'message'=>'Agent Assigned']);
            } else {
                echo json_encode(['ok'=>false, 'error'=>'DB Error']);
            }
        } else {
            echo json_encode(['ok'=>false, 'error'=>'Invalid ID']);
        }
        exit;
    }

    echo json_encode(['ok' => false, 'error' => 'Unknown action']);
    exit;
}
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Admin Panel</title>
<link rel="icon" type="image/png" href="img/only-logo.png">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="admin_panel.css?v=<?php echo time(); ?>">
</head>
<body>
<div class="app">
  <div class="topbar">
    <div class="brand">
        <div class="profile-container">
            <img src="img/default_user.png" alt="Profile" class="profile-img">
            <span>Hello! <?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
        </div>
        <h1>Admin Panel</h1>
    </div>
    <div class="controls">
      <div class="search" title="Search">
        <i class="fa fa-search" style="color:#888"></i>
        <input id="q" type="search" placeholder="Search orders, people...">
      </div>
      <?php if ($_SESSION['admin_role'] === 'superadmin'): ?>
        <a href="manage_admins.php" class="btn primary">Manage Admins/Products</a>
      <?php endif; ?>
      <button class="btn" onclick="window.location='admin_logout.php'" style="background:var(--danger);color:#fff">Logout</button>
    </div>
  </div>

  <div class="grid">
    <div class="sidebar">
      <h3>Navigation</h3>
      <div class="menu-item active" data-tab="orders"><i class="fa fa-box"></i>Orders</div>
      <div class="menu-item" data-tab="express_monitoring"><i class="fa fa-bolt"></i>Express Delivery</div>
      <div class="menu-item" data-tab="regular_monitoring"><i class="fa fa-truck"></i>Regular Delivery</div>
      <div class="menu-item" data-tab="users_sellers"><i class="fa fa-users"></i>Users & Sellers</div>
      
      <?php if ($_SESSION['admin_role'] === 'superadmin'): ?>
        <div class="menu-item" data-tab="delete_requests"><i class="fa fa-trash"></i>Delete Requests</div>
        <div class="menu-item" data-tab="post_approvals"><i class="fa fa-file-circle-plus"></i>Post Approvals</div>
      <?php endif; ?>
      
      <h3 style="margin-top:10px">Other</h3>
      <div class="menu-item" data-tab="stats"><i class="fa fa-chart-pie"></i>Statistics</div>
      <div class="menu-item" data-tab="promotions"><i class="fa fa-bullhorn"></i>Promotions</div>
      <div class="menu-item" data-tab="messages"><i class="fa fa-envelope"></i>Messages</div>
      <div class="menu-item" data-tab="reviews"><i class="fa fa-star"></i>Reviews</div>
    </div>

    <div style="display:flex;gap:18px;align-items:flex-start;width:100%">
        <div style="flex:1">
          <div class="list" id="leftList"></div>
        </div>

        <div style="flex:1" class="content">
          <div class="header-row">
            <div class="leftTitle" id="leftTitle">Orders</div>
            <div class="actions">
              <div class="small" id="resultsCount"></div>
            </div>
          </div>

          <div class="right-section">
            <div class="request-card" id="filterContainer">
                <div class="small">Filters</div>
                <div id="dynamicFilters"></div>
            </div>

            <div id="statsContent" style="display:none"></div>

            <div style="margin-top:12px">
                <div class="side-panel" style="flex-direction:row;justify-content:space-between;align-items:center">
                <div id="actionButtons" style="display:flex; gap:8px;">
                    <button class="btn ghost" id="refreshBtn">Refresh</button>
                    <button class="btn ghost" id="exportBtn">Export CSV</button>
                </div>
                </div>
            </div>
          </div>

          <div style="width:auto; margin-top:60px;">
            <div class="request-card" id="detailCard">
                <div class="small">Details</div>
                <div id="detailContent" class="small">Select an item to see details</div>
            </div>
          </div>
        </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script src="admin_panel.js?v=<?php echo time(); ?>"></script>
</body>
</html>