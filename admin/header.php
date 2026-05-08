<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdmin()) {
    redirect(SITE_URL . '/admin/login.php');
}

$page_title = isset($page_title) ? $page_title : 'Dashboard';

$db = getDB();

// Get stats for sidebar
$total_products = $db->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$total_orders = $db->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$total_users = $db->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$pending_orders = $db->query("SELECT COUNT(*) as count FROM orders WHERE order_status = 'pending'")->fetch_assoc()['count'];
$low_stock = $db->query("SELECT COUNT(*) as count FROM products WHERE stock_quantity < 10 AND stock_quantity > 0")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> | Admin | <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/style.css">
    <style>
        :root { --sidebar-width: 260px; }
        body { background: #f4f6fc; font-family: 'Inter', sans-serif; }
        .admin-wrapper { display: flex; min-height: 100vh; }
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 1000;
            overflow-y: auto;
            transition: all 0.3s;
        }
        .sidebar-brand {
            padding: 20px 24px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-brand a {
            font-size: 1.4rem;
            font-weight: 800;
            background: linear-gradient(135deg, #6C63FF 0%, #FF6584 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-decoration: none;
        }
        .sidebar-nav { padding: 16px 0; }
        .sidebar-nav .nav-item { padding: 0 12px; margin-bottom: 2px; }
        .sidebar-nav .nav-link {
            color: rgba(255,255,255,0.7);
            padding: 12px 16px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s;
            font-weight: 500;
            text-decoration: none;
        }
        .sidebar-nav .nav-link:hover,
        .sidebar-nav .nav-link.active {
            background: rgba(108,99,255,0.2);
            color: white;
        }
        .sidebar-nav .nav-link i { width: 20px; text-align: center; }
        .sidebar-nav .nav-link .badge {
            margin-left: auto;
        }
        .main-content {
            margin-left: var(--sidebar-width);
            flex: 1;
            padding: 24px 30px;
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
        }
        .admin-header h4 { font-weight: 700; margin: 0; }
        .admin-user { display: flex; align-items: center; gap: 12px; }
        .admin-user .avatar {
            width: 40px; height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6C63FF, #FF6584);
            display: flex; align-items: center; justify-content: center;
            color: white; font-weight: 700;
        }
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            border: none;
            box-shadow: 0 2px 12px rgba(0,0,0,0.04);
            transition: all 0.3s;
        }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 8px 30px rgba(0,0,0,0.1); }
        .stat-card .stat-icon {
            width: 50px; height: 50px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem;
        }
        .stat-card .stat-number { font-size: 1.8rem; font-weight: 800; }
        .stat-card .stat-label { color: #6c757d; font-size: 0.9rem; }
        .table th { font-weight: 600; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; color: #6c757d; }
        .content-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            border: none;
            box-shadow: 0 2px 12px rgba(0,0,0,0.04);
        }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 16px; }
        }
    </style>
</head>
<body>
<div class="admin-wrapper">
    <aside class="sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <a href="<?= SITE_URL ?>/admin/index.php"><i class="fas fa-shopping-bag me-2"></i>ShopCart</a>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>" href="index.php">
                    <i class="fas fa-chart-pie"></i> Dashboard
                </a>
            </div>
            <div class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'product') !== false ? 'active' : '' ?>" href="products.php">
                    <i class="fas fa-box"></i> Products
                    <span class="badge bg-primary rounded-pill"><?= $total_products ?></span>
                </a>
            </div>
            <div class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'categor') !== false ? 'active' : '' ?>" href="categories.php">
                    <i class="fas fa-th-large"></i> Categories
                </a>
            </div>
            <div class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'order') !== false ? 'active' : '' ?>" href="orders.php">
                    <i class="fas fa-truck"></i> Orders
                    <?php if ($pending_orders > 0): ?>
                    <span class="badge bg-warning text-dark rounded-pill"><?= $pending_orders ?></span>
                    <?php endif; ?>
                </a>
            </div>
            <div class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'user') !== false ? 'active' : '' ?>" href="users.php">
                    <i class="fas fa-users"></i> Users
                    <span class="badge bg-info rounded-pill"><?= $total_users ?></span>
                </a>
            </div>
            <?php if ($low_stock > 0): ?>
            <div class="nav-item">
                <a class="nav-link" href="products.php?stock=low">
                    <i class="fas fa-exclamation-triangle text-warning"></i> Low Stock
                    <span class="badge bg-danger rounded-pill"><?= $low_stock ?></span>
                </a>
            </div>
            <?php endif; ?>
            <hr style="border-color: rgba(255,255,255,0.1); margin: 16px 12px;">
            <div class="nav-item">
                <a class="nav-link" href="<?= SITE_URL ?>">
                    <i class="fas fa-arrow-left"></i> Back to Store
                </a>
            </div>
            <div class="nav-item">
                <a class="nav-link text-danger" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </nav>
    </aside>

    <main class="main-content">
        <div class="admin-header">
            <div class="d-flex align-items-center gap-3">
                <button class="btn d-md-none" onclick="document.getElementById('adminSidebar').classList.toggle('show')">
                    <i class="fas fa-bars fa-lg"></i>
                </button>
                <h4><?= $page_title ?></h4>
            </div>
            <div class="admin-user">
                <span class="fw-semibold d-none d-md-inline"><?= htmlspecialchars($_SESSION['admin_name']) ?></span>
                <div class="avatar"><?= strtoupper(substr($_SESSION['admin_name'], 0, 1)) ?></div>
            </div>
        </div>

        <?php if (isset($_GET['toast'])): ?>
        <div class="alert alert-<?= $_GET['type'] ?? 'success' ?> alert-dismissible fade show">
            <?= htmlspecialchars(urldecode($_GET['toast'])) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
