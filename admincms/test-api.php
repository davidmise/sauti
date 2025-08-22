<?php

// Simple API test script
$baseUrl = 'http://127.0.0.1:8000';

function makeRequest($url, $method = 'GET', $data = null, $headers = []) {
    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, __DIR__ . '/cookies.txt');
    curl_setopt($ch, CURLOPT_COOKIEFILE, __DIR__ . '/cookies.txt');

    if ($data) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        $headers[] = 'Content-Type: application/json';
    }

    if ($headers) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);

    curl_close($ch);

    $header = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);

    return [
        'status' => $httpCode,
        'headers' => $header,
        'body' => $body
    ];
}

echo "=== Testing Sauti Yetu Foundation Admin API ===\n\n";

// Test 1: Get CSRF cookie
echo "1. Getting CSRF Cookie...\n";
$csrf = makeRequest($baseUrl . '/sanctum/csrf-cookie');
echo "Status: " . $csrf['status'] . "\n";

// Extract CSRF token from headers
preg_match('/Set-Cookie: XSRF-TOKEN=([^;]+)/', $csrf['headers'], $matches);
$csrfToken = isset($matches[1]) ? urldecode($matches[1]) : null;
echo "CSRF Token: " . ($csrfToken ? "Retrieved" : "Failed") . "\n\n";

// Test 2: Login
echo "2. Testing Login...\n";
$loginData = [
    'email' => 'admin@sautiyetu.org',
    'password' => 'admin123'
];

$headers = [];
if ($csrfToken) {
    $headers[] = 'X-XSRF-TOKEN: ' . $csrfToken;
}

$login = makeRequest($baseUrl . '/api/admin/auth/login', 'POST', $loginData, $headers);
echo "Status: " . $login['status'] . "\n";
echo "Response: " . substr($login['body'], 0, 200) . "...\n\n";

// Test 3: Get users (if login successful)
if ($login['status'] == 200) {
    echo "3. Testing Get Users...\n";
    $users = makeRequest($baseUrl . '/api/admin/users', 'GET', null, $headers);
    echo "Status: " . $users['status'] . "\n";
    echo "Response: " . substr($users['body'], 0, 300) . "...\n\n";

    // Test 4: Get roles
    echo "4. Testing Get Roles...\n";
    $roles = makeRequest($baseUrl . '/api/admin/roles', 'GET', null, $headers);
    echo "Status: " . $roles['status'] . "\n";
    echo "Response: " . substr($roles['body'], 0, 200) . "...\n\n";

    // Test 5: Get news
    echo "5. Testing Get News...\n";
    $news = makeRequest($baseUrl . '/api/admin/news', 'GET', null, $headers);
    echo "Status: " . $news['status'] . "\n";
    echo "Response: " . substr($news['body'], 0, 200) . "...\n\n";
} else {
    echo "Login failed, skipping authenticated tests.\n\n";
}

// Test 6: Test public routes
echo "6. Testing Public Routes...\n";
$public = makeRequest($baseUrl . '/api/public/stats');
echo "Public Stats Status: " . $public['status'] . "\n";

echo "\n=== Test Complete ===\n";
