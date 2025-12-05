<?php

namespace App\Services;

use App\Models\Receipt;
use App\Models\Transaction;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReceiptPdfService
{
    private Dompdf $dompdf;

    public function __construct()
    {
        $options = new Options();
        $options->set('defaultFont', 'Helvetica');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isFontSubsettingEnabled', true);
        $options->set('debugPng', false);
        $options->set('debugCss', false);
        $options->set('debugKeepTemp', false);
        $options->set('debugLayout', false);
        $options->set('debugLayoutLines', false);

        $this->dompdf = new Dompdf($options);
    }

    /**
     * Generate PDF for transaction and store it
     */
    public function generateAndStore(Transaction $transaction): array
    {
        $html = $this->generateReceiptHtml($transaction);

        $this->dompdf->loadHtml($html);
        $this->dompdf->setPaper([0, 0, 226.77, 400], 'portrait'); // 80mm x ~140mm
        $this->dompdf->render();

        $pdfContent = $this->dompdf->output();
        $filename = Receipt::generateFilename($transaction);
        $path = Receipt::generatePath($filename);
        $fileHash = Receipt::calculateHash($pdfContent);
        $fileSize = strlen($pdfContent);

        // Check for duplicate
        $existingReceipt = Receipt::where('file_hash', $fileHash)->first();
        if ($existingReceipt) {
            return [
                'success' => true,
                'receipt' => $existingReceipt,
                'message' => 'PDF already exists'
            ];
        }

        // Store file
        Storage::put($path, $pdfContent);

        // Create receipt record
        $receipt = Receipt::create([
            'transaction_id' => $transaction->id,
            'filename' => $filename,
            'path' => $path,
            'file_hash' => $fileHash,
            'file_size' => $fileSize,
            'generated_at' => now(),
        ]);

        return [
            'success' => true,
            'receipt' => $receipt,
            'message' => 'PDF generated successfully'
        ];
    }

    /**
     * Generate receipt HTML
     */
    private function generateReceiptHtml(Transaction $transaction): string
    {
        $transaction->load(['items']);
        $storeInfo = $this->getStoreInfo();
        $date = $transaction->created_at->format('d/m/Y H:i');
        $totalItems = $transaction->items->sum('qty');

        return view('receipts.template', compact(
            'transaction',
            'storeInfo',
            'date',
            'totalItems'
        ))->render();
    }

    /**
     * Get store information
     */
    private function getStoreInfo(): array
    {
        return [
            'name' => config('app.name', 'Sentosa POS'),
            'address' => 'Jl. Contoh No. 123, Jakarta',
            'phone' => '(021) 1234567',
            'email' => 'info@sentosapos.com',
        ];
    }

    /**
     * Download existing receipt
     */
    public function download(Receipt $receipt): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $filePath = Storage::path($receipt->path);

        if (!Storage::exists($receipt->path)) {
            abort(404, 'Receipt file not found');
        }

        return response()->download($filePath, $receipt->filename);
    }
}