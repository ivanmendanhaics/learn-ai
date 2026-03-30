<?php

namespace App\Actions\Patients\Application;

use App\Actions\Patients\Domain\Entities\Patient;
use App\Actions\Patients\Domain\Repositories\PatientRepository;
use App\Actions\Patients\Domain\ValueObjects\Cpf;

final class CreatePatient
{
    public function __construct(private PatientRepository $patientRepository) {}

    public function handle(string $name, string $cpf, ?string $susCard): Patient
    {
        $patient = Patient::create(
            name: $name,
            cpf: Cpf::fromInput($cpf),
            susCard: $susCard,
        );

        return $this->patientRepository->save($patient);
    }
}
