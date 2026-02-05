<?php

/**
 * POS System Permissions Configuration
 *
 * Defines all available permissions that can be granted to users.
 * Permissions are organized by module for easy management.
 */
return [
    /*
    |--------------------------------------------------------------------------
    | Available Permissions
    |--------------------------------------------------------------------------
    | Each permission has a key (used in database) and metadata.
    | Format: 'permission_key' => ['label' => '...', 'description' => '...']
    */
    'permissions' => [
        // Sales Module
        'sales.view' => [
            'label' => 'View Sales',
            'description' => 'View sales transactions and history',
            'module' => 'sales',
        ],
        'sales.create' => [
            'label' => 'Create Sales',
            'description' => 'Process new sales transactions',
            'module' => 'sales',
        ],
        'sales.void' => [
            'label' => 'Void Sales',
            'description' => 'Cancel/void sales transactions',
            'module' => 'sales',
        ],
        'sales.refund' => [
            'label' => 'Process Refunds',
            'description' => 'Process customer refunds',
            'module' => 'sales',
        ],
        'sales.discount' => [
            'label' => 'Apply Discounts',
            'description' => 'Apply discounts to sales',
            'module' => 'sales',
        ],
        'sales.price_override' => [
            'label' => 'Override Prices',
            'description' => 'Change item prices during sale',
            'module' => 'sales',
        ],

        // Inventory Module
        'inventory.view' => [
            'label' => 'View Inventory',
            'description' => 'View stock levels and inventory',
            'module' => 'inventory',
        ],
        'inventory.adjust' => [
            'label' => 'Adjust Inventory',
            'description' => 'Adjust stock levels manually',
            'module' => 'inventory',
        ],
        'inventory.transfer' => [
            'label' => 'Transfer Stock',
            'description' => 'Transfer inventory between stores',
            'module' => 'inventory',
        ],
        'inventory.receive' => [
            'label' => 'Receive Stock',
            'description' => 'Receive stock from purchase orders',
            'module' => 'inventory',
        ],

        // Products Module
        'products.view' => [
            'label' => 'View Products',
            'description' => 'View product catalog',
            'module' => 'products',
        ],
        'products.create' => [
            'label' => 'Create Products',
            'description' => 'Add new products',
            'module' => 'products',
        ],
        'products.edit' => [
            'label' => 'Edit Products',
            'description' => 'Modify product details and prices',
            'module' => 'products',
        ],
        'products.delete' => [
            'label' => 'Delete Products',
            'description' => 'Remove products from catalog',
            'module' => 'products',
        ],

        // Customers Module
        'customers.view' => [
            'label' => 'View Customers',
            'description' => 'View customer information',
            'module' => 'customers',
        ],
        'customers.create' => [
            'label' => 'Create Customers',
            'description' => 'Add new customers',
            'module' => 'customers',
        ],
        'customers.edit' => [
            'label' => 'Edit Customers',
            'description' => 'Modify customer details',
            'module' => 'customers',
        ],
        'customers.credit' => [
            'label' => 'Manage Credit',
            'description' => 'Manage customer credit and pay-later',
            'module' => 'customers',
        ],

        // Reports Module
        'reports.view' => [
            'label' => 'View Reports',
            'description' => 'View sales and inventory reports',
            'module' => 'reports',
        ],
        'reports.export' => [
            'label' => 'Export Reports',
            'description' => 'Export reports to PDF/Excel',
            'module' => 'reports',
        ],
        'reports.financial' => [
            'label' => 'Financial Reports',
            'description' => 'View financial and profit reports',
            'module' => 'reports',
        ],

        // Expenses Module
        'expenses.view' => [
            'label' => 'View Expenses',
            'description' => 'View expense records',
            'module' => 'expenses',
        ],
        'expenses.create' => [
            'label' => 'Create Expenses',
            'description' => 'Record new expenses',
            'module' => 'expenses',
        ],
        'expenses.approve' => [
            'label' => 'Approve Expenses',
            'description' => 'Approve expense requests',
            'module' => 'expenses',
        ],

        // Purchase Orders Module
        'purchases.view' => [
            'label' => 'View Purchase Orders',
            'description' => 'View purchase orders',
            'module' => 'purchases',
        ],
        'purchases.create' => [
            'label' => 'Create Purchase Orders',
            'description' => 'Create new purchase orders',
            'module' => 'purchases',
        ],
        'purchases.approve' => [
            'label' => 'Approve Purchase Orders',
            'description' => 'Approve purchase orders',
            'module' => 'purchases',
        ],

        // Suppliers Module
        'suppliers.view' => [
            'label' => 'View Suppliers',
            'description' => 'View supplier information',
            'module' => 'suppliers',
        ],
        'suppliers.manage' => [
            'label' => 'Manage Suppliers',
            'description' => 'Add/edit suppliers',
            'module' => 'suppliers',
        ],

        // Cash Management
        'cash.view' => [
            'label' => 'View Cash Drawer',
            'description' => 'View cash drawer balance',
            'module' => 'cash',
        ],
        'cash.manage' => [
            'label' => 'Manage Cash',
            'description' => 'Cash in/out, petty cash',
            'module' => 'cash',
        ],
        'cash.close_day' => [
            'label' => 'Close Day/Shift',
            'description' => 'Close daily/shift cash register',
            'module' => 'cash',
        ],

        // Settings & Admin
        'settings.view' => [
            'label' => 'View Settings',
            'description' => 'View system settings',
            'module' => 'settings',
        ],
        'settings.manage' => [
            'label' => 'Manage Settings',
            'description' => 'Modify system settings',
            'module' => 'settings',
        ],
        'users.view' => [
            'label' => 'View Users',
            'description' => 'View user list',
            'module' => 'users',
        ],
        'users.manage' => [
            'label' => 'Manage Users',
            'description' => 'Add/edit/suspend users',
            'module' => 'users',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Role Default Permissions
    |--------------------------------------------------------------------------
    | Default permissions granted to each role when creating a user.
    | Admin role gets all permissions by default.
    */
    'role_defaults' => [
        'admin' => '*', // All permissions
        'manager' => [
            'sales.view', 'sales.create', 'sales.void', 'sales.refund', 'sales.discount',
            'inventory.view', 'inventory.adjust', 'inventory.transfer', 'inventory.receive',
            'products.view', 'products.create', 'products.edit',
            'customers.view', 'customers.create', 'customers.edit', 'customers.credit',
            'reports.view', 'reports.export',
            'expenses.view', 'expenses.create', 'expenses.approve',
            'purchases.view', 'purchases.create',
            'suppliers.view',
            'cash.view', 'cash.manage', 'cash.close_day',
        ],
        'cashier' => [
            'sales.view', 'sales.create',
            'inventory.view',
            'products.view',
            'customers.view', 'customers.create',
            'cash.view',
        ],
        'staff' => [
            'sales.view',
            'inventory.view',
            'products.view',
            'customers.view',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Permission Modules
    |--------------------------------------------------------------------------
    */
    'modules' => [
        'sales' => 'Sales',
        'inventory' => 'Inventory',
        'products' => 'Products',
        'customers' => 'Customers',
        'reports' => 'Reports',
        'expenses' => 'Expenses',
        'purchases' => 'Purchases',
        'suppliers' => 'Suppliers',
        'cash' => 'Cash Management',
        'settings' => 'Settings',
        'users' => 'Users',
    ],
];
