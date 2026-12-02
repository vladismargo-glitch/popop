<?php
namespace Validators;

use Model\Department;
use Src\Validator\AbstractValidator;

final class DepartmentValidator extends AbstractValidator
{
    protected string $message = 'Выберите существующее подразделение';

    public function rule(): bool
    {
        if ($this->value === null || $this->value === '') {
            return true;
        }

        $id = filter_var($this->value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id !== false && Department::whereKey($id)->exists();
    }
}
