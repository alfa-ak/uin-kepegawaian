
<?php

header("Content-Type: application/json; charset=UTF-8");

$allowedOrigins = [
    "http://localhost:3000",
    // "http://uin-kepegawaian.test",
    // "http://uin-kepegawaian-frontend.test",
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

// Tolak origin yang tidak terdaftar
if ($origin !== '' && !in_array($origin, $allowedOrigins, true)) {
    http_response_code(403);

    echo json_encode([
        "status" => false,
        "message" => "Akses ditolak: Origin tidak diizinkan"
    ]);

    exit;
}

// Izinkan origin yang terdaftar
if ($origin !== '') {
    header("Access-Control-Allow-Origin: " . $origin);
    header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    header("Access-Control-Allow-Credentials: true");
    header("Access-Control-Max-Age: 86400");
    header("Vary: Origin");
}

// Preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}
