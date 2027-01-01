<?php
namespace App\Http\Requests;
use App\Support\Cities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }
    public function rules(): array
    {
        $user = $this->user();
        return [
            'name' => ['required','string','max:120'],
            'email' => ['required','email','max:255', Rule::unique('users','email')->ignore($user->id)],
            'phone' => ['nullable','string','max:30'],
            'avatar' => ['nullable','image','mimes:jpg,jpeg,png,webp,gif','max:2048'],
            'shop_name' => [$user->isTailor() ? 'required' : 'nullable','string','max:150'],
            'city' => [$user->isTailor() ? 'required' : 'nullable', Rule::in(Cities::ALL)],
            'specialty' => ['nullable','string','max:150'],
            'bio' => ['nullable','string','max:2000'],
            'address' => ['nullable','string','max:255'],
            'gender' => ['nullable', Rule::in(['female','male','other','prefer_not_say'])],
        ];
    }
}
