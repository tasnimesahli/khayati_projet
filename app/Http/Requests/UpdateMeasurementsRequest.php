<?php
namespace App\Http\Requests;
use App\Models\Measurement;
use Illuminate\Foundation\Http\FormRequest;
class UpdateMeasurementsRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->isClient() ?? false; }
    public function rules(): array
    {
        $rules = ['notes' => ['nullable','string','max:1000']];
        foreach (Measurement::FIELDS as $field) {
            $rules[$field] = ['nullable','numeric','min:10','max:300'];
        }
        return $rules;
    }
}
