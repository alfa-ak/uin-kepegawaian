<?php
require_once __DIR__ . '/../config.php';

function apiRequest(string $endpoint, string $method = 'GET', ?array $data = null, ?string $token = null): array {
    $url = rtrim(API_BASE_URL, '/') . '/' . ltrim($endpoint, '/');
    $headers = ['Accept: application/json'];
    if ($data !== null) $headers[] = 'Content-Type: application/json';
    if ($token) $headers[] = 'Authorization: Bearer ' . $token;

    $ch = curl_init($url);
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 20,
    ];
    if ($data !== null) $options[CURLOPT_POSTFIELDS] = json_encode($data);
    curl_setopt_array($ch, $options);
    $body = curl_exec($ch);
    $error = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    // curl_close() tidak diperlukan pada PHP modern.
    if ($body === false) return ['status'=>false,'message'=>'Tidak dapat menghubungi API: '.$error,'http_code'=>0];
    $json = json_decode($body, true);
    if (!is_array($json)) return ['status'=>false,'message'=>'Respons API bukan JSON yang valid.','http_code'=>$status];
    $json['http_code'] = $status;
    return $json;
}
