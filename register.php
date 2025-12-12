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
        chmod($dataDir, 0777); // Ensure permissions are set
    }
    return $dataDir;
}

function loadUsers(): array
{
    $dataDir = ensureDataDir();
    $file = $dataDir . '/users.json';
    
    if (!file_exists($file)) {
        // Create empty file with empty array
        file_put_contents($file, '[]');
        chmod($file, 0666);
        return [];
    }

    $json = file_get_contents($file);
    $data = json_decode($json, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        die('Error: Invalid JSON in users.json file.');
    }

    return is_array($data) ? $data : [];
}

function saveUsers(array $users): bool
{
    $dataDir = ensureDataDir();
    $file = $dataDir . '/users.json';
    
    $result = file_put_contents($file, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    
    if ($result === false) {
        return false;
    }
    
    chmod($file, 0666);
    return true;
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
    header('Location: register.html');
    exit;
}

// Get form data
$firstName = trim($_POST['firstname'] ?? '');
$middleName = trim($_POST['middlename'] ?? '');
$lastName = trim($_POST['lastname'] ?? '');
$suffix = trim($_POST['suffix'] ?? '');
$email = normalizeUmEmail($_POST['email'] ?? '', $umDomain);
$password = $_POST['password'] ?? '';
$program = trim($_POST['program'] ?? '');

$errors = [];

// Validation
if ($firstName === '') {
    $errors[] = 'First name is required.';
}

if ($lastName === '') {
    $errors[] = 'Last name is required.';
}

if ($email === '' || $email === $umDomain) {
    $errors[] = 'Email is required.';
} elseif (!preg_match('/^[a-z]\.[a-z]+(\.[a-z]+)?\.\d+@umindanao\.edu\.ph$/i', $email)) {
    $errors[] = 'Email format must be like: j.delacruz.123456@umindanao.edu.ph';
}

if (trim($password) === '') {
    $errors[] = 'Password is required.';
} elseif (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters.';
}

if ($program === '') {
    $errors[] = 'Please choose your program or track.';
}

// Check if email already exists
if (!$errors) {
    try {
        $users = loadUsers();
        foreach ($users as $u) {
            if (strcasecmp($u['email'], $email) === 0) {
                $errors[] = 'This email is already registered. Please use a different email or try logging in.';
                break;
            }
        }
    } catch (Exception $e) {
        $errors[] = 'System error: ' . $e->getMessage();
    }
}

// If no errors, create the user
if (!$errors) {
    try {
        // Build full name
        $nameParts = array_filter([$firstName, $middleName, $lastName, $suffix]);
        $fullName = implode(' ', $nameParts);
        
        $newUser = [
            'first_name' => $firstName,
            'middle_name' => $middleName,
            'last_name' => $lastName,
            'suffix' => $suffix,
            'full_name' => $fullName,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'program' => $program,
            'created_at' => date('c'),
        ];

        $users[] = $newUser;
        
        if (!saveUsers($users)) {
            throw new Exception('Could not save user data. Check folder permissions.');
        }
        
        $status = 'success';
        $msg = 'Registration successful! You can now sign in with your credentials.';
        $redirect = 'login.html?status=' . urlencode($status) . '&msg=' . urlencode($msg);
        header('Location: ' . $redirect);
        exit;
        
    } catch (Exception $e) {
        $errors[] = 'Registration failed: ' . $e->getMessage();
    }
}

// If we got here, there were errors
$status = 'error';
$msg = implode(' ', $errors);
$redirect = 'register.html?status=' . urlencode($status) . '&msg=' . urlencode($msg);
header('Location: ' . $redirect);
exit;