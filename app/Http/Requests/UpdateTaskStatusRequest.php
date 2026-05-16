<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Authorization (admin OR member-on-own-task) is enforced by the
     * TaskPolicy in the controller. Member-specific overdue rejection
     * (Requirement 6.2 / 6.3) is also enforced at the controller layer
     * because it depends on the persisted task state, not just the
     * request body.
     *
     * Note: OVERDUE is intentionally excluded from the allowed values.
     * Only the Django sweep may set status='OVERDUE' (Requirement 7.1,
     * 7.5; Property 6).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:TODO,IN_PROGRESS,DONE'],
        ];
    }
}
