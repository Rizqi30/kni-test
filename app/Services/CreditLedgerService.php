<?php

namespace App\Services;

use App\Models\CreditLedger;
use App\Models\Customer;
use DomainException;
use Illuminate\Database\Eloquent\Model;

class CreditLedgerService
{
    public function debit(
        Customer $customer,
        int $amount,
        Model $reference,
        string $notes,
        ?int $userId = null
    ): CreditLedger {
        $lockedCustomer = Customer::where('id', $customer->id)->lockForUpdate()->firstOrFail();

        if (($lockedCustomer->credit_used + $amount) > $lockedCustomer->credit_limit) {
            throw new DomainException('Customer credit limit exceeded.');
        }

        $lockedCustomer->credit_used += $amount;
        $lockedCustomer->save();

        return CreditLedger::create([
            'customer_id' => $lockedCustomer->id,
            'type' => 'debit',
            'amount' => $amount,
            'balance_after' => $lockedCustomer->credit_used,
            'reference_type' => $reference::class,
            'reference_id' => $reference->getKey(),
            'notes' => $notes,
            'created_by' => $userId,
        ]);
    }

    public function credit(
        Customer $customer,
        int $amount,
        Model $reference,
        string $notes,
        ?int $userId = null
    ): CreditLedger {
        $lockedCustomer = Customer::where('id', $customer->id)->lockForUpdate()->firstOrFail();

        $lockedCustomer->credit_used = max(0, $lockedCustomer->credit_used - $amount);
        $lockedCustomer->save();

        return CreditLedger::create([
            'customer_id' => $lockedCustomer->id,
            'type' => 'credit',
            'amount' => $amount,
            'balance_after' => $lockedCustomer->credit_used,
            'reference_type' => $reference::class,
            'reference_id' => $reference->getKey(),
            'notes' => $notes,
            'created_by' => $userId,
        ]);
    }
}
