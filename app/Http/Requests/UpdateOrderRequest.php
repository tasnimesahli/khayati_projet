<?php
namespace App\Http\Requests;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');
        return ($this->user()?->isTailor() ?? false) && $order && $order->tailor_id === $this->user()->id;
    }
    protected function prepareForValidation(): void
    {
        foreach (['price','advance_payment'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $this->merge([$field => str_replace(',', '.', trim($this->input($field)))]);
            }
        }
    }
    public function rules(): array
    {
        return [
            'tailor_client_id' => ['required','integer', Rule::exists('tailor_clients','id')->where('tailor_id', $this->user()->id)],
            'clothing_type' => ['required','string','max:150'],
            'description' => ['nullable','string','max:5000'],
            'client_comment' => ['nullable','string','max:2000'],
            'status' => ['required', Rule::in(Order::STATUSES)],
            'price' => ['required','numeric','min:0','max:99999999.99'],
            'advance_payment' => ['required','numeric','min:0','lte:price'],
            'delivery_date' => ['nullable','date'],
        ];
    }
}
