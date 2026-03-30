<section class="bg-white shadow-sm sm:rounded-lg p-6">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h3 class="text-lg font-semibold text-gray-900">Lista de Pacientes</h3>
            <p class="mt-1 text-sm text-gray-500">Visualize, edite e exclua registros cadastrados.</p>
        </div>
    </div>

    @if ($errorMessage)
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errorMessage }}
        </div>
    @endif

    @if ($patientPendingDeletion !== null)
        <div class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <p>Confirma a exclusao deste paciente?</p>
            <div class="mt-2 flex gap-2">
                <button
                    type="button"
                    wire:click="deletePatient"
                    class="rounded-md bg-red-600 px-3 py-1.5 text-white hover:bg-red-700"
                >
                    Confirmar
                </button>
                <button
                    type="button"
                    wire:click="$set('patientPendingDeletion', null)"
                    class="rounded-md border border-gray-300 px-3 py-1.5 text-gray-700 hover:bg-gray-50"
                >
                    Cancelar
                </button>
            </div>
        </div>
    @endif

    <div class="overflow-x-auto">
        <table class="w-full min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Nome</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">CPF</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Cartao SUS</th>
                    <th scope="col" class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Acoes</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($patients as $patient)
                    <tr wire:key="patient-{{ $patient['id'] }}">
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $patient['name'] }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $patient['cpf'] }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $patient['sus_card'] ?? 'Nao informado' }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <button
                                    type="button"
                                    wire:click="editPatient({{ $patient['id'] }})"
                                    class="rounded-md bg-blue-600 p-2 text-white hover:bg-blue-700"
                                    title="Editar"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487a2.25 2.25 0 113.182 3.182L7.5 20.213 3 21l.787-4.5L16.862 4.487z" />
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    wire:click="confirmDelete({{ $patient['id'] }})"
                                    class="rounded-md bg-red-600 p-2 text-white hover:bg-red-700"
                                    title="Excluir"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 7.5h12M9.75 7.5V6a2.25 2.25 0 012.25-2.25h0A2.25 2.25 0 0114.25 6v1.5m-7.5 0v10.125A2.625 2.625 0 009.375 20.25h5.25A2.625 2.625 0 0017.25 17.625V7.5" />
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-sm text-gray-500">
                            Nenhum paciente cadastrado ate o momento.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$patients" />
</section>
