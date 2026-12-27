<?php

namespace App\Http\Requests;

use App\Support\ResumeFile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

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
            // Content and filename checks are performed together below. This
            // avoids accepting a PDF named .docx (or vice versa), while still
            // supporting DOCX files whose detected MIME is application/zip.
            'resume' => 'required|file|max:5120',
            'website' => 'nullable|string|max:100', // honeypot
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $resume = $this->file('resume');
            if (! $resume instanceof UploadedFile) {
                return;
            }

            if (! $resume->isValid()) {
                $validator->errors()->add('resume', $this->messages()['resume.upload']);

                return;
            }

            if ($validator->errors()->has('resume')) {
                return;
            }

            $extension = strtolower((string) $resume->getClientOriginalExtension());
            $detected = ResumeFile::detect($resume);

            if (! ResumeFile::isAllowedExtension($extension)) {
                $validator->errors()->add('resume', $this->messages()['resume.extensions']);

                return;
            }

            if ($detected === null || $detected !== $extension) {
                $validator->errors()->add('resume', $this->messages()['resume.mimes']);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'resume.required' => 'Please attach your resume.',
            'resume.upload' => 'The resume upload failed. Please try again.',
            'resume.mimes' => 'Please upload your resume in PDF, DOC or DOCX format.',
            'resume.extensions' => 'Please upload your resume in PDF, DOC or DOCX format.',
            'resume.max' => 'Your resume must not be larger than 5 MB.',
            'position_id.exists' => 'Please select an open position.',
        ];
    }
}
