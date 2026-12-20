<?php

namespace App\Models;

use Carbon\CarbonInterface;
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
        'donor_phone',
        'payer_phone',
        'paid_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'supported_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    protected $hidden = ['gateway_signature', 'donor_phone', 'payer_phone'];

    public function recordCompletedPayment(string $reference, ?string $payerPhone = null): bool
    {
        return DB::transaction(function () use ($reference, $payerPhone) {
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
                'payer_phone' => $payerPhone,
                'paid_at' => now()->utc(),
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

    public function collectionDate(): CarbonInterface
    {
        return ($this->paid_at ?? $this->supported_at)->copy()->timezone(config('app.display_timezone'));
    }

    /** @return array{number: ?string, source: ?string} */
    public function reportPhone(): array
    {
        if (filled($this->payer_phone)) {
            return ['number' => $this->payer_phone, 'source' => 'bKash wallet'];
        }

        if (filled($this->donor_phone)) {
            return ['number' => $this->donor_phone, 'source' => 'Donation contact'];
        }

        if (filled($this->user?->contact)) {
            return ['number' => $this->user->contact, 'source' => 'Current member contact'];
        }

        return ['number' => null, 'source' => null];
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
