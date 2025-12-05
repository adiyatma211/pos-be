<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReceiptResource;
use App\Models\Receipt;
use App\Models\Transaction;
use App\Services\ReceiptPdfService;
use App\Services\SimplePdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ReceiptController extends Controller
{
    private ReceiptPdfService $pdfService;
    private SimplePdfService $simplePdfService;

    public function __construct(ReceiptPdfService $pdfService, SimplePdfService $simplePdfService)
    {
        $this->pdfService = $pdfService;
        $this->simplePdfService = $simplePdfService;
    }

    /**
     * Upload receipt file from frontend
     */
    public function upload(Request $request): JsonResponse|JsonResource
    {
        try {
            // Debug: Log all incoming data
            Log::info('Receipt upload request data:', [
                'all' => $request->all(),
                'files' => $request->allFiles(),
                'has transaction_id' => $request->has('transaction_id'),
                'input transaction_id' => $request->input('transaction_id'),
                'post transaction_id' => $request->post('transaction_id'),
            ]);
            
            $request->validate([
                'transaction_id' => 'required|exists:transactions,id',
                'receipt_file' => 'required|file|mimes:pdf|max:2048', // 2MB max
            ]);

            $transaction = Transaction::findOrFail($request->transaction_id);
            $file = $request->file('receipt_file');

            // Check if receipt already exists
            if ($transaction->receipt) {
                return response()->json([
                    'success' => false,
                    'message' => 'Receipt already exists for this transaction',
                    'receipt' => new ReceiptResource($transaction->receipt)
                ], 409);
            }

            // Generate unique filename
            $filename = Receipt::generateFilename($transaction);
            $path = Receipt::generatePath($filename);

            // Store file using the date-based path structure
            $storedPath = $file->storeAs(dirname($path), $filename);

            // Get file info
            $fileSize = $file->getSize();
            $fileContent = Storage::get($storedPath);
            $fileHash = Receipt::calculateHash($fileContent);

            // Create receipt record
            $receipt = Receipt::create([
                'transaction_id' => $transaction->id,
                'filename' => $filename,
                'path' => $storedPath,
                'file_hash' => $fileHash,
                'file_size' => $fileSize,
                'generated_at' => now(),
            ]);

            return new ReceiptResource($receipt);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload receipt: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate receipt for a transaction (fallback method)
     */
    public function generate(Transaction $transaction): JsonResponse|JsonResource
    {
        try {
            // Try PDF service first, fallback to simple text
            try {
                $result = $this->pdfService->generateAndStore($transaction);

                if (!$result['success']) {
                    throw new \Exception($result['message'] ?? 'PDF generation failed');
                }

                return new ReceiptResource($result['receipt']);
            } catch (\Exception $pdfError) {
                // Fallback to simple text receipt
                $result = $this->simplePdfService->generateSimpleReceipt($transaction);

                if (!$result['success']) {
                    throw new \Exception($result['message'] ?? 'Simple receipt generation failed');
                }

                return new ReceiptResource($result['receipt']);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate receipt: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download receipt file
     */
    public function download(Receipt $receipt)
    {
        try {
            // Check if it's a text file
            if (str_ends_with($receipt->path, '.txt')) {
                return $this->simplePdfService->downloadSimpleReceipt($receipt);
            } else {
                return $this->pdfService->download($receipt);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to download receipt: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get receipt by transaction
     */
    public function getByTransaction(Transaction $transaction): JsonResponse|JsonResource
    {
        $receipt = $transaction->receipt;

        if (!$receipt) {
            return response()->json([
                'success' => false,
                'message' => 'Receipt not found for this transaction'
            ], 404);
        }

        return new ReceiptResource($receipt);
    }

    /**
     * Delete receipt
     */
    public function destroy(Receipt $receipt): JsonResponse
    {
        try {
            $receipt->delete();

            return response()->json([
                'success' => true,
                'message' => 'Receipt deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete receipt: ' . $e->getMessage()
            ], 500);
        }
    }
}