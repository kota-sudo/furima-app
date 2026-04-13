<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->id === $this->route('item')->user_id;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
            'price' => ['required', 'integer', 'min:1', 'max:9999999'],
            'category_id' => ['required', 'exists:categories,id'],
            'condition' => ['required', 'string'],
            'shipping_fee_burden' => ['required', 'string'],
            'shipping_area' => ['nullable', 'string', 'max:100'],
            'shipping_days' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'sub_images.*' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'is_draft' => ['boolean'],
            'tags' => ['nullable', 'string', 'max:500'],
            'stock_quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
            'auto_discount_days' => ['nullable', 'integer', 'min:1', 'max:90'],
            'auto_discount_percent' => ['nullable', 'integer', 'min:1', 'max:50'],
            'sale_price'    => ['nullable', 'integer', 'min:1', 'max:9999999'],
            'sale_start_at' => ['nullable', 'date'],
            'sale_end_at'   => ['nullable', 'date', 'after_or_equal:sale_start_at'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => '商品名',
            'description' => '商品説明',
            'price' => '価格',
            'category_id' => 'カテゴリ',
            'condition' => '商品の状態',
            'shipping_fee_burden' => '送料の負担',
            'image' => 'メイン画像',
            'sub_images.*' => 'サブ画像',
        ];
    }
}
