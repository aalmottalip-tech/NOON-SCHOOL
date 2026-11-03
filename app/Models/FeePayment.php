<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class FeePayment
 *
 * @property int $id
 * @property int $fee_invoice_id
 * @property float $amount_paid
 * @property Carbon $payment_date
 * @property string $payment_method (cash, bank_transfer, card, online)
 * @property string|null $reference_number
 * @property string|null $receipt_path
 * @property int|null $received_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read FeeInvoice $invoice
 * @property-read User|null $receiver
 */
class FeePayment extends Model
{
    use HasFactory;

    protected $table = 'fee_payments';

    protected $fillable = [
        'fee_invoice_id',
        'amount_paid',
        'payment_date',
        'payment_method',
        'reference_number',
        'receipt_path',
        'received_by',
    ];

    protected function casts(): array
    {
        return [
            'amount_paid' => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    /**
     * Invoice this payment belongs to.
     *
     * @return BelongsTo<FeeInvoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class, 'fee_invoice_id');
    }

    /**
     * User who processed or received this payment.
     *
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
