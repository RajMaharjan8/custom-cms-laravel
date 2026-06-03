@php($context = $record->exists ? 'edit' : 'add')

<div class="flex flex-col gap-5">
    @foreach ($bread->fieldsFor($context) as $field)
        @include($field->type->formView(), [
            'field' => $field,
            'value' => $field->handler()->formValue($field, $record),
        ])
    @endforeach

    <div class="flex gap-3 pt-2">
        <x-admin.button type="submit">Save</x-admin.button>
        <x-admin.button variant="secondary" :href="route('admin.bread.index', $bread)">Cancel</x-admin.button>
    </div>
</div>
