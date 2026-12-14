<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class Support extends Model
{
    protected $table = 'support';

    public const BKASH_SANDBOX = 'bkash_sandbox';

    public const STATUSES = ['completed', 'pending', 'failed', 'cancelled'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'campaign_id',
        'amount',
        'tran_id',
        'status',
        'currency',
        'payment_gateway',
        'gateway_payment_id',
        'gateway_signature',
        'val_id',
        'bank_tran_id',
        'card_type',
        'supported_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'supported_at' => 'datetime',
        ];
    }

    protected $hidden = ['gateway_signature'];

    public function recordCompletedPayment(string $reference): bool
    {
        return DB::transaction(function () use ($reference) {
            $donation = self::whereKey($this->id)->lockForUpdate()->first();

            if ($donation === null) {
                return false;
            }

            if ($donation->status === 'completed') {
                return true;
            }

            $donation->update([
                'status' => 'completed',
                'bank_tran_id' => $reference,
                'card_type' => 'bKash Sandbox',
            ]);
            if (! $donation->isSandbox() || app()->environment('bkash-demo')) {
                $donation->campaign()->increment('raised_amount', $donation->amount);
            }

            return true;
        });
    }

    public function isSandbox(): bool
    {
        return $this->payment_gateway === self::BKASH_SANDBOX;
    }

    #[Scope]
    protected function countedTowardTotals(Builder $query): void
    {
        if (! app()->environment('bkash-demo')) {
            $query->where('payment_gateway', '!=', self::BKASH_SANDBOX);
        }
    }

    public function receiptUrl(): string
    {
        return URL::temporarySignedRoute('payment.thankyou', now()->addMinutes(20), ['donation' => $this->tran_id]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}
