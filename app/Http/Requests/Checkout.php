<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class Checkout extends FormRequest
{
    public static function cities(): array
    {
        return json_decode(file_get_contents(resource_path('locations.json')), true);
    }

    public function rules(): array
    {
        $cities = self::cities();

        return [
            'customer' => 'required|string|max:120', 'email' => 'required|email|max:150', 'phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,15}$/D'],
            'address' => 'required|string|max:1000', 'city' => ['required', 'string', Rule::in(array_keys($cities))],
            'district' => ['required', 'string', Rule::in($cities[(string) $this->string('city')] ?? [])],
            'neighborhood' => 'required|string|max:150', 'postal' => 'required|digits:5', 'note' => 'nullable|string|max:500',
            'invoice' => 'required|in:Bireysel,Kurumsal', 'business' => 'exclude_unless:invoice,Kurumsal|required|string|max:150',
            'tax_office' => 'exclude_unless:invoice,Kurumsal|required|string|max:100', 'tax_no' => 'exclude_unless:invoice,Kurumsal|required|digits_between:10,11',
            'billing' => 'required_if:invoice,Kurumsal|nullable|string|max:1000', 'accepted' => 'accepted', 'checkout_id' => 'required|string|size:48',
        ];
    }
}
