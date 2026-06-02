<?php

namespace App\Bread\Fields;

use App\Models\BreadField;

/**
 * A single-line text input.
 */
class TextField extends BaseField
{
    /**
     * @return array<string, mixed>
     */
    public function rules(BreadField $field): array
    {
        return [$field->column_name => [$this->presence($field), 'string', 'max:255']];
    }
}
