<?php

namespace App\Actions\Patients\Domain\Entities;

use App\Actions\Patients\Domain\ValueObjects\Cpf;
use InvalidArgumentException;

final class Patient
{
    private function __construct(
        private ?int $id,
        private string $name,
        private Cpf $cpf,
        private ?string $susCard,
    ) {}

    public static function create(string $name, Cpf $cpf, ?string $susCard): self
    {
        return new self(
            id: null,
            name: self::normalizeName($name),
            cpf: $cpf,
            susCard: self::normalizeSusCard($susCard),
        );
    }

    public static function reconstitute(int $id, string $name, Cpf $cpf, ?string $susCard): self
    {
        return new self(
            id: $id,
            name: self::normalizeName($name),
            cpf: $cpf,
            susCard: self::normalizeSusCard($susCard),
        );
    }

    public function rename(string $name): void
    {
        $this->name = self::normalizeName($name);
    }

    public function changeCpf(Cpf $cpf): void
    {
        $this->cpf = $cpf;
    }

    public function changeSusCard(?string $susCard): void
    {
        $this->susCard = self::normalizeSusCard($susCard);
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function cpf(): Cpf
    {
        return $this->cpf;
    }

    public function susCard(): ?string
    {
        return $this->susCard;
    }

    private static function normalizeName(string $name): string
    {
        $normalized = trim($name);

        if ($normalized === '') {
            throw new InvalidArgumentException('Nome do paciente e obrigatorio.');
        }

        return $normalized;
    }

    private static function normalizeSusCard(?string $susCard): ?string
    {
        if ($susCard === null) {
            return null;
        }

        $normalized = trim($susCard);

        return $normalized === '' ? null : $normalized;
    }
}
