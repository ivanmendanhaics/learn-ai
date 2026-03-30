<section class="bg-white shadow-sm sm:rounded-lg p-6">
    <div class="mb-6">
        <h3 class="text-lg font-semibold text-gray-900">Edicao de Paciente</h3>
        <p class="mt-1 text-sm text-gray-500">Atualize os dados do paciente e salve as alteracoes.</p>
    </div>

    <form wire:submit.prevent="save" class="grid grid-cols-1 gap-2 md:grid-cols-2">
        <div class="md:col-span-2">
            <label for="patient-name" class="block text-sm font-medium text-gray-700">Nome</label>
            <input
                id="patient-name"
                type="text"
                wire:model.live="name"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                placeholder="Nome completo"
            />
            @error('name')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="patient-cpf" class="block text-sm font-medium text-gray-700">CPF</label>
            <input
                id="patient-cpf"
                type="text"
                wire:model.live="cpf"
                inputmode="numeric"
                maxlength="14"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                placeholder="000.000.000-00"
            />
            @error('cpfDigits')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="patient-sus" class="block text-sm font-medium text-gray-700">Cartao SUS (opcional)</label>
            <input
                id="patient-sus"
                type="text"
                wire:model.live="susCard"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                placeholder="Numero do cartao SUS"
            />
            @error('susCard')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="md:col-span-2">
            @error('general')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror

            @if ($successMessage)
                <p class="text-sm text-green-700">{{ $successMessage }}</p>
            @endif
        </div>

        <div class="flex justify-end gap-2 md:col-span-2">
            <a
                href="{{ route('patients.index') }}"
                class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50"
            >
                Voltar
            </a>

            <button
                type="submit"
                class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                wire:loading.attr="disabled"
                wire:target="save"
            >
                <span wire:loading.remove wire:target="save">Salvar Alteracoes</span>
                <span wire:loading wire:target="save">Salvando...</span>
            </button>
        </div>
    </form>
</section>
