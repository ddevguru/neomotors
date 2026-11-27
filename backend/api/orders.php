<?php
/**
 * NEO / MOTORS - Orders & Inquiries Management API
 * Supports CRUD for customer orders and items.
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
                // Fetch single order
                $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
                $stmt->execute([$id]);
                $order = $stmt->fetch();

                if (!$order) {
                    json_response(['success' => false, 'error' => 'Order not found'], 404);
                }

                // Fetch line items
                $itemStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
                $itemStmt->execute([$id]);
                $order['items'] = $itemStmt->fetchAll();

                json_response(['success' => true, 'data' => $order]);
            } else {
                $where = [];
                $params = [];

                if (!empty($_GET['status']) && $_GET['status'] !== 'all') {
                    $where[] = 'o.status = ?';
                    $params[] = $_GET['status'];
                }

                if (!empty($_GET['search'])) {
                    $term = '%' . trim($_GET['search']) . '%';
                    $where[] = '(o.id LIKE ? OR o.customer_name LIKE ? OR o.customer_email LIKE ? OR o.customer_phone LIKE ? OR o.tracking_number LIKE ?)';
                    $params[] = $term;
                    $params[] = $term;
                    $params[] = $term;
                    $params[] = $term;
                    $params[] = $term;
                }

                $sql = '
                    SELECT o.*, 
                           COUNT(oi.id) as item_count,
                           GROUP_CONCAT(CONCAT(oi.product_name, " (x", oi.quantity, ")") SEPARATOR ", ") as items_summary
                    FROM orders o
                    LEFT JOIN order_items oi ON o.id = oi.order_id
                ';

                if (!empty($where)) {
                    $sql .= ' WHERE ' . implode(' AND ', $where);
                }

                $sql .= ' GROUP BY o.id ORDER BY o.created_at DESC';

                if (!empty($_GET['limit'])) {
                    $limit = (int)$_GET['limit'];
                    $sql .= " LIMIT $limit";
                }

                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $orders = $stmt->fetchAll();

                json_response(['success' => true, 'data' => $orders, 'count' => count($orders)]);
            }
            break;

        case 'POST':
            // Create New Order
            $customerName = trim($data['customer_name'] ?? ($data['name'] ?? ''));
            $customerEmail = trim($data['customer_email'] ?? ($data['email'] ?? ''));
            $customerPhone = trim($data['customer_phone'] ?? ($data['phone'] ?? ''));
            $address = trim($data['shipping_address'] ?? ($data['address'] ?? ''));
            $city = trim($data['city'] ?? '');
            $pincode = trim($data['pincode'] ?? '');
            $shippingMethod = trim($data['shipping_method'] ?? 'express');
            $paymentMethod = trim($data['payment_method'] ?? 'upi');
            $subtotal = (float)($data['subtotal'] ?? 0);
            $discountAmount = (float)($data['discount_amount'] ?? 0);
            $shippingFee = (float)($data['shipping_fee'] ?? 0);
            $grandTotal = (float)($data['grand_total'] ?? ($subtotal - $discountAmount + $shippingFee));
            $notes = trim($data['notes'] ?? '');
            $items = $data['items'] ?? [];

            if (empty($customerName) || empty($customerEmail) || empty($address)) {
                json_response(['success' => false, 'error' => 'Customer name, email, and address are required'], 400);
            }

            // Generate unique order ID
            $orderId = 'ORD-' . date('Y') . '-' . strtoupper(substr(uniqid(), -6));

            // Find or associate user_id
            $uStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $uStmt->execute([$customerEmail]);
            $userId = $uStmt->fetchColumn() ?: null;

            if (!$userId) {
                // Auto create customer record if missing
                $newU = $pdo->prepare('INSERT INTO users (name, email, phone, address, city, pincode, total_orders, total_spent) VALUES (?, ?, ?, ?, ?, ?, 1, ?)');
                $newU->execute([$customerName, $customerEmail, $customerPhone, $address, $city, $pincode, $grandTotal]);
                $userId = $pdo->lastInsertId();
            } else {
                // Update existing user totals
                $pdo->prepare('UPDATE users SET total_orders = total_orders + 1, total_spent = total_spent + ? WHERE id = ?')
                    ->execute([$grandTotal, $userId]);
            }

            $orderStmt = $pdo->prepare('
                INSERT INTO orders 
                (id, user_id, customer_name, customer_email, customer_phone, shipping_address, city, pincode, shipping_method, payment_method, subtotal, discount_amount, shipping_fee, grand_total, status, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending", ?)
            ');
            $orderStmt->execute([
                $orderId, $userId, $customerName, $customerEmail, $customerPhone, $address, $city, $pincode, $shippingMethod, $paymentMethod, $subtotal, $discountAmount, $shippingFee, $grandTotal, $notes
            ]);

            // Insert line items
            if (is_array($items) && !empty($items)) {
                $itemInsert = $pdo->prepare('
                    INSERT INTO order_items (order_id, product_id, product_name, scale, unit_price, quantity, subtotal, image_url)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $stockUpdate = $pdo->prepare('UPDATE products SET stock_left = GREATEST(0, stock_left - ?) WHERE id = ?');

                foreach ($items as $item) {
                    $pId = $item['product_id'] ?? ($item['id'] ?? null);
                    $pName = $item['product_name'] ?? ($item['name'] ?? 'Diecast Miniature');
                    $scale = $item['scale'] ?? '1:64';
                    $uPrice = (float)($item['unit_price'] ?? ($item['price'] ?? 0));
                    $qty = (int)($item['quantity'] ?? 1);
                    $itemSub = $uPrice * $qty;
                    $img = $item['image_url'] ?? ($item['image'] ?? '');

                    $itemInsert->execute([$orderId, $pId, $pName, $scale, $uPrice, $qty, $itemSub, $img]);

                    if ($pId) {
                        $stockUpdate->execute([$qty, $pId]);
                    }
                }
            }

            json_response([
                'success' => true,
                'message' => 'Order placed and logged in vault archive successfully!',
                'data' => [
                    'order_id' => $orderId,
                    'grand_total' => $grandTotal
                ]
            ], 201);
            break;

        case 'PUT':
            // Update Order Status / Tracking / Notes
            $orderId = $id ?: ($data['id'] ?? null);
            if (!$orderId) {
                json_response(['success' => false, 'error' => 'Order ID is required'], 400);
            }

            $fields = [];
            $values = [];

            if (isset($data['status'])) {
                $validStatuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
                if (in_array($data['status'], $validStatuses)) {
                    $fields[] = 'status = ?';
                    $values[] = $data['status'];
                }
            }

            if (isset($data['tracking_number'])) {
                $fields[] = 'tracking_number = ?';
                $values[] = trim($data['tracking_number']);
            }

            if (isset($data['notes'])) {
                $fields[] = 'notes = ?';
                $values[] = trim($data['notes']);
            }

            if (empty($fields)) {
                json_response(['success' => false, 'error' => 'No fields provided to update'], 400);
            }

            $values[] = $orderId;
            $stmt = $pdo->prepare('UPDATE orders SET ' . implode(', ', $fields) . ' WHERE id = ?');
            $stmt->execute($values);

            json_response(['success' => true, 'message' => "Order $orderId updated successfully!"]);
            break;

        case 'DELETE':
            $orderId = $id ?: ($data['id'] ?? null);
            if (!$orderId) {
                json_response(['success' => false, 'error' => 'Order ID is required'], 400);
            }

            $stmt = $pdo->prepare('DELETE FROM orders WHERE id = ?');
            $stmt->execute([$orderId]);

            json_response(['success' => true, 'message' => "Order $orderId removed from vault archives"]);
            break;

        default:
            json_response(['success' => false, 'error' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    json_response(['success' => false, 'error' => $e->getMessage()], 500);
}
