<?php

namespace App\Http\Requests\Supplier;

use App\Enums\UserRole;
use App\Models\SupplierDocument;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupplierDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->status === User::STATUS_ACTIVE
            && $user->role === UserRole::Supplier
            && $user->supplier !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'document_type' => ['required', Rule::in([
                SupplierDocument::TYPE_INVOICE,
                SupplierDocument::TYPE_COMPLIANCE,
                SupplierDocument::TYPE_OTHER,
            ])],
            'purchase_order_id' => ['nullable', 'integer', 'exists:purchase_orders,id'],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'document.mimes' => 'Upload a PDF, image (JPG/PNG), or Word document.',
            'document.max' => 'The document must not be larger than 5 MB.',
        ];
    }
}
