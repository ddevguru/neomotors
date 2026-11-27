<?php
/**
 * NEO / MOTORS - Products & Catalogue API
 * Supports: GET (all/filtered/single), POST (create/duplicate), PUT (update/quick stock), DELETE (remove)
 */

require_once __DIR__ . '/../config/db.php';
send_cors_headers();

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$data = get_request_data();
$id = $_GET['id'] ?? ($data['id'] ?? null);
$slug = $_GET['slug'] ?? ($data['slug'] ?? null);
$action = $_GET['action'] ?? ($data['action'] ?? null);

try {
    switch ($method) {
        case 'GET':
            if ($id || $slug) {
                // Fetch single product
                $sql = 'SELECT * FROM products WHERE ' . ($id ? 'id = ?' : 'slug = ?') . ' LIMIT 1';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$id ?: $slug]);
                $product = $stmt->fetch();

                if (!$product) {
                    json_response(['success' => false, 'error' => 'Product not found'], 404);
                }

                $product['gallery'] = json_decode($product['gallery'] ?? '[]', true);
                $product['specs'] = json_decode($product['specs'] ?? '{}', true);
                $product['price'] = (float)$product['price'];
                $product['collectionId'] = $product['collection_id'];
                $product['collectionName'] = $product['collection_name'];
                $product['priceFormatted'] = $product['price_formatted'];
                $product['originalPrice'] = $product['original_price'];
                $product['chassisNumber'] = $product['chassis_number'];
                $product['editionSize'] = (int)$product['edition_size'];
                $product['stockLeft'] = (int)$product['stock_left'];
                $product['isFeatured'] = (int)($product['is_featured'] ?? 1);

                json_response(['success' => true, 'data' => $product]);
            } else {
                // Fetch list with filters
                $where = [];
                $params = [];

                if (!empty($_GET['collection']) || !empty($_GET['collectionId'])) {
                    $where[] = 'collection_id = ?';
                    $params[] = $_GET['collection'] ?? $_GET['collectionId'];
                }

                if (!empty($_GET['brand'])) {
                    $where[] = '(brand = ? OR brand_slug = ?)';
                    $params[] = $_GET['brand'];
                    $params[] = strtolower($_GET['brand']);
                }

                if (isset($_GET['stock_status'])) {
                    if ($_GET['stock_status'] === 'low') {
                        $where[] = 'stock_left <= 3 AND stock_left > 0';
                    } elseif ($_GET['stock_status'] === 'out') {
                        $where[] = 'stock_left = 0';
                    } elseif ($_GET['stock_status'] === 'in_stock') {
                        $where[] = 'stock_left > 0';
                    }
                }

                if (isset($_GET['featured'])) {
                    $where[] = 'is_featured = ?';
                    $params[] = (int)$_GET['featured'];
                }

                if (!empty($_GET['search'])) {
                    $term = '%' . trim($_GET['search']) . '%';
                    $where[] = '(name LIKE ? OR brand LIKE ? OR collection_name LIKE ? OR tag LIKE ? OR chassis_number LIKE ?)';
                    $params[] = $term;
                    $params[] = $term;
                    $params[] = $term;
                    $params[] = $term;
                    $params[] = $term;
                }

                $sql = 'SELECT * FROM products';
                if (!empty($where)) {
                    $sql .= ' WHERE ' . implode(' AND ', $where);
                }
                $sql .= ' ORDER BY created_at DESC, id ASC';

                if (!empty($_GET['limit'])) {
                    $limit = (int)$_GET['limit'];
                    $sql .= " LIMIT $limit";
                }

                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $products = $stmt->fetchAll();

                foreach ($products as &$p) {
                    $p['gallery'] = json_decode($p['gallery'] ?? '[]', true);
                    $p['specs'] = json_decode($p['specs'] ?? '{}', true);
                    $p['price'] = (float)$p['price'];
                    $p['collectionId'] = $p['collection_id'];
                    $p['collectionName'] = $p['collection_name'];
                    $p['priceFormatted'] = $p['price_formatted'];
                    $p['originalPrice'] = $p['original_price'];
                    $p['chassisNumber'] = $p['chassis_number'];
                    $p['editionSize'] = (int)$p['edition_size'];
                    $p['stockLeft'] = (int)$p['stock_left'];
                    $p['isFeatured'] = (int)($p['is_featured'] ?? 1);
                }

                json_response(['success' => true, 'data' => $products, 'count' => count($products)]);
            }
            break;

        case 'POST':
            // Duplicate an existing product
            if ($action === 'duplicate' && !empty($data['source_id'])) {
                $srcStmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
                $srcStmt->execute([$data['source_id']]);
                $src = $srcStmt->fetch();
                if (!$src) {
                    json_response(['success' => false, 'error' => 'Source specimen not found'], 404);
                }

                $newId = $src['slug'] . '-copy-' . substr(uniqid(), -4);
                $newName = $src['name'] . ' (Copy)';
                $newChassis = 'NM-' . strtoupper(substr(md5(uniqid()), 0, 8));

                $dupStmt = $pdo->prepare('
                    INSERT INTO products (id, slug, name, brand, brand_slug, collection_id, collection_name, price, price_formatted, original_price, scale, material, image, gallery, tag, year, chassis_number, edition_size, stock_left, description, story, specs, is_featured)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $dupStmt->execute([
                    $newId,
                    $newId,
                    $newName,
                    $src['brand'],
                    $src['brand_slug'],
                    $src['collection_id'],
                    $src['collection_name'],
                    $src['price'],
                    $src['price_formatted'],
                    $src['original_price'],
                    $src['scale'],
                    $src['material'],
                    $src['image'],
                    $src['gallery'],
                    $src['tag'],
                    $src['year'],
                    $newChassis,
                    $src['edition_size'],
                    $src['stock_left'],
                    $src['description'],
                    $src['story'],
                    $src['specs'],
                    $src['is_featured']
                ]);

                // Update collection count
                $pdo->prepare('UPDATE categories SET specimen_count = (SELECT COUNT(*) FROM products WHERE collection_id = ?) WHERE id = ?')
                    ->execute([$src['collection_id'], $src['collection_id']]);

                json_response(['success' => true, 'message' => "Duplicate specimen created as '$newName'!", 'id' => $newId], 201);
            }

            // Add New Specimen
            $name = trim($data['name'] ?? '');
            $brand = trim($data['brand'] ?? 'Porsche');
            $collectionId = trim($data['collectionId'] ?? ($data['collection_id'] ?? 'european-icons'));

            if (empty($name)) {
                json_response(['success' => false, 'error' => 'Product name is required'], 400);
            }

            // Verify collection exists or fetch title
            $catStmt = $pdo->prepare('SELECT title FROM categories WHERE id = ? LIMIT 1');
            $catStmt->execute([$collectionId]);
            $collectionName = $catStmt->fetchColumn() ?: 'Curated Archive';

            $newSlug = !empty($data['slug']) ? preg_replace('/[^a-z0-9\-]/', '', strtolower($data['slug'])) : preg_replace('/[^a-z0-9\-]/', '', strtolower(str_replace(' ', '-', $name)));
            $newId = $newSlug;

            // Ensure unique ID
            $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE id = ? OR slug = ?');
            $checkStmt->execute([$newId, $newSlug]);
            if ($checkStmt->fetchColumn() > 0) {
                $suffix = '-' . substr(uniqid(), -4);
                $newId .= $suffix;
                $newSlug .= $suffix;
            }

            $price = (float)($data['price'] ?? 1999);
            $priceFormatted = trim($data['priceFormatted'] ?? ('₹' . number_format($price, 0, '.', ',')));
            $originalPrice = !empty($data['originalPrice']) ? trim($data['originalPrice']) : null;
            $scale = trim($data['scale'] ?? '1:64');
            $material = trim($data['material'] ?? 'Diecast Zinc Alloy + ABS Resin');
            $image = trim($data['image'] ?? 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=1200&q=85');
            $tag = trim($data['tag'] ?? 'VAULT EXCLUSIVE');
            $year = (int)($data['year'] ?? 2024);
            $chassisNumber = trim($data['chassisNumber'] ?? ($data['chassis_number'] ?? ('NM-' . strtoupper(substr(md5(uniqid()), 0, 8)))) );
            $editionSize = (int)($data['editionSize'] ?? ($data['edition_size'] ?? 999));
            $stockLeft = (int)($data['stockLeft'] ?? ($data['stock_left'] ?? 5));
            $isFeatured = isset($data['is_featured']) ? (int)$data['is_featured'] : (isset($data['isFeatured']) ? (int)$data['isFeatured'] : 1);
            $description = trim($data['description'] ?? 'Precision 1:64 miniature automotive collectible crafted with authentic manufacturer CAD specifications.');
            $story = trim($data['story'] ?? $description);

            // Handle gallery array or string
            $gallery = $data['gallery'] ?? [$image];
            if (is_string($gallery)) {
                $gallery = json_decode($gallery, true) ?: [$gallery];
            }

            // Handle specs object
            $specs = $data['specs'] ?? [
                'origin' => 'Global Automotive Archive',
                'lacquer' => 'Multi-stage OEM clear coat finish',
                'chassis' => 'Full metal alloy underbody with serial plate',
                'wheels' => 'Lightweight racing alloy replica wheels with real rubber tires',
                'camber' => 'Period track stance',
                'packaging' => 'Museum acrylic display box with authentication card',
                'weight' => '68 grams'
            ];
            if (is_string($specs)) {
                $specs = json_decode($specs, true) ?: [];
            }

            $insertStmt = $pdo->prepare('
                INSERT INTO products 
                (id, slug, name, brand, brand_slug, collection_id, collection_name, price, price_formatted, original_price, scale, material, image, gallery, tag, year, chassis_number, edition_size, stock_left, description, story, specs, is_featured)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');

            $insertStmt->execute([
                $newId,
                $newSlug,
                $name,
                $brand,
                strtolower(str_replace(' ', '-', $brand)),
                $collectionId,
                $collectionName,
                $price,
                $priceFormatted,
                $originalPrice,
                $scale,
                $material,
                $image,
                json_encode($gallery, JSON_UNESCAPED_SLASHES),
                $tag,
                $year,
                $chassisNumber,
                $editionSize,
                $stockLeft,
                $description,
                $story,
                json_encode($specs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                $isFeatured
            ]);

            // Update collection specimen_count
            $pdo->prepare('UPDATE categories SET specimen_count = (SELECT COUNT(*) FROM products WHERE collection_id = ?) WHERE id = ?')
                ->execute([$collectionId, $collectionId]);

            json_response([
                'success' => true,
                'message' => 'Specimen allocated to vault catalogue successfully!',
                'data' => [
                    'id' => $newId,
                    'slug' => $newSlug,
                    'name' => $name,
                    'brand' => $brand,
                    'collectionId' => $collectionId
                ]
            ], 201);
            break;

        case 'PUT':
            // Quick Stock Delta Adjustment
            if ($action === 'stock_delta' && ($id || $slug)) {
                $delta = (int)($data['delta'] ?? 0);
                $identifier = $id ?: $slug;
                $whereCol = $id ? 'id' : 'slug';
                $stmt = $pdo->prepare("UPDATE products SET stock_left = GREATEST(0, stock_left + ?) WHERE $whereCol = ?");
                $stmt->execute([$delta, $identifier]);
                $newStock = $pdo->prepare("SELECT stock_left FROM products WHERE $whereCol = ?");
                $newStock->execute([$identifier]);
                json_response(['success' => true, 'stock_left' => (int)$newStock->fetchColumn(), 'message' => 'Inventory adjusted']);
            }

            // Toggle Featured Status
            if ($action === 'toggle_featured' && ($id || $slug)) {
                $identifier = $id ?: $slug;
                $whereCol = $id ? 'id' : 'slug';
                $stmt = $pdo->prepare("UPDATE products SET is_featured = 1 - is_featured WHERE $whereCol = ?");
                $stmt->execute([$identifier]);
                $featuredState = $pdo->prepare("SELECT is_featured FROM products WHERE $whereCol = ?");
                $featuredState->execute([$identifier]);
                json_response(['success' => true, 'is_featured' => (int)$featuredState->fetchColumn(), 'message' => 'Featured status toggled']);
            }

            // Update Specimen
            if (!$id && !$slug) {
                json_response(['success' => false, 'error' => 'Product ID or Slug required for update'], 400);
            }

            $fields = [];
            $values = [];
            $directFields = ['name', 'brand', 'collection_id', 'scale', 'material', 'image', 'tag', 'year', 'chassis_number', 'edition_size', 'stock_left', 'description', 'story', 'is_featured'];

            foreach ($directFields as $df) {
                $camelCase = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $df))));
                if (isset($data[$df])) {
                    $fields[] = "`$df` = ?";
                    $values[] = $data[$df];
                } elseif (isset($data[$camelCase])) {
                    $fields[] = "`$df` = ?";
                    $values[] = $data[$camelCase];
                }
            }

            // If collection changed, sync collection_name
            if (isset($data['collection_id']) || isset($data['collectionId'])) {
                $cId = $data['collection_id'] ?? $data['collectionId'];
                $cTitle = $pdo->prepare('SELECT title FROM categories WHERE id = ? LIMIT 1');
                $cTitle->execute([$cId]);
                $titleVal = $cTitle->fetchColumn();
                if ($titleVal) {
                    $fields[] = '`collection_name` = ?';
                    $values[] = $titleVal;
                }
            }

            if (isset($data['brand'])) {
                $fields[] = '`brand_slug` = ?';
                $values[] = strtolower(str_replace(' ', '-', trim($data['brand'])));
            }

            if (isset($data['price'])) {
                $fields[] = '`price` = ?';
                $values[] = (float)$data['price'];
                $fields[] = '`price_formatted` = ?';
                $values[] = '₹' . number_format((float)$data['price'], 0, '.', ',');
            }

            if (isset($data['original_price']) || isset($data['originalPrice'])) {
                $fields[] = '`original_price` = ?';
                $values[] = $data['original_price'] ?? $data['originalPrice'];
            }

            if (isset($data['gallery'])) {
                $fields[] = '`gallery` = ?';
                $values[] = is_array($data['gallery']) ? json_encode($data['gallery'], JSON_UNESCAPED_SLASHES) : $data['gallery'];
            }

            if (isset($data['specs'])) {
                $fields[] = '`specs` = ?';
                $values[] = is_array($data['specs']) ? json_encode($data['specs'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : $data['specs'];
            }

            if (empty($fields)) {
                json_response(['success' => false, 'error' => 'No fields provided for update'], 400);
            }

            $identifier = $id ?: $slug;
            $whereCol = $id ? 'id' : 'slug';
            $values[] = $identifier;

            $updateSql = "UPDATE products SET " . implode(', ', $fields) . " WHERE $whereCol = ?";
            $updateStmt = $pdo->prepare($updateSql);
            $updateStmt->execute($values);

            json_response(['success' => true, 'message' => 'Specimen updated successfully!']);
            break;

        case 'DELETE':
            // Delete Specimen
            if (!$id && !$slug) {
                json_response(['success' => false, 'error' => 'Product ID or Slug required for delete'], 400);
            }

            $target = $id ?: $slug;
            $colName = $id ? 'id' : 'slug';

            // Find collection_id first to update count
            $findStmt = $pdo->prepare("SELECT collection_id FROM products WHERE $colName = ? LIMIT 1");
            $findStmt->execute([$target]);
            $colId = $findStmt->fetchColumn();

            $delStmt = $pdo->prepare("DELETE FROM products WHERE $colName = ?");
            $delStmt->execute([$target]);

            if ($colId) {
                $pdo->prepare('UPDATE categories SET specimen_count = (SELECT COUNT(*) FROM products WHERE collection_id = ?) WHERE id = ?')
                    ->execute([$colId, $colId]);
            }

            json_response(['success' => true, 'message' => 'Specimen decommissioned from vault archive!']);
            break;

        default:
            json_response(['success' => false, 'error' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    json_response(['success' => false, 'error' => $e->getMessage()], 500);
}
