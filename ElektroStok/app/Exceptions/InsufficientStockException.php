<?php

namespace App\Exceptions;

use RuntimeException;

/** Stok tidak cukup untuk memenuhi permintaan (stok tidak boleh negatif). */
class InsufficientStockException extends RuntimeException
{
    public function __construct(string $productName, int $available, int $requested)
    {
        parent::__construct(sprintf(
            'Stok "%s" tidak mencukupi (tersedia %d, diminta %d).',
            $productName,
            $available,
            $requested
        ));
    }
}
