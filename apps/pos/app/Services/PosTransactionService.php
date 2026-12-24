<?php

namespace App\Services;

use App\Repositories\PosTransactionRepository;

class PosTransactionService
{
    protected PosTransactionRepository $repository;

    public function __construct(PosTransactionRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Memproses dan memvalidasi payload sebelum dikirim ke Stored Procedure
     */
    public function processCheckout(array $validatedData, string $cashierId): array
    {
        $payload = [
            'outlet_id' => $validatedData['outlet_id'],
            'cashier_id' => $cashierId,
            'invoice_number' => $validatedData['invoice_number'] ?? ('INV-' . date('YmdHis') . '-' . rand(100, 999)),
            'client_offline_ref' => $validatedData['client_offline_ref'] ?? null,
            'subtotal' => (float) $validatedData['subtotal'],
            'discount_total' => (float) ($validatedData['discount_total'] ?? 0),
            'tax_total' => (float) ($validatedData['tax_total'] ?? 0),
            'rounding_total' => (float) ($validatedData['rounding_total'] ?? 0),
            'grand_total' => (float) $validatedData['grand_total'],
            'total_paid' => (float) $validatedData['total_paid'],
            'change_due' => (float) $validatedData['change_due'],
            'payment_method' => $validatedData['payment_method'],
            'items' => $validatedData['items'],
        ];

        return $this->repository->executeTransaction($payload);
    }
}
