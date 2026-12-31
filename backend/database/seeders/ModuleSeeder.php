<?php
 
 namespace Database\Seeders;
 
 use Illuminate\Database\Seeder;
 use App\Modules\Core\Models\Module;
 
 class ModuleSeeder extends Seeder
 {
     /**
      * Run the database seeds.
      */
     public function run(): void
     {
         $modules = [
             [
                 'name' => 'core',
                 'display_name' => 'Core & Administration',
                 'description' => 'Platform core functionality, user management, roles, permissions',
                 'is_core' => true,
                 'is_active' => true,
                 'dependencies' => [],
                 'sort_order' => 1,
             ],
             [
                 'name' => 'authentication',
                 'display_name' => 'Authentication',
                 'description' => 'User authentication, login, registration, password reset',
                 'is_core' => true,
                 'is_active' => true,
                 'dependencies' => ['core'],
                 'sort_order' => 2,
             ],
             [
                 'name' => 'institutions',
                 'display_name' => 'Institutions',
                 'description' => 'Institution management, settings, branches, academic years',
                 'is_core' => true,
                 'is_active' => true,
                 'dependencies' => ['core', 'authentication'],
                 'sort_order' => 3,
             ],
             [
                 'name' => 'users',
                 'display_name' => 'Users',
                 'description' => 'User management, profiles, tenant associations',
                 'is_core' => true,
                 'is_active' => true,
                 'dependencies' => ['core', 'authentication', 'institutions'],
                 'sort_order' => 4,
             ],
             [
                 'name' => 'academic',
                 'display_name' => 'Academic Management',
                 'description' => 'Education levels, programs, subjects, classes, curriculums',
                 'is_core' => false,
                 'is_active' => true,
                 'dependencies' => ['core', 'institutions'],
                 'sort_order' => 5,
             ],
             [
                 'name' => 'students',
                 'display_name' => 'Students',
                 'description' => 'Student management, enrollment, guardians, documents, medical info',
                 'is_core' => false,
                 'is_active' => true,
                 'dependencies' => ['core', 'institutions', 'academic'],
                 'sort_order' => 6,
             ],
             [
                 'name' => 'teachers',
                 'display_name' => 'Teachers & Staff',
                 'description' => 'Teacher management, qualifications, assignments, payroll',
                 'is_core' => false,
                 'is_active' => true,
                 'dependencies' => ['core', 'institutions', 'academic'],
                 'sort_order' => 7,
             ],
             [
                 'name' => 'enrollments',
                 'display_name' => 'Enrollments',
                 'description' => 'Student enrollment management, class assignments',
                 'is_core' => false,
                 'is_active' => true,
                 'dependencies' => ['core', 'students', 'academic'],
                 'sort_order' => 8,
             ],
             [
                 'name' => 'finance',
                 'display_name' => 'Finance',
                 'description' => 'Fees, invoices, payments, discounts, expenses, receipts',
                 'is_core' => false,
                 'is_active' => true,
                 'dependencies' => ['core', 'institutions', 'students'],
                 'sort_order' => 9,
             ],
             [
                 'name' => 'assessments',
                 'display_name' => 'Assessments & Grades',
                 'description' => 'Assessments, criteria, grades, grade scales, report cards',
                 'is_core' => false,
                 'is_active' => true,
                 'dependencies' => ['core', 'academic', 'students', 'teachers'],
                 'sort_order' => 10,
             ],
             [
                 'name' => 'attendance',
                 'display_name' => 'Attendance & Discipline',
                 'description' => 'Attendance tracking, discipline records, justifications',
                 'is_core' => false,
                 'is_active' => true,
                 'dependencies' => ['core', 'academic', 'students'],
                 'sort_order' => 11,
             ],
             [
                 'name' => 'timetables',
                 'display_name' => 'Timetables',
                 'description' => 'Class schedules, teacher schedules, room assignments',
                 'is_core' => false,
                 'is_active' => true,
                 'dependencies' => ['core', 'academic', 'teachers'],
                 'sort_order' => 12,
             ],
             [
                 'name' => 'communication',
                 'display_name' => 'Communication',
                 'description' => 'Notifications, messages, announcements',
                 'is_core' => false,
                 'is_active' => true,
                 'dependencies' => ['core', 'institutions'],
                 'sort_order' => 13,
             ],
             [
                 'name' => 'reports',
                 'display_name' => 'Reports & Analytics',
                 'description' => 'Academic reports, financial reports, attendance reports',
                 'is_core' => false,
                 'is_active' => true,
                 'dependencies' => ['core', 'academic', 'students', 'finance', 'assessments', 'attendance'],
                 'sort_order' => 14,
             ],
             [
                 'name' => 'subscriptions',
                 'display_name' => 'Subscriptions & Billing',
                 'description' => 'SaaS plans, subscriptions, invoices, billing',
                 'is_core' => true,
                 'is_active' => true,
                 'dependencies' => ['core', 'institutions'],
                 'sort_order' => 15,
             ],
             [
                 'name' => 'courses',
                 'display_name' => 'Online Courses',
                 'description' => 'Online courses with lessons, quizzes and student progress',
                 'is_core' => false,
                 'is_active' => true,
                 'dependencies' => ['core', 'academic', 'students'],
                 'sort_order' => 16,
             ],
         ];
 
         foreach ($modules as $moduleData) {
             Module::firstOrCreate(
                 ['name' => $moduleData['name']],
                 $moduleData
             );
         }
     }
 }
