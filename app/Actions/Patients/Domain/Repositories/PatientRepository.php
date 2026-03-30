<?php

namespace App\Actions\Patients\Domain\Repositories;

use App\Actions\Patients\Domain\Entities\Patient;

interface PatientRepository
{
    /**
     * @return array<int, Patient>
     */
    public function all(): array;

    public function findById(int $id): ?Patient;

    public function save(Patient $patient): Patient;

    public function deleteById(int $id): void;
}
