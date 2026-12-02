<?php
namespace Middlewares;

use Src\Request;

final class TrimMiddleware
{
    public function handle(Request $request): Request
    {
        foreach ($request->all() as $field => $value) {
            if ($field !== 'password' && $field !== 'csrf_token' && is_string($value)) {
                $request->set($field, trim($value, " \t\r\n\v"));
            }
        }
        return $request;
    }
}
