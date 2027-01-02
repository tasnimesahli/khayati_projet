<?php
namespace App\Http\Requests;
use App\Support\Cities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('highlights'))) {
            $this->merge(['highlights' => collect(explode(',', $this->input('highlights')))
                ->map(fn ($h) => trim($h))->filter()->take(8)->values()->all()]);
        }
    }
    public function rules(): array
    {
        $user = $this->user();
        return [
            'name' => ['nullable','string','max:120'],
            'first_name' => ['nullable','string','max:80'],
            'last_name' => ['nullable','string','max:80'],
            'username' => ['nullable','string','min:3','max:50','regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users','username')->ignore($user->id)],
            'email' => ['required','email','max:255', Rule::unique('users','email')->ignore($user->id)],
            'phone' => ['nullable','string','max:30'],
            'city' => ['nullable', Rule::in(Cities::ALL)],
            'avatar' => ['nullable','image','mimes:jpg,jpeg,png,webp,gif','max:2048'],
            'shop_name' => [$user->isTailor() ? 'required' : 'nullable','string','max:150'],
            'specialty' => ['nullable','string','max:150'],
            'bio' => ['nullable','string','max:2000'],
            'address' => ['nullable','string','max:255'],
            'highlights' => ['nullable','array','max:8'],
            'highlights.*' => ['string','max:40'],
            'gender' => ['nullable', Rule::in(['female','male','other','prefer_not_say'])],
        ];
    }
}
