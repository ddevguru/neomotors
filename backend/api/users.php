<?php
/**
 * NEO / MOTORS - Users & Collectors Management API
 * Supports CRUD for Store Customers (users table) and Admin Staff (admin_users table).
 */

require_once __DIR__ . '/../config/db.php';
send_cors_headers();

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$data = get_request_data();
$type = $_GET['type'] ?? ($data['type'] ?? 'customer');
$id = $_GET['id'] ?? ($data['id'] ?? null);

try {
    switch ($method) {
        case 'GET':
            if ($type === 'admin') {
                // Fetch Admin Staff Accounts
                $stmt = $pdo->query('SELECT id, username, full_name, role, created_at FROM admin_users ORDER BY id ASC');
                $admins = $stmt->fetchAll();
                json_response(['success' => true, 'data' => $admins, 'count' => count($admins)]);
            } else {
                // Fetch Customers / Collectors
                if ($id) {
                    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
                    $stmt->execute([(int)$id]);
                    $user = $stmt->fetch();
                    if (!$user) {
                        json_response(['success' => false, 'error' => 'User not found'], 404);
                    }
                    // Also fetch their recent orders
                    $orderStmt = $pdo->prepare('SELECT id, grand_total, status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 10');
                    $orderStmt->execute([(int)$id]);
                    $user['recent_orders'] = $orderStmt->fetchAll();
                    json_response(['success' => true, 'data' => $user]);
                } else {
                    $where = [];
                    $params = [];

                    if (!empty($_GET['status'])) {
                        $where[] = 'status = ?';
                        $params[] = $_GET['status'];
                    }

                    if (!empty($_GET['vip_tier'])) {
                        $where[] = 'vip_tier = ?';
                        $params[] = $_GET['vip_tier'];
                    }

                    if (!empty($_GET['search'])) {
                        $term = '%' . trim($_GET['search']) . '%';
                        $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR city LIKE ?)';
                        $params[] = $term;
                        $params[] = $term;
                        $params[] = $term;
                        $params[] = $term;
                    }

                    $sql = 'SELECT * FROM users';
                    if (!empty($where)) {
                        $sql .= ' WHERE ' . implode(' AND ', $where);
                    }
                    $sql .= ' ORDER BY created_at DESC';

                    if (!empty($_GET['limit'])) {
                        $limit = (int)$_GET['limit'];
                        $sql .= " LIMIT $limit";
                    }

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $users = $stmt->fetchAll();

                    json_response(['success' => true, 'data' => $users, 'count' => count($users)]);
                }
            }
            break;

        case 'POST':
            if ($type === 'admin') {
                // Add Admin Staff
                $username = trim($data['username'] ?? '');
                $password = trim($data['password'] ?? '');
                $fullName = trim($data['full_name'] ?? ($data['fullName'] ?? 'Staff Member'));
                $role = trim($data['role'] ?? 'curator');

                if (empty($username) || empty($password)) {
                    json_response(['success' => false, 'error' => 'Username and password are required'], 400);
                }

                // Check duplicate username
                $check = $pdo->prepare('SELECT COUNT(*) FROM admin_users WHERE username = ?');
                $check->execute([$username]);
                if ($check->fetchColumn() > 0) {
                    json_response(['success' => false, 'error' => 'Username is already taken'], 400);
                }

                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO admin_users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([$username, $hash, $fullName, $role]);

                json_response([
                    'success' => true,
                    'message' => 'Admin staff account provisioned successfully!',
                    'id' => $pdo->lastInsertId()
                ], 201);
            } else {
                // Add Customer
                $name = trim($data['name'] ?? '');
                $email = trim($data['email'] ?? '');
                $phone = trim($data['phone'] ?? '');
                $address = trim($data['address'] ?? '');
                $city = trim($data['city'] ?? '');
                $pincode = trim($data['pincode'] ?? '');
                $status = in_array($data['status'] ?? '', ['active', 'inactive', 'banned']) ? $data['status'] : 'active';
                $vipTier = trim($data['vip_tier'] ?? ($data['vipTier'] ?? 'Vault Member'));

                if (empty($name) || empty($email)) {
                    json_response(['success' => false, 'error' => 'Name and Email are required'], 400);
                }

                // Check duplicate email
                $check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
                $check->execute([$email]);
                if ($check->fetchColumn() > 0) {
                    json_response(['success' => false, 'error' => 'A collector with this email already exists'], 400);
                }

                $stmt = $pdo->prepare('
                    INSERT INTO users (name, email, phone, address, city, pincode, status, vip_tier)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([$name, $email, $phone, $address, $city, $pincode, $status, $vipTier]);

                json_response([
                    'success' => true,
                    'message' => 'Collector profile inducted into vault database!',
                    'id' => $pdo->lastInsertId()
                ], 201);
            }
            break;

        case 'PUT':
            if ($type === 'admin') {
                // Update Admin
                $adminId = (int)($id ?: ($data['id'] ?? 0));
                if (!$adminId) {
                    json_response(['success' => false, 'error' => 'Admin ID required for update'], 400);
                }

                $fields = [];
                $values = [];

                if (!empty($data['full_name'])) {
                    $fields[] = 'full_name = ?';
                    $values[] = trim($data['full_name']);
                }
                if (!empty($data['role'])) {
                    $fields[] = 'role = ?';
                    $values[] = trim($data['role']);
                }
                if (!empty($data['password'])) {
                    $fields[] = 'password_hash = ?';
                    $values[] = password_hash(trim($data['password']), PASSWORD_DEFAULT);
                }

                if (empty($fields)) {
                    json_response(['success' => false, 'error' => 'No fields provided to update'], 400);
                }

                $values[] = $adminId;
                $stmt = $pdo->prepare('UPDATE admin_users SET ' . implode(', ', $fields) . ' WHERE id = ?');
                $stmt->execute($values);

                json_response(['success' => true, 'message' => 'Admin credentials updated successfully!']);
            } else {
                // Update Customer
                $userId = (int)($id ?: ($data['id'] ?? 0));
                if (!$userId) {
                    json_response(['success' => false, 'error' => 'User ID required for update'], 400);
                }

                $fields = [];
                $values = [];

                $direct = ['name', 'phone', 'address', 'city', 'pincode', 'status', 'vip_tier'];
                foreach ($direct as $col) {
                    if (isset($data[$col])) {
                        $fields[] = "`$col` = ?";
                        $values[] = trim($data[$col]);
                    }
                }

                if (!empty($data['email'])) {
                    // Check duplicate
                    $check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id != ?');
                    $check->execute([trim($data['email']), $userId]);
                    if ($check->fetchColumn() > 0) {
                        json_response(['success' => false, 'error' => 'Email is already used by another member'], 400);
                    }
                    $fields[] = 'email = ?';
                    $values[] = trim($data['email']);
                }

                if (empty($fields)) {
                    json_response(['success' => false, 'error' => 'No fields provided to update'], 400);
                }

                $values[] = $userId;
                $stmt = $pdo->prepare('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?');
                $stmt->execute($values);

                json_response(['success' => true, 'message' => 'Collector details updated successfully!']);
            }
            break;

        case 'DELETE':
            if ($type === 'admin') {
                $adminId = (int)($id ?: ($data['id'] ?? 0));
                if (!$adminId) {
                    json_response(['success' => false, 'error' => 'Admin ID required'], 400);
                }

                // Prevent deleting the last admin
                $totalAdmins = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
                if ($totalAdmins <= 1) {
                    json_response(['success' => false, 'error' => 'Cannot decommission the sole system administrator'], 400);
                }

                $stmt = $pdo->prepare('DELETE FROM admin_users WHERE id = ?');
                $stmt->execute([$adminId]);
                json_response(['success' => true, 'message' => 'Admin staff account revoked successfully']);
            } else {
                $userId = (int)($id ?: ($data['id'] ?? 0));
                if (!$userId) {
                    json_response(['success' => false, 'error' => 'User ID required'], 400);
                }

                $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
                $stmt->execute([$userId]);
                json_response(['success' => true, 'message' => 'Collector account deleted from vault archives']);
            }
            break;

        default:
            json_response(['success' => false, 'error' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    json_response(['success' => false, 'error' => $e->getMessage()], 500);
}
