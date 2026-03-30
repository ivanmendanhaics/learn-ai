<?php

namespace App\Actions\Patients\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class Cpf
{
    public function __construct(private string $digits)
    {
        if (! preg_match('/^\d{11}$/', $this->digits)) {
            throw new InvalidArgumentException('CPF deve conter exatamente 11 digitos numericos.');
        }
    }

    public static function fromInput(string $cpf): self
    {
        $digitsOnly = preg_replace('/\D/', '', $cpf) ?? '';

        return new self($digitsOnly);
    }

    public function digits(): string
    {
        return $this->digits;
    }

    public function formatted(): string
    {
        return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $this->digits) ?? $this->digits;
    }
}
