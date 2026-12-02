<?php
namespace Src;

class Request
{
    protected array $body;
    public string $method;
    public array $headers;

    public function __construct(?array $data = null, ?string $method = null, ?array $headers = null)
    {
        $this->method = $method ?? $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $this->headers = array_change_key_case($headers ?? (function_exists('getallheaders') ? getallheaders() : []));
        $this->body = $data ?? ($this->method === 'GET' || $this->method === 'HEAD' ? $_GET : $_POST);
    }

    public function readJson(): void
    {
        $type = strtolower(trim(explode(';', $this->header('content-type') ?? '')[0]));
        if ($type !== 'application/json') {
            return;
        }

        $raw = file_get_contents('php://input', false, null, 0, 16385);
        if ($raw === false || strlen($raw) > 16384) {
            throw new HttpException('Слишком большой запрос', 413);
        }
        try {
            $body = json_decode($raw, false, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new HttpException('Некорректный JSON', 400);
        }
        if (!$body instanceof \stdClass) {
            throw new HttpException('Ожидается объект JSON', 400);
        }
        $this->body = (array) $body;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function all(): array
    {
        return $this->body;
    }

    public function set(string $field, mixed $value): void
    {
        $this->body[$field] = $value;
    }

    public function get(string $field): mixed
    {
        return $this->body[$field] ?? null;
    }

    public function files(): array
    {
        return $_FILES;
    }

    public function __get(string $key): mixed
    {
        return $this->get($key);
    }
}
