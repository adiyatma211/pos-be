<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTransactionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (!$this->has('items')) {
            return;
        }

        $normalizedItems = collect($this->input('items', []))->map(function ($item) {
            if (!is_array($item)) {
                return $item;
            }

            if (isset($item['productId']) && !isset($item['product_id'])) {
                $item['product_id'] = $item['productId'];
            }

            if (isset($item['quantity']) && !isset($item['qty'])) {
                $item['qty'] = $item['quantity'];
            }

            return $item;
        })->all();

        $this->merge([
            'items' => $normalizedItems,
        ]);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'paid' => ['required', 'integer', 'min:1'],
        ];
    }
}
