<?php
/**
 * Sepay Service Class
 * Handles Sepay Payment Gateway integration
 * 
 * Requirements:
 * - composer require sepay/sepay-pg (chỉ load khi PHP >= 7.4)
 * - PHP 7.0+ (đầy đủ tính năng Sepay khi PHP >= 7.4)
 * - ext-json, ext-curl
 */

// Chỉ load vendor/autoload khi PHP >= 7.4 (SDK Sepay dùng cú pháp PHP 7.4+)
if (PHP_VERSION_ID >= 70400 && file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

require_once __DIR__ . '/../connection_manager.php';

// Polyfill getallheaders() cho môi trường không có (vd: nginx PHP-FPM) - tương thích PHP 7
if (!function_exists('getallheaders')) {
    function getallheaders() {
        $headers = array();
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) === 'HTTP_') {
                $key = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))));
                $headers[$key] = $value;
            }
        }
        return $headers;
    }
}

/**
 * Load .env file into environment variables.
 * Nhiều đường dẫn fallback (giống trang_tinh), lưu vào $GLOBALS['_sepay_env'] để hoạt động khi host tắt putenv.
 * @param bool $forceReload Force reload even if already loaded
 */
$GLOBALS['_sepay_env'] = null;

function loadSepayEnv($forceReload = false) {
    static $loaded = false;
    if ($loaded && !$forceReload) {
        return;
    }
    $vars = array();
    $baseDir = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR;
    $ds = DIRECTORY_SEPARATOR;
    $cwd = getcwd();
    $envPaths = array(
        $baseDir . '.env',
        $baseDir . 'env.example',
        $baseDir . '..' . $ds . '.env',
        $baseDir . '..' . $ds . 'env.example',
        $cwd . $ds . '.env',
        $cwd . $ds . 'wwww' . $ds . '.env',
        $cwd . $ds . 'wwww' . $ds . 'env.example',
        $cwd . $ds . 'env.example',
    );
    foreach ($envPaths as $envFile) {
        if (!file_exists($envFile)) continue;
        $lines = @file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) continue;
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0 || strpos($line, ';') === 0) continue;
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim(trim($value), '"\'');
                $vars[$key] = $value;
                if (function_exists('putenv')) @putenv("$key=$value");
                $_ENV[$key] = $value;
            }
        }
        break;
    }
    $GLOBALS['_sepay_env'] = $vars;
    $loaded = true;
}

/** Đọc biến Sepay: ưu tiên mảng .env (chấp nhận sepay_* và SEPAY_*) */
function sepayEnv($key) {
    loadSepayEnv();
    $vars = isset($GLOBALS['_sepay_env']) ? $GLOBALS['_sepay_env'] : null;
    if (is_array($vars)) {
        if (isset($vars[$key]) && $vars[$key] !== '') return trim($vars[$key]);
        $uk = strtoupper($key);
        if (isset($vars[$uk]) && $vars[$uk] !== '') return trim($vars[$uk]);
    }
    $v = getenv($key);
    if ($v !== false && $v !== '') return trim($v);
    $v = getenv(strtoupper($key));
    if ($v !== false && $v !== '') return trim($v);
    return (string)trim(isset($_ENV[$key]) ? $_ENV[$key] : (isset($_ENV[strtoupper($key)]) ? $_ENV[strtoupper($key)] : ''));
}

// Load .env file on include
loadSepayEnv();

// Prevent redeclaration if class already exists (e.g., from autoloader)
if (!class_exists('SepayService')) {
class SepayService {
    private static $client = null;
    private static $config = null;
    
    /**
     * Initialize Sepay client
     */
    public static function init() {
        if (self::$client !== null && self::$config !== null) {
            return self::$client;
        }
        
        // Ensure .env is loaded (force reload to ensure latest values)
        loadSepayEnv(true);
        
        // Load config: ưu tiên mảng .env (giống trang_tinh, hoạt động khi host tắt putenv)
        self::$config = array(
            'merchant_id' => sepayEnv('sepay_MERCHANT_ID') ?: 'your_merchant_id_here',
            'api_secret' => sepayEnv('sepay_API_SECRET') ?: 'your_api_secret_here',
            'environment' => sepayEnv('sepay_ENV') ?: 'sandbox',
            'webhook_secret' => sepayEnv('sepay_WEBHOOK_SECRET') ?: 'your_webhook_secret_here',
            'bank_account' => trim(sepayEnv('sepay_BANK_ACCOUNT')),
            'bank_name' => trim(sepayEnv('sepay_BANK_NAME')),
            'account_name' => trim(sepayEnv('sepay_ACCOUNT_NAME')),
            'qr_template' => sepayEnv('sepay_QR_TEMPLATE') ?: 'compact',
            'qr_download' => sepayEnv('sepay_QR_DOWNLOAD') ?: '0'
        );
        
        
        try {
            // PHP < 7.4: không load SDK (vendor có cú pháp 7.4+), để client = null
            if (PHP_VERSION_ID < 70400 || !class_exists('SePay\SePayClient')) {
                self::$client = null;
                return null;
            }
            // Map environment to SDK constants
            $env = (self::$config['environment'] === 'production')
                ? \SePay\SePayClient::ENVIRONMENT_PRODUCTION
                : \SePay\SePayClient::ENVIRONMENT_SANDBOX;

            self::$client = new \SePay\SePayClient(
                self::$config['merchant_id'],
                self::$config['api_secret'],
                $env
            );
        } catch (Exception $e) {
            throw new Exception("Failed to initialize Sepay client: " . $e->getMessage());
        }

        return self::$client;
    }
    
    /**
     * Create payment order
     * 
     * @param int $userJID User ID
     * @param string $username Username
     * @param float $amount Amount in VND
     * @param string $paymentMethod Payment method (QR_CODE, BANK_TRANSFER)
     * @return array
     */
    public static function createOrder(
        int $userJID,
        string $username,
        float $amount,
        string $paymentMethod = 'QR_CODE'
    ): array {
        try {
            /* --------------------------------------------------
             * 1. Validate
             * -------------------------------------------------- */
            if ($amount < 10000 || $amount > 10000000) {
                throw new Exception("Số tiền phải từ 1,000 đến 10,000,000 VNĐ");
            }
            
            $db = ConnectionManager::getAccountDB();
            
            /* --------------------------------------------------
             * 2. Generate order_code (KEY for webhook)
             * -------------------------------------------------- */
            $orderCode = 'ORDER' . time() . random_int(1000, 9999);
            
            /* --------------------------------------------------
             * 3. Create DB order (PENDING)
             * -------------------------------------------------- */
            $stmt = $db->prepare("
                INSERT INTO TB_Order (
                    JID,
                    OrderCode,
                    Amount,
                    SilkAmount,
                    PaymentMethod,
                    Status,
                    IPAddress,
                    UserAgent,
                    ExpiredAt
                ) VALUES (
                    ?, ?, ?, ?, ?, 'pending', ?, ?, DATEADD(minute, 15, GETDATE())
                )
            ");
            
            // Calculate Silk amount based on conversion rate
            // Tỉ lệ: 100,000 VNĐ = 2,000 Silk (1 VNĐ = 0.02 Silk)
            require_once __DIR__ . '/../database.php';
            $silkAmount = (int)($amount * DatabaseConfig::SILK_RATE);
            
            $stmt->execute([
                $userJID,
                $orderCode,
                (int)$amount,
                $silkAmount, // Calculated: Amount × 0.02
                $paymentMethod,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
            
            $orderID = $db->lastInsertId();
            if (empty($orderID)) {
                $row = $db->prepare("SELECT OrderID FROM TB_Order WHERE OrderCode = ?");
                $row->execute([$orderCode]);
                $r = $row->fetch(PDO::FETCH_ASSOC);
                $orderID = $r ? (int)$r['OrderID'] : 0;
            } else {
                $orderID = (int)$orderID;
            }

            /* --------------------------------------------------
             * 4. Load config & init (PHP 7.2: chỉ dùng config, không dùng SDK)
             * -------------------------------------------------- */
            loadSepayEnv(true);
            self::init();
            $bankAccount = isset(self::$config['bank_account']) ? trim(self::$config['bank_account']) : '';
            $bankName = isset(self::$config['bank_name']) ? trim(self::$config['bank_name']) : '';
            $accountName = isset(self::$config['account_name']) ? trim(self::$config['account_name']) : '';
            $qrTemplate = isset(self::$config['qr_template']) && self::$config['qr_template'] !== '' ? self::$config['qr_template'] : 'compact';
            $qrDownload = isset(self::$config['qr_download']) && self::$config['qr_download'] !== '' ? self::$config['qr_download'] : '0';

            $qrUrl = null;
            if ($bankAccount !== '' && $bankName !== '') {
                $qrUrl = sprintf(
                    'https://qr.sepay.vn/img?acc=%s&bank=%s&amount=%s&des=%s&template=%s&download=%s',
                    urlencode($bankAccount),
                    urlencode($bankName),
                    urlencode(number_format($amount, 0, '', '')),
                    urlencode($orderCode),
                    urlencode($qrTemplate),
                    urlencode($qrDownload)
                );
            }
            if (strtoupper((string)$paymentMethod) === 'QR_CODE' && $qrUrl === null) {
                throw new Exception('Nạp bằng QR cần cấu hình sepay_BANK_ACCOUNT và sepay_BANK_NAME trong file .env.');
            }

            $checkoutUrl = null;
            $formFields = array();
            if (PHP_VERSION_ID >= 70400 && class_exists('SePay\Builders\CheckoutBuilder')) {
                $client = self::init();
                if ($client !== null) {
                    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
                    $returnUrl = $protocol . '://' . $host . '/payment.php?order=' . $orderCode;
                    $checkoutData = \SePay\Builders\CheckoutBuilder::make()
                        ->currency('VND')
                        ->orderAmount((int)$amount)
                        ->operation('PURCHASE')
                        ->orderInvoiceNumber($orderCode)
                        ->orderDescription("Nap Silk - " . $username)
                        ->successUrl($returnUrl)
                        ->errorUrl($returnUrl)
                        ->cancelUrl($returnUrl)
                        ->paymentMethod('BANK_TRANSFER')
                        ->customerId((string)$userJID)
                        ->build();
                    $checkout = $client->checkout();
                    $formFields = $checkout->generateFormFields($checkoutData);
                    $checkoutUrl = $checkout->getCheckoutUrl(self::$config['environment']);
                }
            }

            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
            $webhookUrl = $protocol . '://' . $host . '/api/sepay/webhook.php';
            $notesJson = json_encode(array(
                'checkout_url' => $checkoutUrl,
                'form_fields' => is_array($formFields) ? array_keys($formFields) : array(),
                'qr_fallback' => $qrUrl,
                'webhook_url' => $webhookUrl
            ), JSON_UNESCAPED_UNICODE);

            /* --------------------------------------------------
             * 5. Update DB with bank info (PENDING – webhook will update)
             * -------------------------------------------------- */
            $stmt = $db->prepare("
                UPDATE TB_Order 
                SET QRCode = ?, BankAccount = ?, BankName = ?, AccountName = ?, Content = ?, Notes = ?, UpdatedDate = GETDATE()
                WHERE OrderID = ?
            ");
            $stmt->execute([$qrUrl, $bankAccount, $bankName, $accountName, $orderCode, $notesJson, $orderID]);

            /* --------------------------------------------------
             * 6. Return for frontend (match get_order_status.php format)
             * -------------------------------------------------- */
            $result = array(
                'success' => true,
                'order_id' => $orderID,
                'order_code' => $orderCode,
                'checkout_url' => $checkoutUrl,
                'form_fields' => $formFields,
                'QRCode' => $qrUrl,
                'BankAccount' => $bankAccount,
                'BankName' => $bankName,
                'AccountName' => $accountName,
                'Content' => $orderCode,
                'expires_at' => date('Y-m-d H:i:s', strtotime('+15 minutes')),
                'note' => 'Thanh toán qua QR hoặc chuyển khoản. Xác nhận qua webhook.'
            );
            return $result;
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error'   => $e->getMessage()
            ];
        } catch (Error $e) {
            return [
                'success' => false,
                'error'   => $e->getMessage()
            ];
        }
    }
    
    /**
     * Verify webhook signature
     * 
     * @param string $payload JSON payload
     * @param string $signature Signature from header
     * @return bool
     */
    public static function verifyWebhook($payload, $signature) {
        if (self::$config === null) {
            self::init();
        }
        
        $expectedSignature = hash_hmac('sha256', $payload, self::$config['webhook_secret']);
        return hash_equals($expectedSignature, $signature);
    }
    
    /**
     * Process webhook from Sepay
     * 
     * @param array $data Webhook data
     * @return array
     */
    public static function processWebhook($data, $rawInput = '') {
        
        // Ensure .env is loaded and config is initialized
        loadSepayEnv(true);
        if (self::$config === null) {
            self::init();
        }
        
        // Detect webhook type: Sepay API or Bank API
        $isBankWebhook = isset($data['gateway']) || isset($data['accountNumber']) || isset($data['transferAmount']);
        $isSepayWebhook = isset($data['order_code']) || isset($data['orderCode']) || isset($data['status']);
        
        // Extract order code based on webhook type
        $orderCode = '';
        if ($isSepayWebhook) {
            // Sepay webhook format
            $orderCode = $data['order_code'] ?? $data['orderCode'] ?? '';
        } else if ($isBankWebhook) {
            // Bank API webhook format - extract from content field
            $content = $data['content'] ?? $data['description'] ?? '';
            if (preg_match('/ORDER(\d+)/i', $content, $matches)) {
                $orderCode = 'ORDER' . $matches[1];
            }
            // Also check code field
            if (empty($orderCode) && !empty($data['code'])) {
                $orderCode = $data['code'];
            }
        }
        
        if (empty($orderCode)) {
            throw new Exception("Order code not found in webhook data");
        }
        
        // Get signature from header
        $signature = $_SERVER['HTTP_X_SEPAY_SIGNATURE'] ?? '';
        
        // Get Authorization header
        $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['HTTP_X_AUTHORIZATION'] ?? '';
        $allHeaders = getallheaders();
        if (empty($authorization) && isset($allHeaders['Authorization'])) {
            $authorization = $allHeaders['Authorization'];
        }
        
        // Get raw input (if not provided)
        if (empty($rawInput)) {
            $rawInput = file_get_contents('php://input');
        }
        
        // Extract Authorization header value (handle "Bearer token", "Apikey token", or direct token)
        if (empty($authorization) && isset($allHeaders['Authorization'])) {
            $authorization = $allHeaders['Authorization'];
        }
        
        
        // Check if it's Apikey format - if yes, just split and keep original (no trim, no other processing)
        $isApikeyFormat = stripos($authorization, 'Apikey ') === 0;
        
        if ($isApikeyFormat) {
            // Apikey format: just split, keep original (no trim, no encode/decode)
            $authorization = substr($authorization, 7); // Remove "Apikey " (7 chars)
        } else {
            // Other formats: process normally
            // Remove "Bearer " prefix if present
            if (strpos($authorization, 'Bearer ') === 0) {
                $authorization = substr($authorization, 7);
            }
            $authorization = trim($authorization);
            
            // Handle format: "sepay_WEBHOOK_SECRET=value" - extract value after =
            if (strpos($authorization, 'sepay_WEBHOOK_SECRET=') === 0) {
                $authorization = substr($authorization, strlen('sepay_WEBHOOK_SECRET='));
            }
            // Handle format: "key=value" - extract value after =
            if (strpos($authorization, '=') !== false) {
                $parts = explode('=', $authorization, 2);
                if (count($parts) === 2) {
                    $authorization = trim($parts[1]);
                }
            }
            $authorization = trim($authorization);
        }
        
        
        try {
            $db = ConnectionManager::getAccountDB();
            
            // Verify webhook signature (only for Sepay webhooks)
            if ($isSepayWebhook) {
                if (empty($rawInput)) {
                    throw new Exception("Raw input is required for signature verification");
                }
                $signatureValid = self::verifyWebhook($rawInput, $signature);
                
                if (!$signatureValid) {
                    throw new Exception("Invalid webhook signature");
                }
            } else {
                // Bank API webhook - verify Authorization header
                $webhookSecret = self::$config['webhook_secret'] ?? '';
                if (empty($webhookSecret)) {
                    throw new Exception("Webhook secret not configured");
                }
                
                if (empty($authorization)) {
                    throw new Exception("Missing Authorization header");
                }
                
                $authValid = hash_equals($webhookSecret, $authorization);
                
                if (!$authValid) {
                    throw new Exception("Invalid Authorization header");
                }
            }
            
            
            // Map webhook data to common format
            if ($isBankWebhook) {
                // Bank API format -> Sepay format
                $status = 'completed';
                $transactionID = $data['referenceCode'] ?? $data['id'] ?? 'BANK_' . time();
                $amount = $data['transferAmount'] ?? 0;
            } else {
                // Sepay API format
                $status = strtolower(trim($data['status'] ?? $data['Status'] ?? ''));
                $transactionID = $data['transaction_id'] ?? $data['transactionId'] ?? '';
                $amount = $data['amount'] ?? 0;
            }
            
            // Trim and normalize order code
            $orderCode = trim($orderCode);
            
            // Get order from database with row lock
            $stmt = $db->prepare("SELECT * FROM TB_Order WITH (UPDLOCK, ROWLOCK) WHERE OrderCode = ?");
            $stmt->execute([$orderCode]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$order) {
                // Try case-insensitive search
                $stmt2 = $db->prepare("SELECT * FROM TB_Order WITH (UPDLOCK, ROWLOCK) WHERE LOWER(OrderCode) = LOWER(?)");
                $stmt2->execute([$orderCode]);
                $order = $stmt2->fetch(PDO::FETCH_ASSOC);
                
                if (!$order) {
                    throw new Exception("Order not found: $orderCode");
                }
            }
            
            $oldStatus = $order['Status'];
            
            // Check if already processed
            if ($order['Status'] === 'completed') {
                return [
                    'success' => true,
                    'message' => 'Order already processed',
                    'order_code' => $orderCode
                ];
            }
            
            // Check idempotency
            if (!empty($transactionID)) {
                if (!empty($order['SepayTransactionID']) && $order['SepayTransactionID'] === $transactionID) {
                    return [
                        'success' => true,
                        'message' => 'Order already processed',
                        'order_code' => $orderCode
                    ];
                }
            }
            
            // Validate amount matches
            if ((int)$amount > 0 && (int)$amount !== (int)$order['Amount']) {
                throw new Exception("Amount mismatch");
            }
            
            // Update order status based on webhook status
            if ($status === 'success' || $status === 'completed') {
                // Start transaction
                $db->beginTransaction();
                
                try {
                    // Update Silk for user
                    $stmt = $db->prepare("UPDATE SK_Silk SET silk_own = silk_own + ? WHERE JID = ?");
                    $stmt->execute([$order['SilkAmount'], $order['JID']]);
                    
                    if ($stmt->rowCount() == 0) {
                        // Create SK_Silk record if not exists
                        $stmt = $db->prepare("INSERT INTO SK_Silk (JID, silk_own) VALUES (?, ?)");
                        $stmt->execute([$order['JID'], $order['SilkAmount']]);
                    }
                    
                    // Update order status
                    $stmt = $db->prepare("
                        UPDATE TB_Order 
                        SET Status = 'completed', 
                            SepayTransactionID = ?,
                            CompletedDate = GETDATE(),
                            UpdatedDate = GETDATE()
                        WHERE OrderID = ?
                    ");
                    $stmt->execute([$transactionID, $order['OrderID']]);
                    
                    // Cộng tích lũy vào column AccumulatedDeposit trong TB_User
                    // Chỉ cộng nếu đang trong thời gian sự kiện tích lũy
                    try {
                        // Kiểm tra xem có đang trong thời gian sự kiện tích lũy không
                        if (!function_exists('checkTichNapFeatureStatus')) {
                            require_once __DIR__ . '/tichnap_helper.php';
                        }
                        $featureStatus = checkTichNapFeatureStatus($db);
                        
                        // Chỉ cộng tích lũy nếu:
                        // 1. Tính năng được bật (enabled = true)
                        // 2. Đang trong thời gian sự kiện (inTimeRange = true)
                        if ($featureStatus['enabled'] && $featureStatus['inTimeRange']) {
                            // Convert Amount từ decimal sang int (BIGINT) và JID sang int
                            $userJID = (int)$order['JID'];
                            $totalMoney = (int)round((float)$order['Amount']); // Convert decimal to int
                            
                            // Cộng vào AccumulatedDeposit
                            $stmt = $db->prepare("
                                UPDATE TB_User 
                                SET AccumulatedDeposit = AccumulatedDeposit + ?
                                WHERE JID = ?
                            ");
                            $stmt->execute([$totalMoney, $userJID]);
                            
                            error_log("AccumulatedDeposit updated for user JID {$userJID} (Order: {$orderCode}): +{$totalMoney} VND");
                        } else {
                            // Không trong thời gian sự kiện - không cộng tích lũy
                            $reason = $featureStatus['message'] ?? 'Không trong thời gian sự kiện tích lũy';
                            error_log("AccumulatedDeposit NOT updated for order {$orderCode} (User JID: {$order['JID']}): {$reason}");
                        }
                    } catch (Exception $e) {
                        // Log error nhưng không ảnh hưởng đến payment processing
                        error_log("Error updating AccumulatedDeposit for order {$orderCode}: " . $e->getMessage());
                    }
                    
                    // Commit transaction
                    $db->commit();
                    
                    // Log transaction
                    try {
                        $logStmt = $db->prepare("
                            INSERT INTO Sk_SilkLog (UserName, Silk_nap, Text, Time_log) 
                            VALUES (?, ?, ?, GETDATE())
                        ");
                        $logText = "Sepay Recharge: $orderCode - " . number_format($order['Amount']) . " VND";
                        $logStmt->execute([
                            $order['JID'], 
                            $order['SilkAmount'],
                            $logText
                        ]);
                    } catch (Exception $e) {
                        // Don't throw - logging is not critical
                    }
                    
                    $result = [
                        'success' => true,
                        'message' => 'Order completed successfully',
                        'order_code' => $orderCode,
                        'silk_amount' => $order['SilkAmount'],
                        'transaction_id' => $transactionID,
                        'status' => 'completed'
                    ];
                    
                    return $result;
                    
                } catch (Exception $e) {
                    $db->rollBack();
                    throw $e;
                }
                
            } else if ($status === 'failed' || $status === 'cancelled') {
                $statusValue = ($status === 'cancelled') ? 'cancelled' : 'failed';
                
                // Update order status to failed
                $notes = $data['message'] ?? $data['reason'] ?? '';
                $stmt = $db->prepare("
                    UPDATE TB_Order 
                    SET Status = ?, 
                        UpdatedDate = GETDATE(),
                        Notes = ?
                    WHERE OrderID = ?
                ");
                $stmt->execute([$statusValue, $notes, $order['OrderID']]);
                
                $result = [
                    'success' => true,
                    'message' => 'Order status updated',
                    'order_code' => $orderCode,
                    'status' => $statusValue
                ];
                
                return $result;
            }
            
            // Unknown status
            $result = [
                'success' => true,
                'message' => 'Webhook received but status not processed',
                'order_code' => $orderCode,
                'status' => $status
            ];
            
            return $result;
            
        } catch (Exception $e) {
            $errorResult = [
                'success' => false,
                'error' => $e->getMessage(),
                'error_code' => $e->getCode(),
                'order_code' => $orderCode ?? null,
            ];
            
            return $errorResult;
        }
        
    }
    
    /**
     * Get order status
     * 
     * @param string $orderCode Order code
     * @return array
     */
    public static function getOrderStatus($orderCode) {
        try {
            $db = ConnectionManager::getAccountDB();
            
            $stmt = $db->prepare("SELECT * FROM TB_Order WHERE OrderCode = ?");
            $stmt->execute([$orderCode]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$order) {
                return [
                    'success' => false,
                    'error' => 'Order not found'
                ];
            }
            
            // Check if order is expired
            if ($order['Status'] === 'pending' || $order['Status'] === 'processing') {
                $expiredAt = new DateTime($order['ExpiredAt']);
                $now = new DateTime();
                
                if ($now > $expiredAt) {
                    // Update status to expired
                    $stmt = $db->prepare("
                        UPDATE TB_Order 
                        SET Status = 'expired', 
                            UpdatedDate = GETDATE()
                        WHERE OrderID = ?
                    ");
                    $stmt->execute([$order['OrderID']]);
                    $order['Status'] = 'expired';
                }
            }
            
            return [
                'success' => true,
                'order' => $order
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get user's order history
     * 
     * @param int $userJID User ID
     * @param int $limit Limit results
     * @return array
     */
    public static function getUserOrders($userJID, $limit = 10) {
        try {
            $db = ConnectionManager::getAccountDB();
            
            $stmt = $db->prepare("
                SELECT * FROM TB_Order 
                WHERE JID = ? 
                ORDER BY CreatedDate DESC 
                OFFSET 0 ROWS FETCH NEXT ? ROWS ONLY
            ");
            $stmt->execute([$userJID, $limit]);
            
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'orders' => $orders
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'orders' => []
            ];
        }
    }
}
} // End of class_exists check

