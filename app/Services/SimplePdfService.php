<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Receipt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SimplePdfService
{
    /**
     * Generate simple receipt PDF using basic approach
     */
    public function generateSimpleReceipt(Transaction $transaction): array
    {
        try {
            $transaction->load(['items']);

            // Create receipt data
            $receiptData = [
                'transaction' => $transaction,
                'items' => $transaction->items,
                'store_info' => [
                    'name' => 'Sentosa POS',
                    'address' => 'Jl. Contoh No. 123, Jakarta',
                    'phone' => '(021) 1234567',
                ],
                'date' => $transaction->created_at->format('d/m/Y H:i'),
                'total_items' => $transaction->items->sum('qty'),
            ];

            // Create HTML content (simplified)
            $html = $this->generateSimpleHtml($receiptData);

            // For now, just create a text-based receipt
            $content = $this->generateTextReceipt($receiptData);

            // Save as text file (temporarily)
            $filename = Receipt::generateFilename($transaction);
            $path = Receipt::generatePath(str_replace('.pdf', '.txt', $filename));
            $fileHash = Receipt::calculateHash($content);
            $fileSize = strlen($content);

            // Check for duplicate
            $existingReceipt = \App\Models\Receipt::where('file_hash', $fileHash)->first();
            if ($existingReceipt) {
                return [
                    'success' => true,
                    'receipt' => $existingReceipt,
                    'message' => 'Receipt already exists'
                ];
            }

            // Store file
            Storage::put($path, $content);

            // Create receipt record with .txt extension
            $receipt = Receipt::create([
                'transaction_id' => $transaction->id,
                'filename' => $filename, // Keep .pdf for compatibility
                'path' => $path,
                'file_hash' => $fileHash,
                'file_size' => $fileSize,
                'generated_at' => now(),
            ]);

            return [
                'success' => true,
                'receipt' => $receipt,
                'message' => 'Simple receipt generated successfully'
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to generate simple receipt: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Generate simple HTML receipt
     */
    private function generateSimpleHtml(array $data): string
    {
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8">';
        $html .= '<style>body{font-family:monospace;font-size:12px;margin:20px;}';
        $html .= '.header{text-align:center;margin-bottom:20px;}';
        $html .= '.store-name{font-size:16px;font-weight:bold;}';
        $html .= '.items{margin:15px 0;}';
        $html .= '.summary{margin-top:15px;}';
        $html .= '.footer{text-align:center;margin-top:20px;font-size:10px;}';
        $html .= '</style></head><body>';

        // Header
        $html .= '<div class="header">';
        $html .= '<div class="store-name">' . $data['store_info']['name'] . '</div>';
        $html .= '<div>' . $data['store_info']['address'] . '</div>';
        $html .= '<div>Telp: ' . $data['store_info']['phone'] . '</div>';
        $html .= '</div>';

        // Transaction info
        $html .= '<div><strong>No:</strong> ' . $data['transaction']->code . '</div>';
        $html .= '<div><strong>Tanggal:</strong> ' . $data['date'] . '</div>';
        $html .= '<div><strong>Kasir:</strong> Admin</div>';

        // Items
        $html .= '<div class="items">';
        $html .= '<strong>Produk</strong><br>';
        foreach ($data['items'] as $item) {
            $html .= $item->product_name . ' x ' . number_format($item->qty) . ' = ' . number_format($item->price * $item->qty, 0, ',', '.') . '<br>';
        }
        $html .= '</div>';

        // Summary
        $html .= '<div class="summary">';
        $html .= 'Subtotal: ' . number_format($data['transaction']->subtotal, 0, ',', '.') . '<br>';
        $html .= 'Tunai: ' . number_format($data['transaction']->paid, 0, ',', '.') . '<br>';
        $html .= 'Kembali: ' . number_format($data['transaction']->change, 0, ',', '.') . '<br>';
        $html .= '<strong>TOTAL: ' . number_format($data['transaction']->total, 0, ',', '.') . '</strong><br>';
        $html .= '</div>';

        // Footer
        $html .= '<div class="footer">';
        $html .= '~ TERIMA KASIH ~<br>';
        $html .= 'Barang yang sudah dibeli tidak dapat dikembalikan';
        $html .= '</div>';

        $html .= '</body></html>';

        return $html;
    }

    /**
     * Generate text-based receipt
     */
    private function generateTextReceipt(array $data): string
    {
        $text = "=====================================\n";
        $text .= "           " . $data['store_info']['name'] . "\n";
        $text .= "=====================================\n";
        $text .= $data['store_info']['address'] . "\n";
        $text .= "Telp: " . $data['store_info']['phone'] . "\n\n";

        $text .= "No: " . $data['transaction']->code . "\n";
        $text .= "Tanggal: " . $data['date'] . "\n";
        $text .= "Kasir: Admin\n\n";

        $text .= "-------------------------------------\n";
        $text .= "Produk                      Qty  Total\n";
        $text .= "-------------------------------------\n";

        foreach ($data['items'] as $item) {
            $name = str_pad($item->product_name, 25);
            $qty = str_pad(number_format($item->qty), 5);
            $total = str_pad(number_format($item->price * $item->qty, 0, ',', '.'), 10, " ", STR_PAD_LEFT);
            $text .= $name . $qty . $total . "\n";
        }

        $text .= "-------------------------------------\n";
        $text .= str_pad("Subtotal (" . $data['total_items'] . " items):", 35) . number_format($data['transaction']->subtotal, 0, ',', '.') . "\n";
        $text .= str_pad("Tunai:", 35) . number_format($data['transaction']->paid, 0, ',', '.') . "\n";
        $text .= str_pad("Kembali:", 35) . number_format($data['transaction']->change, 0, ',', '.') . "\n";
        $text .= str_pad("TOTAL:", 35) . number_format($data['transaction']->total, 0, ',', '.') . "\n";
        $text .= "=====================================\n\n";

        $text .= "           ~ TERIMA KASIH ~\n";
        $text .= "     Barang yang sudah dibeli\n";
        $text .= "      tidak dapat dikembalikan\n";
        $text .= "=====================================\n";

        return $text;
    }

    /**
     * Download simple receipt
     */
    public function downloadSimpleReceipt(\App\Models\Receipt $receipt): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $filePath = Storage::path($receipt->path);

        if (!Storage::exists($receipt->path)) {
            abort(404, 'Receipt file not found');
        }

        return response()->download($filePath, $receipt->filename);
    }
}