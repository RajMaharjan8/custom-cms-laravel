<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class BreadRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Route-level permission middleware already gates this action.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize the permissions checkbox to a boolean before validation.
     */
    protected function prepareForValidation(): void
    {
        // Default to creating permissions when the checkbox is absent entirely;
        // honour an explicit "0" (unchecked) from the form.
        $this->merge([
            'use_permissions' => $this->has('use_permissions') ? $this->boolean('use_permissions') : true,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'name_plural' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('breads', 'slug')],
            'model' => [
                'required', 'string',
                fn (string $attribute, mixed $value, Closure $fail) => class_exists($value)
                    ? null
                    : $fail('The model class does not exist.'),
            ],
            'table_name' => [
                'required', 'string',
                fn (string $attribute, mixed $value, Closure $fail) => Schema::hasTable($value)
                    ? null
                    : $fail('That database table does not exist.'),
            ],
            'icon' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'use_permissions' => ['boolean'],
        ];
    }
}
