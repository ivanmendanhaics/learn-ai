<?php

namespace App\Livewire\Patients;

use App\Actions\Patients\Application\DeletePatient;
use App\Models\PatientModel;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class PatientsList extends Component
{
    use WithPagination;

    public ?int $patientPendingDeletion = null;

    public ?string $errorMessage = null;

    #[On('patient-created')]
    public function refreshList(): void
    {
        $this->resetPage();
    }

    public function editPatient(int $patientId): void
    {
        $this->redirectRoute('patients.edit', ['patient' => $patientId], navigate: true);
    }

    public function confirmDelete(int $patientId): void
    {
        $this->patientPendingDeletion = $patientId;
    }

    public function deletePatient(DeletePatient $deletePatient): void
    {
        if ($this->patientPendingDeletion === null) {
            return;
        }

        $deletePatient->handle($this->patientPendingDeletion);

        $this->patientPendingDeletion = null;
    }

    public function render()
    {
        $patients = PatientModel::query()
            ->orderByDesc('id')
            ->paginate(10)
            ->through(function (PatientModel $patient): array {
                return [
                    'id' => $patient->id,
                    'name' => $patient->name,
                    'cpf' => $this->formatCpf($patient->cpf),
                    'sus_card' => $patient->sus_card,
                ];
            });

        return view('livewire.patients.patients-list', [
            'patients' => $patients,
        ]);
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
