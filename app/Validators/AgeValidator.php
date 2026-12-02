<?php
namespace Validators;

use DateTimeImmutable;
use Popop\Statistics\AgeStatistics;
use Src\Validator\AbstractValidator;

final class AgeValidator extends AbstractValidator
{
    protected string $message = 'Дата рождения должна соответствовать возрасту от 14 до 120 лет';

    public function rule(): bool
    {
        $date = is_string($this->value) ? AgeStatistics::birthDate($this->value) : null;
        $today = new DateTimeImmutable('today');
        if ($date === null || $date > $today) {
            return false;
        }
        $age = $date->diff($today)->y;
        return $age >= 14 && $age <= 120;
    }
}
