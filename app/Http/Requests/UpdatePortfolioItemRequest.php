<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class UpdatePortfolioItemRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->isTailor() ?? false; }
    public function rules(): array
    {
        return [
            'image' => ['nullable','image','mimes:jpg,jpeg,png,webp,gif','max:4096'],
            'title' => ['nullable','string','max:150'],
            'caption' => ['nullable','string','max:255'],
            'description' => ['nullable','string','max:2000'],
            'sort_order' => ['nullable','integer','min:0','max:100000'],
        ];
    }
}
