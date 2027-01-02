<?php
namespace App\Http\Requests;
use App\Models\PortfolioItem;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
class UpdatePortfolioItemRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->isTailor() ?? false; }
    public function rules(): array
    {
        return [
            'photos' => ['nullable', 'array', 'max:'.PortfolioItem::MAX_PHOTOS],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer'],
            'image' => ['nullable','image','mimes:jpg,jpeg,png,webp,gif','max:4096'],
            'title' => ['nullable','string','max:150'],
            'caption' => ['nullable','string','max:255'],
            'description' => ['nullable','string','max:2000'],
            'sort_order' => ['nullable','integer','min:0','max:100000'],
        ];
    }
    public function messages(): array
    {
        return ['photos.max' => __('site.max_photos')];
    }
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $item = $this->route('portfolioItem');
            if (! $item instanceof PortfolioItem) {
                return;
            }
            $existing = $item->images()->pluck('id');
            if ($existing->isEmpty() && $item->image_path) {
                $existing = collect([0]); // cover-only post counts as one photo
            }
            $remove = collect($this->input('remove_photos', []))->map(fn ($id) => (int) $id);
            if ($remove->diff($existing)->isNotEmpty()) {
                $validator->errors()->add('remove_photos', __('site.remove_photo'));
            }
            $total = $existing->count() - $remove->intersect($existing)->count()
                + count($this->file('photos', []) ?: []);
            if ($total > PortfolioItem::MAX_PHOTOS) {
                $validator->errors()->add('photos', __('site.max_photos'));
            }
            if ($total < 1) {
                $validator->errors()->add('photos', __('site.add_photos'));
            }
        });
    }
}
