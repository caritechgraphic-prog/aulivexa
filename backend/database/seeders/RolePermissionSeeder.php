 <?php
 
 namespace Database\Seeders;
 
 use Illuminate\Database\Seeder;
 use App\Modules\Core\Models\Role;
 use App\Modules\Core\Models\Permission;
 
 class RolePermissionSeeder extends Seeder
 {
     /**
      * Run the database seeds.
      */
     public function run(): void
     {
         // This seeder is for additional role-permission assignments
         // that might be needed after the initial CoreSeeder runs
         // The main assignments are done in CoreSeeder
     }
 }
