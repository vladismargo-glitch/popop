<?php
namespace Validators;

use Src\Validator\AbstractValidator;

final class LengthValidator extends AbstractValidator
{
    protected string $message = 'Недопустимая длина поля :field';

    public function rule(): bool
    {
        if ($this->value === null || $this->value === '') {
            return true;
        }
        $length = is_string($this->value) ? mb_strlen($this->value) : -1;
        return $length >= (int) $this->args[0] && $length <= (int) $this->args[1];
    }
}
