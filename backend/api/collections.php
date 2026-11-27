<?php
/**
 * NEO / MOTORS - Categories & Collections API
 * Supports: GET (all/single), POST (create/add category), PUT (update), DELETE (remove)
 */

require_once __DIR__ . '/../config/db.php';
send_cors_headers();

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$data = get_request_data();
$id = $_GET['id'] ?? ($data['id'] ?? null);

try {
    switch ($method) {
        case 'GET':
            if ($id) {
                // Fetch single category with its products
                $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
                $stmt->execute([$id]);
                $category = $stmt->fetch();

                if (!$category) {
                    json_response(['success' => false, 'error' => 'Category not found'], 404);
                }

                $prodStmt = $pdo->prepare('SELECT * FROM products WHERE collection_id = ? ORDER BY id ASC');
                $prodStmt->execute([$id]);
                $products = $prodStmt->fetchAll();
                foreach ($products as &$p) {
                    $p['gallery'] = json_decode($p['gallery'] ?? '[]', true);
                    $p['specs'] = json_decode($p['specs'] ?? '{}', true);
                    $p['price'] = (float)$p['price'];
                }
                $category['products'] = $products;

                json_response(['success' => true, 'data' => $category]);
            } else {
                // Fetch all categories with live specimen counts
                $sql = '
                    SELECT c.*, COUNT(p.id) as live_specimen_count 
                    FROM categories c 
                    LEFT JOIN products p ON c.id = p.collection_id 
                    GROUP BY c.id 
                    ORDER BY c.number ASC, c.created_at ASC
                ';
                $categories = $pdo->query($sql)->fetchAll();
                foreach ($categories as &$c) {
                    $c['specimenCount'] = (int)($c['live_specimen_count'] > 0 ? $c['live_specimen_count'] : $c['specimen_count']);
                    $c['heroBanner'] = $c['hero_banner'];
                }

                json_response(['success' => true, 'data' => $categories, 'count' => count($categories)]);
            }
            break;

        case 'POST':
            // Add New Category / Collection
            $title = trim($data['title'] ?? '');
            if (empty($title)) {
                json_response(['success' => false, 'error' => 'Category title is required'], 400);
            }

            // Generate clean slug/id if not provided
            $newId = !empty($data['id']) ? preg_replace('/[^a-z0-9\-]/', '', strtolower($data['id'])) : preg_replace('/[^a-z0-9\-]/', '', strtolower(str_replace(' ', '-', $title)));
            
            // Check uniqueness
            $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = ?');
            $checkStmt->execute([$newId]);
            if ($checkStmt->fetchColumn() > 0 && empty($data['overwrite'])) {
                $newId .= '-' . time();
            }

            // Auto-calculate next number if not provided
            $nextNumber = $data['number'] ?? null;
            if (!$nextNumber) {
                $count = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn() + 1;
                $nextNumber = str_pad((string)$count, 2, '0', STR_PAD_LEFT);
            }

            $tag = trim($data['tag'] ?? 'CURATED ARCHIVE');
            $badge = trim($data['badge'] ?? '0 SPECIMENS');
            $marques = trim($data['marques'] ?? 'Prestige Marque Portfolio');
            $copy = trim($data['copy'] ?? 'Authentic miniature automotive provenance and precision craftsmanship.');
            $lead = trim($data['lead'] ?? $copy);
            $image = trim($data['image'] ?? 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=1200&q=85');
            $color = trim($data['color'] ?? '#8A1538');
            $heroBanner = trim($data['hero_banner'] ?? ($data['heroBanner'] ?? $image));

            $insertStmt = $pdo->prepare('
                INSERT INTO categories (id, number, tag, badge, title, marques, copy, `lead`, image, color, hero_banner, specimen_count)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)
            ');
            $insertStmt->execute([
                $newId, $nextNumber, $tag, $badge, $title, $marques, $copy, $lead, $image, $color, $heroBanner
            ]);

            json_response([
                'success' => true,
                'message' => 'Category created successfully!',
                'data' => [
                    'id' => $newId,
                    'title' => $title,
                    'number' => $nextNumber,
                    'tag' => $tag,
                    'badge' => $badge,
                    'color' => $color
                ]
            ], 201);
            break;

        case 'PUT':
            // Update Category
            if (!$id) {
                json_response(['success' => false, 'error' => 'Category ID required for update'], 400);
            }

            $fields = [];
            $values = [];
            $allowed = ['title', 'number', 'tag', 'badge', 'marques', 'copy', 'lead', 'image', 'color', 'hero_banner'];
            foreach ($allowed as $field) {
                $alias = ($field === 'hero_banner' && isset($data['heroBanner'])) ? 'heroBanner' : $field;
                if (isset($data[$alias])) {
                    $fields[] = "`$field` = ?";
                    $values[] = $data[$alias];
                }
            }

            if (empty($fields)) {
                json_response(['success' => false, 'error' => 'No valid fields provided for update'], 400);
            }

            $values[] = $id;
            $updateSql = 'UPDATE categories SET ' . implode(', ', $fields) . ' WHERE id = ?';
            $updateStmt = $pdo->prepare($updateSql);
            $updateStmt->execute($values);

            json_response(['success' => true, 'message' => 'Category updated successfully!']);
            break;

        case 'DELETE':
            // Delete Category
            if (!$id) {
                json_response(['success' => false, 'error' => 'Category ID required for delete'], 400);
            }

            $delStmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
            $delStmt->execute([$id]);

            json_response(['success' => true, 'message' => 'Category and associated relations removed successfully!']);
            break;

        default:
            json_response(['success' => false, 'error' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    json_response(['success' => false, 'error' => $e->getMessage()], 500);
}
