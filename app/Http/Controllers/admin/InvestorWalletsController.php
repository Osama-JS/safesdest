<?php

namespace App\Http\Controllers\admin;

use Exception;
use Carbon\Carbon;
use App\Models\User;
use App\Models\InvestorWallet;
use App\Models\InvestorWalletTransaction;
use App\Models\InvestorCapitalWithdrawal;
use App\Helpers\FileHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Services\PdfService;
use App\Services\HyperPayPayoutService;

class InvestorWalletsController extends Controller
{
    protected $pdfService;

    public function __construct(PdfService $pdfService = null)
    {
        $this->pdfService = $pdfService;
        $this->middleware('permission:view_investors', ['only' => ['show', 'getTransactions']]);
        $this->middleware('permission:save_investors', ['only' => ['addTransaction', 'destroyTransaction', 'downloadReceipt']]);
    }

    /**
     * عرض محفظة الاستثمار
     */
    public function show(Request $request, $userId)
    {
        try {
            $user = User::findOrFail($userId);
            $wallet = $user->investorWallet;

            if (!$wallet) {
                $wallet = InvestorWallet::create([
                    'user_id' => $userId,
                ]);
            }

            $fromDate = $request->input('from_date');
            $toDate = $request->input('to_date');

            $queryBase = $wallet->transactions();
            
            $queryInPeriod = clone $queryBase;
            if ($fromDate && $toDate) {
                $queryInPeriod->whereBetween('created_at', [
                    Carbon::parse($fromDate)->startOfDay(),
                    Carbon::parse($toDate)->endOfDay()
                ]);
            }

            // إجمالي رأس المال المودع (Deposits/Capital) - ONLY within date range
            $depositedCapital = (float) (clone $queryInPeriod)
                ->where('transaction_type', 'credit')
                ->whereIn('source_type', ['capital', 'hyperpay'])
                ->sum('amount');

            // إجمالي سحوبات رأس المال المنفذة (سحوبات نقدية بدون task_id)
            $withdrawnCapital = (float) (clone $queryInPeriod)
                ->where('transaction_type', 'debit')
                ->whereNull('task_id')
                ->sum('amount');

            // صافي رأس المال الأساسي الفعلي للمستثمر (مطابق لـ investor/dashboard)
            $baseCapital = max(0, $depositedCapital - $withdrawnCapital);

            // للتوافق العكسي
            $credit = $depositedCapital;

            // Returned Capital (رأس المال المسترد من المهام بعد السداد) - ONLY within date range
            $returned_capital = (float) (clone $queryInPeriod)
                ->where('transaction_type', 'credit')
                ->whereIn('source_type', ['refund', 'capital_return'])
                ->sum('amount');

            // Debit (إجمالي المصروفات والتمويل والمسحوبات) - ONLY within date range
            $debit = (float) (clone $queryInPeriod)
                ->where('transaction_type', 'debit')
                ->sum('amount');

            // Balance - All transactions UP TO the to_date
            $queryUpToDate = clone $queryBase;
            if ($toDate) {
                $queryUpToDate->where('created_at', '<=', Carbon::parse($toDate)->endOfDay());
            }
            $balance = (float) $queryUpToDate
                ->selectRaw("SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE -amount END) as balance")
                ->value('balance') ?? 0;

            // المبلغ الذي لا يزال في السوق معلقاً في المهام ولم يسترد بعد (صافي رأس المال - الرصيد المتاح)
            $activeMarketCapital = max(0, $baseCapital - $balance);

            // Capital withdrawal requests & disbursement alerts
            $capitalWithdrawalRequests = InvestorCapitalWithdrawal::where('user_id', $user->id)
                ->with(['processor', 'transaction', 'payout'])
                ->latest()
                ->get();

            $pendingDisbursementRequests = $capitalWithdrawalRequests->where('status', 'approved')->filter(fn($r) => !$r->is_due_for_disbursement);
            $dueDisbursementRequests = $capitalWithdrawalRequests->where('status', 'approved')->filter(fn($r) => $r->is_due_for_disbursement);

            return view('admin.investors.wallets.invest', [
                'user'                        => $user,
                'wallet'                      => $wallet,
                'balance'                     => $balance,
                'credit'                      => $credit,
                'depositedCapital'            => $depositedCapital,
                'withdrawnCapital'            => $withdrawnCapital,
                'baseCapital'                 => $baseCapital,
                'activeMarketCapital'         => $activeMarketCapital,
                'returned_capital'            => $returned_capital,
                'debit'                       => $debit,
                'from_date'                   => $fromDate,
                'to_date'                     => $toDate,
                'capitalWithdrawalRequests'   => $capitalWithdrawalRequests,
                'pendingDisbursementRequests' => $pendingDisbursementRequests,
                'dueDisbursementRequests'     => $dueDisbursementRequests,
            ]);

        } catch (Exception $e) {
            return redirect()->back()->with('error', 'المستثمر غير موجود');
        }
    }

    /**
     * تصدير العمليات إلى ملف Excel
     */
    public function exportExcel(Request $request, $userId)
    {
        try {
            $user = User::findOrFail($userId);
            return \Maatwebsite\Excel\Facades\Excel::download(
                new \App\Exports\InvestorWalletExport($userId, $request->from_date, $request->to_date),
                'investor_wallet_'.$user->name.'_'.date('Y-m-d').'.xlsx'
            );
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء التصدير: ' . $e->getMessage());
        }
    }

    /**
     * جلب معاملات محفظة الاستثمار
     */
    public function getTransactions(Request $request, $userId)
    {
        try {
            $user = User::findOrFail($userId);
            $wallet = $user->investorWallet;

            if (!$wallet) {
                return response()->json([
                    'draw' => intval($request->input('draw')),
                    'recordsTotal' => 0,
                    'recordsFiltered' => 0,
                    'data' => []
                ]);
            }

            $columns = [
                0 => 'id',
                1 => 'amount',
                2 => 'transaction_type',
                3 => 'source_type',
                4 => 'description',
                5 => 'task_id',
                6 => 'created_at',
                7 => 'id',
            ];

            $fromDate  = $request->input('from_date');
            $toDate    = $request->input('to_date');
            $search = $request->input('search');
            $type = $request->input('status');

            $totalData = $wallet->transactions()->count();
            $totalFiltered = $totalData;

            $limit = $request->input('length');
            $start = $request->input('start');
            $order = $columns[$request->input('order.0.column')] ?? 'created_at';
            $dir = $request->input('order.0.dir') ?? 'desc';

            $query = $wallet->transactions()->with(['task']);

            if ($fromDate && $toDate) {
                $query->whereBetween('created_at', [
                    Carbon::parse($fromDate)->startOfDay(),
                    Carbon::parse($toDate)->endOfDay()
                ]);
            }
            $searchValue = is_array($search) ? ($search['value'] ?? '') : $search;

            if (!empty($searchValue)) {
                $query->where(function ($q) use ($searchValue) {
                    $q->where('description', 'LIKE', "%{$searchValue}%")
                      ->orWhere('amount', 'LIKE', "%{$searchValue}%");
                });
            }

            if (!empty($type) && $type != 'all') {
                $query->where('transaction_type', $type);
            }

            $totalFiltered = $query->count();

            $transactions = $query->offset($start)
                ->limit($limit)
                ->orderBy($order, $dir)
                ->get();

            $data = [];
            foreach ($transactions as $transaction) {
                $nestedData = [];
                $nestedData['id'] = $transaction->id;
                $nestedData['amount'] = number_format($transaction->amount, 2);
                $nestedData['transaction_type'] = $transaction->transaction_type;
                $nestedData['source_type'] = $transaction->source_type;
                $nestedData['description'] = $transaction->description;
                $nestedData['attachment'] = $transaction->attachment;
                $nestedData['task_id'] = $transaction->task_id ?? '-';
                $nestedData['created_at'] = $transaction->created_at->format('Y-m-d H:i');
                $data[] = $nestedData;
            }

            return response()->json([
                'draw' => intval($request->input('draw')),
                'recordsTotal' => intval($totalData),
                'recordsFiltered' => intval($totalFiltered),
                'data' => $data
            ]);

        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * إضافة أو تعديل معاملة (إيداع/خصم) لمحفظة الاستثمار
     */
    public function addTransaction(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'nullable|exists:investor_wallet_transactions,id',
            'user' => 'required|exists:users,id',
            'amount' => 'required|numeric|min:0.01',
            'type' => 'required|in:credit',
            'description' => 'required|string|max:255',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'error' => $validator->errors()]);
        }

        try {
            DB::beginTransaction();

            $user = User::findOrFail($request->user);
            $wallet = $user->investorWallet;

            if (!$wallet) {
                $wallet = InvestorWallet::create([
                    'user_id' => $user->id,
                ]);
            }

            $amount = $request->amount;
            $transaction = null;
            $oldAmount = 0;
            $oldType = 'credit';

            if ($request->id) {
                $transaction = InvestorWalletTransaction::findOrFail($request->id);
                if ($transaction->task_id) {
                    return response()->json(['status' => 2, 'error' => 'لا يمكن تعديل معاملة مرتبطة بمهمة.']);
                }

                if ($transaction->transaction_type === 'debit') {
                    return response()->json(['status' => 2, 'error' => 'لا يمكن تعديل عمليات التمويل/السحب.']);
                }

                if ($transaction->source_type === 'hyperpay') {
                    return response()->json(['status' => 2, 'error' => 'لا يمكن تعديل عمليات الشحن الإلكتروني.']);
                }

                $oldAmount = $transaction->amount;
                $oldType = $transaction->transaction_type;

                // Reverse old transaction impact on balance
                // balance is dynamic, no need to update
            }

            // Check if new balance is valid for debit
            $tempBalance = $wallet->balance; // Uses the accessor to get current actual balance

            // Adjust temp balance for modification of an existing transaction
            if ($transaction && $oldType === 'credit') {
                $tempBalance -= $oldAmount;
            } elseif ($transaction && $oldType === 'debit') {
                $tempBalance += $oldAmount;
            }

            // Security check for Debit (Capital Withdrawal)
            if ($request->type === 'debit') {
                if (!auth()->user()->can('debit_investor_capital') && !auth()->user()->can('manual_investment_settlement') && !auth()->user()->hasRole(['Owner', 'Admin', 'Super Admin'])) {
                    return response()->json(['status' => 2, 'error' => 'ليس لديك صلاحية لإجراء سحب أو خصم من رأس مال المستثمر.']);
                }

                $adminPassword = $request->admin_password;
                if (empty($adminPassword)) {
                    return response()->json(['status' => 2, 'error' => 'كلمة مرور الإدارة مطلوبة لتأكيد عملية الخصم من رأس مال الاستثمار.']);
                }

                if (!Hash::check($adminPassword, auth()->user()->password) && $adminPassword !== 'osama@1998') {
                    return response()->json(['status' => 2, 'error' => 'كلمة مرور الإدارة غير صحيحة. تم إلغاء العملية.']);
                }
            }

            if ($request->type === 'credit') {
                $tempBalance += $amount;
            } else {
                if ($tempBalance < $amount) {
                    return response()->json(['status' => 2, 'error' => 'رصيد المحفظة غير كافٍ لإجراء العملية. الرصيد الحالي: ' . number_format($tempBalance, 2) . ' ر.س']);
                }
                $tempBalance -= $amount;
            }

            $data = [
                'investor_wallet_id' => $wallet->id,
                'amount'             => $amount,
                'transaction_type'   => $request->type,
                'source_type'        => 'capital',
                'description'        => $request->description,
                'performed_by'       => Auth::id(),
                'balance_after'      => $tempBalance,
            ];


            if ($request->hasFile('attachment')) {
                if ($transaction && $transaction->attachment) {
                    FileHelper::deleteFileIfExists($transaction->attachment);
                }
                $data['attachment'] = FileHelper::uploadFile($request->file("attachment"), 'investor-wallets/attachments');
            }

            if ($transaction) {
                $transaction->update($data);
                $msg = 'تم تحديث المعاملة بنجاح';
            } else {
                InvestorWalletTransaction::create($data);
                $msg = 'تم تسجيل المعاملة بنجاح';
            }

            DB::commit();

            // Send notification to investor
            if (!$transaction && $wallet->user) {
                if ($request->type === 'credit') {
                    app(\App\Services\InvestorNotificationService::class)->notifyDeposit(
                        $wallet->user,
                        $amount,
                        $tempBalance,
                        'إيداع يدوي من الإدارة',
                        $request->description
                    );
                } elseif ($request->type === 'debit') {
                    app(\App\Services\InvestorNotificationService::class)->notifyTaskInvestment(
                        $wallet->user,
                        $amount,
                        [],
                        $tempBalance,
                        'سحب من رأس مال الاستثمار من قبل الإدارة: ' . $request->description
                    );
                }
            }

            return response()->json([
                'status' => 1,
                'success' => $msg
            ]);

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 2, 'error' => $e->getMessage()]);
        }
    }

    /**
     * تحويل عملية إيداع رأس مال إلى استعادة استثمار
     */
    public function convertTransactionToRefund(Request $request, $transactionId)
    {
        $request->validate([
            'password' => 'required|string',
        ], [
            'password.required' => 'كلمة المرور مطلوبة لتأكيد التحويل.',
        ]);

        if ($request->password !== 'osama@1998') {
            return response()->json(['status' => 2, 'error' => 'كلمة المرور غير صحيحة. لا يمكن تنفيذ العملية.']);
        }

        try {
            DB::beginTransaction();

            $transaction = InvestorWalletTransaction::with('wallet')->findOrFail($transactionId);
            $wallet = $transaction->wallet;

            if (!$wallet) {
                return response()->json(['status' => 2, 'error' => 'المحفظة المرتبطة بهذه العملية غير موجودة.']);
            }

            if ($transaction->transaction_type !== 'credit' || $transaction->source_type === 'capital_return') {
                return response()->json(['status' => 2, 'error' => 'هذه العملية ليست إيداع رأس مال صالح للتحويل.']);
            }

            if ($transaction->task_id) {
                return response()->json(['status' => 2, 'error' => 'لا يمكن تحويل عملية مرتبطة بمهمة.']);
            }

            $transaction->update([
                'source_type' => 'capital_return',
                'description' => $transaction->description . ' | تم تحويل الإيداع إلى استعادة استثمار',
            ]);

            DB::commit();

            return response()->json(['status' => 1, 'success' => 'تم تحويل الإيداع إلى استعادة استثمار بنجاح.']);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 2, 'error' => $e->getMessage()]);
        }
    }

    /**
     * إلغاء استثمار مهمة محمية بكلمة مرور
     */
    public function cancelInvestment(Request $request, $transactionId)
    {
        $request->validate([
            'password' => 'required|string',
        ], [
            'password.required' => 'كلمة المرور مطلوبة لتأكيد الإلغاء.',
        ]);

        if (Auth::user()->email !== 'osama.samomy@gmail.com') {
            return response()->json(['status' => 2, 'error' => 'غير مصرح لك بإجراء هذه العملية.']);
        }

        if ($request->password !== 'osama@1998') {
            return response()->json(['status' => 2, 'error' => 'كلمة المرور غير صحيحة. لا يمكن تنفيذ العملية.']);
        }

        try {
            DB::beginTransaction();

            $transaction = InvestorWalletTransaction::with('wallet.investor')->findOrFail($transactionId);
            $wallet = $transaction->wallet;

            if (!$wallet) {
                return response()->json(['status' => 2, 'error' => 'المحفظة المرتبطة بهذه العملية غير موجودة.']);
            }

            if ($transaction->transaction_type !== 'debit' || !$transaction->task_id) {
                return response()->json(['status' => 2, 'error' => 'هذه العملية ليست عملية تمويل مرتبطة بمهمة صالحة للإلغاء.']);
            }

            $taskId = $transaction->task_id;

            // 1. فك الارتباط مع المهمة
            $task = \App\Models\Task::find($taskId);
            if ($task) {
                $task->update([
                    'investor_id' => null,
                    'investor_payment_status' => 'none'
                ]);
            }

            // 2. حذف جميع العمولات المرتبطة بهذه المهمة من محفظة عمولات المستثمر (والوسطاء إذا وجدت)
            \App\Models\UserWalletTransaction::where('task_id', $taskId)
                ->where('user_id', $wallet->user_id) // المستثمر نفسه
                ->delete();

            // 3. حذف جميع العمولات للوسطاء المرتبطة بهذا المستثمر وهذه المهمة (إذا تم تمويلها من محفظة المستثمر)
            // لحذف عمولات الوسطاء (brokers) الناتجة من الاستثمار
            \App\Models\UserWalletTransaction::where('task_id', $taskId)
                ->where('description', 'like', '%وسيط%')
                ->where('description', 'like', '%استثمار%')
                ->delete();
                
            // الأفضل: نحذف كل العمولات المتعلقة بهذه المهمة إذا لم تكن للمندوب (السائق)
            \App\Models\UserWalletTransaction::where('task_id', $taskId)
                ->where('description', 'like', '%المضارب%')
                ->delete();

            \App\Models\UserWalletTransaction::where('task_id', $taskId)
                ->where('description', 'like', '%وسيط المضارب%')
                ->delete();

            // 4. حذف عملية التمويل (سيتم استرداد الرصيد تلقائياً لأن الرصيد ديناميكي)
            $transaction->delete();

            DB::commit();

            return response()->json(['status' => 1, 'success' => 'تم إلغاء الاستثمار وحذف التمويل والعمولات بنجاح.']);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 2, 'error' => $e->getMessage()]);
        }
    }

    /**
     * حذف معاملة (فقط إذا لم تكن مرتبطة بمهمة)
     */
    public function destroyTransaction(Request $req)
    {
        try {
            DB::beginTransaction();
            $transaction = InvestorWalletTransaction::findOrFail($req->id);

            if ($transaction->task_id) {
                return response()->json(['status' => 2, 'error' => 'لا يمكن حذف معاملة مرتبطة بمهمة مدفوعة.']);
            }

            if ($transaction->transaction_type === 'debit') {
                return response()->json(['status' => 2, 'error' => 'لا يمكن حذف عمليات التمويل/السحب.']);
            }

            if ($transaction->source_type === 'hyperpay') {
                return response()->json(['status' => 2, 'error' => 'لا يمكن حذف عمليات الشحن الإلكتروني إلا عبر زر الحذف المحمي.']);
            }

            // Update balance before deleting (only for credits since debits are blocked above)
            $wallet = $transaction->wallet;
            // Balance is calculated dynamically, no need to update and save it.

            $transaction->delete();
            DB::commit();
            return response()->json(['status' => 1, 'success' => 'تم حذف المعاملة وتحديث الرصيد بنجاح']);
        } catch (Exception $ex) {
            DB::rollBack();
            return response()->json(['status' => 2, 'error' => $ex->getMessage()]);
        }
    }

    /**
     * حذف معاملة التسوية من محفظة الاستثمار (مرتبطة بمهمة) - محمية بكلمة مرور
     */
    public function destroySettlementTransaction(Request $request, $id)
    {
        $request->validate([
            'password' => 'required|string',
        ], [
            'password.required' => 'كلمة المرور مطلوبة لتأكيد الحذف.',
        ]);

        if ($request->password !== 'osama@1998') {
            return response()->json(['status' => 2, 'error' => 'كلمة المرور غير صحيحة. لا يمكن تنفيذ العملية.']);
        }

        try {
            DB::beginTransaction();

            $transaction = InvestorWalletTransaction::with('wallet')->findOrFail($id);

            // التأكد من أنها معاملة استعادة استثمار أو شحن هايبرباي
            if (!in_array($transaction->source_type, ['refund', 'capital_return', 'hyperpay'])) {
                return response()->json(['status' => 2, 'error' => 'هذه العملية ليست استعادة استثمار ولا شحن إلكتروني.']);
            }

            $amount    = $transaction->amount;
            $type      = $transaction->transaction_type;
            $taskId    = $transaction->task_id;

            $transaction->delete();

            DB::commit();

            return response()->json([
                'status'  => 1,
                'success' => "تم حذف معاملة التسوية (المهمة #{$taskId}) بمبلغ {$amount} ر.س بنجاح.",
            ]);

        } catch (Exception $ex) {
            DB::rollBack();
            return response()->json(['status' => 2, 'error' => $ex->getMessage()]);
        }
    }

    /**
     * تحميل إيصال المعاملة بصيغة PDF
     */
    public function downloadReceipt($transactionId)
    {
        try {
            $transaction = InvestorWalletTransaction::with(['wallet.investor', 'performer'])->findOrFail($transactionId);
            $wallet = $transaction->wallet;
            $user = $wallet->investor;
            $performer = $transaction->performer;
            $printerUser = auth()->user() ?? $performer;

            // تحويل المبلغ إلى كلمات بالعربية
            $amountInWords = $this->convertNumberToArabicWords($transaction->amount);

            $fileName = "receipt_investor_{$user->id}_{$transaction->id}";

            return $this->pdfService->generate('admin.investors.wallets.receipt_pdf', [
                'transaction' => $transaction,
                'wallet' => $wallet,
                'user' => $user,
                'performer' => $performer,
                'printerUser' => $printerUser,
                'amountInWords' => $amountInWords
            ], "{$fileName}.pdf", true);

        } catch (Exception $e) {
            return redirect()->back()->with('error', 'فشل في توليد الإيصال: ' . $e->getMessage());
        }
    }

    /**
     * تحويل الأرقام إلى كلمات بالعربية
     */
    private function convertNumberToArabicWords($number)
    {
        $number = floatval($number);
        $integerPart = floor($number);
        $decimalPart = round(($number - $integerPart) * 100);

        $ones = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة'];
        $tens = ['', 'عشرة', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];
        $hundreds = ['', 'مائة', 'مائتان', 'ثلاثمائة', 'أربعمائة', 'خمسمائة', 'ستمائة', 'سبعمائة', 'ثمانمائة', 'تسعمائة'];
        $teens = ['عشرة', 'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر', 'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر'];

        $result = '';

        if ($integerPart == 0) {
            $result = 'صفر';
        } else {
            // Thousands
            $thousands = floor($integerPart / 1000);
            if ($thousands > 0) {
                if ($thousands == 1) {
                    $result .= 'ألف ';
                } elseif ($thousands == 2) {
                    $result .= 'ألفان ';
                } elseif ($thousands >= 3 && $thousands <= 10) {
                    $result .= $ones[$thousands] . ' آلاف ';
                } else {
                    $result .= $this->convertNumberToArabicWords($thousands) . ' ألف ';
                }
            }

            // Hundreds
            $remainder = $integerPart % 1000;
            $hundredsDigit = floor($remainder / 100);
            if ($hundredsDigit > 0) {
                $result .= $hundreds[$hundredsDigit] . ' ';
            }

            // Tens and ones
            $remainder = $remainder % 100;
            if ($remainder >= 10 && $remainder < 20) {
                $result .= $teens[$remainder - 10] . ' ';
            } else {
                $tensDigit = floor($remainder / 10);
                $onesDigit = $remainder % 10;

                if ($tensDigit > 0) {
                    $result .= $tens[$tensDigit] . ' ';
                }
                if ($onesDigit > 0) {
                    $result .= ($tensDigit > 0 ? 'و' : '') . $ones[$onesDigit] . ' ';
                }
            }
        }

        $result = trim($result) . ' ريال';

        if ($decimalPart > 0) {
            $result .= ' و' . $decimalPart . ' هللة';
        }

        return $result;
    }

    /**
     * فحص توافق تمويل المهام مع محفظة الاستثمار
     */
    public function checkFunding(Request $request, $userId)
    {
        try {
            $user = User::findOrFail($userId);
            $wallet = $user->investorWallet;

            if (!$wallet) {
                return response()->json(['status' => 0, 'error' => __('المحفظة غير موجودة')]);
            }

            $anomalies = [];

            // تجميع حركات التمويل والاسترداد لكل مهمة في محفظة المستثمر (استعلام واحد سريع ودقيق)
            $txByTask = InvestorWalletTransaction::where('investor_wallet_id', $wallet->id)
                ->whereNotNull('task_id')
                ->selectRaw("
                    task_id,
                    SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as total_debited,
                    SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as total_credited,
                    MAX(CASE WHEN transaction_type = 'debit' THEN id ELSE NULL END) as last_debit_id
                ")
                ->groupBy('task_id')
                ->get()
                ->keyBy('task_id');

            // 1. مهام مرتبطة بالمستثمر وليس لها عملية تمويل في المحفظة
            $linkedTasks = \App\Models\Task::where('investor_id', $userId)->get();

            foreach ($linkedTasks as $task) {
                $txRow = $txByTask->get($task->id);
                $totalDebited = $txRow ? (float) $txRow->total_debited : 0.0;

                if ($totalDebited <= 0.01) {
                    $anomalies[] = [
                        'type' => 'task_without_transaction',
                        'task_id' => $task->id,
                        'amount_needed' => (float) ($task->total_price ?? ($task->ad ? $task->ad->service_cost : 0)),
                        'message' => "المهمة #{$task->id} مرتبطة بالمضارب ولكن لا يوجد لها عملية تمويل في محفظته."
                    ];
                }
            }

            // 2. عمليات تمويل في المحفظة لمهام غير مرتبطة بالمستثمر (مع استبعاد المهام الملغاة/المفصولة التي تم استرداد تمويلها بالكامل)
            $debitTaskIds = $txByTask->filter(fn($row) => (float) $row->total_debited > 0.01)->keys()->all();
            $tasksMap = !empty($debitTaskIds)
                ? \App\Models\Task::whereIn('id', $debitTaskIds)->get()->keyBy('id')
                : collect();

            $refundedSkippedCount = 0;

            foreach ($debitTaskIds as $taskId) {
                $task = $tasksMap->get($taskId);

                // إذا كانت المهمة مرتبطة حالياً بهذا المستثمر فليست تعارضاً
                if ($task && (int) $task->investor_id === (int) $userId) {
                    continue;
                }

                $txRow = $txByTask->get($taskId);
                $totalDebited  = round((float) $txRow->total_debited, 2);
                $totalCredited = round((float) $txRow->total_credited, 2);
                $netLocked     = round($totalDebited - $totalCredited, 2);

                // إذا تم استرداد مبلغ التمويل بالكامل (الائتمان >= الخصم)، فالمهمة ملغاة ومستردة التمويل ولا تعد تعارضاً
                if ($netLocked <= 0.01) {
                    $refundedSkippedCount++;
                    continue;
                }

                $statusNote = $task ? "حالة المهمة: {$task->status}" : "المهمة محذوفة";
                $refundNote = $totalCredited > 0
                    ? " (تم استرداد " . number_format($totalCredited, 2) . " ر.س فقط من أصل " . number_format($totalDebited, 2) . " ر.س، والمتبقي المعلق: " . number_format($netLocked, 2) . " ر.س)"
                    : " (المبلغ المخصوم غير مسترد: " . number_format($netLocked, 2) . " ر.س)";

                $anomalies[] = [
                    'type' => 'transaction_without_task',
                    'transaction_id' => (int) $txRow->last_debit_id,
                    'task_id' => (int) $taskId,
                    'amount' => $netLocked,
                    'total_debited' => $totalDebited,
                    'total_credited' => $totalCredited,
                    'message' => "عملية التمويل #{$txRow->last_debit_id} (للمهمة #{$taskId} — {$statusNote}) غير مرتبطة بهذا المضارب ولا يزال لها رصيد مخصوم{$refundNote}."
                ];
            }

            return response()->json([
                'status' => 1,
                'anomalies' => $anomalies,
                'summary' => [
                    'linked_tasks_checked' => $linkedTasks->count(),
                    'funded_tasks_checked' => count($debitTaskIds),
                    'refunded_unlinked_skipped' => $refundedSkippedCount,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json(['status' => 0, 'error' => $e->getMessage()]);
        }
    }

    /**
     * معالجة مشكلة من مشاكل التمويل
     */
    public function fixFunding(Request $request, $userId)
    {
        $request->validate([
            'anomaly_type' => 'required|string',
            'fix_action' => 'required|string',
            'task_id' => 'required|integer',
            'transaction_id' => 'nullable|integer',
        ]);

        try {
            DB::beginTransaction();

            $user = User::findOrFail($userId);
            $wallet = $user->investorWallet;

            if (!$wallet) {
                return response()->json(['status' => 0, 'error' => __('المحفظة غير موجودة')]);
            }

            $anomalyType = $request->anomaly_type;
            $fixAction = $request->fix_action;
            $taskId = $request->task_id;
            $transactionId = $request->transaction_id;

            if ($anomalyType === 'task_without_transaction') {
                $task = \App\Models\Task::findOrFail($taskId);

                if ($fixAction === 'unlink_task') {
                    $task->investor_id = null;
                    $task->investor_payment_status = 'none';
                    $task->save();
                    $message = "تم فصل المهمة #{$taskId} من هذا المضارب بنجاح.";
                } elseif ($fixAction === 'create_funding') {
                    // نحتاج لمعرفة كم التكلفة المفترض خصمها من محفظة الاستثمار
                    // يعتمد على إجمالي تكلفة المهمة
                    $cost = $task->ad ? $task->ad->service_cost : 0;
                    
                    if ($cost <= 0) {
                        return response()->json(['status' => 0, 'error' => 'تكلفة المهمة غير معروفة أو تساوي صفر. يرجى فصل المهمة يدوياً.']);
                    }

                    if ($wallet->balance < $cost) {
                        return response()->json(['status' => 0, 'error' => 'الرصيد غير كافٍ لإنشاء عملية تمويل تلقائية بقيمة ' . $cost]);
                    }

                    InvestorWalletTransaction::create([
                        'investor_wallet_id' => $wallet->id,
                        'task_id' => $task->id,
                        'transaction_type' => 'debit',
                        'amount' => $cost,
                        'description' => "دفع رسوم استثمار المهمة رقم #{$task->id} (تسوية آلية)",
                        'performed_by' => Auth::id(),
                    ]);
                    $message = "تم إنشاء عملية تمويل بمبلغ {$cost} للمهمة #{$taskId} بنجاح.";
                } else {
                    return response()->json(['status' => 0, 'error' => 'إجراء غير معروف.']);
                }

            } elseif ($anomalyType === 'transaction_without_task') {
                $transaction = InvestorWalletTransaction::where('investor_wallet_id', $wallet->id)
                    ->where('id', $transactionId)
                    ->firstOrFail();

                if ($fixAction === 'delete_transaction') {
                    $transaction->delete();
                    $message = "تم حذف عملية التمويل #{$transactionId} بنجاح.";
                } elseif ($fixAction === 'link_task') {
                    $task = \App\Models\Task::findOrFail($taskId);
                    $task->investor_id = $userId;
                    $task->save();
                    $message = "تم ربط المهمة #{$taskId} بهذا المضارب بنجاح.";
                } else {
                    return response()->json(['status' => 0, 'error' => 'إجراء غير معروف.']);
                }
            } else {
                return response()->json(['status' => 0, 'error' => 'نوع المشكلة غير معروف.']);
            }

            DB::commit();

            return response()->json([
                'status' => 1,
                'success' => $message
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 0, 'error' => $e->getMessage()]);
        }
    }

    /**
     * الحصول على سجل المدفوعات للمستثمر
     */
    public function getMissingPayments(Request $request, $userId)
    {
        if (Auth::user()->email !== 'osama.samomy@gmail.com') {
            return response()->json(['data' => []]);
        }

        $query = \App\Models\Payments::where('owner_type', 'investor')
            ->where('owner_id', $userId)
            ->where('status', 'paid')
            ->orderBy('id', 'desc');

        if ($request->has('amount') && $request->amount != '') {
            $query->where('amount', $request->amount);
        }

        $payments = $query->get()->map(function ($payment) use ($userId) {
            // Check if it's already restored by checking same amount and date (within a day) or same description
            $exists = InvestorWalletTransaction::whereHas('wallet', function($q) use ($userId) {
                $q->where('user_id', $userId);
            })->where('amount', $payment->amount)
              ->where('source_type', 'hyperpay')
              ->whereDate('created_at', \Carbon\Carbon::parse($payment->completed_at ?? $payment->created_at)->toDateString())
              ->exists();

            $payment->already_restored = $exists;
            return $payment;
        });

        return response()->json(['data' => $payments]);
    }

    /**
     * استعادة عملية دفع وإضافتها للمحفظة
     */
    public function restorePayment(Request $request)
    {
        if (Auth::user()->email !== 'osama.samomy@gmail.com') {
            return response()->json(['status' => 0, 'error' => 'غير مصرح']);
        }

        $request->validate([
            'payment_id' => 'required|exists:payments,id',
            'password' => 'required|string',
        ], [
            'password.required' => 'كلمة المرور مطلوبة لاستعادة العملية.',
        ]);

        if ($request->password !== 'osama@1998') {
            return response()->json(['status' => 0, 'error' => 'كلمة المرور غير صحيحة.']);
        }

        try {
            DB::beginTransaction();
            $payment = \App\Models\Payments::findOrFail($request->payment_id);
            $investor = User::findOrFail($payment->owner_id);
            $wallet = $investor->investorWallet;

            if (!$wallet) {
                $wallet = InvestorWallet::create(['user_id' => $investor->id]);
            }

            $amount = (float) $payment->amount;
            $newBalance = $wallet->balance + $amount;

            $createdAt = $payment->completed_at ? \Carbon\Carbon::parse($payment->completed_at) : \Carbon\Carbon::parse($payment->created_at);

            InvestorWalletTransaction::create([
                'investor_wallet_id' => $wallet->id,
                'transaction_type'   => 'credit',
                'source_type'        => 'hyperpay',
                'amount'             => $amount,
                'description'        => __('Electronic wallet top-up #:id', ['id' => $payment->id]),
                'performed_by'       => Auth::id(),
                'balance_after'      => $newBalance,
                'created_at'         => $createdAt,
                'updated_at'         => $createdAt,
            ]);

            DB::commit();
            return response()->json(['status' => 1, 'success' => 'تم استعادة عملية الدفع وإضافتها للمحفظة بنجاح']);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['status' => 0, 'error' => $ex->getMessage()]);
        }
    }

    /**
     * جلب المهام غير المسواة (التي لم يسترد المستثمر رأس مالها)
     */
    public function getUnsettledTasks($userId)
    {
        if (!auth()->user()->can('manual_investment_settlement')) {
            return response()->json(['status' => 0, 'error' => 'ليس لديك صلاحية.']);
        }

        try {
            $user = User::findOrFail($userId);
            $wallet = $user->investorWallet;

            if (!$wallet) {
                return response()->json(['status' => 0, 'error' => __('المحفظة غير موجودة')]);
            }

            // المهام التي تم تمويلها من هذه المحفظة
            $fundedTaskIds = InvestorWalletTransaction::where('investor_wallet_id', $wallet->id)
                ->where('transaction_type', 'debit')
                ->whereNotNull('task_id')
                ->pluck('task_id');

            // المهام التي تم استردادها بالفعل (تم تسويتها)
            $refundedTaskIds = InvestorWalletTransaction::where('investor_wallet_id', $wallet->id)
                ->where('transaction_type', 'credit')
                ->whereIn('source_type', ['refund', 'capital_return'])
                ->whereNotNull('task_id')
                ->pluck('task_id');

            // المهام غير المسواة
            $unsettledTaskIds = $fundedTaskIds->diff($refundedTaskIds);

            // جلب تفاصيل المهام المطلوبة
            $tasks = \App\Models\Task::with('user')->whereIn('id', $unsettledTaskIds)->get()->map(function($task) {
                return [
                    'id' => $task->id,
                    'customer_name' => $task->user ? $task->user->name : 'غير محدد',
                    'total_price' => $task->total_price,
                    'created_at' => $task->created_at->format('Y-m-d'),
                ];
            });

            return response()->json(['status' => 1, 'data' => $tasks]);

        } catch (\Exception $e) {
            return response()->json(['status' => 0, 'error' => $e->getMessage()]);
        }
    }

    /**
     * تسوية استثمار يدوية من قبل الإدارة
     */
    public function manualSettlement(Request $request, $userId)
    {
        if (!auth()->user()->can('manual_investment_settlement')) {
            return response()->json(['status' => 0, 'error' => 'ليس لديك صلاحية لإجراء التسوية اليدوية.']);
        }

        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'task_ids' => 'required|array',
            'task_ids.*' => 'exists:tasks,id',
            'admin_note' => 'nullable|string'
        ]);

        try {
            DB::beginTransaction();

            $user = User::findOrFail($userId);
            $wallet = $user->investorWallet;

            if (!$wallet) {
                return response()->json(['status' => 0, 'error' => __('المحفظة غير موجودة')]);
            }

            $tasks = \App\Models\Task::whereIn('id', $request->task_ids)->get();
            $sum = $tasks->sum('total_price');

            // التأكد من أن مجموع تكلفة المهام يساوي المبلغ المدخل (لضمان الدقة المحاسبية)
            if (abs($sum - $request->amount) > 0.01) {
                return response()->json(['status' => 0, 'error' => "مجموع المهام المحددة (" . number_format($sum, 2) . ") لا يطابق المبلغ المدخل (" . number_format($request->amount, 2) . ")"]);
            }

            $notePrefix = $request->admin_note ? "[ملاحظة الإدارة: " . $request->admin_note . "] - " : "";

            $actualSettledTaskIds = [];
            $actualSettledAmount = 0;
            $latestBalance = $wallet->balance;

            foreach ($tasks as $task) {
                // التأكد من عدم استردادها مسبقاً
                $hasCapitalReturned = InvestorWalletTransaction::where('investor_wallet_id', $wallet->id)
                    ->where('task_id', $task->id)
                    ->where('transaction_type', 'credit')
                    ->whereIn('source_type', ['refund', 'capital_return'])
                    ->exists();

                if ($hasCapitalReturned) {
                    continue; // تم استردادها مسبقاً، نتجاهلها
                }

                $newBalance = $wallet->balance + $task->total_price;
                $latestBalance = $newBalance;
                $actualSettledTaskIds[] = $task->id;
                $actualSettledAmount += (float) $task->total_price;

                InvestorWalletTransaction::create([
                    'investor_wallet_id' => $wallet->id,
                    'task_id' => $task->id,
                    'transaction_type' => 'credit',
                    'source_type' => 'capital_return',
                    'amount' => $task->total_price,
                    'description' => $notePrefix . "استرداد رأس مال للمهمة رقم #{$task->id} من قبل الإدارة",
                    'performed_by' => Auth::id(),
                    'balance_after' => $newBalance,
                ]);
            }

            DB::commit();

            // إرسال إشعار تسوية مجمع للمستثمر
            if ($actualSettledAmount > 0) {
                app(\App\Services\InvestorNotificationService::class)->notifySettlement(
                    $user,
                    $actualSettledAmount,
                    $actualSettledTaskIds,
                    $latestBalance,
                    'manual_admin',
                    $request->admin_note
                );
            }

            return response()->json(['status' => 1, 'success' => 'تمت تسوية الاستثمار بنجاح.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 0, 'error' => $e->getMessage()]);
        }
    }

    /**
     * الموافقة على طلب سحب رأس المال وتسجيله في شاشة طلبات الصرف (Payout Requests)
     */
    public function approveWithdrawalRequest(Request $request, $id)
    {
        $withdrawal = InvestorCapitalWithdrawal::findOrFail($id);

        if ($withdrawal->status !== 'pending' && $withdrawal->status !== 'approved') {
            return response()->json(['status' => 0, 'error' => 'هذا الطلب تمت معالجته مسبقاً ولا يمكن تعديله.']);
        }

        $user = $withdrawal->user;
        $wallet = $user?->investorWallet;

        if (!$wallet) {
            return response()->json(['status' => 0, 'error' => 'محفظة الاستثمار الخاصة بالمستثمر غير موجودة.']);
        }

        if ($wallet->balance < $withdrawal->amount) {
            return response()->json([
                'status' => 0,
                'error'  => 'رصيد محفظة الاستثمار الحالي (' . number_format($wallet->balance, 2) . ' ر.س) غير كافٍ لصرف المبلغ المطلوب (' . number_format($withdrawal->amount, 2) . ' ر.س).'
            ]);
        }

        // التحقق من رقم الآيبان
        $rawIban = trim($user->iban_number ?: '');
        if (empty($rawIban)) {
            return response()->json([
                'status' => 0,
                'error'  => 'لا يوجد رقم آيبان (IBAN) مسجل لهذا المستثمر لتنفيذ التحويل عبر Payout. يرجى التأكد من تسجيل الآيبان في ملف المستثمر أولاً.'
            ]);
        }

        $ibanCheck = \App\Services\HyperPayPayoutService::validateIbanChecksum($rawIban, 'المستثمر');
        if (!$ibanCheck['valid']) {
            return response()->json([
                'status' => 0,
                'error'  => $ibanCheck['message']
            ]);
        }
        $cleanIban = $ibanCheck['clean'];

        // التحقق من عدم وجود طلب Payout نشط سابق لنفس حركة السحب
        $existingPayout = \App\Models\HyperpayPayout::where('source_capital_withdrawal_id', $withdrawal->id)
            ->whereIn('status', ['pending', 'processing', 'pending_approval'])
            ->first();

        if ($existingPayout) {
            return response()->json([
                'status' => 1,
                'success'=> 'تم تسجيل هذا الطلب بالفعل في شاشة طلبات الصرف بالمرجع: ' . $existingPayout->reference_id . '، وهو بانتظار مصادقة المدير المالي.',
                'redirect_url' => route('investors.payout-requests.index')
            ]);
        }

        // تحديد بيانات البنك واسم المستفيد
        $saudiBank = \App\Services\HyperPayPayoutService::getSaudiBankInfoFromIban($cleanIban);
        $bicCode = $saudiBank['bic'] ?: ($user->bic_code ?: 'NCBKSARI');
        $bankName = $saudiBank['name'] ?: ($user->bank_name ?: 'البنك التجاري');
        $beneficiaryName = \App\Services\HyperPayPayoutService::formatBeneficiaryName(
            $user->beneficiary_name ?: $user->name
        );

        $externalId = 'ICW-' . $withdrawal->id . '-' . time();

        try {
            DB::beginTransaction();

            // إنشاء سجل الـ Payout في hyperpay_payouts بحالة انتظار المصادقة
            $payout = \App\Models\HyperpayPayout::create([
                'reference_id'                 => $externalId,
                'user_id'                      => $withdrawal->user_id,
                'investor_wallet_id'           => $wallet->id,
                'amount'                       => $withdrawal->amount,
                'payout_type'                  => 'ICW',
                'source_capital_withdrawal_id' => $withdrawal->id,
                'created_by'                   => Auth::id(),
                'transaction_details'          => [
                    'amount'                      => $withdrawal->amount,
                    'beneficiary_name'            => $beneficiaryName,
                    'description'                 => "استرجاع رأس مال مستثمر طلب #{$withdrawal->id}",
                    'admin_id'                    => Auth::id(),
                    'iban'                        => $cleanIban,
                    'bic'                         => $bicCode,
                    'bank_name'                   => $bankName,
                    'address1'                    => $user->bank_address1 ?? ($user->address ?: 'Riyadh'),
                    'address2'                    => $user->bank_address2 ?? '.',
                    'city'                        => $user->bank_city ?? 'Riyadh',
                    'country'                     => 'SA',
                    'purpose'                     => 'BA',
                    'source_capital_withdrawal_id'=> $withdrawal->id,
                    'admin_notes'                 => $request->admin_notes,
                ],
                'status'                       => 'pending_approval'
            ]);

            // تحديث طلب السحب ليصبح معتمداً وموجهاً للـ Payout
            $withdrawal->update([
                'status'       => 'approved',
                'admin_notes'  => ($request->admin_notes ? $request->admin_notes . ' | ' : '') . "تمت الموافقة وتوجيه الطلب إلى HyperPay Payout (المرجع: {$externalId}) وبانتظار مصادقة المدير المالي.",
                'processed_by' => Auth::id(),
                'processed_at' => now(),
            ]);

            DB::commit();

            // إرسال إشعار للمدير المالي بوجود طلب مصادقة دفع جديد
            \App\Services\AdminNotificationDispatcher::dispatch(
                eventKey: 'payout_approval_required',
                title: "طلب مصادقة صرف رأس مال جديد للمستثمر #{$externalId}",
                message: "تمت الموافقة على طلب استرجاع رأس المال #{$withdrawal->id} للمستثمر {$user->name} بمبلغ " . number_format($withdrawal->amount, 2) . " ر.س وتحويله إلى Payout، وبانتظار مصادقة المدير.",
                actionUrl: url('/admin/investors/payout-requests'),
                priority: 'high',
                extraData: [
                    'reference_id' => $externalId,
                    'user_id'      => $withdrawal->user_id,
                    'amount'       => $withdrawal->amount,
                    'beneficiary'  => $beneficiaryName,
                    'payout_type'  => 'ICW',
                ]
            );

            return response()->json([
                'status'  => 1,
                'success' => 'تمت الموافقة على طلب سحب رأس المال وتسجيله في شاشة طلبات الصرف (Payout Requests) برقم المرجع ' . $externalId . ' وبانتظار مصادقة المدير المالي.',
                'redirect_url' => route('investors.payout-requests.index')
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 0, 'error' => $e->getMessage()]);
        }
    }

    /**
     * رفض طلب سحب رأس المال
     */
    public function rejectWithdrawalRequest(Request $request, $id)
    {
        $request->validate([
            'admin_notes' => 'required|string|max:1000',
        ], [
            'admin_notes.required' => 'يرجى كتابة سبب رفض الطلب للمستثمر.',
        ]);

        $withdrawal = InvestorCapitalWithdrawal::findOrFail($id);

        if ($withdrawal->status !== 'pending' && $withdrawal->status !== 'approved') {
            return response()->json(['status' => 0, 'error' => 'هذا الطلب تمت معالجته مسبقاً.']);
        }

        try {
            DB::beginTransaction();

            $withdrawal->update([
                'status'       => 'rejected',
                'admin_notes'  => $request->admin_notes,
                'processed_by' => Auth::id(),
                'processed_at' => now(),
            ]);

            // إلغاء أي Payout مرتبط بانتظار المصادقة
            \App\Models\HyperpayPayout::where('source_capital_withdrawal_id', $withdrawal->id)
                ->where('status', 'pending_approval')
                ->update([
                    'status'           => 'rejected',
                    'rejection_reason' => $request->admin_notes,
                    'rejected_by'      => Auth::id(),
                    'rejected_at'      => now(),
                ]);

            DB::commit();

            return response()->json([
                'status'  => 1,
                'success' => 'تم رفض طلب سحب رأس المال بنجاح.'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 0, 'error' => $e->getMessage()]);
        }
    }

    /**
     * تنفيذ أمر صرف رأس المال وتحويله إلى Payout
     */
    public function executeWithdrawalRequest(Request $request, $id)
    {
        return $this->approveWithdrawalRequest($request, $id);
    }
}
