<?php
// =====================================================================
//  create-payment-intent.php  –  Stripe PaymentIntent endpoint
//  Called by payment-gateway.html via POST (JSON body)
//  Returns: { clientSecret } on success  |  { error }  on failure
// =====================================================================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// -----------------------------------------------------------------------
//  REQUIRES STRIPE PHP SDK
//  Run once in the project root:  composer require stripe/stripe-php
// -----------------------------------------------------------------------
$autoload = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoload)) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Stripe SDK not found. Run: composer require stripe/stripe-php in the project root.'
    ]);
    exit;
}
require_once $autoload;

// -----------------------------------------------------------------------
//  ⚠️  ÎNLOCUIEȘTE cu cheia ta SECRET regenerată din Stripe Dashboard
//       dashboard.stripe.com/test/apikeys  →  "Roll key"
//  NICIODATĂ nu expune această cheie în frontend / Git!
// -----------------------------------------------------------------------
\Stripe\Stripe::setApiKey('sk_test_REPLACE_WITH_YOUR_NEW_SECRET_KEY');

// -----------------------------------------------------------------------
//  Parse request body
// -----------------------------------------------------------------------
$body = json_decode(file_get_contents('php://input'), true);

if (!isset($body['amount']) || !isset($body['orderId'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing required fields: amount, orderId']);
    exit;
}

$amount  = (int) round((float) $body['amount'] * 100); // RON → bani (1 RON = 100 bani)
$orderId = (string) $body['orderId'];

if ($amount <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid amount']);
    exit;
}

// -----------------------------------------------------------------------
//  Create PaymentIntent
// -----------------------------------------------------------------------
try {
    $intent = \Stripe\PaymentIntent::create([
        'amount'                    => $amount,
        'currency'                  => 'ron',
        'automatic_payment_methods' => ['enabled' => true],
        'description'               => 'PcLab Store – Order ' . $orderId,
        'metadata'                  => [
            'order_id' => $orderId,
            'source'   => 'pclab-store'
        ],
    ]);

    echo json_encode(['clientSecret' => $intent->client_secret]);

} catch (\Stripe\Exception\CardException $e) {
    http_response_code(402);
    echo json_encode(['error' => $e->getMessage()]);
} catch (\Stripe\Exception\ApiErrorException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error: ' . $e->getMessage()]);
}
