<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->isMethod('PATCH')) {
        return [
            'category_id' => 'sometimes|required|exists:categories,id',
            'name' => 'sometimes|required|max:255',
            'description' => 'sometimes|nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
            'cost_price' => 'sometimes|nullable|numeric|min:0',
            'stock_quantity' => 'sometimes|required|integer|min:0',
            'image' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ];
    }

        return [
            'category_id'=>'required|exists:categories,id',
            'name'=>'required|max:255',
            'description'=>'nullable|string',
            'price'=>'numeric|required|min:0',
            'cost_price'=>'nullable|numeric|min:0',
            'stock_quantity'=>'required|integer|min:0',
            'image'=>'nullable|image|mimes:jpeg,png,jpg,webp|max:2048'
        ];
    }
}
