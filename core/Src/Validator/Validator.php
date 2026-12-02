<?php
namespace Src\Validator;

final class Validator
{
    private array $errors = [];

    public function __construct(array $fields, array $rules, array $messages = [])
    {
        $validators = app()->settings->app['validators'];
        foreach ($rules as $field => $checks) {
            foreach ($checks as $check) {
                [$name, $arguments] = array_pad(explode(':', $check, 2), 2, null);
                $class = $validators[$name] ?? throw new \LogicException('Unknown validator: ' . $name);
                $validator = new $class($field, $fields[$field] ?? null,
                    $arguments === null ? [] : explode(',', $arguments), $messages[$name] ?? null);
                $result = $validator->validate();
                if ($result !== true) {
                    $this->errors[$field][] = $result;
                    break;
                }
            }
        }
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function message(): string
    {
        return implode(' ', array_merge([], ...array_values($this->errors)));
    }
}
