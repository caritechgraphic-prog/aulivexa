 <?php
 
 return [
 
     'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', sprintf(
         '%s%s',
         'localhost,localhost:3000,127.0.0.1,127.0.0.1:8000,::1',
         env('APP_URL') ? ','.parse_url(env('APP_URL'), PHP_URL_HOST) : ''
     ))),
 
     'stateful_ur' => env('SANCTUM_STATEFUL_UR', ''),
 
     'expiration' => null,
 
     'token_prefix' => '',
 
     'middleware' => [
         'authenticate_session' => Laravel\Sanctum\Http\Middleware\AuthenticateSession::class,
         'encrypt_cookies' => Laravel\Sanctum\Http\Middleware\EncryptCookies::class,
         'verify_csrf_token' => Laravel\Sanctum\Http\Middleware\VerifyCsrfToken::class,
     ],
 
     'personal_access_token' => [
         'name' => env('APP_NAME', 'AULIVEXA').'-token',
         'expiration' => null,
     ],
 
 ];
