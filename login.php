<?php
// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

$umDomain = '@umindanao.edu.ph';

function ensureDataDir(): string
{
    $dataDir = __DIR__ . '/data';
    if (!is_dir($dataDir)) {
        if (!mkdir($dataDir, 0777, true)) {
            die('Error: Could not create data directory. Check folder permissions.');
        }
        chmod($dataDir, 0777);
    }
    return $dataDir;
}

function loadUsers(): array
{
    $dataDir = ensureDataDir();
    $file = $dataDir . '/users.json';
    
    if (!file_exists($file)) {
        return [];
    }

    $json = file_get_contents($file);
    if ($json === false) {
        return [];
    }
    
    $data = json_decode($json, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log('JSON decode error: ' . json_last_error_msg());
        return [];
    }

    return is_array($data) ? $data : [];
}

function normalizeUmEmail(string $input, string $domain): string
{
    $trimmed = trim($input);
    if ($trimmed === '') {
        return '';
    }

    // Remove domain if already included
    $local = preg_replace('/' . preg_quote($domain, '/') . '$/i', '', $trimmed);
    
    // Convert to lowercase for consistency
    return strtolower($local . $domain);
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.html');
    exit;
}

// Get form data
$email = normalizeUmEmail($_POST['email'] ?? '', $umDomain);
$password = $_POST['password'] ?? '';
$errors = [];

// Validation
if ($email === '' || $email === $umDomain) {
    $errors[] = 'Email is required.';
}

if (trim($password) === '') {
    $errors[] = 'Password is required.';
}

// If validation passed, try to authenticate
if (!$errors) {
    try {
        $users = loadUsers();
        
        if (empty($users)) {
            $errors[] = 'No registered users found. Please register first.';
        } else {
            $user = null;
            
            // Find user by email (case-insensitive)
            foreach ($users as $u) {
                if (strcasecmp($u['email'], $email) === 0) {
                    $user = $u;
                    break;
                }
            }

            if ($user && isset($user['password_hash']) && password_verify($password, $user['password_hash'])) {
                // Login successful
                $status = 'success';
                $msg = 'Login successful! Welcome back, ' . htmlspecialchars($user['first_name']) . '!';
                
                // In a real application, you would start a session here:
                // session_start();
                // $_SESSION['user_id'] = $user['email'];
                // $_SESSION['user_name'] = $user['full_name'];
                // header('Location: dashboard.php');
                
            } else {
                $errors[] = 'Invalid email or password. Please try again.';
            }
        }
    } catch (Exception $e) {
        $errors[] = 'Login error: ' . $e->getMessage();
    }
}

// Prepare redirect
if (!$errors && isset($status)) {
    $redirect = 'login.html?status=' . urlencode($status) . '&msg=' . urlencode($msg);
} else {
    $status = 'error';
    $msg = implode(' ', $errors);
    $redirect = 'login.html?status=' . urlencode($status) . '&msg=' . urlencode($msg);
}

header('Location: ' . $redirect);
exit;