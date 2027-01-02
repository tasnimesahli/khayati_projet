<?php
namespace App\Http\Requests;
use App\Models\TailoringRequest;
use App\Support\Cities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTailoringRequestRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->isClient() ?? false; }
    public function rules(): array
    {
        $rules = [
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'city' => ['required', Rule::in(Cities::ALL)],
            'phone' => ['required', 'string', 'max:30'],
            'desired_date' => ['nullable', 'date', 'after_or_equal:today'],
            'garment_type' => ['required', Rule::in(TailoringRequest::GARMENT_TYPES)],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'inspiration_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'measurements' => ['nullable', 'array'],
            'measurements.notes' => ['nullable', 'string', 'max:1000'],
        ];
        foreach (TailoringRequest::MEASUREMENT_FIELDS as $field) {
            $rules['measurements.'.$field] = ['nullable', 'numeric', 'min:10', 'max:300'];
        }
        return $rules;
    }
}
