<?php

/**
 * Simple Test Script for Receipt API Endpoints
 * 
 * This script tests all the receipt-related API endpoints using cURL
 * to avoid Laravel Facade issues when running outside Laravel context.
 */

class SimpleReceiptApiTester
{
    private string $baseUrl;
    private array $results = [];
    private array $testTransactions = [];
    private array $testReceipts = [];

    public function __construct(string $baseUrl = 'http://localhost:8000')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * Run all tests
     */
    public function runAllTests(): void
    {
        echo "=== Receipt API Testing (Simple Version) ===\n\n";

        $this->testHealthCheck();
        $this->setupTestData();
        
        echo "\n=== Testing Transaction Endpoints ===\n";
        $this->testGetTransactionsWithNewFields();
        $this->testFilterByHasReceipt();
        $this->testSearchByTransactionCode();
        $this->testSearchByProductName();
        $this->testFilterByDateRange();
        $this->testGetTransactionById();
        
        echo "\n=== Testing Receipt Endpoints ===\n";
        $this->testGetReceiptByTransaction();
        $this->testDownloadReceipt();
        
        $this->generateReport();
    }

    /**
     * Make HTTP request using cURL
     */
    private function makeRequest(string $method, string $endpoint, array $params = []): array
    {
        $url = $this->baseUrl . $endpoint;
        
        if ($method === 'GET' && !empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if (!empty($params)) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            }
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            return [
                'success' => false,
                'error' => $error,
                'status_code' => 0
            ];
        }
        
        $headers = substr($response, 0, $headerSize);
        $body = substr($response, $headerSize);
        $data = json_decode($body, true);
        
        return [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'status_code' => $httpCode,
            'data' => $data,
            'headers' => $this->parseHeaders($headers),
            'raw_body' => $body
        ];
    }

    /**
     * Parse HTTP headers
     */
    private function parseHeaders(string $headers): array
    {
        $headerArray = [];
        $lines = explode("\r\n", $headers);
        
        foreach ($lines as $line) {
            if (strpos($line, ':') !== false) {
                list($key, $value) = explode(':', $line, 2);
                $headerArray[trim(strtolower($key))] = trim($value);
            }
        }
        
        return $headerArray;
    }

    /**
     * Test health check endpoint
     */
    private function testHealthCheck(): void
    {
        echo "Testing health check...\n";
        $response = $this->makeRequest('GET', '/api/v1/health');
        
        $this->results['health_check'] = [
            'status' => $response['success'],
            'status_code' => $response['status_code'],
            'response' => $response['data']
        ];
        
        echo $response['success'] ? "✅ Health check passed\n" : "❌ Health check failed\n";
        if (!$response['success']) {
            echo "   Error: " . ($response['error'] ?? 'Unknown error') . "\n";
        }
    }

    /**
     * Setup test data (create transactions and receipts)
     */
    private function setupTestData(): void
    {
        echo "\nSetting up test data...\n";
        
        // Get existing transactions
        $response = $this->makeRequest('GET', '/api/v1/transactions', ['limit' => 5]);
        
        if ($response['success'] && isset($response['data']['data'])) {
            $this->testTransactions = $response['data']['data'];
            echo "Found " . count($this->testTransactions) . " existing transactions\n";
            
            // Check for existing receipts
            foreach ($this->testTransactions as $transaction) {
                if (isset($transaction['referenceId'])) {
                    $receiptResponse = $this->makeRequest('GET', "/api/v1/receipts/transactions/{$transaction['referenceId']}");
                    if ($receiptResponse['success']) {
                        $this->testReceipts[] = $receiptResponse['data'];
                    }
                }
            }
            echo "Found " . count($this->testReceipts) . " existing receipts\n";
        } else {
            echo "⚠️  Could not retrieve test transactions\n";
        }
    }

    /**
     * Test GET /api/v1/transactions with new fields
     */
    private function testGetTransactionsWithNewFields(): void
    {
        echo "\nTesting GET /api/v1/transactions with new fields...\n";
        
        $response = $this->makeRequest('GET', '/api/v1/transactions', ['limit' => 3]);
        
        if ($response['success'] && isset($response['data']['data'])) {
            $data = $response['data']['data'];
            $firstTransaction = $data[0] ?? null;
            
            $hasRequiredFields = $firstTransaction && 
                array_key_exists('hasReceipt', $firstTransaction) &&
                array_key_exists('receiptGeneratedAt', $firstTransaction) &&
                array_key_exists('receiptDownloadUrl', $firstTransaction);
            
            $this->results['transactions_new_fields'] = [
                'status' => $hasRequiredFields,
                'status_code' => $response['status_code'],
                'has_required_fields' => $hasRequiredFields,
                'sample_transaction' => $firstTransaction,
                'response_keys' => $firstTransaction ? array_keys($firstTransaction) : []
            ];
            
            echo $hasRequiredFields ? 
                "✅ New fields (hasReceipt, receiptGeneratedAt, receiptDownloadUrl) are present\n" : 
                "❌ Missing required fields in response\n";
                
            if ($firstTransaction) {
                echo "   - hasReceipt: " . ($firstTransaction['hasReceipt'] ? 'true' : 'false') . "\n";
                echo "   - receiptGeneratedAt: " . ($firstTransaction['receiptGeneratedAt'] ?? 'null') . "\n";
                echo "   - receiptDownloadUrl: " . ($firstTransaction['receiptDownloadUrl'] ?? 'null') . "\n";
            }
        } else {
            $this->results['transactions_new_fields'] = [
                'status' => false,
                'status_code' => $response['status_code'],
                'error' => $response['error'] ?? 'Request failed'
            ];
            echo "❌ Failed to get transactions\n";
        }
    }

    /**
     * Test filter by has_receipt
     */
    private function testFilterByHasReceipt(): void
    {
        echo "\nTesting filter by has_receipt...\n";
        
        // Test has_receipt=true
        $responseTrue = $this->makeRequest('GET', '/api/v1/transactions', ['has_receipt' => 'true', 'limit' => 5]);
        $transactionsWithReceipt = $responseTrue['success'] && isset($responseTrue['data']['data']) ? 
            $responseTrue['data']['data'] : [];
        
        // Test has_receipt=false
        $responseFalse = $this->makeRequest('GET', '/api/v1/transactions', ['has_receipt' => 'false', 'limit' => 5]);
        $transactionsWithoutReceipt = $responseFalse['success'] && isset($responseFalse['data']['data']) ? 
            $responseFalse['data']['data'] : [];
        
        $allHaveReceipt = empty($transactionsWithReceipt) || 
            $this->allTransactionsHaveReceipt($transactionsWithReceipt, true);
        
        $allDontHaveReceipt = empty($transactionsWithoutReceipt) || 
            $this->allTransactionsHaveReceipt($transactionsWithoutReceipt, false);
        
        $filterWorks = $allHaveReceipt && $allDontHaveReceipt;
        
        $this->results['filter_has_receipt'] = [
            'status' => $filterWorks,
            'has_receipt_true_count' => count($transactionsWithReceipt),
            'has_receipt_false_count' => count($transactionsWithoutReceipt),
            'all_have_receipt' => $allHaveReceipt,
            'all_dont_have_receipt' => $allDontHaveReceipt,
            'sample_with_receipt' => $transactionsWithReceipt[0] ?? null,
            'sample_without_receipt' => $transactionsWithoutReceipt[0] ?? null
        ];
        
        echo $filterWorks ? "✅ has_receipt filter works correctly\n" : "❌ has_receipt filter not working properly\n";
        echo "   - Transactions with receipt: " . count($transactionsWithReceipt) . "\n";
        echo "   - Transactions without receipt: " . count($transactionsWithoutReceipt) . "\n";
    }

    /**
     * Check if all transactions have expected receipt status
     */
    private function allTransactionsHaveReceipt(array $transactions, bool $expectedStatus): bool
    {
        foreach ($transactions as $transaction) {
            if (($transaction['hasReceipt'] ?? false) !== $expectedStatus) {
                return false;
            }
        }
        return true;
    }

    /**
     * Test search by transaction code
     */
    private function testSearchByTransactionCode(): void
    {
        echo "\nTesting search by transaction code...\n";
        
        if (empty($this->testTransactions)) {
            echo "⚠️  No test transactions available for search test\n";
            return;
        }
        
        $transactionCode = $this->testTransactions[0]['code'];
        $response = $this->makeRequest('GET', '/api/v1/transactions', ['search' => $transactionCode, 'limit' => 5]);
        
        if ($response['success'] && isset($response['data']['data'])) {
            $data = $response['data']['data'];
            $foundCorrectTransaction = $this->containsTransactionWithCode($data, $transactionCode);
            
            $this->results['search_transaction_code'] = [
                'status' => $foundCorrectTransaction,
                'search_term' => $transactionCode,
                'results_count' => count($data),
                'found_correct_transaction' => $foundCorrectTransaction,
                'sample_result' => $data[0] ?? null
            ];
            
            echo $foundCorrectTransaction ? 
                "✅ Search by transaction code works\n" : 
                "❌ Search by transaction code failed\n";
            echo "   - Searched for: {$transactionCode}\n";
            echo "   - Results found: " . count($data) . "\n";
        } else {
            $this->results['search_transaction_code'] = [
                'status' => false,
                'status_code' => $response['status_code'],
                'error' => $response['error'] ?? 'Request failed'
            ];
            echo "❌ Search request failed\n";
        }
    }

    /**
     * Check if transactions array contains transaction with specific code
     */
    private function containsTransactionWithCode(array $transactions, string $code): bool
    {
        foreach ($transactions as $transaction) {
            if (($transaction['code'] ?? '') === $code) {
                return true;
            }
        }
        return false;
    }

    /**
     * Test search by product name
     */
    private function testSearchByProductName(): void
    {
        echo "\nTesting search by product name...\n";
        
        // Use a generic search term that might match products
        $searchTerm = 'a'; // Common letter that might match product names
        $response = $this->makeRequest('GET', '/api/v1/transactions', ['search' => $searchTerm, 'limit' => 5]);
        
        if ($response['success'] && isset($response['data']['data'])) {
            $data = $response['data']['data'];
            $hasResults = count($data) > 0;
            
            $this->results['search_product_name'] = [
                'status' => $hasResults, // We can't verify exact match without knowing product names
                'search_term' => $searchTerm,
                'results_count' => count($data),
                'sample_result' => $data[0] ?? null
            ];
            
            echo $hasResults ? 
                "✅ Search by product name returns results\n" : 
                "⚠️  No results found for product search (might be normal if no matching products)\n";
            echo "   - Searched for: '{$searchTerm}'\n";
            echo "   - Results found: " . count($data) . "\n";
        } else {
            $this->results['search_product_name'] = [
                'status' => false,
                'status_code' => $response['status_code'],
                'error' => $response['error'] ?? 'Request failed'
            ];
            echo "❌ Search request failed\n";
        }
    }

    /**
     * Test filter by date range
     */
    private function testFilterByDateRange(): void
    {
        echo "\nTesting filter by date range...\n";
        
        // Test with today's range
        $today = date('Y-m-d');
        $response = $this->makeRequest('GET', '/api/v1/transactions', [
            'start_date' => $today,
            'end_date' => $today,
            'limit' => 5
        ]);
        
        if ($response['success'] && isset($response['data']['data'])) {
            $data = $response['data']['data'];
            $allInDateRange = empty($data) || $this->allTransactionsInDateRange($data, $today);
            
            $this->results['filter_date_range'] = [
                'status' => $allInDateRange,
                'date_range' => $today,
                'results_count' => count($data),
                'all_in_date_range' => $allInDateRange,
                'sample_result' => $data[0] ?? null
            ];
            
            echo $allInDateRange ? 
                "✅ Date range filter works correctly\n" : 
                "❌ Date range filter not working properly\n";
            echo "   - Date range: {$today}\n";
            echo "   - Results found: " . count($data) . "\n";
            
            if (!empty($data)) {
                $sampleDate = substr($data[0]['createdAt'], 0, 10);
                echo "   - Sample transaction date: {$sampleDate}\n";
            }
        } else {
            $this->results['filter_date_range'] = [
                'status' => false,
                'status_code' => $response['status_code'],
                'error' => $response['error'] ?? 'Request failed'
            ];
            echo "❌ Date range filter request failed\n";
        }
    }

    /**
     * Check if all transactions are in specified date range
     */
    private function allTransactionsInDateRange(array $transactions, string $date): bool
    {
        foreach ($transactions as $transaction) {
            $transactionDate = substr($transaction['createdAt'] ?? '', 0, 10);
            if ($transactionDate !== $date) {
                return false;
            }
        }
        return true;
    }

    /**
     * Test GET /api/v1/transactions/{id}
     */
    private function testGetTransactionById(): void
    {
        echo "\nTesting GET /api/v1/transactions/{id}...\n";
        
        if (empty($this->testTransactions)) {
            echo "⚠️  No test transactions available for ID test\n";
            return;
        }
        
        $transactionId = $this->testTransactions[0]['code'];
        $response = $this->makeRequest('GET', "/api/v1/transactions/{$transactionId}");
        
        if ($response['success']) {
            $transaction = $response['data']['data'] ?? $response['data'];
            $hasRequiredFields = array_key_exists('receipt', $transaction) && 
                array_key_exists('hasReceipt', $transaction) &&
                array_key_exists('receiptGeneratedAt', $transaction) &&
                array_key_exists('receiptDownloadUrl', $transaction);
            
            $this->results['get_transaction_by_id'] = [
                'status' => $hasRequiredFields,
                'transaction_id' => $transactionId,
                'has_required_fields' => $hasRequiredFields,
                'transaction_data' => $transaction,
                'receipt_data' => $transaction['receipt'] ?? null
            ];
            
            echo $hasRequiredFields ? 
                "✅ Transaction by ID includes receipt fields\n" : 
                "❌ Transaction by ID missing receipt fields\n";
            echo "   - Transaction Code: {$transactionId}\n";
            echo "   - hasReceipt: " . ($transaction['hasReceipt'] ? 'true' : 'false') . "\n";
            echo "   - Has receipt object: " . ($transaction['receipt'] ? 'true' : 'false') . "\n";
        } else {
            $this->results['get_transaction_by_id'] = [
                'status' => false,
                'status_code' => $response['status_code'],
                'error' => $response['error'] ?? 'Request failed'
            ];
            echo "❌ Failed to get transaction by ID\n";
        }
    }

    /**
     * Test GET /api/v1/receipts/transactions/{transaction}
     */
    private function testGetReceiptByTransaction(): void
    {
        echo "\nTesting GET /api/v1/receipts/transactions/{transaction}...\n";
        
        if (empty($this->testTransactions)) {
            echo "⚠️  No test transactions available for receipt test\n";
            return;
        }
        
        $transactionId = $this->testTransactions[0]['referenceId'];
        $response = $this->makeRequest('GET', "/api/v1/receipts/transactions/{$transactionId}");
        
        if ($response['success']) {
            $receipt = $response['data'];
            $hasRequiredFields = isset($receipt['id']) && 
                isset($receipt['filename']) &&
                isset($receipt['download_url']) &&
                isset($receipt['transaction_id']);
            
            $this->results['get_receipt_by_transaction'] = [
                'status' => $hasRequiredFields,
                'transaction_id' => $transactionId,
                'has_required_fields' => $hasRequiredFields,
                'receipt_data' => $receipt
            ];
            
            echo $hasRequiredFields ? 
                "✅ Receipt by transaction works correctly\n" : 
                "❌ Receipt by transaction missing required fields\n";
            echo "   - Transaction ID: {$transactionId}\n";
            echo "   - Receipt ID: " . ($receipt['id'] ?? 'N/A') . "\n";
            echo "   - Filename: " . ($receipt['filename'] ?? 'N/A') . "\n";
            echo "   - Download URL: " . ($receipt['download_url'] ?? 'N/A') . "\n";
        } elseif ($response['status_code'] === 404) {
            $this->results['get_receipt_by_transaction'] = [
                'status' => true, // 404 is expected if no receipt exists
                'transaction_id' => $transactionId,
                'not_found' => true,
                'response' => $response['data']
            ];
            echo "✅ Receipt not found (404) - this is expected if no receipt exists\n";
        } else {
            $this->results['get_receipt_by_transaction'] = [
                'status' => false,
                'status_code' => $response['status_code'],
                'error' => $response['error'] ?? 'Request failed'
            ];
            echo "❌ Failed to get receipt by transaction\n";
        }
    }

    /**
     * Test GET /api/v1/receipts/{receipt}/download
     */
    private function testDownloadReceipt(): void
    {
        echo "\nTesting GET /api/v1/receipts/{receipt}/download...\n";
        
        if (empty($this->testReceipts)) {
            echo "⚠️  No test receipts available for download test\n";
            return;
        }
        
        $receiptId = $this->testReceipts[0]['id'];
        $response = $this->makeRequest('GET', "/api/v1/receipts/{$receiptId}/download");
        
        $isDownloadable = $response['success'] && 
            (isset($response['headers']['content-type']) && 
             ($response['headers']['content-type'] === 'application/pdf' || 
              $response['headers']['content-type'] === 'text/plain'));
        
        $this->results['download_receipt'] = [
            'status' => $isDownloadable,
            'receipt_id' => $receiptId,
            'content_type' => $response['headers']['content-type'] ?? 'unknown',
            'content_length' => $response['headers']['content-length'] ?? 'unknown',
            'status_code' => $response['status_code'],
            'successful' => $response['success']
        ];
        
        echo $isDownloadable ? 
            "✅ Receipt download works correctly\n" : 
            "❌ Receipt download failed\n";
        echo "   - Receipt ID: {$receiptId}\n";
        echo "   - Status Code: " . $response['status_code'] . "\n";
        echo "   - Content-Type: " . ($response['headers']['content-type'] ?? 'unknown') . "\n";
        echo "   - Content-Length: " . ($response['headers']['content-length'] ?? 'unknown') . " bytes\n";
    }

    /**
     * Generate comprehensive test report
     */
    private function generateReport(): void
    {
        echo "\n=== Test Results Summary ===\n";
        
        $totalTests = count($this->results);
        $passedTests = 0;
        
        foreach ($this->results as $result) {
            if ($result['status']) {
                $passedTests++;
            }
        }
        
        $failedTests = $totalTests - $passedTests;
        
        echo "Total Tests: {$totalTests}\n";
        echo "Passed: {$passedTests}\n";
        echo "Failed: {$failedTests}\n\n";
        
        foreach ($this->results as $testName => $result) {
            $status = $result['status'] ? '✅ PASS' : '❌ FAIL';
            echo "{$status} {$testName}\n";
        }
        
        // Save results to file
        $reportFile = __DIR__ . '/receipt_api_test_results_' . date('Y-m-d_H-i-s') . '.json';
        file_put_contents($reportFile, json_encode($this->results, JSON_PRETTY_PRINT));
        echo "\nDetailed results saved to: {$reportFile}\n";
    }
}

// Run the tests
if (php_sapi_name() === 'cli') {
    $baseUrl = $argv[1] ?? 'http://localhost:8000';
    $tester = new SimpleReceiptApiTester($baseUrl);
    $tester->runAllTests();
} else {
    echo "This script must be run from the command line.\n";
    echo "Usage: php test_receipt_api_simple.php [base_url]\n";
    echo "Example: php test_receipt_api_simple.php http://localhost:8000\n";
}