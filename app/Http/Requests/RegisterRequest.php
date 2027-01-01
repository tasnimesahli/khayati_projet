<?php
namespace App\Http\Requests;
use App\Models\User;
use App\Support\Cities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
class RegisterRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        $tailor = $this->input('role') === User::ROLE_TAILOR;
        return [
            'role' => ['required', Rule::in([User::ROLE_CLIENT, User::ROLE_TAILOR])],
            'name' => ['nullable','string','max:120'],
            'first_name' => ['nullable','string','max:80'],
            'last_name' => ['nullable','string','max:80'],
            'email' => ['required','email','max:255','unique:users,email'],
            'phone' => ['nullable','string','max:30'],
            'password' => ['required','confirmed', Password::min(8)],
            'username' => [$tailor ? 'required' : 'nullable','string','min:3','max:50','regex:/^[A-Za-z0-9._-]+$/','unique:users,username'],
            'shop_name' => [$tailor ? 'required' : 'nullable','string','max:150'],
            'city' => [$tailor ? 'required' : 'nullable', Rule::in(Cities::ALL)],
            'specialty' => ['nullable','string','max:150'],
            'bio' => ['nullable','string','max:2000'],
            'address' => ['nullable','string','max:255'],
            'gender' => ['nullable', Rule::in(['female','male','other','prefer_not_say'])],
        ];
    }
}
