<?php

return [
    'threshold_idr' => 50000000,
    'department' => 'Finance',
    // Who posts a realization
    'realization_step' => 'supervisor',
    'positions' => ['admin' => 'Admin', 'supervisor' => 'Supervisor', 'manager' => 'Manager'],
    'step_labels' => ['admin' => 'Adm', 'supervisor' => 'Spv', 'manager' => 'Mgr'],
    // The last step of a tier ticks "Proses Bayar" on Tukar Faktur
    'tiers' => [
        'low' => ['label' => 'Cash & Bank Payment <= 50 Jt', 'steps' => ['admin', 'supervisor']],
        'high' => ['label' => 'Cash & Bank Payment > 50 Jt', 'steps' => ['admin', 'supervisor', 'manager']],
    ],
    // Invoice exchange type => step it must be on before it can be paid
    'ready_steps' => [
        'po' => 'finance_receipt', 'non_po' => 'accounting_approval',
        'import' => 'accounting_approval', 'cbd' => 'accounting_approval',
    ],
    'payment_types' => ['check' => 'Cek', 'giro' => 'Giro', 'online' => 'Online'],
];
