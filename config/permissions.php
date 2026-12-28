<?php

return [

    /*
     | The things a user can be allowed to do.
     | The key is the FIRST part of the route name (sales.index -> "sales").
     | Check your names with:  php artisan route:list
     */
    'modules' => [
        'branches'     => ['label' => 'Branches',     'actions' => ['view', 'create', 'edit', 'delete']],
        'warehouses'   => ['label' => 'Warehouses',   'actions' => ['view', 'create', 'edit', 'delete']],
        'products'     => ['label' => 'Products',     'actions' => ['view', 'create', 'edit', 'delete']],
        'categories'   => ['label' => 'Categories',   'actions' => ['view', 'create', 'edit', 'delete']],
        'units'        => ['label' => 'Units',        'actions' => ['view', 'create', 'edit', 'delete']],
        'purchases'    => ['label' => 'Purchases',    'actions' => ['view', 'create', 'edit', 'delete']],
        'suppliers'    => ['label' => 'Suppliers',    'actions' => ['view', 'create', 'edit', 'delete']],
        'customers'    => ['label' => 'Customers',    'actions' => ['view', 'create', 'edit', 'delete']],
        'sales'        => ['label' => 'Sales',        'actions' => ['view', 'create', 'edit', 'delete']],
        'sale-returns' => ['label' => 'Sale returns', 'actions' => ['view', 'create', 'delete']],
        'stock'        => ['label' => 'Stock of all branches', 'actions' => ['view']],
        'transfers'    => ['label' => 'Stock transfers',       'actions' => ['view', 'create', 'edit', 'delete']],
        'reports'      => ['label' => 'Reports',      'actions' => ['view']],
        'users'        => ['label' => 'Users',        'actions' => ['view', 'create', 'edit', 'delete']],
    ],

    // the column titles of the permission table
    'actions' => [
        'view'   => 'View',
        'create' => 'Create',
        'edit'   => 'Edit',
        'delete' => 'Delete',
    ],

    // route names that start with these words use the permissions of another module
    'aliases' => [
        'sale-payments' => 'sales',
    ],

    // the LAST part of a route name decides the action (anything not listed here counts as "view")
    'action_map' => [
        'index'   => 'view',
        'show'    => 'view',
        'create'  => 'create',
        'store'   => 'create',
        'edit'    => 'edit',
        'update'  => 'edit',
        'toggle'  => 'edit',
        'destroy' => 'delete',
        // stock transfers: asking = create, answering (approve / reject) = edit, cancelling your own request = create
        'approve' => 'edit',
        'reject'  => 'edit',
        'cancel'  => 'create',
    ],

];