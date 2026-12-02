<?php
namespace Validators;

use Src\Validator\AbstractValidator;

final class RequireValidator extends AbstractValidator
{
    protected string $message = 'Заполните поле :field';

    public function rule(): bool
    {
        return is_string($this->value) && trim($this->value) !== '';
    }
}
