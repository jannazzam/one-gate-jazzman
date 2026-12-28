<?php

declare(strict_types=1);

use App\Models\User;

return [

    /*
    |--------------------------------------------------------------------------
    | Enable Auto-CRUD Engine
    |--------------------------------------------------------------------------
    */
    'enabled' => env('CRUD_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Model Discovery & Explicit Registration
    |--------------------------------------------------------------------------
    |
    | When auto_discover is true, models inside model_paths implementing
    | HasCrudResource will automatically be registered as CRUD resources.
    |
    */
    'auto_discover' => true,

    'model_paths' => [
        app_path('Models'),
    ],

    'models' => [
        // App\Models\Product::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Routing Configuration
    |--------------------------------------------------------------------------
    */
    'route' => [
        'prefix' => env('CRUD_ROUTE_PREFIX', ''),
        'name_prefix' => 'crud.',
        'middleware' => ['web'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guard & Middleware Toggle
    |--------------------------------------------------------------------------
    */
    'auth' => [
        'enabled' => env('CRUD_AUTH_ENABLED', true),
        'routes_enabled' => env('CRUD_AUTH_ROUTES', true),
        'middleware' => ['web', 'auth'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagination Defaults
    |--------------------------------------------------------------------------
    */
    'pagination' => [
        'per_page' => 15,
        'per_page_options' => [10, 15, 25, 50, 100],
    ],

    /*
    |--------------------------------------------------------------------------
    | File & Image Upload Configuration
    |--------------------------------------------------------------------------
    */
    'upload' => [
        'disk' => env('CRUD_UPLOAD_DISK', 'public'),
        'directory' => 'crud-uploads',
        'max_file_size_kb' => 5120,
        'max_image_size_kb' => 2048,
        'image_mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
        'file_mimes' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'zip'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Schema Introspection Cache
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'enabled' => env('CRUD_SCHEMA_CACHE', false),
        'ttl' => 3600,
        'prefix' => 'crud_schema_',
    ],

    /*
    |--------------------------------------------------------------------------
    | Primary Key UUID & Audit Trail Configuration
    |--------------------------------------------------------------------------
    */
    'uuid' => [
        'enabled' => true,
    ],

    'audit' => [
        'enabled' => true,
        'user_table' => 'users',
        'user_model' => User::class,
        'set_updated_by_on_create' => true,
        'columns' => [
            'created_by' => 'created_by',
            'updated_by' => 'updated_by',
            'deleted_by' => 'deleted_by',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Schema Introspection & Naming Conventions
    |--------------------------------------------------------------------------
    */
    'schema' => [
        'excluded_form_columns' => [
            'id',
            'created_by',
            'updated_by',
            'deleted_by',
            'created_at',
            'updated_at',
            'deleted_at',
            'remember_token',
            'email_verified_at',
        ],
        'excluded_index_columns' => [
            'id',
            'password',
            'remember_token',
            'created_by',
            'updated_by',
            'deleted_by',
            'deleted_at',
        ],
        'hidden_columns' => [
            'password',
            'remember_token',
        ],
        'display_column_candidates' => [
            'name',
            'title',
            'label',
            'code',
            'slug',
            'email',
        ],
        'image_column_keywords' => [
            'image',
            'photo',
            'avatar',
            'thumbnail',
            'logo',
            'banner',
            'cover',
            'icon',
        ],
        'file_column_keywords' => [
            'file',
            'document',
            'attachment',
            'pdf',
            'resume',
            'cv',
        ],
        'boolean_prefixes' => [
            'is_',
            'has_',
            'can_',
            'should_',
            'allow_',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | UI & Formatting Defaults
    |--------------------------------------------------------------------------
    */
    'ui' => [
        'app_name' => env('APP_NAME', 'Jazzman Workspace'),
        'layout' => 'components.layout.app',
        'date_format' => 'd M Y',
        'datetime_format' => 'd M Y H:i',
        'currency' => [
            'symbol' => 'Rp',
            'decimals' => 0,
            'decimal_separator' => ',',
            'thousands_separator' => '.',
        ],
    ],

];
