<?php
namespace App\Http\Requests;
use App\Models\PortfolioItem;
use Illuminate\Foundation\Http\FormRequest;
class StorePortfolioItemRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->isTailor() ?? false; }
    public function rules(): array
    {
        return [
            'photos' => ['required_without:image', 'array', 'min:1', 'max:'.PortfolioItem::MAX_PHOTOS],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            // Legacy single-photo field, still accepted.
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'title' => ['nullable','string','max:150'],
            'caption' => ['nullable','string','max:255'],
            'description' => ['nullable','string','max:2000'],
            'sort_order' => ['nullable','integer','min:0','max:100000'],
        ];
    }
    public function messages(): array
    {
        return ['photos.max' => __('site.max_photos'), 'photos.required_without' => __('site.add_photos')];
    }
}
