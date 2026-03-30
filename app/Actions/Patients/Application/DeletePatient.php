<?php

namespace App\Actions\Patients\Application;

use App\Actions\Patients\Domain\Repositories\PatientRepository;

final class DeletePatient
{
    public function __construct(private PatientRepository $patientRepository) {}

    public function handle(int $id): void
    {
        $this->patientRepository->deleteById($id);
    }
}
