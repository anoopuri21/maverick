<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CareerApplicationRequest extends FormRequest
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
            'position_id' => 'required|integer|exists:open_positions,id',
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'phone' => 'nullable|string|max:30',
            'linkedin' => 'nullable|url|max:255',
            'message' => 'nullable|string|max:5000',
            'resume' => 'required|file|mimes:pdf,doc,docx|extensions:pdf,doc,docx|max:5120',
            'website' => 'nullable|string|max:100', // honeypot
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'resume.required' => 'Please attach your resume.',
            'resume.mimes' => 'Please upload your resume in PDF, DOC or DOCX format.',
            'resume.extensions' => 'Please upload your resume in PDF, DOC or DOCX format.',
            'resume.max' => 'Your resume must not be larger than 5 MB.',
            'position_id.exists' => 'Please select an open position.',
        ];
    }
}
