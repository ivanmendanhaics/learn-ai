<?php

namespace App\Actions\Patients\Application;

use App\Actions\Patients\Domain\Entities\Patient;
use App\Actions\Patients\Domain\Repositories\PatientRepository;
use App\Actions\Patients\Domain\ValueObjects\Cpf;
use RuntimeException;

final class UpdatePatient
{
    public function __construct(private PatientRepository $patientRepository) {}

    public function handle(int $id, string $name, string $cpf, ?string $susCard): Patient
    {
        $patient = $this->patientRepository->findById($id);

        if ($patient === null) {
            throw new RuntimeException('Paciente nao encontrado para atualizacao.');
        }

        $patient->rename($name);
        $patient->changeCpf(Cpf::fromInput($cpf));
        $patient->changeSusCard($susCard);

        return $this->patientRepository->save($patient);
    }
}
