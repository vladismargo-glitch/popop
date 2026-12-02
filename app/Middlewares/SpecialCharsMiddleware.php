<?php
namespace Middlewares;

use Src\HttpException;
use Src\Request;

final class SpecialCharsMiddleware
{
    public function handle(Request $request): Request
    {
        foreach ($request->all() as $value) {
            if ($value !== null && (!is_scalar($value) || (is_string($value)
                && (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0"))))) {
                throw new HttpException('Недопустимый формат поля', 400);
            }
        }
        return $request;
    }
}
