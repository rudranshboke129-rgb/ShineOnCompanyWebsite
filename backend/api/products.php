<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/functions.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

try {
    $pdo = db();

    if ($method === 'GET') {
        $slug = clean_string($_GET['slug'] ?? '', 160);
        $category = clean_string($_GET['category'] ?? '', 160);
        $search = clean_string($_GET['search'] ?? '', 160);

        if ($slug !== '') {
            $stmt = $pdo->prepare('SELECT p.*, c.name AS category FROM products p JOIN categories c ON c.id = p.category_id WHERE p.slug = ? AND p.is_active = 1 LIMIT 1');
            $stmt->execute([$slug]);
            $row = $stmt->fetch();
            if (!$row) {
                json_response(['success' => false, 'message' => 'Product not found.'], 404);
            }
            json_response(['success' => true, 'data' => decode_product_row($row)]);
        }

        $sql = 'SELECT p.*, c.name AS category FROM products p JOIN categories c ON c.id = p.category_id WHERE p.is_active = 1';
        $params = [];
        if ($category !== '') {
            $sql .= ' AND c.slug = ?';
            $params[] = $category;
        }
        if ($search !== '') {
            $sql .= ' AND (p.name LIKE ? OR p.short_description LIKE ? OR c.name LIKE ?)';
            $needle = '%' . $search . '%';
            array_push($params, $needle, $needle, $needle);
        }
        $sql .= ' ORDER BY p.featured DESC, p.sort_order ASC, p.name ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = array_map('decode_product_row', $stmt->fetchAll());
        json_response(['success' => true, 'data' => $rows]);
    }

    enforce_same_origin();
    require_admin_api();
    $input = json_input();
    verify_csrf($input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null));

    if ($method === 'POST') {
        $required = ['name', 'slug', 'category_id'];
        foreach ($required as $field) {
            if (clean_string($input[$field] ?? '') === '') {
                json_response(['success' => false, 'message' => ucfirst($field) . ' is required.'], 422);
            }
        }
        $stmt = $pdo->prepare(
            'INSERT INTO products
            (category_id, name, slug, sku, short_description, description, price, image, gallery, features, benefits, usage, sizes, specifications, ingredients, stock, featured, badge, rating, review_count, is_active, sort_order)
            VALUES
            (:category_id, :name, :slug, :sku, :short_description, :description, :price, :image, :gallery, :features, :benefits, :usage, :sizes, :specifications, :ingredients, :stock, :featured, :badge, :rating, :review_count, :is_active, :sort_order)'
        );
        $stmt->execute([
            'category_id' => (int) $input['category_id'],
            'name' => clean_string($input['name'], 180),
            'slug' => clean_string($input['slug'], 180),
            'sku' => clean_string($input['sku'] ?? '', 80),
            'short_description' => clean_multiline($input['short_description'] ?? '', 1000),
            'description' => clean_multiline($input['description'] ?? '', 5000),
            'price' => $input['price'] === '' || $input['price'] === null ? null : (float) $input['price'],
            'image' => clean_string($input['image'] ?? 'assets/images/products/spray-bottle.webp', 500),
            'gallery' => json_encode($input['gallery'] ?? [], JSON_UNESCAPED_SLASHES),
            'features' => json_encode($input['features'] ?? [], JSON_UNESCAPED_SLASHES),
            'benefits' => json_encode($input['benefits'] ?? [], JSON_UNESCAPED_SLASHES),
            'usage' => json_encode($input['usage'] ?? [], JSON_UNESCAPED_SLASHES),
            'sizes' => json_encode($input['sizes'] ?? [], JSON_UNESCAPED_SLASHES),
            'specifications' => json_encode($input['specifications'] ?? [], JSON_UNESCAPED_SLASHES),
            'ingredients' => clean_multiline($input['ingredients'] ?? '', 3000),
            'stock' => (int) ($input['stock'] ?? 0),
            'featured' => !empty($input['featured']) ? 1 : 0,
            'badge' => clean_string($input['badge'] ?? '', 80),
            'rating' => (float) ($input['rating'] ?? 0),
            'review_count' => (int) ($input['review_count'] ?? 0),
            'is_active' => isset($input['is_active']) ? (int) (bool) $input['is_active'] : 1,
            'sort_order' => (int) ($input['sort_order'] ?? 0),
        ]);
        json_response(['success' => true, 'message' => 'Product created.', 'id' => (int) $pdo->lastInsertId()], 201);
    }

    if ($method === 'PUT') {
        $id = (int) ($input['id'] ?? 0);
        if ($id < 1) {
            json_response(['success' => false, 'message' => 'Valid product ID required.'], 422);
        }
        $fields = [
            'name' => clean_string($input['name'] ?? '', 180),
            'slug' => clean_string($input['slug'] ?? '', 180),
            'sku' => clean_string($input['sku'] ?? '', 80),
            'short_description' => clean_multiline($input['short_description'] ?? '', 1000),
            'description' => clean_multiline($input['description'] ?? '', 5000),
            'image' => clean_string($input['image'] ?? '', 500),
            'ingredients' => clean_multiline($input['ingredients'] ?? '', 3000),
            'badge' => clean_string($input['badge'] ?? '', 80),
        ];
        $stmt = $pdo->prepare(
            'UPDATE products SET category_id=:category_id, name=:name, slug=:slug, sku=:sku,
            short_description=:short_description, description=:description, price=:price, image=:image,
            gallery=:gallery, features=:features, benefits=:benefits, usage=:usage, sizes=:sizes,
            specifications=:specifications, ingredients=:ingredients, stock=:stock, featured=:featured,
            badge=:badge, rating=:rating, review_count=:review_count, is_active=:is_active, sort_order=:sort_order
            WHERE id=:id'
        );
        $stmt->execute([
            ...$fields,
            'category_id' => (int) ($input['category_id'] ?? 0),
            'price' => $input['price'] === '' || $input['price'] === null ? null : (float) $input['price'],
            'gallery' => json_encode($input['gallery'] ?? [], JSON_UNESCAPED_SLASHES),
            'features' => json_encode($input['features'] ?? [], JSON_UNESCAPED_SLASHES),
            'benefits' => json_encode($input['benefits'] ?? [], JSON_UNESCAPED_SLASHES),
            'usage' => json_encode($input['usage'] ?? [], JSON_UNESCAPED_SLASHES),
            'sizes' => json_encode($input['sizes'] ?? [], JSON_UNESCAPED_SLASHES),
            'specifications' => json_encode($input['specifications'] ?? [], JSON_UNESCAPED_SLASHES),
            'stock' => (int) ($input['stock'] ?? 0),
            'featured' => !empty($input['featured']) ? 1 : 0,
            'rating' => (float) ($input['rating'] ?? 0),
            'review_count' => (int) ($input['review_count'] ?? 0),
            'is_active' => isset($input['is_active']) ? (int) (bool) $input['is_active'] : 1,
            'sort_order' => (int) ($input['sort_order'] ?? 0),
            'id' => $id,
        ]);
        json_response(['success' => true, 'message' => 'Product updated.']);
    }

    if ($method === 'DELETE') {
        $id = (int) ($input['id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?');
        $stmt->execute([$id]);
        json_response(['success' => true, 'message' => 'Product archived.']);
    }

    json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
} catch (Throwable $error) {
    if ($method === 'GET') {
        $data = static_json('products.json');
        if (!empty($_GET['slug'])) {
            $slug = clean_string($_GET['slug'], 160);
            foreach ($data as $product) {
                if (($product['slug'] ?? '') === $slug) {
                    json_response(['success' => true, 'data' => $product, 'source' => 'static']);
                }
            }
            json_response(['success' => false, 'message' => 'Product not found.'], 404);
        }
        json_response(['success' => true, 'data' => $data, 'source' => 'static']);
    }
    json_response([
        'success' => false,
        'message' => APP_ENV === 'development' ? $error->getMessage() : 'Database request failed.'
    ], 500);
}
