# Laravel Jetstream — Livewire Stack Reference

## Full CRUD Implementation Example

This is a complete, production-ready pattern for a Livewire CRUD page inside Jetstream.

---

### PHP Component: `app/Livewire/Products/ProductList.php`

```php
<?php

namespace App\Livewire\Products;

use App\Models\Product;
use Livewire\Component;
use Livewire\WithPagination;
use Laravel\Jetstream\InteractsWithBanner;

class ProductList extends Component
{
    use WithPagination, InteractsWithBanner;

    // Modal state
    public bool $showModal = false;
    public bool $confirmingDelete = false;
    public ?int $deletingId = null;

    // Form fields
    public ?int $editingId = null;
    public string $name = '';
    public string $description = '';
    public string $price = '';
    public bool $active = true;

    // Filters
    public string $search = '';

    protected function rules(): array
    {
        return [
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'price'       => 'required|numeric|min:0',
            'active'      => 'boolean',
        ];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'name', 'description', 'price']);
        $this->active = true;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $product = Product::findOrFail($id);
        $this->editingId    = $product->id;
        $this->name         = $product->name;
        $this->description  = $product->description ?? '';
        $this->price        = (string) $product->price;
        $this->active       = $product->active;
        $this->showModal    = true;
    }

    public function save(): void
    {
        $data = $this->validate();

        if ($this->editingId) {
            Product::findOrFail($this->editingId)->update($data);
            $this->banner('Product updated successfully.');
        } else {
            Product::create($data);
            $this->banner('Product created successfully.');
        }

        $this->showModal = false;
        $this->reset(['editingId', 'name', 'description', 'price']);
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId       = $id;
        $this->confirmingDelete = true;
    }

    public function delete(): void
    {
        Product::findOrFail($this->deletingId)->delete();
        $this->confirmingDelete = false;
        $this->deletingId       = null;
        $this->dangerBanner('Product deleted.');
    }

    public function render()
    {
        return view('livewire.products.product-list', [
            'products' => Product::query()
                ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
                ->latest()
                ->paginate(15),
        ]);
    }
}
```

---

### Blade View: `resources/views/livewire/products/product-list.blade.php`

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Products') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Toolbar --}}
            <div class="flex items-center justify-between">
                <x-text-input
                    wire:model.live.debounce.300ms="search"
                    type="search"
                    placeholder="Search products..."
                    class="w-64"
                />
                <x-primary-button wire:click="openCreate">
                    + New Product
                </x-primary-button>
            </div>

            {{-- Table --}}
            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($products as $product)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900">{{ $product->name }}</div>
                                    @if($product->description)
                                    <div class="text-xs text-gray-500 mt-0.5">{{ Str::limit($product->description, 60) }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    R$ {{ number_format($product->price, 2, ',', '.') }}
                                </td>
                                <td class="px-6 py-4">
                                    @if($product->active)
                                        <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Active</span>
                                    @else
                                        <span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-500">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right text-sm space-x-2">
                                    <x-secondary-button wire:click="openEdit({{ $product->id }})">
                                        Edit
                                    </x-secondary-button>
                                    <x-danger-button wire:click="confirmDelete({{ $product->id }})">
                                        Delete
                                    </x-danger-button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-sm text-gray-400">
                                    No products found.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($products->hasPages())
                <div class="px-6 py-4 border-t border-gray-100">
                    {{ $products->links() }}
                </div>
                @endif
            </div>

        </div>
    </div>

    {{-- Create / Edit Modal --}}
    <x-dialog-modal wire:model="showModal">
        <x-slot name="title">
            {{ $editingId ? 'Edit Product' : 'New Product' }}
        </x-slot>
        <x-slot name="content">
            <div class="space-y-4">
                <div>
                    <x-label for="name" value="Name" />
                    <x-text-input id="name" type="text" class="mt-1 block w-full"
                        wire:model.defer="name" autofocus />
                    <x-input-error for="name" class="mt-1" />
                </div>
                <div>
                    <x-label for="description" value="Description" />
                    <textarea id="description" rows="3"
                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 text-sm"
                        wire:model.defer="description"></textarea>
                    <x-input-error for="description" class="mt-1" />
                </div>
                <div>
                    <x-label for="price" value="Price (R$)" />
                    <x-text-input id="price" type="number" step="0.01" class="mt-1 block w-full"
                        wire:model.defer="price" />
                    <x-input-error for="price" class="mt-1" />
                </div>
                <div class="flex items-center gap-2">
                    <input type="checkbox" id="active" wire:model.defer="active"
                        class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" />
                    <x-label for="active" value="Active" />
                </div>
            </div>
        </x-slot>
        <x-slot name="footer">
            <x-secondary-button wire:click="$set('showModal', false)">
                Cancel
            </x-secondary-button>
            <x-primary-button class="ml-2" wire:click="save" wire:loading.attr="disabled">
                <span wire:loading.remove>Save</span>
                <span wire:loading>Saving...</span>
            </x-primary-button>
        </x-slot>
    </x-dialog-modal>

    {{-- Delete Confirmation Modal --}}
    <x-confirmation-modal wire:model="confirmingDelete">
        <x-slot name="title">Delete Product</x-slot>
        <x-slot name="content">
            Are you sure you want to delete this product? This action cannot be undone.
        </x-slot>
        <x-slot name="footer">
            <x-secondary-button wire:click="$set('confirmingDelete', false)">
                Cancel
            </x-secondary-button>
            <x-danger-button class="ml-2" wire:click="delete" wire:loading.attr="disabled">
                Delete
            </x-danger-button>
        </x-slot>
    </x-confirmation-modal>

</x-app-layout>
```

---

### Route Registration: `routes/web.php`

```php
use App\Livewire\Products\ProductList;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/products', ProductList::class)->name('products.index');
});
```

### Navigation Link: `resources/views/navigation-menu.blade.php`

Add inside the `<div class="hidden space-x-8 sm:-my-px sm:ml-10 sm:flex">` block:

```blade
<x-nav-link href="{{ route('products.index') }}" :active="request()->routeIs('products.*')">
    {{ __('Products') }}
</x-nav-link>
```

---

## Component Customization

After publishing with `php artisan vendor:publish --tag=jetstream-views`, components live in
`resources/views/components/`. You can freely edit them:

- `primary-button.blade.php` — change color from `indigo` to your brand color
- `text-input.blade.php` — add global ring/border styles
- `modal.blade.php` — change max-width, backdrop blur, animations

## Livewire v3 Notes

Jetstream supports Livewire v3 (Laravel 10+). Key differences:

- `wire:model` is lazy by default; use `wire:model.live` for real-time
- Use `wire:model.defer` → just `wire:model` (deferred is the default now)
- `$this->emit()` → `$this->dispatch()`
- Component namespace: `App\Livewire\` (was `App\Http\Livewire\`)
