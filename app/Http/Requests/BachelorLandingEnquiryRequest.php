<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BachelorLandingEnquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'phone' => 'required|string|max:30',
            'programme' => [
                'required',
                'string',
                Rule::in([
                    'BBA (Rushford)',
                    'BSc (GAU)',
                    'BA Global Business (UWS listing)',
                    'Top-up route',
                    'Help me choose',
                ]),
            ],
            'country' => [
                'required',
                'string',
                Rule::in([
                    'United Arab Emirates',
                    'Saudi Arabia',
                    'Qatar',
                    'Oman',
                    'Kuwait',
                    'Bahrain',
                    'Other / outside the GCC',
                ]),
            ],
            'qualification' => [
                'nullable',
                'string',
                Rule::in([
                    'High school / secondary',
                    'Diploma',
                    'HND',
                    'Bachelor’s degree',
                    'University credits',
                    'Other',
                ]),
            ],
            'website' => 'nullable|string|max:100',
            'g-recaptcha-response' => 'nullable|string|max:5000',
        ];
    }
}
