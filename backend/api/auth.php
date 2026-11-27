<?php
/**
 * NEO / MOTORS - Collector Authentication API
 * Provides secure User Sign-Up (Registration), Sign-In (Login), and Profile verification.
 */

require_once __DIR__ . '/../config/db.php';
send_cors_headers();

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$data = get_request_data();
$action = $_GET['action'] ?? ($data['action'] ?? 'login');

function generate_vault_token($user): string {
    $secret = 'neomotors_curator_secret_2026';
    $payload = $user['id'] . '|' . $user['email'] . '|' . time();
    $sig = hash_hmac('sha256', $payload, $secret);
    return base64_encode($payload . '|' . $sig);
}

function verify_vault_token($token): ?int {
    $secret = 'neomotors_curator_secret_2026';
    $decoded = base64_decode($token);
    if (!$decoded) return null;
    $parts = explode('|', $decoded);
    if (count($parts) !== 4) return null;
    [$id, $email, $time, $sig] = $parts;
    $expectedSig = hash_hmac('sha256', "$id|$email|$time", $secret);
    if (hash_equals($expectedSig, $sig)) {
        return (int)$id;
    }
    return null;
}

try {
    if ($method === 'POST') {
        if ($action === 'register') {
            // SIGN UP / REGISTRATION
            $name = trim($data['name'] ?? '');
            $email = strtolower(trim($data['email'] ?? ''));
            $password = trim($data['password'] ?? '');
            $phone = trim($data['phone'] ?? '');
            $address = trim($data['address'] ?? '');
            $city = trim($data['city'] ?? '');
            $pincode = trim($data['pincode'] ?? '');

            if (empty($name)) {
                json_response(['success' => false, 'error' => 'Full name is required'], 400);
            }
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                json_response(['success' => false, 'error' => 'Please provide a valid email address'], 400);
            }
            if (empty($password) || strlen($password) < 6) {
                json_response(['success' => false, 'error' => 'Password must be at least 6 characters long'], 400);
            }

            // Check if email already registered
            $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $checkStmt->execute([$email]);
            if ($checkStmt->fetch()) {
                json_response(['success' => false, 'error' => 'An account with this email already exists. Please sign in instead.'], 409);
            }

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $insertStmt = $pdo->prepare('
                INSERT INTO users (name, email, password_hash, phone, address, city, pincode, status, vip_tier)
                VALUES (?, ?, ?, ?, ?, ?, ?, "active", "Vault Member")
            ');
            $insertStmt->execute([$name, $email, $passwordHash, $phone, $address, $city, $pincode]);
            $newUserId = (int)$pdo->lastInsertId();

            $fetchStmt = $pdo->prepare('SELECT id, name, email, phone, address, city, pincode, status, vip_tier, created_at FROM users WHERE id = ?');
            $fetchStmt->execute([$newUserId]);
            $user = $fetchStmt->fetch();

            $token = generate_vault_token($user);

            json_response([
                'success' => true,
                'message' => 'Welcome to Neo / Motors! Your collector account is now activated.',
                'data' => [
                    'user' => $user,
                    'token' => $token,
                ]
            ], 201);

        } elseif ($action === 'login') {
            // SIGN IN / LOGIN
            $email = strtolower(trim($data['email'] ?? ''));
            $password = trim($data['password'] ?? '');

            if (empty($email) || empty($password)) {
                json_response(['success' => false, 'error' => 'Please enter both email and password'], 400);
            }

            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                json_response(['success' => false, 'error' => 'No account found with this email address. Please sign up.'], 404);
            }

            // Verify password
            $isValid = false;
            if (!empty($user['password_hash'])) {
                $isValid = password_verify($password, $user['password_hash']);
            } elseif ($password === 'collector123' || $password === 'password') {
                // Fallback for demo seed users
                $isValid = true;
            }

            if (!$isValid) {
                json_response(['success' => false, 'error' => 'Invalid email or password. Please try again.'], 401);
            }

            if ($user['status'] === 'banned') {
                json_response(['success' => false, 'error' => 'Your collector account has been suspended. Please contact support.'], 403);
            }

            unset($user['password_hash']);
            $token = generate_vault_token($user);

            json_response([
                'success' => true,
                'message' => 'Signed in successfully. Welcome back!',
                'data' => [
                    'user' => $user,
                    'token' => $token,
                ]
            ]);

        } else {
            json_response(['success' => false, 'error' => 'Unsupported auth action'], 400);
        }

    } elseif ($method === 'GET') {
        // VERIFY SESSION / GET PROFILE
        $token = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_GET['token'] ?? '');
        if (str_starts_with($token, 'Bearer ')) {
            $token = substr($token, 7);
        }

        $userId = verify_vault_token($token) ?: (int)($_GET['user_id'] ?? 0);

        if (!$userId) {
            json_response(['success' => false, 'error' => 'Unauthorized or invalid token'], 401);
        }

        $stmt = $pdo->prepare('SELECT id, name, email, phone, address, city, pincode, status, vip_tier, total_orders, total_spent, created_at FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            json_response(['success' => false, 'error' => 'User not found'], 404);
        }

        json_response([
            'success' => true,
            'data' => [
                'user' => $user,
            ]
        ]);

    } else {
        json_response(['success' => false, 'error' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    json_response(['success' => false, 'error' => $e->getMessage()], 500);
}

