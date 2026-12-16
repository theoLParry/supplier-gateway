<?php

namespace App\Http\Requests;

use App\Enums\ApplicationStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideApplicationRequest extends FormRequest
{
    /**
     * Access is handled by the "can:operator" route group.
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
            'decision' => ['required', Rule::in([ApplicationStatus::Approved->value, ApplicationStatus::Rejected->value])],
            'reason' => ['nullable', 'required_if:decision,'.ApplicationStatus::Rejected->value, 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required_if' => 'Please give a reason for the rejection.',
        ];
    }

    public function decision(): ApplicationStatus
    {
        return ApplicationStatus::from($this->string('decision')->toString());
    }

    /**
     * The rejection reason; always null for an approval.
     */
    public function reason(): ?string
    {
        return $this->decision() === ApplicationStatus::Rejected
            ? $this->string('reason')->trim()->toString()
            : null;
    }
}
