<?php

use App\Models\Permission;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    /**
     * Permissions matching the search, grouped by their resource.
     */
    #[Computed]
    public function groups()
    {
        return Permission::withCount('roles')
            ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('name')
            ->get()
            ->groupBy('group')
            ->sortKeys();
    }
};
?>

<div>
    <div class="mb-4 flex items-center gap-3">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search permissions…"
               class="w-full rounded border border-wp-border px-3 py-2 text-sm shadow-sm focus:border-wp-blue focus:ring-1 focus:ring-wp-blue focus:outline-none sm:max-w-xs">
        <span wire:loading wire:target="search" class="text-sm text-wp-muted">Searching…</span>
    </div>

    <div class="flex flex-col gap-6">
        @forelse ($this->groups as $group => $permissions)
            <div wire:key="group-{{ $group }}" class="overflow-hidden rounded-md border border-wp-border bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-wp-border bg-gray-50 px-4 py-2.5">
                    <h2 class="text-xs font-semibold tracking-wide text-wp-muted uppercase">{{ ucfirst($group) }}</h2>
                    <span class="text-xs text-wp-muted">{{ $permissions->count() }} permission(s)</span>
                </div>
                <table class="min-w-full divide-y divide-wp-border-light text-sm">
                    <tbody class="divide-y divide-wp-border-light">
                        @foreach ($permissions as $permission)
                            <tr wire:key="permission-{{ $permission->id }}" class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium text-wp-ink">{{ $permission->name }}</td>
                                <td class="px-4 py-3 text-wp-muted">{{ $permission->roles_count }} role(s)</td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-3 text-sm font-medium">
                                        @can('view_permissions')
                                            <a href="{{ route('admin.permissions.show', $permission) }}" class="text-wp-muted hover:text-wp-ink">View</a>
                                        @endcan
                                        @can('edit_permissions')
                                            <a href="{{ route('admin.permissions.edit', $permission) }}" class="text-wp-blue hover:text-wp-blue-hover">Edit</a>
                                        @endcan
                                        @can('delete_permissions')
                                            <form method="POST" action="{{ route('admin.permissions.destroy', $permission) }}"
                                                  onsubmit="return confirm('Delete this permission?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-500">Delete</button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <div class="rounded-md border border-wp-border bg-white p-10 text-center text-wp-muted">
                {{ $search !== '' ? 'No permissions match your search.' : 'No permissions yet.' }}
            </div>
        @endforelse
    </div>
</div>
