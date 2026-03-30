---
name: jetstream-design-system
description: >
  Use this skill whenever the user wants to build UI, pages, components, forms, modals, tables,
  dashboards, or any frontend interface in a Laravel application that uses Jetstream, Livewire,
  Inertia.js, or Tailwind CSS. Trigger this skill for tasks like: creating Blade views with
  Jetstream components, building Livewire CRUD screens, customizing the AppLayout, adding navigation
  links, creating modals, designing profile panels, styling with Tailwind inside Jetstream, or any
  request involving x-jet-* or Jetstream Vue components. Also use when the user mentions "design
  system", "componentes Jetstream", "tela com Livewire", "layout do Jetstream", "CRUD com Jetstream",
  or anything related to building visual screens inside a Laravel + Jetstream application.
---

# Laravel Jetstream — Design System Skill

Laravel Jetstream ships with a built-in design system built on **Tailwind CSS**, using either
**Livewire (Blade)** or **Inertia.js (Vue)** as the frontend stack. This skill guides you in using
and customizing that design system to build consistent, polished UIs.

## 1 — Quick Stack Reference

| Stack     | Layout file                                  | Pages dir                        |
|-----------|----------------------------------------------|----------------------------------|
| Livewire  | `resources/views/layouts/app.blade.php`      | `resources/views/`               |
| Inertia   | `resources/js/Layouts/AppLayout.vue`         | `resources/js/Pages/`            |

To decide which references to load, **first ask the user which stack they are using** if it is not
clear from context. Then load the relevant reference file:

- Livewire stack → read `references/livewire.md`
- Inertia stack  → read `references/inertia.md`
- Tailwind patterns (both stacks) → read `references/tailwind-patterns.md`

---

## 2 — Design System Overview

### Core Design Tokens (Tailwind defaults used by Jetstream)

| Token       | Default classes used                                  |
|-------------|-------------------------------------------------------|
| Font        | `font-sans antialiased`                               |
| Background  | `bg-gray-100` (app), `bg-white` (cards/panels)        |
| Borders     | `border border-gray-200`, `rounded-md`, `shadow-sm`   |
| Text        | `text-gray-800` (headings), `text-gray-600` (body)    |
| Accent      | `text-indigo-600`, `bg-indigo-600` (primary actions)  |
| Danger      | `bg-red-600` (destructive actions)                    |

### Page Shell Pattern (Livewire)

Every authenticated page wraps content inside `<x-app-layout>`:

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('My Page') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
                {{-- content here --}}
            </div>
        </div>
    </div>
</x-app-layout>
```

---

## 3 — Core Blade Components (Livewire Stack)

Publish with: `php artisan vendor:publish --tag=jetstream-views`

| Component              | Tag                        | Purpose                            |
|------------------------|----------------------------|------------------------------------|
| Primary Button         | `<x-primary-button>`       | Main CTA                           |
| Secondary Button       | `<x-secondary-button>`     | Cancel / alternative action        |
| Danger Button          | `<x-danger-button>`        | Destructive action (delete)        |
| Text Input             | `<x-text-input>`           | Standard text field                |
| Input Label            | `<x-label>`                | Field label                        |
| Input Error            | `<x-input-error :messages>`| Validation error display           |
| Form Section           | `<x-form-section>`         | Two-column form layout with title  |
| Action Section         | `<x-action-section>`       | Display-only info section          |
| Section Border         | `<x-section-border>`       | Horizontal divider between panels  |
| Dialog Modal           | `<x-dialog-modal>`         | General-purpose modal              |
| Confirmation Modal     | `<x-confirmation-modal>`   | Destructive-action modal           |
| Banner                 | `<x-banner>`               | App-wide notification              |
| Nav Link               | `<x-nav-link>`             | Sidebar / topbar navigation link   |
| Responsive Nav Link    | `<x-responsive-nav-link>`  | Mobile menu navigation link        |
| Dropdown               | `<x-dropdown>`             | Dropdown menu wrapper              |
| Dropdown Link          | `<x-dropdown-link>`        | Item inside a dropdown             |

> **Note on naming:** Jetstream v2+ dropped the `x-jet-*` prefix. Components are now simply
> `x-primary-button`, `x-text-input`, etc. Older code may still use `x-jet-button`, `x-jet-input`.

---

## 4 — Key Patterns

### Form with Validation

```blade
<x-form-section submit="save">
    <x-slot name="title">Profile Information</x-slot>
    <x-slot name="description">Update your name and email.</x-slot>
    <x-slot name="form">
        <div class="col-span-6 sm:col-span-4">
            <x-label for="name" value="{{ __('Name') }}" />
            <x-text-input id="name" type="text" class="mt-1 block w-full"
                wire:model.defer="state.name" />
            <x-input-error for="name" class="mt-2" />
        </div>
    </x-slot>
    <x-slot name="actions">
        <x-secondary-button wire:click="cancel">Cancel</x-secondary-button>
        <x-primary-button class="ml-2">Save</x-primary-button>
    </x-slot>
</x-form-section>
```

### Dialog Modal

```blade
<x-dialog-modal wire:model="showingModal">
    <x-slot name="title">Create Record</x-slot>
    <x-slot name="content">
        {{-- form fields --}}
    </x-slot>
    <x-slot name="footer">
        <x-secondary-button wire:click="$set('showingModal', false)">
            Cancel
        </x-secondary-button>
        <x-primary-button class="ml-2" wire:click="save" wire:loading.attr="disabled">
            Save
        </x-primary-button>
    </x-slot>
</x-dialog-modal>
```

### Confirmation Modal (Destructive)

```blade
<x-confirmation-modal wire:model="confirmingDelete">
    <x-slot name="title">Delete Item</x-slot>
    <x-slot name="content">Are you sure? This cannot be undone.</x-slot>
    <x-slot name="footer">
        <x-secondary-button wire:click="$toggle('confirmingDelete')">
            Cancel
        </x-secondary-button>
        <x-danger-button class="ml-2" wire:click="delete" wire:loading.attr="disabled">
            Delete
        </x-danger-button>
    </x-slot>
</x-confirmation-modal>
```

### Banner Notification (Livewire)

In your Livewire component PHP class:

```php
use Laravel\Jetstream\InteractsWithBanner;

class MyComponent extends Component
{
    use InteractsWithBanner;

    public function save()
    {
        // ...
        $this->banner('Saved successfully!');
        // or: $this->dangerBanner('Something went wrong.');
    }
}
```

### Navigation Link

```blade
{{-- In resources/views/navigation-menu.blade.php --}}
<x-nav-link href="{{ route('products.index') }}" :active="request()->routeIs('products.*')">
    {{ __('Products') }}
</x-nav-link>
```

---

## 5 — Common Layout Patterns

### Dashboard Card Grid

```blade
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    @foreach($items as $item)
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <h3 class="text-lg font-semibold text-gray-800">{{ $item->name }}</h3>
        <p class="text-gray-500 mt-1 text-sm">{{ $item->description }}</p>
    </div>
    @endforeach
</div>
```

### Data Table

```blade
<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @foreach($records as $record)
            <tr>
                <td class="px-6 py-4 text-sm text-gray-900">{{ $record->name }}</td>
                <td class="px-6 py-4">
                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Active</span>
                </td>
                <td class="px-6 py-4 text-right text-sm">
                    <x-secondary-button wire:click="edit({{ $record->id }})">Edit</x-secondary-button>
                    <x-danger-button class="ml-2" wire:click="confirmDelete({{ $record->id }})">Delete</x-danger-button>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
```

### Status Badge Variants

```blade
{{-- Green = active/success --}}
<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Active</span>

{{-- Yellow = pending/warning --}}
<span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">Pending</span>

{{-- Red = error/inactive --}}
<span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">Inactive</span>

{{-- Gray = neutral/draft --}}
<span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800">Draft</span>
```

---

## 6 — Artisan Commands Cheatsheet

```bash
# Install Jetstream
composer require laravel/jetstream
php artisan jetstream:install livewire       # or inertia
php artisan jetstream:install livewire --teams

# Publish Jetstream Blade components (Livewire)
php artisan vendor:publish --tag=jetstream-views

# Create a Livewire component
php artisan make:livewire ProductList
php artisan make:livewire Products/CreateModal

# Build assets
npm install && npm run dev
npm run build   # for production
```

---

## 7 — Inertia / Vue Components

For the Inertia stack, see `references/inertia.md` for Vue component usage patterns.
All components are in `resources/js/Jetstream/` (e.g., `PrimaryButton.vue`, `TextInput.vue`,
`DialogModal.vue`).

---

## 8 — Customization Tips

- **Logo**: Publish views and edit `resources/views/vendor/jetstream/components/application-logo.blade.php`
- **Colors**: Extend `tailwind.config.js` with a custom color palette; Jetstream uses standard Tailwind utility classes throughout so overrides apply universally
- **Navigation**: Edit `resources/views/navigation-menu.blade.php` (Livewire) or `AppLayout.vue` (Inertia)
- **Profile panels**: Edit `resources/views/profile/show.blade.php` to add custom panels using `<x-form-section>` or `<x-action-section>`
- **Dark mode**: Extend `tailwind.config.js` with `darkMode: 'class'` and add `dark:` prefixed classes

---

## 9 — Generating Full CRUD Screen

When the user asks for a full CRUD with Jetstream + Livewire, follow this structure:

1. Livewire component (PHP class) with: `$records`, `$showModal`, `$form`, CRUD methods
2. Blade view with: page shell → toolbar (search + create button) → data table → dialog modal → confirmation modal
3. Wire up form validation using `$rules` or `#[Rule]` attributes
4. Use `InteractsWithBanner` for success/error feedback
5. Register route + add nav link

For a complete reference implementation, see `references/livewire.md`.
