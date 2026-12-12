<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Ownership is re-checked against TaskPolicy in the controller;
        // here we only require an authenticated user.
        return $this->user() !== null;
    }

    /**
     * Partial-update friendly: PUT must supply the required fields like the
     * web update; PATCH may send any subset. Validated values from either
     * route reuse the exact web rules.
     */
    public function rules(): array
    {
        $required = $this->isMethod('PUT');

        return [
            'title' => [$required ? 'required' : 'sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => [$required ? 'required' : 'sometimes', 'in:pending,in_progress,completed'],
            'priority' => [$required ? 'required' : 'sometimes', 'in:low,medium,high'],
            'due_date' => ['nullable', 'date'],
        ];
    }
}
