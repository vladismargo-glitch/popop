<?php
namespace Validators;

use Src\Validator\AbstractValidator;

final class ChoiceValidator extends AbstractValidator
{
    protected string $message = 'Выберите допустимое значение поля :field';

    public function rule(): bool
    {
        return in_array($this->value, $this->args, true);
    }
}
