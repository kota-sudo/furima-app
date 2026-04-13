<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:100'],
            'postal_code'    => ['required', 'regex:/^\d{3}-?\d{4}$/'],
            'prefecture'     => ['required', 'string', 'max:10'],
            'address'        => ['required', 'string', 'max:200'],
            'address2'       => ['nullable', 'string', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return [
            'recipient_name' => 'お名前',
            'postal_code'    => '郵便番号',
            'prefecture'     => '都道府県',
            'address'        => '住所',
        ];
    }
}
