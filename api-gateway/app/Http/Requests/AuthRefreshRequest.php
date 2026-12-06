<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AuthRefreshRequest extends FormRequest
{

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation()
    {
        if($this->has('device_type') && $this->device_type){
            $this->merge([
             'device_type' => strtolower($this->device_type),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'device_type' => 'required|in:web,mobile',
            'refresh_token' => [
                Rule::requiredIf(fn() => is_string($this->device_type) && $this->device_type === 'mobile'),
                'nullable',
                'filled',
                'string',
            ],
        ];
    }
}
