<?php

namespace App\Bread\Fields;

use App\Models\BreadField;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Multiple images chosen from the media library. The picker submits an ordered
 * array of media ids, stored as JSON — so the model column must cast to `array`.
 */
class ImagesField extends BaseField
{
    /**
     * @return array<string, mixed>
     */
    public function rules(BreadField $field): array
    {
        return [
            $field->column_name => [$this->presence($field), 'array'],
            "{$field->column_name}.*" => ['integer', Rule::exists('medias', 'id')],
        ];
    }

    public function persistValue(BreadField $field, Request $request, Model $record): mixed
    {
        $value = $request->input($field->column_name, []);

        return is_array($value) ? array_values($value) : [];
    }
}
