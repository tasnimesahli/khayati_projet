<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class UpdateTailorClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        $client = $this->route('tailorClient');
        return ($this->user()?->isTailor() ?? false) && $client && $client->tailor_id === $this->user()->id;
    }
    public function rules(): array
    {
        return [
            'name' => ['required','string','max:120'],
            'phone' => ['nullable','string','max:30'],
            'email' => ['nullable','email','max:255'],
            'city' => ['nullable','string','max:100'],
            'address' => ['nullable','string','max:255'],
            'gender' => ['nullable', Rule::in(['female','male','other','prefer_not_say'])],
            'shoulders' => ['nullable','string','max:50'],
            'chest' => ['nullable','string','max:50'],
            'waist' => ['nullable','string','max:50'],
            'hips' => ['nullable','string','max:50'],
            'sleeves' => ['nullable','string','max:50'],
            'neck' => ['nullable','string','max:50'],
            'total_length' => ['nullable','string','max:50'],
            'notes' => ['nullable','string','max:2000'],
        ];
    }
}
