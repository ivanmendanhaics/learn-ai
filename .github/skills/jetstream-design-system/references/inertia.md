# Laravel Jetstream — Inertia Stack Reference

## Vue Components Location

All Jetstream UI components live in `resources/js/Components/` (Jetstream v3+) or
`resources/js/Jetstream/` (older). Import them directly in your Vue pages.

## Available Vue Components

| Component            | Import path                              |
|----------------------|------------------------------------------|
| PrimaryButton        | `@/Components/PrimaryButton.vue`         |
| SecondaryButton      | `@/Components/SecondaryButton.vue`       |
| DangerButton         | `@/Components/DangerButton.vue`          |
| TextInput            | `@/Components/TextInput.vue`             |
| InputLabel           | `@/Components/InputLabel.vue`            |
| InputError           | `@/Components/InputError.vue`            |
| Modal                | `@/Components/Modal.vue`                 |
| DialogModal          | `@/Components/DialogModal.vue`           |
| ConfirmationModal    | `@/Components/ConfirmationModal.vue`     |
| FormSection          | `@/Components/FormSection.vue`           |
| ActionSection        | `@/Components/ActionSection.vue`         |
| SectionBorder        | `@/Components/SectionBorder.vue`         |
| NavLink              | `@/Components/NavLink.vue`               |
| DropdownLink         | `@/Components/DropdownLink.vue`          |
| Dropdown             | `@/Components/Dropdown.vue`              |
| AppLayout            | `@/Layouts/AppLayout.vue`                |

---

## Page Shell

```vue
<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
</script>

<template>
    <AppLayout title="Products">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Products
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
                    <!-- content -->
                </div>
            </div>
        </div>
    </AppLayout>
</template>
```

---

## Form with Inertia useForm

```vue
<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import FormSection from '@/Components/FormSection.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const form = useForm({
    name: '',
    email: '',
});

function submit() {
    form.post(route('products.store'), {
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <AppLayout title="Create Product">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Create Product</h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <FormSection @submitted="submit">
                    <template #title>Product Details</template>
                    <template #description>Enter the product information below.</template>
                    <template #form>
                        <div class="col-span-6 sm:col-span-4">
                            <InputLabel for="name" value="Name" />
                            <TextInput id="name" v-model="form.name" type="text"
                                class="mt-1 block w-full" autofocus />
                            <InputError :message="form.errors.name" class="mt-2" />
                        </div>
                    </template>
                    <template #actions>
                        <PrimaryButton :disabled="form.processing">
                            Save
                        </PrimaryButton>
                    </template>
                </FormSection>
            </div>
        </div>
    </AppLayout>
</template>
```

---

## Modal Pattern (Inertia)

```vue
<script setup>
import { ref } from 'vue';
import DialogModal from '@/Components/DialogModal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const showModal = ref(false);
</script>

<template>
    <PrimaryButton @click="showModal = true">Open Modal</PrimaryButton>

    <DialogModal :show="showModal" @close="showModal = false">
        <template #title>Create Record</template>
        <template #content>
            <!-- form fields -->
        </template>
        <template #footer>
            <SecondaryButton @click="showModal = false">Cancel</SecondaryButton>
            <PrimaryButton class="ml-2" @click="save">Save</PrimaryButton>
        </template>
    </DialogModal>
</template>
```

---

## Navigation Link (AppLayout.vue)

Inside the `AppLayout.vue` template, in the nav section:

```vue
<NavLink :href="route('products.index')" :active="route().current('products.*')">
    Products
</NavLink>
```

---

## Inertia Flash Messages

In `AppLayout.vue`, flash messages from the backend are accessed via `$page.props.jetstream.flash`:

```vue
<div v-if="$page.props.jetstream.flash.banner" class="bg-green-500 text-white px-4 py-2">
    {{ $page.props.jetstream.flash.banner }}
</div>
```

---

## Route Registration

```php
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
});
```

## Returning Inertia Responses

```php
use Inertia\Inertia;

class ProductController extends Controller
{
    public function index()
    {
        return Inertia::render('Products/Index', [
            'products' => Product::paginate(15),
        ]);
    }
}
```
