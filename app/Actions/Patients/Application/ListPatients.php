<?php

namespace App\Actions\Patients\Application;

use App\Actions\Patients\Domain\Repositories\PatientRepository;

final class ListPatients
{
    public function __construct(private PatientRepository $patientRepository) {}

    public function handle(): array
    {
        return $this->patientRepository->all();
    }
}
