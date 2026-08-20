<?php

return [
    'roles' => [
        'owner' => ['*'],
        'admin' => [
            'dashboard.view','appointments.view','appointments.manage','appointments.service','schedule.manage','orders.view','orders.manage',
            'clients.view','clients.manage','crm.view','products.view','products.manage','professionals.view','professionals.manage',
            'services.view','services.manage','finance.view','finance.manage','recurrence.view','recurrence.manage','automation.view',
            'automation.manage','settings.view','settings.manage','privacy.view','privacy.manage','security.view',
        ],
        'reception' => [
            'dashboard.view','appointments.view','appointments.manage','appointments.service','orders.view','orders.manage','clients.view','clients.manage',
            'crm.view',
        ],
        'barber' => [
            'dashboard.view','appointments.view','appointments.service','orders.view','orders.manage','clients.view',
        ],
    ],
];
