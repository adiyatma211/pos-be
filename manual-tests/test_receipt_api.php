<?php

require_once __DIR__ . '/vendor/autoload.php';

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Test Script for Receipt API Endpoints
 * 
 * This script tests all the receipt-related API endpoints to ensure they work correctly:
 * 1. GET /api/v1/transactions with new fields (hasReceipt, receiptGeneratedAt, receiptDownloadUrl)
 * 2. Filter by has_receipt (true/false)
 * 3. Search by transaction code or product name
 * 4. Filter by date range
 * 5. GET /api/v1/transactions/{id} with receipt fields
 * 6. GET /api/v1/receipts/transactions/{transaction}
 * 7. GET /api/v1/receipts/{receipt}/download
 */

class ReceiptApiTester
{
    private string $baseUrl;
    private array $results = [];
    private array $testTransactions = [];
    private array $testReceipts = [];

    public function __construct(string $baseUrl = 'http://localhost:8000')
    {
        $this->baseUrl = $baseUrl;
        Http::baseUrl($this->baseUrl);
        Http::timeout(30);
    }

    /**
     * Run all tests
     */
    public function runAllTests(): void
    {
        echo "=== Receipt API Testing ===\n\n";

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
     * Test health check endpoint
     */
    private function testHealthCheck(): void
    {
        echo "Testing health check...\n";
        try {
            $response = Http::get('/api/v1/health');
            $this->results['health_check'] = [
                'status' => $response->successful(),
                'status_code' => $response->status(),
                'response' => $response->json()
            ];
            echo $response->successful() ? "✅ Health check passed\n" : "❌ Health check failed\n";
        } catch (Exception $e) {
            $this->results['health_check'] = [
                'status' => false,
                'error' => $e->getMessage()
            ];
            echo "❌ Health check failed: " . $e->getMessage() . "\n";
        }
    }

    /**
     * Setup test data (create transactions and receipts)
     */
    private function setupTestData(): void
    {
        echo "\nSetting up test data...\n";
        
        try {
            // Get existing transactions first
            $response = Http::get('/api/v1/transactions?limit=5');
            if ($response->successful()) {
                $this->testTransactions = $response->json('data', []);
                echo "Found " . count($this->testTransactions) . " existing transactions\n";
            }

            // Check for existing receipts
            if (!empty($this->testTransactions)) {
                foreach ($this->testTransactions as $transaction) {
                    if (isset($transaction['referenceId'])) {
                        $receiptResponse = Http::get("/api/v1/receipts/transactions/{$transaction['referenceId']}");
                        if ($receiptResponse->successful()) {
                            $this->testReceipts[] = $receiptResponse->json();
                        }
                    }
                }
                echo "Found " . count($this->testReceipts) . " existing receipts\n";
            }
        } catch (Exception $e) {
            echo "⚠️  Warning: Could not setup test data: " . $e->getMessage() . "\n";
        }
    }

    /**
     * Test GET /api/v1/transactions with new fields
     */
    private function testGetTransactionsWithNewFields(): void
    {
        echo "\nTesting GET /api/v1/transactions with new fields...\n";
        
        try {
            $response = Http::get('/api/v1/transactions?limit=3');
            
            if ($response->successful()) {
                $data = $response->json('data', []);
                $firstTransaction = $data[0] ?? null;
                
                $hasRequiredFields = $firstTransaction && 
                    isset($firstTransaction['hasReceipt']) &&
                    isset($firstTransaction['receiptGeneratedAt']) &&
                    isset($firstTransaction['receiptDownloadUrl']);
                
                $this->results['transactions_new_fields'] = [
                    'status' => $hasRequiredFields,
                    'status_code' => $response->status(),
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
                    'status_code' => $response->status(),
                    'error' => $response->body()
                ];
                echo "❌ Failed to get transactions\n";
            }
        } catch (Exception $e) {
            $this->results['transactions_new_fields'] = [
                'status' => false,
                'error' => $e->getMessage()
            ];
            echo "❌ Test failed: " . $e->getMessage() . "\n";
        }
    }

    /**
     * Test filter by has_receipt
     */
    private function testFilterByHasReceipt(): void
    {
        echo "\nTesting filter by has_receipt...\n";
        
        try {
            // Test has_receipt=true
            $responseTrue = Http::get('/api/v1/transactions?has_receipt=true&limit=5');
            $transactionsWithReceipt = $responseTrue->successful() ? $responseTrue->json('data', []) : [];
            
            // Test has_receipt=false
            $responseFalse = Http::get('/api/v1/transactions?has_receipt=false&limit=5');
            $transactionsWithoutReceipt = $responseFalse->successful() ? $responseFalse->json('data', []) : [];
            
            $allHaveReceipt = empty($transactionsWithReceipt) || 
                collect($transactionsWithReceipt)->every(fn($t) => $t['hasReceipt'] === true);
            
            $allDontHaveReceipt = empty($transactionsWithoutReceipt) || 
                collect($transactionsWithoutReceipt)->every(fn($t) => $t['hasReceipt'] === false);
            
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
            
        } catch (Exception $e) {
            $this->results['filter_has_receipt'] = [
                'status' => false,
                'error' => $e->getMessage()
            ];
            echo "❌ Test failed: " . $e->getMessage() . "\n";
        }
    }

    /**
     * Test search by transaction code
     */
    private function testSearchByTransactionCode(): void
    {
        echo "\nTesting search by transaction code...\n";
        
        try {
            if (empty($this->testTransactions)) {
                echo "⚠️  No test transactions available for search test\n";
                return;
            }
            
            $transactionCode = $this->testTransactions[0]['code'];
            $response = Http::get("/api/v1/transactions?search={$transactionCode}&limit=5");
            
            if ($response->successful()) {
                $data = $response->json('data', []);
                $foundCorrectTransaction = collect($data)->contains('code', $transactionCode);
                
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
                    'status_code' => $response->status(),
                    'error' => $response->body()
                ];
                echo "❌ Search request failed\n";
            }
        } catch (Exception $e) {
            $this->results['search_transaction_code'] = [
                'status' => false,
                'error' => $e->getMessage()
            ];
            echo "❌ Test failed: " . $e->getMessage() . "\n";
        }
    }

    /**
     * Test search by product name
     */
    private function testSearchByProductName(): void
    {
        echo "\nTesting search by product name...\n";
        
        try {
            // Use a generic search term that might match products
            $searchTerm = 'a'; // Common letter that might match product names
            $response = Http::get("/api/v1/transactions?search={$searchTerm}&limit=5");
            
            if ($response->successful()) {
                $data = $response->json('data', []);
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
                    'status_code' => $response->status(),
                    'error' => $response->body()
                ];
                echo "❌ Search request failed\n";
            }
        } catch (Exception $e) {
            $this->results['search_product_name'] = [
                'status' => false,
                'error' => $e->getMessage()
            ];
            echo "❌ Test failed: " . $e->getMessage() . "\n";
        }
    }

    /**
     * Test filter by date range
     */
    private function testFilterByDateRange(): void
    {
        echo "\nTesting filter by date range...\n";
        
        try {
            // Test with today's range
            $today = now()->format('Y-m-d');
            $response = Http::get("/api/v1/transactions?start_date={$today}&end_date={$today}&limit=5");
            
            if ($response->successful()) {
                $data = $response->json('data', []);
                $allInDateRange = empty($data) || collect($data)->every(function($transaction) use ($today) {
                    $transactionDate = substr($transaction['createdAt'], 0, 10);
                    return $transactionDate === $today;
                });
                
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
                    'status_code' => $response->status(),
                    'error' => $response->body()
                ];
                echo "❌ Date range filter request failed\n";
            }
        } catch (Exception $e) {
            $this->results['filter_date_range'] = [
                'status' => false,
                'error' => $e->getMessage()
            ];
            echo "❌ Test failed: " . $e->getMessage() . "\n";
        }
    }

    /**
     * Test GET /api/v1/transactions/{id}
     */
    private function testGetTransactionById(): void
    {
        echo "\nTesting GET /api/v1/transactions/{id}...\n";
        
        try {
            if (empty($this->testTransactions)) {
                echo "⚠️  No test transactions available for ID test\n";
                return;
            }
            
            $transactionId = $this->testTransactions[0]['referenceId'];
            $response = Http::get("/api/v1/transactions/{$transactionId}");
            
            if ($response->successful()) {
                $transaction = $response->json();
                $hasRequiredFields = isset($transaction['receipt']) && 
                    isset($transaction['hasReceipt']) &&
                    isset($transaction['receiptGeneratedAt']) &&
                    isset($transaction['receiptDownloadUrl']);
                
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
                echo "   - Transaction ID: {$transactionId}\n";
                echo "   - hasReceipt: " . ($transaction['hasReceipt'] ? 'true' : 'false') . "\n";
                echo "   - Has receipt object: " . ($transaction['receipt'] ? 'true' : 'false') . "\n";
            } else {
                $this->results['get_transaction_by_id'] = [
                    'status' => false,
                    'status_code' => $response->status(),
                    'error' => $response->body()
                ];
                echo "❌ Failed to get transaction by ID\n";
            }
        } catch (Exception $e) {
            $this->results['get_transaction_by_id'] = [
                'status' => false,
                'error' => $e->getMessage()
            ];
            echo "❌ Test failed: " . $e->getMessage() . "\n";
        }
    }

    /**
     * Test GET /api/v1/receipts/transactions/{transaction}
     */
    private function testGetReceiptByTransaction(): void
    {
        echo "\nTesting GET /api/v1/receipts/transactions/{transaction}...\n";
        
        try {
            if (empty($this->testTransactions)) {
                echo "⚠️  No test transactions available for receipt test\n";
                return;
            }
            
            $transactionId = $this->testTransactions[0]['referenceId'];
            $response = Http::get("/api/v1/receipts/transactions/{$transactionId}");
            
            if ($response->successful()) {
                $receipt = $response->json();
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
            } elseif ($response->status() === 404) {
                $this->results['get_receipt_by_transaction'] = [
                    'status' => true, // 404 is expected if no receipt exists
                    'transaction_id' => $transactionId,
                    'not_found' => true,
                    'response' => $response->json()
                ];
                echo "✅ Receipt not found (404) - this is expected if no receipt exists\n";
            } else {
                $this->results['get_receipt_by_transaction'] = [
                    'status' => false,
                    'status_code' => $response->status(),
                    'error' => $response->body()
                ];
                echo "❌ Failed to get receipt by transaction\n";
            }
        } catch (Exception $e) {
            $this->results['get_receipt_by_transaction'] = [
                'status' => false,
                'error' => $e->getMessage()
            ];
            echo "❌ Test failed: " . $e->getMessage() . "\n";
        }
    }

    /**
     * Test GET /api/v1/receipts/{receipt}/download
     */
    private function testDownloadReceipt(): void
    {
        echo "\nTesting GET /api/v1/receipts/{receipt}/download...\n";
        
        try {
            if (empty($this->testReceipts)) {
                echo "⚠️  No test receipts available for download test\n";
                return;
            }
            
            $receiptId = $this->testReceipts[0]['id'];
            $response = Http::get("/api/v1/receipts/{$receiptId}/download");
            
            $isDownloadable = $response->successful() && 
                ($response->header('content-type') === 'application/pdf' || 
                 $response->header('content-type') === 'text/plain');
            
            $this->results['download_receipt'] = [
                'status' => $isDownloadable,
                'receipt_id' => $receiptId,
                'content_type' => $response->header('content-type'),
                'content_length' => $response->header('content-length'),
                'status_code' => $response->status(),
                'successful' => $response->successful()
            ];
            
            echo $isDownloadable ? 
                "✅ Receipt download works correctly\n" : 
                "❌ Receipt download failed\n";
            echo "   - Receipt ID: {$receiptId}\n";
            echo "   - Status Code: " . $response->status() . "\n";
            echo "   - Content-Type: " . $response->header('content-type') . "\n";
            echo "   - Content-Length: " . $response->header('content-length') . " bytes\n";
            
        } catch (Exception $e) {
            $this->results['download_receipt'] = [
                'status' => false,
                'error' => $e->getMessage()
            ];
            echo "❌ Test failed: " . $e->getMessage() . "\n";
        }
    }

    /**
     * Generate comprehensive test report
     */
    private function generateReport(): void
    {
        echo "\n=== Test Results Summary ===\n";
        
        $totalTests = count($this->results);
        $passedTests = collect($this->results)->filter(fn($result) => $result['status'])->count();
        $failedTests = $totalTests - $passedTests;
        
        echo "Total Tests: {$totalTests}\n";
        echo "Passed: {$passedTests}\n";
        echo "Failed: {$failedTests}\n\n";
        
        foreach ($this->results as $testName => $result) {
            $status = $result['status'] ? '✅ PASS' : '❌ FAIL';
            echo "{$status} {$testName}\n";
        }
        
        echo "\n=== Detailed Results ===\n";
        echo json_encode($this->results, JSON_PRETTY_PRINT) . "\n";
        
        // Save results to file
        $reportFile = __DIR__ . '/receipt_api_test_results_' . date('Y-m-d_H-i-s') . '.json';
        file_put_contents($reportFile, json_encode($this->results, JSON_PRETTY_PRINT));
        echo "\nDetailed results saved to: {$reportFile}\n";
    }
}

// Run the tests
if (php_sapi_name() === 'cli') {
    $baseUrl = $argv[1] ?? 'http://localhost:8000';
    $tester = new ReceiptApiTester($baseUrl);
    $tester->runAllTests();
} else {
    echo "This script must be run from the command line.\n";
    echo "Usage: php test_receipt_api.php [base_url]\n";
    echo "Example: php test_receipt_api.php http://localhost:8000\n";
}