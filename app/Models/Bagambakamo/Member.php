<?php

namespace App\Models\Bagambakamo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Member extends Model
{
    protected $table = 'bagambakamo_members';

    protected $fillable = [
        'full_name',
        'phone',
        'status',
        'join_date',
    ];

    protected $casts = [
        'join_date' => 'date',
    ];

    /*
    |--------------------------------------------------------------------------
    | PHONE NORMALIZATION (EXISTING BEHAVIOUR)
    |--------------------------------------------------------------------------
    */
    public function setPhoneAttribute($value): void
    {
        if ($value === null || trim((string) $value) === '') {
            $this->attributes['phone'] = null;

            return;
        }

        $phone = preg_replace('/\D+/', '', (string) $value);

        if (strlen($phone) === 10 && str_starts_with($phone, '0')) {
            $phone = '255' . substr($phone, 1);
        } elseif (
            strlen($phone) === 9
            && (str_starts_with($phone, '7') || str_starts_with($phone, '6'))
        ) {
            $phone = '255' . $phone;
        }

        $this->attributes['phone'] = $phone;
    }

    /*
    |--------------------------------------------------------------------------
    | EXISTING RELATIONSHIPS
    |--------------------------------------------------------------------------
    */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class);
    }

    public function balance(): HasOne
    {
        return $this->hasOne(MemberBalance::class);
    }

    public function smsReports(): HasMany
    {
        return $this->hasMany(SmsReport::class);
    }

    /*
    |--------------------------------------------------------------------------
    | EXISTING GROUP EVENT RELATIONSHIP (KEPT FOR COMPATIBILITY)
    |--------------------------------------------------------------------------
    */
    public function groupEventDebts(): BelongsToMany
    {
        return $this->belongsToMany(
            Event::class,
            'bagambakamo_event_member_debts',
            'member_id',
            'event_id'
        )->withPivot('amount')->withTimestamps();
    }

    /*
    |--------------------------------------------------------------------------
    | EXISTING PAYMENT AND MEMBERSHIP CALCULATIONS
    |--------------------------------------------------------------------------
    */
    public function getTotalPaidAttribute()
    {
        return $this->payments()->sum('amount');
    }

    public function getExpectedAmountAttribute()
    {
        $entry = 180000;
        $months = now()->month;
        $monthly = $months * 10000;

        return $entry + $monthly;
    }

    public function getTotalEventsAttribute()
    {
        $individualEventDebts = Event::query()
            ->where('beneficiary_scope', 'individual')
            ->where('member_id', '!=', $this->id)
            ->sum('contribution_per_member');

        $groupEventDebts = DB::table('bagambakamo_event_member_debts')
            ->where('member_id', $this->id)
            ->sum('amount');

        return $individualEventDebts + $groupEventDebts;
    }

    /*
    |--------------------------------------------------------------------------
    | SPECIAL CONTRIBUTIONS / SHARED EXPENDITURE DEBTS
    |--------------------------------------------------------------------------
    |
    | Contributions record an amount owed by the member. A payment is recorded
    | separately in bagambakamo_payments, so both pending and paid contribution
    | records remain part of the original amount due; payments offset that due.
    | Do not create a second Payment when assigning an obligation.
    |
    */
    public function getSpecialContributionsAttribute()
    {
        return $this->contributions()->sum('amount');
    }

    /*
    |--------------------------------------------------------------------------
    | OUTSTANDING MEMBER BALANCE
    |--------------------------------------------------------------------------
    */
    public function getBalanceAmountAttribute()
    {
        $balance = (
            $this->expected_amount
            + $this->total_events
            + $this->special_contributions
        ) - $this->total_paid;

        return $balance > 0 ? $balance : 0;
    }
}
