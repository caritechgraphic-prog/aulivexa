<?php
 
 return [
 
     "name" => env("APP_NAME", "AULIVEXA"),
 
     "env" => env("APP_ENV", "production"),
 
     "debug" => (bool) env("APP_DEBUG", false),
 
     "url" => env("APP_URL", "http://localhost"),

     "frontend_url" => env("FRONTEND_URL", "http://localhost:5173"),
 
     // Senha das contas do DemoSeeder; obrigatória fora do ambiente local.
     "demo_password" => env("DEMO_PASSWORD"),

     "asset_url" => env("ASSET_URL"),
 
     "timezone" => "Africa/Johannesburg",
 
     "locale" => "pt",
 
     "fallback_locale" => "en",
 
     "faker_locale" => "pt_PT",
 
     "key" => env("APP_KEY"),
 
     "cipher" => "AES-256-CBC",
 
     "maintenance" => [
         "driver" => "file",
         "store" => env("MAINTENANCE_STORE"),
     ],
 
     "providers" => [
 
         Illuminate\Auth\AuthServiceProvider::class,
         Illuminate\Broadcasting\BroadcastServiceProvider::class,
         Illuminate\Bus\BusServiceProvider::class,
         Illuminate\Cache\CacheServiceProvider::class,
         Illuminate\Foundation\Providers\ConsoleSupportServiceProvider::class,
         Illuminate\Cookie\CookieServiceProvider::class,
         Illuminate\Database\DatabaseServiceProvider::class,
         Illuminate\Encryption\EncryptionServiceProvider::class,
         Illuminate\Filesystem\FilesystemServiceProvider::class,
         Illuminate\Foundation\Providers\FoundationServiceProvider::class,
         Illuminate\Hashing\HashServiceProvider::class,
         Illuminate\Mail\MailServiceProvider::class,
         Illuminate\Notifications\NotificationServiceProvider::class,
         Illuminate\Pagination\PaginationServiceProvider::class,
         Illuminate\Pipeline\PipelineServiceProvider::class,
         Illuminate\Queue\QueueServiceProvider::class,
         Illuminate\Redis\RedisServiceProvider::class,
         Illuminate\Auth\Passwords\PasswordResetServiceProvider::class,
         Illuminate\Session\SessionServiceProvider::class,
         Illuminate\Translation\TranslationServiceProvider::class,
         Illuminate\Validation\ValidationServiceProvider::class,
         Illuminate\View\ViewServiceProvider::class,
 
         Laravel\Sanctum\SanctumServiceProvider::class,
         Spatie\Permission\PermissionServiceProvider::class,
         Stancl\Tenancy\TenancyServiceProvider::class,
         Spatie\Activitylog\ActivitylogServiceProvider::class,
         Spatie\QueryBuilder\QueryBuilderServiceProvider::class,
         Spatie\LaravelData\LaravelDataServiceProvider::class,
         
 
         // Core Modules
         App\Modules\Core\Providers\CoreServiceProvider::class,
         App\Modules\Authentication\Providers\AuthenticationServiceProvider::class,
         App\Modules\Institutions\Providers\InstitutionsServiceProvider::class,
         App\Modules\Users\Providers\UsersServiceProvider::class,
         App\Modules\Academic\Providers\AcademicServiceProvider::class,
         App\Modules\Students\Providers\StudentsServiceProvider::class,
         App\Modules\Teachers\Providers\TeachersServiceProvider::class,
         App\Modules\Enrollments\Providers\EnrollmentsServiceProvider::class,
         App\Modules\Finance\Providers\FinanceServiceProvider::class,
         App\Modules\Assessments\Providers\AssessmentsServiceProvider::class,
         App\Modules\Attendance\Providers\AttendanceServiceProvider::class,
         App\Modules\Timetables\Providers\TimetablesServiceProvider::class,
         App\Modules\Communication\Providers\CommunicationServiceProvider::class,
         App\Modules\Reports\Providers\ReportsServiceProvider::class,
         App\Modules\Subscriptions\Providers\SubscriptionsServiceProvider::class,
 
         App\Providers\AppServiceProvider::class,
         App\Providers\AuthServiceProvider::class,
         App\Providers\RouteServiceProvider::class,
         App\Providers\TenantServiceProvider::class,
     ],
 
     "aliases" => [
 
         "App" => Illuminate\Support\Facades\App::class,
         "Arr" => Illuminate\Support\Arr::class,
         "Artisan" => Illuminate\Support\Facades\Artisan::class,
         "Auth" => Illuminate\Support\Facades\Auth::class,
         "Blade" => Illuminate\Support\Facades\Blade::class,
         "Broadcast" => Illuminate\Support\Facades\Broadcast::class,
         "Bus" => Illuminate\Support\Facades\Bus::class,
         "Cache" => Illuminate\Support\Facades\Cache::class,
         "Config" => Illuminate\Support\Facades\Config::class,
         "Cookie" => Illuminate\Support\Facades\Cookie::class,
         "Crypt" => Illuminate\Support\Facades\Crypt::class,
         "DB" => Illuminate\Support\Facades\DB::class,
         "Eloquent" => Illuminate\Database\Eloquent\Model::class,
         "Event" => Illuminate\Support\Facades\Event::class,
         "File" => Illuminate\Support\Facades\File::class,
         "Gate" => Illuminate\Support\Facades\Gate::class,
         "Hash" => Illuminate\Support\Facades\Hash::class,
         "Http" => Illuminate\Support\Facades\Http::class,
         "Lang" => Illuminate\Support\Facades\Lang::class,
         "Log" => Illuminate\Support\Facades\Log::class,
         "Mail" => Illuminate\Support\Facades\Mail::class,
         "Notification" => Illuminate\Support\Facades\Notification::class,
         "Password" => Illuminate\Support\Facades\Password::class,
         "Pipeline" => Illuminate\Support\Facades\Pipeline::class,
         "Process" => Illuminate\Support\Facades\Process::class,
         "Queue" => Illuminate\Support\Facades\Queue::class,
         "RateLimiter" => Illuminate\Support\Facades\RateLimiter::class,
         "Redirect" => Illuminate\Support\Facades\Redirect::class,
         "Redis" => Illuminate\Support\Facades\Redis::class,
         "Request" => Illuminate\Support\Facades\Request::class,
         "Response" => Illuminate\Support\Facades\Response::class,
         "Route" => Illuminate\Support\Facades\Route::class,
         "Schema" => Illuminate\Support\Facades\Schema::class,
         "Session" => Illuminate\Support\Facades\Session::class,
         "Storage" => Illuminate\Support\Facades\Storage::class,
         "Str" => Illuminate\Support\Str::class,
         "URL" => Illuminate\Support\Facades\URL::class,
         "Validator" => Illuminate\Support\Facades\Validator::class,
         "View" => Illuminate\Support\Facades\View::class,
 
         "Tenant" => Stancl\Tenancy\Facades\Tenant::class,
     ],
 
 ];
