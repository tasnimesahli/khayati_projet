<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class StoreOrderModificationRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->isClient() ?? false; }
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:5', 'max:1000'],
            'requested_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }
}
