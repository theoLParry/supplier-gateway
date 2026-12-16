<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreApplicationRequest extends FormRequest
{
    /**
     * Access is handled by the "can:supplier" route group.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'company_reg_number' => ['required', 'string', 'regex:/^[A-Z0-9]{8}$/'],
            'insurance_expires_at' => ['required', 'date', 'after_or_equal:'.now()->addDays(30)->toDateString()],
            'statement' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'company_reg_number.regex' => 'The company registration number must be exactly 8 letters or digits.',
            'insurance_expires_at.after_or_equal' => 'Your insurance must be valid for at least 30 more days.',
        ];
    }

    /**
     * The validated input, typed for the SubmitApplication action.
     *
     * @return array{category_id: int, company_reg_number: string, insurance_expires_at: string, statement: string}
     */
    public function applicationData(): array
    {
        return [
            'category_id' => $this->integer('category_id'),
            'company_reg_number' => $this->string('company_reg_number')->toString(),
            'insurance_expires_at' => $this->date('insurance_expires_at')?->toDateString() ?? '',
            'statement' => $this->string('statement')->toString(),
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->company_reg_number)) {
            $this->merge(['company_reg_number' => strtoupper(trim($this->company_reg_number))]);
        }
    }
}
