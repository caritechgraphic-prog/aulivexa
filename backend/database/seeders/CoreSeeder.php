<?php
 
 namespace Database\Seeders;
 
 use Illuminate\Database\Seeder;
 use App\Modules\Core\Models\Role;
 use App\Modules\Core\Models\Permission;
 
 class CoreSeeder extends Seeder
 {
     /**
      * Run the database seeds.
      */
     public function run(): void
     {
         // Create global roles
         $superAdminRole = Role::firstOrCreate([
             'name' => 'super-admin',
             'guard_name' => 'web',
         ], [
             'description' => 'Super Administrator - Full access to all institutions',
             'is_global' => true,
         ]);
 
         $adminRole = Role::firstOrCreate([
             'name' => 'admin',
             'guard_name' => 'web',
         ], [
             'description' => 'Institution Administrator',
             'is_global' => false,
         ]);
 
         $directorRole = Role::firstOrCreate([
             'name' => 'director',
             'guard_name' => 'web',
         ], [
             'description' => 'School Director',
             'is_global' => false,
         ]);
 
         $secretaryRole = Role::firstOrCreate([
             'name' => 'secretary',
             'guard_name' => 'web',
         ], [
             'description' => 'Secretary / Administrative Staff',
             'is_global' => false,
         ]);
 
         $financialRole = Role::firstOrCreate([
             'name' => 'financial',
             'guard_name' => 'web',
         ], [
             'description' => 'Financial Manager',
             'is_global' => false,
         ]);
 
         $coordinatorRole = Role::firstOrCreate([
             'name' => 'coordinator',
             'guard_name' => 'web',
         ], [
             'description' => 'Academic Coordinator',
             'is_global' => false,
         ]);
 
         $teacherRole = Role::firstOrCreate([
             'name' => 'teacher',
             'guard_name' => 'web',
         ], [
             'description' => 'Teacher / Professor',
             'is_global' => false,
         ]);
 
         $studentRole = Role::firstOrCreate([
             'name' => 'student',
             'guard_name' => 'web',
         ], [
             'description' => 'Student',
             'is_global' => false,
         ]);
 
         $parentRole = Role::firstOrCreate([
             'name' => 'parent',
             'guard_name' => 'web',
         ], [
             'description' => 'Parent / Guardian',
             'is_global' => false,
         ]);
 
         $hrRole = Role::firstOrCreate([
             'name' => 'hr',
             'guard_name' => 'web',
         ], [
             'description' => 'Human Resources',
             'is_global' => false,
         ]);
 
         // Create permissions
         $permissions = [
             // Institution permissions
             ['name' => 'institutions.view', 'description' => 'View institutions', 'module' => 'core'],
             ['name' => 'institutions.create', 'description' => 'Create institutions', 'module' => 'core'],
             ['name' => 'institutions.edit', 'description' => 'Edit institutions', 'module' => 'core'],
             ['name' => 'institutions.delete', 'description' => 'Delete institutions', 'module' => 'core'],
             ['name' => 'institutions.manage', 'description' => 'Manage institutions (activate/suspend)', 'module' => 'core'],
 
             // User permissions
             ['name' => 'users.view', 'description' => 'View users', 'module' => 'core'],
             ['name' => 'users.create', 'description' => 'Create users', 'module' => 'core'],
             ['name' => 'users.edit', 'description' => 'Edit users', 'module' => 'core'],
             ['name' => 'users.delete', 'description' => 'Delete users', 'module' => 'core'],
             ['name' => 'users.assign-roles', 'description' => 'Assign roles to users', 'module' => 'core'],
 
             // Role permissions
             ['name' => 'roles.view', 'description' => 'View roles', 'module' => 'core'],
             ['name' => 'roles.create', 'description' => 'Create roles', 'module' => 'core'],
             ['name' => 'roles.edit', 'description' => 'Edit roles', 'module' => 'core'],
             ['name' => 'roles.delete', 'description' => 'Delete roles', 'module' => 'core'],
             ['name' => 'roles.assign-permissions', 'description' => 'Assign permissions to roles', 'module' => 'core'],
 
             // Module permissions
             ['name' => 'modules.view', 'description' => 'View modules', 'module' => 'core'],
             ['name' => 'modules.manage', 'description' => 'Manage modules', 'module' => 'core'],
 
             // Academic permissions
             ['name' => 'academic.view', 'description' => 'View academic data', 'module' => 'academic'],
             ['name' => 'academic.create', 'description' => 'Create academic records', 'module' => 'academic'],
             ['name' => 'academic.edit', 'description' => 'Edit academic records', 'module' => 'academic'],
             ['name' => 'academic.delete', 'description' => 'Delete academic records', 'module' => 'academic'],
             ['name' => 'academic.manage', 'description' => 'Manage academic settings', 'module' => 'academic'],
 
             // Student permissions
             ['name' => 'students.view', 'description' => 'View students', 'module' => 'students'],
             ['name' => 'students.create', 'description' => 'Create students', 'module' => 'students'],
             ['name' => 'students.edit', 'description' => 'Edit students', 'module' => 'students'],
             ['name' => 'students.delete', 'description' => 'Delete students', 'module' => 'students'],
             ['name' => 'students.enroll', 'description' => 'Enroll students', 'module' => 'students'],
             ['name' => 'students.transfer', 'description' => 'Transfer students', 'module' => 'students'],
 
             // Teacher permissions
             ['name' => 'teachers.view', 'description' => 'View teachers', 'module' => 'teachers'],
             ['name' => 'teachers.create', 'description' => 'Create teachers', 'module' => 'teachers'],
             ['name' => 'teachers.edit', 'description' => 'Edit teachers', 'module' => 'teachers'],
             ['name' => 'teachers.delete', 'description' => 'Delete teachers', 'module' => 'teachers'],
             ['name' => 'teachers.assign', 'description' => 'Assign teachers to classes', 'module' => 'teachers'],
 
             // Finance permissions
             ['name' => 'finance.view', 'description' => 'View financial data', 'module' => 'finance'],
             ['name' => 'finance.create', 'description' => 'Create financial records', 'module' => 'finance'],
             ['name' => 'finance.edit', 'description' => 'Edit financial records', 'module' => 'finance'],
             ['name' => 'finance.delete', 'description' => 'Delete financial records', 'module' => 'finance'],
             ['name' => 'finance.payments', 'description' => 'Process payments', 'module' => 'finance'],
             ['name' => 'finance.reports', 'description' => 'View financial reports', 'module' => 'finance'],
 
             // Assessment permissions
             ['name' => 'assessments.view', 'description' => 'View assessments', 'module' => 'assessments'],
             ['name' => 'assessments.create', 'description' => 'Create assessments', 'module' => 'assessments'],
             ['name' => 'assessments.edit', 'description' => 'Edit assessments', 'module' => 'assessments'],
             ['name' => 'assessments.delete', 'description' => 'Delete assessments', 'module' => 'assessments'],
             ['name' => 'assessments.grade', 'description' => 'Enter grades', 'module' => 'assessments'],
             ['name' => 'assessments.reports', 'description' => 'View assessment reports', 'module' => 'assessments'],
 
             // Attendance permissions
             ['name' => 'attendance.view', 'description' => 'View attendance', 'module' => 'attendance'],
             ['name' => 'attendance.create', 'description' => 'Record attendance', 'module' => 'attendance'],
             ['name' => 'attendance.edit', 'description' => 'Edit attendance', 'module' => 'attendance'],
             ['name' => 'attendance.delete', 'description' => 'Delete attendance records', 'module' => 'attendance'],
             ['name' => 'attendance.justify', 'description' => 'Justify absences', 'module' => 'attendance'],
             ['name' => 'attendance.reports', 'description' => 'View attendance reports', 'module' => 'attendance'],
 
             // Communication permissions
             ['name' => 'communication.view', 'description' => 'View communications', 'module' => 'communication'],
             ['name' => 'communication.send', 'description' => 'Send communications', 'module' => 'communication'],
             ['name' => 'communication.manage', 'description' => 'Manage communications', 'module' => 'communication'],
 
             // Timetable permissions
             ['name' => 'timetables.view', 'description' => 'View timetables', 'module' => 'timetables'],
             ['name' => 'timetables.create', 'description' => 'Create timetables', 'module' => 'timetables'],
             ['name' => 'timetables.edit', 'description' => 'Edit timetables', 'module' => 'timetables'],
             ['name' => 'timetables.delete', 'description' => 'Delete timetables', 'module' => 'timetables'],
 
             // Subscription permissions
             ['name' => 'subscriptions.view', 'description' => 'View subscriptions', 'module' => 'subscriptions'],
             ['name' => 'subscriptions.create', 'description' => 'Create subscriptions', 'module' => 'subscriptions'],
             ['name' => 'subscriptions.edit', 'description' => 'Edit subscriptions', 'module' => 'subscriptions'],
             ['name' => 'subscriptions.manage', 'description' => 'Manage subscriptions', 'module' => 'subscriptions'],
 
             // Online course permissions
             ['name' => 'courses.view', 'description' => 'View online courses', 'module' => 'courses'],
             ['name' => 'courses.create', 'description' => 'Create online courses', 'module' => 'courses'],
             ['name' => 'courses.edit', 'description' => 'Edit online courses', 'module' => 'courses'],
             ['name' => 'courses.delete', 'description' => 'Delete online courses', 'module' => 'courses'],
             ['name' => 'courses.manage', 'description' => 'Manage every online course', 'module' => 'courses'],
 
             // Report permissions
             ['name' => 'reports.view', 'description' => 'View reports', 'module' => 'reports'],
             ['name' => 'reports.create', 'description' => 'Create reports', 'module' => 'reports'],
             ['name' => 'reports.export', 'description' => 'Export reports', 'module' => 'reports'],
         ];
 
         foreach ($permissions as $permData) {
             Permission::firstOrCreate(
                 ['name' => $permData['name'], 'guard_name' => 'web'],
                 ['description' => $permData['description'], 'module' => $permData['module']]
             );
         }
 
         // Assign all permissions to super-admin
         $allPermissions = Permission::all();
         $superAdminRole->syncPermissions($allPermissions);
 
         // Assign permissions to admin role (institution level)
         $adminPermissions = Permission::whereIn('name', [
             'courses.view', 'courses.create', 'courses.edit', 'courses.delete', 'courses.manage',
             'institutions.view',
             'users.view', 'users.create', 'users.edit', 'users.delete', 'users.assign-roles',
             'roles.view', 'roles.create', 'roles.edit', 'roles.delete', 'roles.assign-permissions',
             'modules.view', 'modules.manage',
             'academic.view', 'academic.create', 'academic.edit', 'academic.delete', 'academic.manage',
             'students.view', 'students.create', 'students.edit', 'students.delete', 'students.enroll', 'students.transfer',
             'teachers.view', 'teachers.create', 'teachers.edit', 'teachers.delete', 'teachers.assign',
             'finance.view', 'finance.create', 'finance.edit', 'finance.delete', 'finance.payments', 'finance.reports',
             'assessments.view', 'assessments.create', 'assessments.edit', 'assessments.delete', 'assessments.grade', 'assessments.reports',
             'attendance.view', 'attendance.create', 'attendance.edit', 'attendance.delete', 'attendance.justify', 'attendance.reports',
             'communication.view', 'communication.send', 'communication.manage',
             'timetables.view', 'timetables.create', 'timetables.edit', 'timetables.delete',
             'subscriptions.view', 'reports.view', 'reports.create', 'reports.export',
 ])->get();
         $adminRole->syncPermissions($adminPermissions);
 
         // Assign permissions to director
         $directorPermissions = Permission::whereIn('name', [
             'courses.view', 'courses.create', 'courses.edit', 'courses.delete', 'courses.manage',
             'institutions.view',
             'users.view',
             'academic.view', 'academic.create', 'academic.edit', 'academic.manage',
             'students.view', 'students.create', 'students.edit', 'students.enroll',
             'teachers.view', 'teachers.create', 'teachers.edit', 'teachers.assign',
             'finance.view', 'finance.reports',
             'assessments.view', 'assessments.reports',
             'attendance.view', 'attendance.reports',
             'communication.view', 'communication.send',
             'timetables.view',
             'reports.view', 'reports.export',
 ])->get();
         $directorRole->syncPermissions($directorPermissions);
 
         // Assign permissions to secretary
         $secretaryPermissions = Permission::whereIn('name', [
             'users.view', 'users.create', 'users.edit',
             'students.view', 'students.create', 'students.edit', 'students.enroll',
             'teachers.view',
             'finance.view', 'finance.payments',
             'attendance.view', 'attendance.create', 'attendance.justify',
             'communication.view', 'communication.send',
             'timetables.view',
 ])->get();
         $secretaryRole->syncPermissions($secretaryPermissions);
 
         // Assign permissions to financial
         $financialPermissions = Permission::whereIn('name', [
             'finance.view', 'finance.create', 'finance.edit', 'finance.payments', 'finance.reports',
             'students.view',
             'communication.view', 'communication.send',
 ])->get();
         $financialRole->syncPermissions($financialPermissions);
 
         // Assign permissions to coordinator
         $coordinatorPermissions = Permission::whereIn('name', [
             'courses.view', 'courses.create', 'courses.edit', 'courses.delete', 'courses.manage',
             'academic.view', 'academic.create', 'academic.edit', 'academic.manage',
             'students.view', 'students.edit', 'students.enroll',
             'teachers.view', 'teachers.assign',
             'assessments.view', 'assessments.create', 'assessments.edit', 'assessments.grade', 'assessments.reports',
             'attendance.view', 'attendance.reports',
             'timetables.view', 'timetables.create', 'timetables.edit',
             'reports.view', 'reports.export',
 ])->get();
         $coordinatorRole->syncPermissions($coordinatorPermissions);
 
         // Assign permissions to teacher
         $teacherPermissions = Permission::whereIn('name', [
             'courses.view', 'courses.create', 'courses.edit', 'courses.delete',
             'students.view',
             'assessments.view', 'assessments.create', 'assessments.edit', 'assessments.grade',
             'attendance.view', 'attendance.create', 'attendance.edit',
             'timetables.view',
             'communication.view', 'communication.send',
 ])->get();
         $teacherRole->syncPermissions($teacherPermissions);
 
         // Assign permissions to student
         $studentPermissions = Permission::whereIn('name', [
             'courses.view',
             'assessments.view',
             'attendance.view',
             'timetables.view',
             'communication.view',
 ])->get();
         $studentRole->syncPermissions($studentPermissions);
 
         // Assign permissions to parent
         $parentPermissions = Permission::whereIn('name', [
             'students.view',
             'assessments.view',
             'attendance.view',
             'finance.view',
             'communication.view',
             'timetables.view',
 ])->get();
         $parentRole->syncPermissions($parentPermissions);
 
         // Assign permissions to HR
         $hrPermissions = Permission::whereIn('name', [
             'users.view', 'users.create', 'users.edit', 'users.assign-roles',
             'teachers.view', 'teachers.create', 'teachers.edit', 'teachers.delete',
             'finance.view',
 ])->get();
         $hrRole->syncPermissions($hrPermissions);
     }
 }
