{{--
    Reference note shown in the BREAD builder. For no-code content types (no
    bound model) the builder creates the table and adds a column for each field
    automatically — additively; it never drops or retypes an existing column.
    The table below is just a reference for what gets created per field type.
--}}
<details class="rounded-md border border-wp-border bg-blue-50/60 text-sm text-wp-ink">
    <summary class="cursor-pointer px-4 py-3 font-semibold select-none">
        ⓘ What column each field type creates
    </summary>
    <div class="border-t border-wp-border px-4 py-3">
        <p class="mb-3 text-wp-muted">
            For a <strong>no-code content type</strong> (no model bound), the builder creates the table and a
            column for every field automatically when you save — and applies the right model cast. Adding a
            field only ever <strong>adds</strong> a column; removing a field leaves its column and data intact.
            This is what each type maps to:
        </p>

        <div class="overflow-hidden rounded border border-wp-border bg-white">
            <table class="min-w-full divide-y divide-wp-border-light">
                <thead class="bg-gray-50 text-left text-xs font-semibold tracking-wide text-wp-muted uppercase">
                    <tr>
                        <th class="px-3 py-2">Field type</th>
                        <th class="px-3 py-2">Migration column</th>
                        <th class="px-3 py-2">Model cast</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-wp-border-light font-mono text-xs">
                    <tr>
                        <td class="px-3 py-2">Text / Dropdown</td>
                        <td class="px-3 py-2">$table->string('col')->nullable();</td>
                        <td class="px-3 py-2 text-wp-muted">—</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2">Text area</td>
                        <td class="px-3 py-2">$table->text('col')->nullable();</td>
                        <td class="px-3 py-2 text-wp-muted">—</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2">Number</td>
                        <td class="px-3 py-2">$table->integer('col')->nullable();</td>
                        <td class="px-3 py-2 text-wp-muted">—</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2">Checkbox</td>
                        <td class="px-3 py-2">$table->boolean('col')->default(false);</td>
                        <td class="px-3 py-2">'col' => 'boolean'</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2">Date</td>
                        <td class="px-3 py-2">$table->date('col')->nullable();</td>
                        <td class="px-3 py-2">'col' => 'date'</td>
                    </tr>
                    <tr class="bg-amber-50">
                        <td class="px-3 py-2">Image (single)</td>
                        <td class="px-3 py-2">$table->unsignedBigInteger('col')->nullable();</td>
                        <td class="px-3 py-2 text-wp-muted">— (stores a media id)</td>
                    </tr>
                    <tr class="bg-amber-50">
                        <td class="px-3 py-2">Image gallery</td>
                        <td class="px-3 py-2">$table->json('col')->nullable();</td>
                        <td class="px-3 py-2">'col' => 'array'</td>
                    </tr>
                    <tr class="bg-amber-50">
                        <td class="px-3 py-2">Multi-select</td>
                        <td class="px-3 py-2">$table->json('col')->nullable();</td>
                        <td class="px-3 py-2">'col' => 'array'</td>
                    </tr>
                    <tr class="bg-amber-50">
                        <td class="px-3 py-2">Repeater</td>
                        <td class="px-3 py-2">$table->json('col')->nullable();</td>
                        <td class="px-3 py-2">'col' => 'array'</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <ul class="mt-3 list-inside list-disc space-y-1 text-xs text-wp-muted">
            <li><strong>Image</strong> stores only the chosen media's id (a plain integer pointing at <span class="font-mono">medias</span>), never the file. Resolve it with <span class="font-mono">\App\Models\Media::find($record->col)?->url</span> (returns <span class="font-mono">null</span> safely if that media was deleted).</li>
            <li><strong>Gallery, Multi-select, Repeater</strong> store JSON. The model <em>must</em> cast the column to <span class="font-mono">'array'</span> or saving/reading will break.</li>
            <li>The field's <strong>column name</strong> in the builder must exactly match the migration column.</li>
        </ul>
    </div>
</details>
