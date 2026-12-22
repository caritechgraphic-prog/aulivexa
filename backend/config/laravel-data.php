 <?php
 
 return [
 
     'data_class_discovery' => [
         'enabled' => true,
         'paths' => [
             app_path('Data'),
         ],
     ],
 
     'validation' => [
         'enabled' => true,
         'use_nested_validation' => true,
     ],
 
     'authorization' => [
         'enabled' => true,
     ],
 
     'documentation' => [
         'enabled' => true,
     ],
 
     'transformers' => [
         'enabled' => true,
     ],
 
 ];
