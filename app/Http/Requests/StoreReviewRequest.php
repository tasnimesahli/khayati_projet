<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->isClient() ?? false; }
    public function rules(): array
    {
        return [
            'stars' => ['required','integer','between:1,5'],
            'comment' => ['nullable','string','max:1000'],
        ];
    }
}
