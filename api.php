<?php
// RESTful API - JSON API Endpoint
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

// Veritabanı
$pdo = new PDO("mysql:host=localhost;dbname=restful_api;charset=utf8mb4", 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);

// API Key kontrolü
$apiKey = $_SERVER['HTTP_AUTHORIZATION'] ?? $_GET['api_key'] ?? '';
if ($apiKey) {
    $stmt = $pdo->prepare("SELECT * FROM api_keys WHERE api_key = ? AND status = 'active'");
    $stmt->execute([$apiKey]);
    if (!$stmt->fetch()) {
        http_response_code(401);
        echo json_encode(['error' => 'Geçersiz API key']);
        exit;
    }
}

// Route
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = basename($path) === 'api.php' ? '' : str_replace('api.php/', '', $path);
$segments = explode('/', trim($path, '/'));

$resource = $segments[0] ?? '';
$id = $segments[1] ?? null;

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}

function getInput() {
    return json_decode(file_get_contents('php://input'), true) ?? $_POST;
}

// Router
switch ($resource) {
    case 'products':
        if ($method === 'GET' && !$id) {
            // Tüm ürünleri listele
            $category = $_GET['category'] ?? null;
            $search = $_GET['search'] ?? null;
            $sort = $_GET['sort'] ?? 'id';
            $order = $_GET['order'] ?? 'ASC';
            $page = max(1, intval($_GET['page'] ?? 1));
            $limit = min(100, max(1, intval($_GET['limit'] ?? 10)));
            $offset = ($page - 1) * $limit;

            $where = "WHERE status = 'active'";
            $params = [];
            if ($category) { $where .= " AND category = ?"; $params[] = $category; }
            if ($search) { $where .= " AND (name LIKE ? OR description LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

            $allowedSort = ['id', 'name', 'price', 'created_at'];
            if (!in_array($sort, $allowedSort)) $sort = 'id';
            $order = strtoupper($order) === 'DESC' ? 'DESC' : 'ASC';

            $stmt = $pdo->prepare("SELECT * FROM products $where ORDER BY $sort $order LIMIT $limit OFFSET $offset");
            $params ? $stmt->execute($params) : $stmt->execute();
            $products = $stmt->fetchAll();

            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products $where");
            $params ? $countStmt->execute($params) : $countStmt->execute();
            $total = $countStmt->fetchColumn();

            jsonResponse([
                'data' => $products,
                'pagination' => [
                    'total' => $total,
                    'page' => $page,
                    'limit' => $limit,
                    'pages' => ceil($total / $limit)
                ]
            ]);

        } elseif ($method === 'GET' && $id) {
            // Tek ürün getir
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$id]);
            $product = $stmt->fetch();
            if ($product) {
                jsonResponse(['data' => $product]);
            } else {
                jsonResponse(['error' => 'Ürün bulunamadı'], 404);
            }

        } elseif ($method === 'POST') {
            // Yeni ürün ekle
            $input = getInput();
            if (empty($input['name']) || empty($input['price'])) {
                jsonResponse(['error' => 'name ve price zorunludur'], 400);
            }
            $stmt = $pdo->prepare("INSERT INTO products (name, description, price, category, stock) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $input['name'],
                $input['description'] ?? '',
                $input['price'],
                $input['category'] ?? null,
                $input['stock'] ?? 0
            ]);
            jsonResponse(['message' => 'Ürün oluşturuldu', 'id' => $pdo->lastInsertId()], 201);

        } elseif ($method === 'PUT' && $id) {
            // Ürün güncelle
            $input = getInput();
            $fields = [];
            $params = [];
            foreach (['name', 'description', 'price', 'category', 'stock', 'status'] as $field) {
                if (isset($input[$field])) {
                    $fields[] = "$field = ?";
                    $params[] = $input[$field];
                }
            }
            if (empty($fields)) {
                jsonResponse(['error' => 'Güncellenecek alan belirtin'], 400);
            }
            $params[] = $id;
            $stmt = $pdo->prepare("UPDATE products SET " . implode(', ', $fields) . " WHERE id = ?");
            $stmt->execute($params);
            jsonResponse(['message' => 'Ürün güncellendi']);

        } elseif ($method === 'DELETE' && $id) {
            // Ürün sil
            $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
            jsonResponse(['message' => 'Ürün silindi']);

        } else {
            jsonResponse(['error' => 'Geçersiz istek'], 405);
        }
        break;

    case 'stats':
        // API istatistikleri
        $totalProducts = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
        $totalValue = $pdo->query("SELECT SUM(price * stock) FROM products")->fetchColumn();
        $categories = $pdo->query("SELECT category, COUNT(*) as count FROM products GROUP BY category")->fetchAll();
        jsonResponse([
            'total_products' => $totalProducts,
            'total_value' => $totalValue,
            'categories' => $categories
        ]);
        break;

    case 'health':
        jsonResponse(['status' => 'ok', 'timestamp' => date('c')]);
        break;

    default:
        jsonResponse([
            'message' => 'RESTful API',
            'version' => '1.0.0',
            'endpoints' => [
                'GET /api.php/products' => 'Ürünleri listele',
                'GET /api.php/products/{id}' => 'Ürün detayı',
                'POST /api.php/products' => 'Ürün ekle',
                'PUT /api.php/products/{id}' => 'Ürün güncelle',
                'DELETE /api.php/products/{id}' => 'Ürün sil',
                'GET /api.php/stats' => 'İstatistikler',
                'GET /api.php/health' => 'Sağlık kontrolü'
            ]
        ]);
}
