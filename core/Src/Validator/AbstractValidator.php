<?php
namespace Src\Validator;

abstract class AbstractValidator
{
    protected string $message = 'Недопустимое значение поля :field';

    public function __construct(
        protected string $field,
        protected mixed $value,
        protected array $args = [],
        ?string $message = null,
    ) {
        $this->message = $message ?? $this->message;
    }

    public function validate(): bool|string
    {
        return $this->rule() ?: strtr($this->message, [
            ':field' => $this->field,
            ':value' => is_scalar($this->value) ? (string) $this->value : '',
        ]);
    }

    abstract public function rule(): bool;
}
