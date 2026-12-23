<?php

$purchasingSteps = [
    'purchasing_admin' => 'Adm Purchasing',
    'purchasing_manager' => 'Mgr Purchasing',
    'purchasing_handover' => 'Serah Data Purch',
    'finance_receipt' => 'Terima Data Fin',
    'accounting_approval' => 'App Acct',
    'payment_process' => 'Proses Bayar',
    'realization' => 'Realisasi',
];

return [
    'pph_types' => ['pph21' => 'PPh 21', 'pph22' => 'PPh 22', 'pph23' => 'PPh 23', 'pph4_2' => 'PPh 4 (2)', 'non_pph' => 'Non PPh'],
    'tax_change' => ['after_step' => 'realization', 'department' => 'Finance'],
    'supplier_visible_steps' => ['supplier', 'payment_process', 'realization'],

    // Posting rights. First matching rule wins
    'step_permissions' => [
        ['department' => 'Finance', 'positions' => ['Admin', 'Supervisor', 'Manager'], 'steps' => ['supplier', 'finance_check']],
        ['department' => 'Accounting', 'positions' => ['Admin', 'Manager'], 'steps' => ['accounting_approval']],
        ['department' => 'Purchasing', 'positions' => ['Admin', 'Supervisor', 'Manager'], 'steps' => ['purchasing_approval']],
        ['department' => null, 'positions' => ['General Manager'], 'steps' => ['supplier', 'finance_check', 'accounting_approval']],
    ],
    'supplier_postable_steps' => [],
    // Temporary, set to false once the handover modules exist
    'admin_can_fill_all_steps' => true,

    'max_purchase_orders' => 5,
    'max_delivery_notes' => 10,
    'currencies' => ['IDR', 'USD', 'EUR', 'SGD', 'CNY', 'JPY'],

    // Field differences between the four types live here
    'types' => [
        'po' => [
            'label' => 'Tukar Faktur PO', 'queue_code' => 'TF_QUEUE_PO',
            'number_codes' => ['ho' => 'TF_HO', 'ketapang' => 'TF_KETAPANG'],
            'has_office' => true, 'has_purchase_orders' => true, 'has_tax' => true,
            'has_payment_estimate' => true, 'has_currency' => false, 'delivery_label' => 'No. Surat Jalan',
            'steps' => [
                'supplier' => 'Supplier', 'finance_check' => 'Cek Data Fin', 'accounting_approval' => 'App Acct',
                'finance_handover' => 'Serah Data Fin', 'purchasing_receipt' => 'Terima Data Purch',
                'purchasing_approval' => 'App Purch', 'purchasing_handover' => 'Serah Data Purch',
                'finance_receipt' => 'Terima Data Fin', 'payment_process' => 'Proses Bayar', 'realization' => 'Realisasi',
            ],
        ],
        'non_po' => [
            'label' => 'Tukar Faktur Non PO', 'queue_code' => 'TF_QUEUE_NON_PO',
            'number_codes' => ['default' => 'TF_NON_PO'],
            'has_office' => false, 'has_purchase_orders' => false, 'has_tax' => true,
            'has_payment_estimate' => true, 'has_currency' => false, 'delivery_label' => 'No. Surat Jalan',
            'steps' => [
                'supplier' => 'Supplier', 'finance_check' => 'Cek Data Fin', 'accounting_approval' => 'App Acct',
                'payment_process' => 'Proses Bayar', 'realization' => 'Realisasi',
            ],
        ],
        'import' => [
            'label' => 'Tukar Faktur Import', 'queue_code' => null,
            'number_codes' => ['default' => 'TF_IMPORT'],
            'has_office' => false, 'has_purchase_orders' => true, 'has_tax' => false,
            'has_payment_estimate' => false, 'has_currency' => true, 'delivery_label' => 'No. BL',
            'steps' => $purchasingSteps,
        ],
        'cbd' => [
            'label' => 'Tukar Faktur CBD', 'queue_code' => null,
            'number_codes' => ['default' => 'TF_CBD'],
            'has_office' => false, 'has_purchase_orders' => true, 'has_tax' => true,
            'has_payment_estimate' => false, 'has_currency' => false, 'delivery_label' => 'No. Surat Jalan',
            'steps' => $purchasingSteps,
        ],
    ],
];
