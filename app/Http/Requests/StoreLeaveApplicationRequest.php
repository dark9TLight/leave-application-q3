<?php

namespace App\Http\Requests;

use App\Models\LeaveApplication;
use App\Models\LeaveType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLeaveApplicationRequest extends FormRequest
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
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'application_date' => ['required', 'date'],
            'other_leave_description' => ['nullable', 'string', 'max:255'],
            'employee_signed_at' => ['nullable', 'date'],
            'remarks_comments' => ['nullable', 'string', 'max:2000'],

            'details' => ['required', 'array', 'min:1'],
            'details.*.leave_start_date' => ['required', 'date'],
            'details.*.leave_end_date' => ['required', 'date'],
            'details.*.number_of_days_taken' => ['required', 'numeric', 'min:0.5', 'max:365'],
            'details.*.reason_for_application' => ['required', 'string', 'max:1000'],

            'approver_employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'approval_decision' => ['required', Rule::in(array_keys(LeaveApplication::STATUSES))],
            'decision_date' => ['nullable', 'date', 'required_if:approval_decision,approved,rejected'],
            'approval_comments' => ['nullable', 'string', 'max:2000'],

            'supporting_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $leaveType = LeaveType::find($this->integer('leave_type_id'));
            $existingApplication = $this->route('leave_application');
            $hasExistingDocument = $existingApplication?->supportingDocuments()->exists() ?? false;

            if ($leaveType?->code === 'OTHER' && blank($this->input('other_leave_description'))) {
                $validator->errors()->add('other_leave_description', 'Please describe the other leave type.');
            }

            if ($leaveType?->requires_document && ! $this->hasFile('supporting_document') && ! $hasExistingDocument) {
                $validator->errors()->add('supporting_document', 'A supporting document is required for this leave type.');
            }

            if ($this->filled('approver_employee_id') && $this->integer('employee_id') === $this->integer('approver_employee_id')) {
                $validator->errors()->add('approver_employee_id', 'The applicant cannot approve their own leave.');
            }

            foreach ($this->input('details', []) as $index => $detail) {
                $start = $detail['leave_start_date'] ?? null;
                $end = $detail['leave_end_date'] ?? null;

                if ($start && $end && strtotime($end) < strtotime($start)) {
                    $row = $index + 1;
                    $validator->errors()->add("details.$index.leave_end_date", "Row $row end date must be after or equal to the start date.");
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'details.required' => 'At least one leave date row is required.',
            'details.*.number_of_days_taken.min' => 'Each leave row must be at least half a day.',
            'decision_date.required_if' => 'Decision date is required when the application is approved or not approved.',
            'supporting_document.max' => 'The supporting document must not exceed 5 MB.',
        ];
    }
}
