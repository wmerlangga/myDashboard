<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSupplier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvoiceExchange extends Model
{
    use SoftDeletes, BelongsToSupplier;

    protected $guarded = ['id'];

    protected $casts = [
        'transaction_date' => 'date',
        'invoice_print_date' => 'date',
        'payment_estimate_date' => 'date',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function supplierRekening()
    {
        return $this->belongsTo(SupplierRekening::class)->withTrashed();
    }

    public function purchaseOrders()
    {
        return $this->hasMany(InvoiceExchangePurchaseOrder::class)->orderBy('id');
    }

    public function deliveryNotes()
    {
        return $this->hasMany(InvoiceExchangeDeliveryNote::class)->orderBy('id');
    }

    public function approvals()
    {
        return $this->hasMany(InvoiceExchangeApproval::class);
    }

    // Any posting locks the data. Exceptions have their own forms (PPh, tax change)
    public function isLockedFor(User $user): bool
    {
        return $this->current_step !== null;
    }

    public function hasReachedTaxChangeStep(): bool
    {
        return $this->isStepReached(config("invoice_exchange.types.{$this->type}.steps"), config('invoice_exchange.tax_change.after_step'));
    }

    public function hasTaxChangeQuota(): bool
    {
        return $this->type !== 'import' && $this->tax_change_quota > 0 && optional($this->supplier)->bisa_ubah_pajak;
    }

    public function canChangeTaxBy(User $user): bool
    {
        return $this->hasTaxChangeQuota()
            && $this->hasReachedTaxChangeStep()
            && ! $user->isSupplier()
            && optional($user->department)->name === config('invoice_exchange.tax_change.department');
    }

    public function visibleSteps(array $steps, User $user): array
    {
        return $user->isSupplier()
            ? array_intersect_key($steps, array_flip(config('invoice_exchange.supplier_visible_steps')))
            : $steps;
    }

    public function isStepReached(array $steps, string $step): bool
    {
        $keys = array_keys($steps);
        $current = array_search($this->current_step, $keys);
        $target = array_search($step, $keys);

        return $current !== false && $target !== false && $target <= $current;
    }

    public function getStatusLabelFor(array $steps, User $user): string
    {
        $status = 'None';

        foreach ($this->visibleSteps($steps, $user) as $step => $label) {
            if ($this->isStepReached($steps, $step)) {
                $status = $label;
            }
        }

        return $status;
    }

    public function canApproveStep(array $steps, string $step, User $user): bool
    {
        $keys = array_keys($steps);
        $next = $this->current_step === null ? 0 : array_search($this->current_step, $keys) + 1;

        return ($keys[$next] ?? null) === $step
            && ! in_array($step, config('document_handover.module_steps'))
            && in_array($step, $this->getPostableSteps($steps, $user));
    }

    public function canCancelStep(array $steps, User $user): bool
    {
        return $this->current_step !== null
            && ! in_array($this->current_step, config('document_handover.module_steps'))
            && in_array($this->current_step, $this->getPostableSteps($steps, $user));
    }

    private function getPostableSteps(array $steps, User $user): array
    {
        if ($user->isSupplier()) {
            return config('invoice_exchange.supplier_postable_steps');
        }

        // Import and CBD have no rules yet, so they stay with the Administrator
        $hasRules = in_array($this->type, ['po', 'non_po']);
        $rules = config('invoice_exchange.step_permissions');

        if ($user->isAdministrator()) {
            return ! $hasRules || config('invoice_exchange.admin_can_fill_all_steps')
                ? array_keys($steps)
                : array_merge(...array_column($rules, 'steps'));
        }

        if (! $hasRules) {
            return [];
        }

        $department = optional($user->department)->name;
        // permission_key keeps the posting rights when a position is renamed
        $position = optional($user->position)->permission_key ?: optional($user->position)->name;

        foreach ($rules as $rule) {
            if (in_array($position, $rule['positions']) && in_array($rule['department'], [null, $department], true)) {
                return $rule['steps'];
            }
        }

        return [];
    }

    public static function formatAmount($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $formatted = number_format((float) str_replace(',', '', $value), 6);

        return preg_replace('/(\.\d\d\d*?)0+$/', '$1', $formatted);
    }

    public function getAttachmentName(string $document): string
    {
        return basename((string) ($document === 'tax' ? $this->tax_invoice_file : $this->invoice_file));
    }

    public function canFillPph(User $user): bool
    {
        $steps = config("invoice_exchange.types.{$this->type}.steps");

        return $this->current_step === 'finance_check'
            && optional($user->department)->name === 'Accounting'
            && $this->canApproveStep($steps, 'accounting_approval', $user);
    }
}
