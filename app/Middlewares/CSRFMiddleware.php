<?php
namespace Middlewares;

use Src\HttpException;
use Src\Request;
use Src\Session;

final class CSRFMiddleware
{
    public function handle(Request $request): Request
    {
        if (!in_array($request->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            $saved = Session::get('csrf_token');
            $received = $request->get('csrf_token');
            if (!is_string($saved) || !is_string($received) || !hash_equals($saved, $received)) {
                throw new HttpException('Обновите страницу и повторите отправку формы', 403);
            }
        }
        return $request;
    }
}
