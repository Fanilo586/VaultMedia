<?php
// api/access.php — Grant access token after verification
session_start();
header('Content-Type: application/json');

require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $slug = $data['slug'] ?? '';
    $method = $data['method'] ?? ''; // 'code' | 'paid'
    $inputCode = strtoupper(trim($data['code'] ?? ''));

    if (!$slug) throw new Exception('Produit introuvable');

    $db = getDB();
    $product = $db->prepare("SELECT * FROM products WHERE slug=?")->execute([$slug]) 
        ? $db->query("SELECT * FROM products WHERE slug=" . $db->quote($slug))->fetch()
        : null;

    if (!$product) throw new Exception('Produit introuvable');

    $accessType = $product['access_type'];

    // FREE: always grant
    if ($accessType === 'free') {
        $token = issueToken($product['id'], $product['access_duration']);
        echo json_encode(['success' => true, 'token' => $token, 'product_id' => $product['id']]);
        exit;
    }

    // CODE
    if ($accessType === 'code') {
        if ($inputCode !== $product['access_code']) throw new Exception('Code incorrect');
        // Check max uses
        if ($product['max_uses'] > 0 && $product['use_count'] >= $product['max_uses']) {
            throw new Exception('Nombre maximal d\'utilisations atteint');
        }
        $db->prepare("UPDATE products SET use_count=use_count+1 WHERE id=?")->execute([$product['id']]);
        $token = issueToken($product['id'], $product['access_duration']);
        echo json_encode(['success' => true, 'token' => $token, 'product_id' => $product['id']]);
        exit;
    }

    // PAID — In a real app, verify payment here (Stripe, PayPal, etc.)
    // For demo: simulate payment verification
    if ($accessType === 'paid') {
        $paymentToken = $data['payment_token'] ?? '';
        // TODO: verify with payment gateway
        // For demo purposes, we accept if payment_token is provided
        if (empty($paymentToken)) throw new Exception('Paiement requis: $' . number_format($product['price'], 2));
        $token = issueToken($product['id'], $product['access_duration']);
        echo json_encode(['success' => true, 'token' => $token, 'product_id' => $product['id'], 'price' => $product['price']]);
        exit;
    }

    throw new Exception('Type d\'accès inconnu');

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
