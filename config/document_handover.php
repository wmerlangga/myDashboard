<?php

return [
    // These Tukar Faktur steps can only be ticked through their own module (handover, payment, realization)
    'module_steps' => ['finance_handover', 'purchasing_receipt', 'purchasing_handover', 'finance_receipt', 'payment_process', 'realization'],

    'directions' => [
        'finance_to_purchasing' => [
            'label' => 'Finance ke Purchasing', 'number_code' => 'STDF',
            'sender' => 'Finance', 'receiver' => 'Purchasing',
            'handover_step' => 'finance_handover', 'receive_step' => 'purchasing_receipt',
            // invoice exchange type => step it must be on
            'eligible' => ['po' => 'accounting_approval'],
        ],
        'purchasing_to_finance' => [
            'label' => 'Purchasing ke Finance', 'number_code' => 'STDP',
            'sender' => 'Purchasing', 'receiver' => 'Finance',
            'handover_step' => 'purchasing_handover', 'receive_step' => 'finance_receipt',
            'eligible' => ['po' => 'purchasing_approval', 'import' => 'purchasing_manager', 'cbd' => 'purchasing_manager'],
        ],
    ],
];
