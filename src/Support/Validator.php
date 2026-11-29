<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Validador de formularios con mensajes en español.
 * Mantiene los datos enviados para poder repintar el formulario.
 */
final class Validator
{
    /** @var array<string, mixed> */
    private array $data;

    /** @var array<string, string> */
    private array $errors = [];

    /** @var array<string, string> */
    private array $labels;

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $labels
     */
    public function __construct(array $data, array $labels = [])
    {
        $this->data = $data;
        $this->labels = $labels;
    }

    public function required(string $field): self
    {
        if ($this->value($field) === '') {
            $this->addError($field, 'El campo ' . $this->label($field) . ' es obligatorio.');
        }

        return $this;
    }

    public function maxLength(string $field, int $max): self
    {
        $value = $this->value($field);

        if ($value !== '' && mb_strlen($value) > $max) {
            $this->addError($field, 'El campo ' . $this->label($field) . ' no puede superar los ' . $max . ' caracteres.');
        }

        return $this;
    }

    public function minLength(string $field, int $min): self
    {
        $value = $this->value($field);

        if ($value !== '' && mb_strlen($value) < $min) {
            $this->addError($field, 'El campo ' . $this->label($field) . ' debe tener al menos ' . $min . ' caracteres.');
        }

        return $this;
    }

    public function email(string $field): self
    {
        $value = $this->value($field);

        if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, 'El campo ' . $this->label($field) . ' debe ser un correo válido.');
        }

        return $this;
    }

    public function phone(string $field): self
    {
        $value = $this->value($field);

        if ($value !== '' && !preg_match('/^[0-9+()\-\s.]{6,20}$/', $value)) {
            $this->addError($field, 'El campo ' . $this->label($field) . ' debe contener un teléfono válido.');
        }

        return $this;
    }

    public function integer(string $field, int $min = 0, int $max = PHP_INT_MAX): self
    {
        $value = $this->value($field);

        if ($value === '') {
            return $this;
        }

        if (!preg_match('/^-?\d+$/', $value)) {
            $this->addError($field, 'El campo ' . $this->label($field) . ' debe ser un número entero.');
            return $this;
        }

        $number = (int) $value;

        if ($number < $min || $number > $max) {
            $this->addError(
                $field,
                'El campo ' . $this->label($field) . ' debe estar entre ' . $min . ' y ' . $max . '.'
            );
        }

        return $this;
    }

    public function decimal(string $field, float $min = 0, float $max = 99999999.99): self
    {
        $value = $this->value($field);

        if ($value === '') {
            return $this;
        }

        $normalized = str_replace(',', '.', $value);

        if (!is_numeric($normalized) || !is_finite((float) $normalized)) {
            $this->addError($field, 'El campo ' . $this->label($field) . ' debe ser un número válido.');
            return $this;
        }

        $number = (float) $normalized;

        if ($number < $min || $number > $max) {
            $this->addError(
                $field,
                'El campo ' . $this->label($field) . ' debe estar entre ' . $min . ' y ' . $max . '.'
            );
        }

        return $this;
    }

    /**
     * Comprueba que el valor esté dentro de una lista permitida.
     *
     * @param array<int, int|string> $allowed
     */
    public function inList(string $field, array $allowed): self
    {
        $value = $this->value($field);

        if ($value !== '' && !in_array($value, array_map('strval', $allowed), true)) {
            $this->addError($field, 'El valor seleccionado en ' . $this->label($field) . ' no es válido.');
        }

        return $this;
    }

    public function custom(string $field, bool $condition, string $message): self
    {
        if (!$condition) {
            $this->addError($field, $message);
        }

        return $this;
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    public function fails(): bool
    {
        return !$this->passes();
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function error(string $field): ?string
    {
        return $this->errors[$field] ?? null;
    }

    private function value(string $field): string
    {
        $value = $this->data[$field] ?? '';

        if (is_array($value)) {
            return '';
        }

        return trim((string) $value);
    }

    private function label(string $field): string
    {
        return $this->labels[$field] ?? str_replace('_', ' ', $field);
    }

    private function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }
}
