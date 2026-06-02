<?php

namespace App\Bread\Fields;

use App\Models\BreadField;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Defines how a BREAD field type validates and persists its input.
 */
interface FieldContract
{
    /**
     * Validation rules for this field, keyed by request input name.
     *
     * @return array<string, mixed>
     */
    public function rules(BreadField $field): array;

    /**
     * Resolve the value to persist on the record from the request.
     */
    public function persistValue(BreadField $field, Request $request, Model $record): mixed;
}
