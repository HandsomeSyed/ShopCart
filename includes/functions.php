<?php
require_once __DIR__ . '/config.php';

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePhone($phone) {
    return preg_match('/^[0-9+\-\s()]{7,20}$/', $phone);
}

function generateSlug($string) {
    $slug = strtolower(trim($string));
    $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    return trim($slug, '-');
}

function generateOrderNumber() {
    return 'ORD-' . strtoupper(uniqid()) . '-' . date('Ymd');
}

function formatPrice($price) {
    return '$' . number_format((float)$price, 2);
}

function getTimeAgo($timestamp) {
    $time = strtotime($timestamp);
    $diff = time() - $time;
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('M j, Y', $time);
}

function getCategoryName($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT name FROM categories WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) return $row['name'];
    return 'Uncategorized';
}

function getProductImage($product, $index = 0) {
    $images = ['image', 'image1', 'image2', 'image3'];
    $field = $images[$index] ?? 'image';
    if (!empty($product[$field])) {
        $path = 'uploads/products/' . $product[$field];
        if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/ecommerce/' . $path)) {
            return SITE_URL . '/' . $path;
        }
    }
    return IMAGES_URL . '/placeholder.svg';
}

function getProductImageDirect($image) {
    if (!empty($image)) {
        $path = 'uploads/products/' . $image;
        if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/ecommerce/' . $path)) {
            return SITE_URL . '/' . $path;
        }
    }
    return IMAGES_URL . '/placeholder.svg';
}

function getCategoryImage($category) {
    if (!empty($category['image'])) {
        $path = 'uploads/categories/' . $category['image'];
        if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/ecommerce/' . $path)) {
            return SITE_URL . '/' . $path;
        }
    }
    return IMAGES_URL . '/category-placeholder.svg';
}

function getStarRating($rating) {
    $html = '<div class="star-rating">';
    $full = floor($rating);
    $half = $rating - $full >= 0.5;
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $full) {
            $html .= '<i class="fas fa-star text-warning"></i>';
        } elseif ($half && $i == $full + 1) {
            $html .= '<i class="fas fa-star-half-alt text-warning"></i>';
        } else {
            $html .= '<i class="far fa-star text-warning"></i>';
        }
    }
    $html .= '</div>';
    return $html;
}

function getOrderStatusBadge($status) {
    $badges = [
        'pending' => 'bg-warning text-dark',
        'processing' => 'bg-info text-white',
        'shipped' => 'bg-primary text-white',
        'delivered' => 'bg-success text-white',
        'cancelled' => 'bg-danger text-white'
    ];
    $class = $badges[$status] ?? 'bg-secondary';
    return '<span class="badge ' . $class . '">' . ucfirst($status) . '</span>';
}

function getPaymentStatusBadge($status) {
    $badges = [
        'pending' => 'bg-warning text-dark',
        'completed' => 'bg-success text-white',
        'failed' => 'bg-danger text-white',
        'refunded' => 'bg-info text-white'
    ];
    $class = $badges[$status] ?? 'bg-secondary';
    return '<span class="badge ' . $class . '">' . ucfirst($status) . '</span>';
}

function uploadImage($file, $target_dir) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $max_size = 5 * 1024 * 1024;

    if (!in_array($file['type'], $allowed_types)) {
        return null;
    }

    if ($file['size'] > $max_size) {
        return null;
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('prod_') . '.' . $ext;
    $target_path = $target_dir . $filename;

    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return $filename;
    }

    return null;
}

function paginate($total_items, $current_page, $items_per_page = ITEMS_PER_PAGE) {
    $total_pages = ceil($total_items / $items_per_page);
    $current_page = max(1, min($current_page, $total_pages));
    $offset = ($current_page - 1) * $items_per_page;

    return [
        'current_page' => $current_page,
        'total_pages' => $total_pages,
        'offset' => $offset,
        'items_per_page' => $items_per_page,
        'has_prev' => $current_page > 1,
        'has_next' => $current_page < $total_pages,
        'prev_page' => $current_page - 1,
        'next_page' => $current_page + 1
    ];
}

function displayPagination($paginate, $url, $params = []) {
    if ($paginate['total_pages'] <= 1) return '';

    $query_string = http_build_query($params);
    $base_url = $url;
    if ($query_string) {
        $base_url .= (strpos($url, '?') === false ? '?' : '&') . $query_string;
    }
    $separator = (strpos($base_url, '?') === false) ? '?' : '&';

    $html = '<nav><ul class="pagination justify-content-center">';

    $prev_disabled = $paginate['has_prev'] ? '' : ' disabled';
    $html .= '<li class="page-item' . $prev_disabled . '">';
    $html .= '<a class="page-link" href="' . $base_url . $separator . 'page=' . $paginate['prev_page'] . '">Previous</a></li>';

    for ($i = 1; $i <= $paginate['total_pages']; $i++) {
        $active = $i == $paginate['current_page'] ? ' active' : '';
        $html .= '<li class="page-item' . $active . '">';
        $html .= '<a class="page-link" href="' . $base_url . $separator . 'page=' . $i . '">' . $i . '</a></li>';
    }

    $next_disabled = $paginate['has_next'] ? '' : ' disabled';
    $html .= '<li class="page-item' . $next_disabled . '">';
    $html .= '<a class="page-link" href="' . $base_url . $separator . 'page=' . $paginate['next_page'] . '">Next</a></li>';

    $html .= '</ul></nav>';
    return $html;
}
