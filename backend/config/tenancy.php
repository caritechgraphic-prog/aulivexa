 <?php
 
 use Stancl\Tenancy\Features\User\UniversalUser;
 use Stancl\Tenancy\Features\User\UniversalUsers;
 
 return [
 
     'tenant_model' => \App\Modules\Core\Models\Tenant::class,
 
     'tenant_database_connection_name' => 'tenant',
 
     'tenant_database_connection' => null,
 
     'tenant_resolver' => \Stancl\Tenancy\Resolvers\DomainTenantResolver::class,
 
     'tenant_identifier_column' => 'domain',
 
     'tenants_path' => null,
 
     'central_domains' => [
         env('CENTRAL_DOMAIN', 'localhost'),
         '127.0.0.1',
         'localhost',
     ],
 
     'database' => [
         'prefix' => '',
         'suffix' => '',
         'connection' => 'tenant',
     ],
 
     'cache' => [
         'driver' => 'array',
         'tenant_prefix' => 'tenant.',
     ],
 
     'queues' => [
         'tenant_prefix' => 'tenant.',
         'central_connection' => 'database',
     ],
 
     'universal_routes' => [
         'api/v1/auth/*',
         'api/v1/institutions',
         'api/v1/institutions/*',
         'api/v1/plans',
         'api/v1/plans/*',
         'api/v1/health',
     ],
 
     'features' => [
         UniversalUsers::class => [
             'model' => UniversalUser::class,
             'tenant_foreign_key' => 'tenant_id',
             'central_connection' => 'pgsql',
             'tenant_connection' => 'tenant',
             'tenant_users_table' => 'tenant_users',
         ],
     ],
 
     'tenant_routes_path' => null,
 
     'asset_compilation' => [
         'tenant_disk' => 'tenant',
         'central_disk' => 'public',
         'vite' => [
             'enabled' => true,
         ],
     ],
 
     'tenant_artisan_commands' => [],
 
     'migrations' => [
         'tenant' => [
             'run' => true,
             'path' => database_path('migrations/tenant'),
         ],
         'central' => [
             'run' => true,
             'path' => database_path('migrations'),
         ],
     ],
 
     'seeders' => [
         'tenant' => [],
         'central' => [
             \Database\Seeders\DatabaseSeeder::class,
         ],
     ],
 
     'events' => [
         'tenant_created' => \Stancl\Tenancy\Events\TenantCreated::class,
         'tenant_updated' => \Stancl\Tenancy\Events\TenantUpdated::class,
         'tenant_deleted' => \Stancl\Tenancy\Events\TenantDeleted::class,
         'tenant_switched' => \Stancl\Tenancy\Events\TenantSwitched::class,
         'tenant_immediately_switched' => \Stancl\Tenancy\Events\TenantImmediatelySwitched::class,
         'central_domain_switched' => \Stancl\Tenancy\Events\CentralDomainSwitched::class,
     ],
 
     'middleware' => [
         'initialize_tenancy_by_domain' => \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class,
         'initialize_tenancy_by_request_data' => \Stancl\Tenancy\Middleware\InitializeTenancyByRequestData::class,
         'prevent_access_from_central_domains' => \Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains::class,
         'universal_routes' => \Stancl\Tenancy\Middleware\UniversalRoutes::class,
         'universal_routes_api' => \Stancl\Tenancy\Middleware\UniversalRoutesApi::class,
     ],
 
     'tenant_database_names' => [
         'prefix' => 'tenant_',
         'suffix' => '',
         'separator' => '_',
         'max_length' => 64,
     ],
 
 ];
