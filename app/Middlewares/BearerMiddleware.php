<?php
namespace Middlewares;

use Model\ApiToken;
use Src\Auth\Auth;
use Src\HttpException;
use Src\Request;

final class BearerMiddleware
{
    public function handle(Request $request): void
    {
        $header = $request->header('Authorization') ?? $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/\ABearer ([a-f0-9]{64})\z/iD', $header, $parts)) {
            $token = ApiToken::with('user')->where('token_hash', hash('sha256', $parts[1]))
                ->where('expires_at', '>', date('Y-m-d H:i:s'))->first();
            if ($token?->user !== null) {
                Auth::useBearer($token->user);
                return;
            }
        }
        header('WWW-Authenticate: Bearer');
        throw new HttpException('Требуется действующий Bearer-токен', 401);
    }
}
