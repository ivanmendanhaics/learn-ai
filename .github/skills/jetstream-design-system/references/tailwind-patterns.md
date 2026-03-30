# Tailwind CSS Patterns for Jetstream

## Config Setup

`tailwind.config.js` (Jetstream default, Vite):

```js
import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/laravel/jetstream/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            // Add your brand colors:
            colors: {
                brand: {
                    50:  '#eef2ff',
                    500: '#6366f1',
                    600: '#4f46e5',
                    700: '#4338ca',
                },
            },
        },
    },
    plugins: [forms, typography],
};
```

---

## Common UI Patterns

### Page Header with Action Button

```blade
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Products</h1>
        <p class="text-sm text-gray-500 mt-1">Manage your product catalog</p>
    </div>
    <x-primary-button wire:click="openCreate">
        + New Product
    </x-primary-button>
</div>
```

### Stats Cards

```blade
<div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
        <div class="text-sm font-medium text-gray-500">Total Products</div>
        <div class="text-3xl font-bold text-gray-900 mt-1">{{ $totalProducts }}</div>
        <div class="text-xs text-green-600 mt-2">↑ 12% this month</div>
    </div>
    {{-- repeat for other stats --}}
</div>
```

### Empty State

```blade
<div class="text-center py-16">
    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
            d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
    </svg>
    <h3 class="mt-4 text-sm font-medium text-gray-900">No products yet</h3>
    <p class="mt-1 text-sm text-gray-500">Get started by creating your first product.</p>
    <div class="mt-6">
        <x-primary-button wire:click="openCreate">+ New Product</x-primary-button>
    </div>
</div>
```

### Loading Overlay

```blade
<div wire:loading class="fixed inset-0 bg-white bg-opacity-60 flex items-center justify-center z-50">
    <svg class="animate-spin h-8 w-8 text-indigo-600" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
    </svg>
</div>
```

### Inline Alert / Flash

```blade
@if(session('status'))
<div class="rounded-md bg-green-50 border border-green-200 p-4 mb-4">
    <p class="text-sm text-green-800">{{ session('status') }}</p>
</div>
@endif

@if(session('error'))
<div class="rounded-md bg-red-50 border border-red-200 p-4 mb-4">
    <p class="text-sm text-red-800">{{ session('error') }}</p>
</div>
@endif
```

### Search Input with Icon

```blade
<div class="relative">
    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
        <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
        </svg>
    </div>
    <x-text-input wire:model.live.debounce.300ms="search"
        type="search" placeholder="Search..."
        class="pl-10 w-72" />
</div>
```

### Two-Column Form Layout (without x-form-section)

```blade
<div class="bg-white shadow-sm rounded-lg">
    <div class="px-6 py-4 border-b border-gray-100">
        <h3 class="text-base font-semibold text-gray-900">Section Title</h3>
        <p class="text-sm text-gray-500 mt-0.5">Section description.</p>
    </div>
    <div class="px-6 py-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div>
                <x-label for="field1" value="Field 1" />
                <x-text-input id="field1" type="text" class="mt-1 block w-full"
                    wire:model.defer="field1" />
                <x-input-error for="field1" class="mt-1" />
            </div>
            <div>
                <x-label for="field2" value="Field 2" />
                <x-text-input id="field2" type="text" class="mt-1 block w-full"
                    wire:model.defer="field2" />
                <x-input-error for="field2" class="mt-1" />
            </div>
        </div>
        <div class="flex justify-end mt-6 pt-4 border-t border-gray-100">
            <x-primary-button wire:click="save">Save Changes</x-primary-button>
        </div>
    </div>
</div>
```

### Pagination Styling (Tailwind)

Jetstream uses Laravel's Tailwind pagination preset. In `AppServiceProvider`:

```php
use Illuminate\Pagination\Paginator;

public function boot(): void
{
    Paginator::useTailwind();
}
```

### Dark Mode Toggle (optional)

Add to `tailwind.config.js`: `darkMode: 'class'`

Toggle from Alpine:

```blade
<button @click="$store.darkMode.toggle()"
    class="text-gray-500 dark:text-gray-400 hover:text-gray-700">
    <svg .../>
</button>
```

---

## Responsive Breakpoints (Tailwind)

| Prefix | Min width | Usage                  |
|--------|-----------|------------------------|
| `sm:`  | 640px     | Tablets                |
| `md:`  | 768px     | Small laptops          |
| `lg:`  | 1024px    | Laptops                |
| `xl:`  | 1280px    | Desktops               |
| `2xl:` | 1536px    | Large screens          |

Jetstream uses a **mobile-first** approach. The base classes apply to mobile; responsive prefixes
override upwards.
