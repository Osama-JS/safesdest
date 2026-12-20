<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class RestoreUserCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'user:restore {id=239 : رقم المستخدم المحذوف (افتراضياً 239 - الشريك الأساسي / هشام)}';

    /**
     * The console command description.
     */
    protected $description = 'استعادة مستخدم محذوف حذفاً ناعماً (تصفير deleted_at إلى NULL)';

    public function handle(): int
    {
        $id = (int) $this->argument('id');

        $user = User::withTrashed()->find($id);
        if (!$user) {
            $this->error("المستخدم رقم #{$id} غير موجود في قاعدة البيانات.");
            return self::FAILURE;
        }

        if (is_null($user->deleted_at)) {
            $this->info("المستخدم #{$user->id} ({$user->name} | {$user->email}) نشط بالفعل وغير محذوف.");
            return self::SUCCESS;
        }

        $oldDeletedAt = $user->deleted_at;
        $user->restore();

        $this->info("تمت استعادة المستخدم بنجاح!");
        $this->line("ID: #{$user->id}");
        $this->line("الاسم: {$user->name}");
        $this->line("البريد الإلكتروني: {$user->email}");
        $this->line("كان محذوفاً بتاريخ: {$oldDeletedAt}");

        if ($wallet = $user->userWallet) {
            $credit = (float) $wallet->transactions()->where('transaction_type', 'credit')->sum('amount');
            $debit  = (float) $wallet->transactions()->where('transaction_type', 'debit')->sum('amount');
            $this->line("محفظة العمولات (#{$wallet->id}) - الرصيد: " . number_format($credit - $debit, 2) . " ر.س");
        }

        return self::SUCCESS;
    }
}
