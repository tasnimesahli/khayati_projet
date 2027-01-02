<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class LinkTailorClientRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->isTailor() ?? false; }
    public function rules(): array
    {
        return [
            'email' => ['required','email','max:255'],
            'confirm_link' => ['accepted'],
        ];
    }
}
