<?php

namespace App\Models;

use App\Traits\LogsActivity;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvestorWallet extends Model
{
    use LogsActivity;

    use SoftDeletes;

    protected $table = 'investor_wallets';

    protected $fillable = [
        'user_id',
        'status',
        'notes',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    protected $dates = ['deleted_at'];

    /**
     * العلاقة مع المستثمر (User)
     */
    public function investor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * العلاقة مع حركات المحفظة
     */
    public function transactions()
    {
        return $this->hasMany(InvestorWalletTransaction::class, 'investor_wallet_id');
    }

    /**
     * العلاقة مع طلبات سحب رأس المال
     */
    public function capitalWithdrawals()
    {
        return $this->hasMany(InvestorCapitalWithdrawal::class, 'investor_wallet_id');
    }

    /**
     * حساب الرصيد الدفتري الحالي (credit - debit)
     */
    public function getBalanceAttribute(): float
    {
        return (float) $this->transactions()
            ->selectRaw("SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE -amount END) as balance")
            ->value('balance') ?? 0;
    }

    /**
     * إجمالي المبالغ المحجوزة لطلبات سحب رأس المال قيد المعالجة (لم تُخصم دفترياً بعد)
     */
    public function getReservedCapitalAttribute(): float
    {
        return (float) $this->capitalWithdrawals()
            ->whereIn('status', ['pending', 'approved', 'processing'])
            ->whereNull('investor_wallet_transaction_id')
            ->sum('amount');
    }

    /**
     * الرصيد المتاح فعلياً للاستثمار أو طلب سحب جديد (الرصيد الدفتري - المحجوز)
     */
    public function getAvailableBalanceAttribute(): float
    {
        return max(0.0, round($this->balance - $this->reserved_capital, 2));
    }

    /**
     * إجمالي الإيداعات (رأس المال)
     */
    public function getCreditAttribute(): float
    {
        return (float) $this->transactions()
            ->where('transaction_type', 'credit')
            ->whereIn('source_type', ['capital', 'hyperpay'])
            ->sum('amount');
    }

    /**
     * إجمالي استعادة الاستثمار (المبالغ المستردة)
     */
    public function getReturnedCapitalAttribute(): float
    {
        return (float) $this->transactions()
            ->where('transaction_type', 'credit')
            ->whereIn('source_type', ['refund', 'capital_return'])
            ->sum('amount');
    }

    /**
     * إجمالي المسحوبات (المدفوع للمهام)
     */
    public function getDebitAttribute(): float
    {
        return (float) $this->transactions()->where('transaction_type', 'debit')->sum('amount');
    }

    /**
     * Scope للمحافظ النشطة
     */
    public function scopeActive($query)
    {
        return $query->where('status', true);
    }
}
