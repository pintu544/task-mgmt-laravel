<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Authorization is enforced separately via route middleware
     * (auth:sanctum + EnsureAdmin) and the TaskPolicy.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * All editable fields are optional ("sometimes"), but when present
     * they must satisfy the same constraints as on creation.
     *
     * `project_id` is intentionally `prohibited`: a task cannot be
     * reassigned to a different project through this endpoint. Moving a
     * task between projects is not part of the task update semantics in
     * the design.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'project_id' => ['prohibited'],
            'title' => ['sometimes', 'required', 'string', 'min:1', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['sometimes', 'required', 'string', 'in:LOW,MEDIUM,HIGH'],
            'due_date' => ['sometimes', 'required', 'date'],
            'assignee_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'user')),
            ],
        ];
    }
}
