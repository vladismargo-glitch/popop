<?php
namespace Validators;

use Popop\Statistics\AgeStatistics;
use Src\Validator\AbstractValidator;

final class DateValidator extends AbstractValidator
{
    protected string $message = 'Укажите дату в формате ГГГГ-ММ-ДД';

    public function rule(): bool
    {
        return is_string($this->value) && AgeStatistics::birthDate($this->value) !== null;
    }
}
