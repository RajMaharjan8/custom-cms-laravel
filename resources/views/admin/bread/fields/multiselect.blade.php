@php($choices = $field->option('choices', []))
@php($selected = (array) old($field->column_name, $value ?? []))
<x-admin.field :label="$field->label" :name="$field->column_name">
    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
        @forelse ($choices as $optionValue => $optionLabel)
            <label class="flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-700">
                <input type="checkbox" name="{{ $field->column_name }}[]" value="{{ $optionValue }}"
                       @checked(in_array((string) $optionValue, array_map('strval', $selected), true))
                       class="rounded border-wp-border text-wp-blue focus:ring-wp-blue">
                {{ $optionLabel }}
            </label>
        @empty
            <p class="text-sm text-gray-500">No options configured.</p>
        @endforelse
    </div>
</x-admin.field>
