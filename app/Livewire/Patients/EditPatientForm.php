<?php

namespace App\Livewire\Patients;

use App\Actions\Patients\Application\UpdatePatient;
use App\Models\PatientModel;
use Illuminate\Validation\Rule;
use Livewire\Component;
use RuntimeException;
use Throwable;

class EditPatientForm extends Component
{
    public int $patientId;

    public string $name = '';

    public string $cpf = '';

    public string $cpfDigits = '';

    public ?string $susCard = null;

    public ?string $successMessage = null;

    /**
     * @var array<string, string>
     */
    protected $validationAttributes = [
        'name' => 'nome',
        'cpfDigits' => 'cpf',
        'susCard' => 'cartao SUS',
    ];

    public function mount(int $patientId): void
    {
        $patient = PatientModel::query()->findOrFail($patientId);

        $this->patientId = $patient->id;
        $this->name = $patient->name;
        $this->cpfDigits = $patient->cpf;
        $this->cpf = $this->formatCpf($patient->cpf);
        $this->susCard = $patient->sus_card;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'cpfDigits' => ['required', 'regex:/^\d+$/', 'digits:11', Rule::unique('patients', 'cpf')->ignore($this->patientId)],
            'susCard' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => 'Informe o nome do paciente.',
            'cpfDigits.required' => 'Informe o CPF.',
            'cpfDigits.regex' => 'CPF deve conter somente numeros.',
            'cpfDigits.digits' => 'CPF deve conter 11 digitos.',
            'cpfDigits.unique' => 'Ja existe um paciente com este CPF.',
        ];
    }

    public function updatedName(): void
    {
        $this->validateOnly('name');
    }

    public function updatedSusCard(): void
    {
        $this->validateOnly('susCard');
    }

    public function updatedCpf(string $value): void
    {
        $this->cpfDigits = substr(preg_replace('/\D/', '', $value) ?? '', 0, 11);
        $this->cpf = $this->formatCpf($this->cpfDigits);

        $this->validateOnly('cpfDigits');
    }

    public function save(UpdatePatient $updatePatient): void
    {
        $validated = $this->validate();

        try {
            $updatePatient->handle(
                id: $this->patientId,
                name: $validated['name'],
                cpf: $validated['cpfDigits'],
                susCard: $validated['susCard'] ?? null,
            );
        } catch (RuntimeException) {
            $this->addError('general', 'Paciente nao encontrado para atualizacao.');

            return;
        } catch (Throwable) {
            $this->addError('general', 'Nao foi possivel atualizar o paciente.');

            return;
        }

        $this->successMessage = 'Paciente atualizado com sucesso.';
    }

    public function render()
    {
        return view('livewire.patients.edit-patient-form');
    }

    private function formatCpf(string $digits): string
    {
        if ($digits === '') {
            return '';
        }

        $part1 = substr($digits, 0, 3);
        $part2 = substr($digits, 3, 3);
        $part3 = substr($digits, 6, 3);
        $part4 = substr($digits, 9, 2);

        $formatted = $part1;

        if ($part2 !== '') {
            $formatted .= '.'.$part2;
        }

        if ($part3 !== '') {
            $formatted .= '.'.$part3;
        }

        if ($part4 !== '') {
            $formatted .= '-'.$part4;
        }

        return $formatted;
    }
}
