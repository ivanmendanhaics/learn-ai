<?php

namespace App\Actions\Patients\Infrastructure;

use App\Actions\Patients\Domain\Entities\Patient;
use App\Actions\Patients\Domain\Repositories\PatientRepository;
use App\Actions\Patients\Domain\ValueObjects\Cpf;
use App\Models\PatientModel;

final class EloquentPatientRepository implements PatientRepository
{
    /**
     * @return array<int, Patient>
     */
    public function all(): array
    {
        return PatientModel::query()
            ->orderByDesc('id')
            ->get()
            ->map(fn (PatientModel $model): Patient => $this->toDomain($model))
            ->all();
    }

    public function findById(int $id): ?Patient
    {
        $model = PatientModel::query()->find($id);

        return $model ? $this->toDomain($model) : null;
    }

    public function save(Patient $patient): Patient
    {
        $attributes = [
            'name' => $patient->name(),
            'cpf' => $patient->cpf()->digits(),
            'sus_card' => $patient->susCard(),
        ];

        $model = $patient->id() !== null
            ? tap(PatientModel::query()->findOrFail($patient->id()))->update($attributes)
            : PatientModel::query()->create($attributes);

        return $this->toDomain($model->fresh());
    }

    public function deleteById(int $id): void
    {
        PatientModel::query()->whereKey($id)->delete();
    }

    private function toDomain(PatientModel $model): Patient
    {
        return Patient::reconstitute(
            id: $model->id,
            name: $model->name,
            cpf: Cpf::fromInput($model->cpf),
            susCard: $model->sus_card,
        );
    }
}
