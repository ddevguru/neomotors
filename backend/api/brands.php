<?php
/**
 * NEO / MOTORS - Brands API
 * Supports: GET (all/single), POST (create new brand), PUT, DELETE
 */

require_once __DIR__ . '/../config/db.php';
send_cors_headers();

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$data = get_request_data();
$slug = $_GET['slug'] ?? ($data['slug'] ?? null);

try {
    switch ($method) {
        case 'GET':
            if ($slug) {
                $stmt = $pdo->prepare('SELECT * FROM brands WHERE slug = ? LIMIT 1');
                $stmt->execute([$slug]);
                $brand = $stmt->fetch();
                if (!$brand) {
                    json_response(['success' => false, 'error' => 'Brand not found'], 404);
                }
                $brand['desc'] = $brand['desc_text'];
                $brand['longDesc'] = $brand['long_desc'];
                $brand['modelsCount'] = (int)$brand['models_count'];
                $brand['logoText'] = $brand['logo_text'];
                json_response(['success' => true, 'data' => $brand]);
            } else {
                // Fetch all brands with live model counts
                $sql = '
                    SELECT b.*, COUNT(p.id) as live_models_count 
                    FROM brands b 
                    LEFT JOIN products p ON (b.name = p.brand OR b.slug = p.brand_slug) 
                    GROUP BY b.slug 
                    ORDER BY b.name ASC
                ';
                $brands = $pdo->query($sql)->fetchAll();
                foreach ($brands as &$b) {
                    $b['desc'] = $b['desc_text'];
                    $b['longDesc'] = $b['long_desc'];
                    $b['modelsCount'] = (int)($b['live_models_count'] > 0 ? $b['live_models_count'] : $b['models_count']);
                    $b['logoText'] = $b['logo_text'];
                }
                json_response(['success' => true, 'data' => $brands, 'count' => count($brands)]);
            }
            break;

        case 'POST':
            $name = trim($data['name'] ?? '');
            if (empty($name)) {
                json_response(['success' => false, 'error' => 'Brand name is required'], 400);
            }

            $newSlug = !empty($data['slug']) ? preg_replace('/[^a-z0-9\-]/', '', strtolower($data['slug'])) : preg_replace('/[^a-z0-9\-]/', '', strtolower(str_replace(' ', '-', $name)));
            $origin = trim($data['origin'] ?? 'GLOBAL');
            $founded = trim($data['founded'] ?? ('EST. ' . date('Y')));
            $specialty = trim($data['specialty'] ?? 'Precision Diecast Engineering');
            $descText = trim($data['desc'] ?? ($data['desc_text'] ?? 'Exacting 1:64 precision miniatures crafted for purists.'));
            $longDesc = trim($data['longDesc'] ?? ($data['long_desc'] ?? $descText));
            $logoText = trim($data['logoText'] ?? ($data['logo_text'] ?? $name));
            $tagline = trim($data['tagline'] ?? 'Automotive Scale Art');
            $image = trim($data['image'] ?? 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=800&q=85');

            $stmt = $pdo->prepare('
                INSERT INTO brands (slug, name, origin, founded, specialty, desc_text, long_desc, models_count, logo_text, tagline, image)
                VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?)
            ');
            $stmt->execute([
                $newSlug, $name, $origin, $founded, $specialty, $descText, $longDesc, $logoText, $tagline, $image
            ]);

            json_response([
                'success' => true,
                'message' => 'Brand registered successfully!',
                'data' => ['slug' => $newSlug, 'name' => $name]
            ], 201);
            break;

        case 'DELETE':
            if (!$slug) {
                json_response(['success' => false, 'error' => 'Brand slug required for delete'], 400);
            }
            $delStmt = $pdo->prepare('DELETE FROM brands WHERE slug = ?');
            $delStmt->execute([$slug]);
            json_response(['success' => true, 'message' => 'Brand deleted successfully!']);
            break;

        default:
            json_response(['success' => false, 'error' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    json_response(['success' => false, 'error' => $e->getMessage()], 500);
}
