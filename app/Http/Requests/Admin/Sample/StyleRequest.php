<?php

namespace App\Http\Requests\Admin\Sample;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Styles, built from the column types of `styles`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class StyleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('style')?->id;

        return [
            'style_no' => ['required', 'string', 'max:191', Rule::unique('styles', 'style_no')->where('buyer_id', $this->input('buyer_id'))->ignore($id)],
            'buyer_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer'])],
            'buyer_brand_id' => ['nullable', 'integer', Rule::exists('buyer_brands', 'id')->where('buyer_id', $this->input('buyer_id'))],
            'season_id' => ['nullable', 'integer', 'exists:seasons,id'],
            'product_category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->whereIn('item_type', ['finished'])],
            'description' => ['nullable', 'string', 'max:191'],
            'gender' => ['nullable', Rule::in(array_keys(['men' => 'Men', 'women' => 'Women', 'boys' => 'Boys', 'girls' => 'Girls', 'unisex' => 'Unisex', 'kids' => 'Kids', 'baby' => 'Baby']))],
            'composition' => ['nullable', 'string', 'max:191'],
            'gsm' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'size_set_id' => ['nullable', 'integer', 'exists:size_sets,id'],
            'hs_code_id' => ['nullable', 'integer', 'exists:hs_codes,id'],
            'uom_id' => ['required', 'integer', 'exists:uoms,id'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'style_no' => 'Style No',
            'buyer_id' => 'Buyer',
            'buyer_brand_id' => 'Buyer Brand',
            'season_id' => 'Season',
            'product_category_id' => 'Product Category',
            'product_id' => 'Product',
            'description' => 'Description',
            'gender' => 'Gender',
            'composition' => 'Composition',
            'gsm' => 'Gsm',
            'size_set_id' => 'Size Set',
            'hs_code_id' => 'HS Code',
            'uom_id' => 'UOM',
            'image' => 'Image',
        ];
    }
}
