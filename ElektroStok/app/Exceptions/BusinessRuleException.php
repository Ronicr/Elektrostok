<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Pelanggaran aturan bisnis (mis. diskon melebihi subtotal, penjualan sudah dibatalkan).
 * Pesannya sudah berbahasa Indonesia dan aman ditampilkan langsung ke pengguna.
 */
class BusinessRuleException extends RuntimeException
{
}
