<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class UpdateClientProfileRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->isClient() ?? false; }
    public function rules(): array
    {
        return [
            'name' => ['required','string','max:120'],
            'email' => ['required','email','max:255', Rule::unique('users','email')->ignore($this->user()->id)],
            'phone' => ['nullable','string','max:30'],
            'avatar' => ['nullable','image','mimes:jpg,jpeg,png,webp,gif','max:2048'],
            'address' => ['nullable','string','max:255'],
            'gender' => ['nullable', Rule::in(['female','male','other','prefer_not_say'])],
        ];
    }
}
