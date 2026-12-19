<?php

/**
 * Add / edit / delete definitions for the registers of "Registers & Rates" (the browse side is config/registers.php).
 *   roles   : who may add / change / delete rows (a range login only its own office's rows)
 *   office  : true -> the row belongs to an office (range_id / range_name are stamped); 'optional' -> "all ranges" allowed (rate lists)
 *   fields  : [column, label, type, required, extra]; type = text | textarea | int | decimal | date
 *   unique  : columns that must be unique within the financial year (+ office when office is set)
 *   auto    : computed columns, e.g. amount = rate x quantity
 *   code    : the column other records point to; it cannot be changed or the row deleted once used
 *   used_by : [table, column, label] records that hold this row's code
 *   manage  : registers that already have their own full screen - the list only links to it
 * Registers that are calculated (budget position, D.Wager salary / arrears) are not here: they change through their own screens.
 */
return [
    'd-wagers' => [
        'roles' => ['range', 'division', 'admin'], 'office' => true, 'unique' => ['d_wager_code'], 'code' => 'd_wager_code',
        'used_by' => [['d_wager_salaries', 'd_wager_code', 'salary register'], ['d_wager_arrears', 'd_wager_code', 'arrears register']],
        'fields' => [['serial_number', 'Sr. no.', 'int'], ['d_wager_code', 'D.Wager code', 'text', true], ['d_wager_name', 'Name', 'text', true], ['years_of_service', 'Years of service', 'text'],
            ['pan_card_no', 'PAN', 'pan'], ['account_no', 'Bank account no.', 'text'], ['bank_name', 'Bank', 'text'], ['ifsc', 'IFSC', 'ifsc'], ['branch', 'Branch', 'text'],
            ['cpf_no', 'CPF no.', 'text'], ['gpf_no', 'GPF no.', 'text'], ['gpf_percent', 'GPF %', 'text'], ['cpf_percent', 'CPF %', 'decimal'], ['is_active', 'Active', 'bool']],
    ],
    // monthly pay: the totals follow the sheet's own arithmetic (checked on every saved row): total = pay + allowances, deduction = GPF + CPF + P.Tax + insurance + TDS, net = total - deduction
    'd-wager-salaries' => [
        'roles' => ['range', 'division', 'admin'], 'office' => true,
        'formula' => ['total' => ['+', 'basic_pay', 'grade_pay', 'd_a', 'medical_allowance', 'cla', 'hra'], 'total_deduction' => ['+', 'gpf', 'cpf', 'p_tax', 'group_insurance', 'tds'], 'net_amount' => ['-', 'total', 'total_deduction']],
        'fields' => [['serial_number', 'Sr. no.', 'int'], ['d_wager_code', 'D.Wager code', 'text', true], ['d_wager_name', 'Name', 'text', true], ['pay_scale', 'Pay scale', 'text'],
            ['salary_year', 'Year', 'int', true], ['salary_month', 'Month', 'text', true], ['working_days', 'Working days', 'decimal'], ['no_of_leaves', 'Leaves', 'decimal'],
            ['basic_pay', 'Basic pay', 'decimal'], ['grade_pay', 'Grade pay', 'decimal'], ['d_a_percent', 'D.A. %', 'decimal'], ['d_a', 'D.A.', 'decimal'], ['medical_allowance', 'Medical allowance', 'decimal'],
            ['cla', 'C.L.A.', 'decimal'], ['h_r_a_percent', 'H.R.A. %', 'decimal'], ['hra', 'H.R.A.', 'decimal'],
            ['gpf', 'GPF', 'decimal'], ['cpf', 'CPF', 'decimal'], ['manual_cpf', 'Manual CPF', 'decimal'], ['p_tax', 'P.Tax', 'decimal'], ['group_insurance', 'Group insurance', 'decimal'], ['tds', 'TDS', 'decimal']],
    ],
    // arrears: the sheet rows are only partly filled and their totals do not follow one rule, so nothing is recalculated here - the amounts are entered as they are worked out
    'd-wager-arrears' => [
        'roles' => ['range', 'division', 'admin'], 'office' => true,
        'fields' => [['serial_number', 'Sr. no.', 'int'], ['d_wager_code', 'D.Wager code', 'text', true], ['d_wager_name', 'Name', 'text', true], ['pay_scale', 'Pay scale', 'text'],
            ['pay_year', 'Pay year', 'int'], ['pay_month', 'Pay month', 'text'], ['from_date', 'From', 'date'], ['to_date', 'To', 'text'], ['arrears_description', 'Description', 'textarea'],
            ['total_1', 'Payable (revised)', 'sdecimal'], ['total_2', 'Paid earlier', 'sdecimal'], ['total', 'Difference', 'sdecimal'],
            ['gpf', 'GPF', 'sdecimal'], ['cpf', 'CPF', 'sdecimal'], ['p_tax', 'P.Tax', 'sdecimal'], ['group_insurance', 'Group insurance', 'sdecimal'], ['tds', 'TDS', 'sdecimal'],
            ['total_deduction', 'Total deduction', 'sdecimal'], ['net_amount', 'Net amount', 'sdecimal']],
    ],
    'sor' => [
        'roles' => ['division', 'admin'], 'office' => 'optional', 'unique' => ['divi_code'], 'code' => 'divi_code', 'used_by' => [['voucher_items', 'sor_code', 'vouchers']], 'frozen' => ['particular', 'unit'],   // once used: description and unit are frozen too, past rates cannot be deleted
        'fields' => [['tender_code', 'Tender code', 'text'], ['divi_code', 'SOR code', 'text', true], ['serial_number', 'Sr. no.', 'int'], ['particular', 'Particular', 'textarea', true], ['unit', 'Unit', 'text']],
        'rates' => true,   // dated rates (sor_rates) are managed on the edit page
    ],
    'tender-rates' => [
        'roles' => ['division', 'admin'], 'office' => 'optional', 'unique' => ['divi_code'], 'code' => 'divi_code', 'used_by' => [['voucher_items', 'sor_code', 'vouchers']], 'frozen' => ['particular', 'unit', 'rate'],
        'fields' => [['tender_code', 'Tender code', 'text'], ['divi_code', 'Code', 'text', true], ['serial_number', 'Sr. no.', 'int'], ['particular', 'Particular', 'textarea', true], ['unit', 'Unit', 'text'],
            ['rate', 'Rate', 'decimal'], ['approval_ref', 'Approval reference', 'textarea']],
    ],
    'estimates' => [
        'roles' => ['division', 'admin'], 'office' => 'optional', 'code' => 'divi_code', 'used_by' => [['voucher_items', 'sor_code', 'vouchers']], 'auto' => ['amount' => ['rate', 'quantity']],
        'fields' => [['tender_code', 'Tender code', 'text'], ['divi_code', 'Code', 'text'], ['serial_number', 'Sr. no.', 'int'], ['place_item_name', 'Place & item', 'textarea'], ['particular', 'Particular', 'textarea'],
            ['unit', 'Unit', 'text'], ['rate', 'Rate', 'decimal'], ['quantity', 'Quantity', 'decimal'], ['rate_approval_ref', 'Rate approval ref.', 'text'], ['remarks', 'Remarks', 'textarea']],
    ],
    'bhav-patrak' => [
        'roles' => ['division', 'admin'], 'office' => 'optional', 'code' => 'divi_code', 'used_by' => [['voucher_items', 'sor_code', 'vouchers']],
        'fields' => [['tender_code', 'Code', 'text'], ['divi_code', 'Item code', 'text', true], ['serial_number', 'Sr. no.', 'int'], ['particular', 'Particular', 'textarea', true], ['unit', 'Unit', 'text'],
            ['rate', 'Rate', 'decimal'], ['approval_ref', 'Approval reference', 'textarea']],
    ],
    'wl-tender' => [
        'roles' => ['division', 'admin'], 'office' => 'optional', 'auto' => ['amount' => ['rate', 'quantity']],
        'fields' => [['serial_number', 'Sr. no.', 'int'], ['yojana_name', 'Yojana', 'textarea'], ['agreement_type', 'Agreement', 'text'], ['particular', 'Particular', 'textarea', true], ['unit', 'Unit', 'text'],
            ['rate', 'Rate', 'decimal'], ['quantity', 'Quantity', 'decimal'], ['rate_approval_ref', 'Rate approval ref.', 'text'], ['remarks', 'Remarks', 'textarea']],
    ],
    'district-allotments' => [
        'roles' => ['division', 'admin'],
        'fields' => [['budget_code', 'Budget code', 'text', true], ['scheme', 'Scheme', 'text'], ['model', 'Model', 'text'], ['district', 'District', 'text', true], ['entry_date', 'Entry date', 'date', true], ['amount', 'Amount', 'decimal', true]],
    ],
    'deduction-cheques' => [
        'roles' => ['division', 'admin'],
        'fields' => [['advice_month', 'Advice month', 'text', true], ['advice_no', 'Advice no.', 'int', true], ['details_of_cheque', 'Bank / details', 'text'], ['cheque_date', 'Cheque date', 'date'], ['cheque_no', 'Cheque no.', 'text'],
            ['payee', 'Payee', 'text'], ['amount', 'Amount', 'decimal', true]],
    ],
    'party-limits' => [
        'roles' => ['division', 'admin'],
        'fields' => [['serial_number', 'Sr. no.', 'text'], ['party_code', 'Party code', 'text', true], ['party_name', 'Party name', 'text', true], ['system_limit', 'System limit', 'text'], ['additional_limit', 'Additional limit', 'decimal'],
            ['final_limit', 'Final limit', 'text'], ['remark', 'Remark', 'textarea']],
    ],
    'cancelled-cheques' => [
        'roles' => ['division', 'admin'],
        'fields' => [['month', 'Month', 'text'], ['year', 'Year', 'text'], ['type', 'Type', 'text'], ['cheque_no', 'Cheque no.', 'text', true], ['cheque_date', 'Cheque date', 'date'], ['advice_no', 'Advice no.', 'text'],
            ['amount', 'Amount', 'decimal'], ['party_name', 'Party', 'text'], ['details', 'Details', 'textarea'], ['new_cheque_no', 'New cheque no.', 'text'], ['new_advice_date', 'New advice date', 'text'], ['new_advice_no', 'New advice no.', 'text']],
    ],
    'lookups' => [
        'roles' => ['division', 'admin'],
        'fields' => [['list_name', 'List', 'text', true], ['value', 'Value', 'textarea', true]],
    ],

    // registers that already have their own full add / edit screen
    'parties' => ['manage' => ['roles' => ['range', 'division'], 'route' => 'finance.registration.parties.index', 'label' => 'Manage parties (add / edit / status)']],
    'tender-parties' => ['manage' => ['roles' => ['division'], 'route' => 'division.parties.index', 'label' => 'Manage tender parties (add / edit / status)']],
    'sf-beneficiaries' => ['manage' => ['roles' => ['range', 'division'], 'route' => 'finance.registration.sf-beneficiaries.index', 'label' => 'Manage SF beneficiaries (add / edit / status)']],
    'wl-beneficiaries' => ['manage' => ['roles' => ['range', 'division'], 'route' => 'finance.registration.wl-beneficiaries.index', 'label' => 'Manage WL beneficiaries (add / edit / status)']],
    'cash-accounts' => ['manage' => ['roles' => ['division'], 'route' => 'division.cash-accounts.index', 'label' => 'Manage the cash account']],
    'allotments-to-range' => ['manage' => ['roles' => ['division'], 'route' => 'division.allotments-to-range.create', 'label' => 'Allot to ranges']],
];
