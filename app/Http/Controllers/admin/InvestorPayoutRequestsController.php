<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\HyperpayPayout;
use App\Models\User;
use App\Models\UserWallet;
use App\Models\InvestorCommissionWithdrawal;
use App\Services\HyperPayPayoutService;
use App\Exports\PayoutRequestsExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class InvestorPayoutRequestsController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view_payout_requests|view_investors', ['only' => ['index', 'getData', 'show', 'exportExcel']]);
        $this->middleware('permission:approve_payout_requests|save_investors', ['only' => ['approve', 'reject', 'checkStatus']]);
    }

    /**
     * Base query for investor payouts
     */
    protected function baseInvestorPayoutQuery()
    {
        return HyperpayPayout::where(function ($q) {
            $q->whereIn('payout_type', ['IPW', 'IWD', 'INV', 'ICW'])
              ->orWhereNotNull('source_commission_withdrawal_id')
              ->orWhereNotNull('source_capital_withdrawal_id')
              ->orWhere(function ($uq) {
                  $uq->whereNotNull('user_wallet_id')
                     ->whereHas('user', fn($userQ) => $userQ->where('investor', true));
              })
              ->orWhereNotNull('investor_wallet_id');
        });
    }

    /**
     * Display the Investor Payout Requests listing and metrics.
     */
    public function index()
    {
        $metrics = [
            'pending_approval_count'  => $this->baseInvestorPayoutQuery()->where('status', 'pending_approval')->count(),
            'pending_approval_amount' => $this->baseInvestorPayoutQuery()->where('status', 'pending_approval')->sum('amount'),
            'processing_count'        => $this->baseInvestorPayoutQuery()->whereIn('status', ['pending', 'processing'])->count(),
            'processing_amount'       => $this->baseInvestorPayoutQuery()->whereIn('status', ['pending', 'processing'])->sum('amount'),
            'completed_count'         => $this->baseInvestorPayoutQuery()->where('status', 'completed')->count(),
            'completed_amount'        => $this->baseInvestorPayoutQuery()->where('status', 'completed')->sum('amount'),
            'rejected_count'          => $this->baseInvestorPayoutQuery()->where('status', 'rejected')->count(),
            'failed_count'            => $this->baseInvestorPayoutQuery()->where('status', 'failed')->count(),
        ];

        // Fetch investors who have commission wallets or have investor role
        $investors = User::whereHas('userWallet')
            ->orWhereHas('investorWallet')
            ->select('id', 'name', 'phone')
            ->orderBy('name')
            ->get();

        return view('admin.investors.payout_requests.index', compact('metrics', 'investors'));
    }

    /**
     * Get DataTables JSON data for Investor Payout Requests.
     */
    public function getData(Request $request)
    {
        $query = $this->baseInvestorPayoutQuery()
            ->with(['user', 'userWallet', 'investorWallet', 'creator', 'approver', 'rejector', 'commissionWithdrawal', 'capitalWithdrawal'])
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            if ($request->status === 'processing') {
                $query->whereIn('status', ['pending', 'processing']);
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('investor_id')) {
            $query->where('user_id', $request->investor_id);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $totalRecords = (clone $query)->count();

        // Search
        if ($request->filled('search.value')) {
            $search = $request->input('search.value');
            $query->where(function ($q) use ($search) {
                $q->where('reference_id', 'like', "%{$search}%")
                  ->orWhere('payout_id', 'like', "%{$search}%")
                  ->orWhere('amount', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%")
                         ->orWhere('iban_number', 'like', "%{$search}%")
                         ->orWhere('beneficiary_name', 'like', "%{$search}%");
                  });
            });
        }

        $filteredRecords = (clone $query)->count();

        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        $payouts = $query->skip($start)->take($length)->get();

        $canApprove = auth()->user()->can('approve_payout_requests') || auth()->user()->can('save_investors');

        $data = $payouts->map(function ($payout) use ($canApprove) {
            $details = $payout->transaction_details ?? [];
            $beneficiaryName = $details['beneficiary_name'] ?? ($payout->user?->beneficiary_name ?? '—');
            $iban = $details['iban'] ?? ($payout->user?->iban_number ?? '—');
            $bankName = $details['bank_name'] ?? ($payout->user?->bank_name ?? '—');

            $isCapital = ($payout->payout_type === 'ICW' || $payout->source_capital_withdrawal_id);

            $investorHtml = '—';
            $walletUrl = null;
            if ($payout->user) {
                $investorName = e($payout->user->name ?? '—');
                $investorPhone = e($payout->user->phone ?? '');
                $walletUrl = $isCapital ? route('admin.investors.invest-wallet', $payout->user->id) : route('admin.user-wallets.show', $payout->user->id);
                $walletTitle = $isCapital ? 'محفظة الاستثمار' : 'محفظة العمولات';
                $investorHtml = "<div class='d-flex flex-column'>
                    <a href='{$walletUrl}' class='fw-bold text-primary text-decoration-none' title='{$walletTitle}'>{$investorName}</a>
                    <small class='text-muted'><i class='ti ti-phone me-1'></i>{$investorPhone}</small>
                </div>";
            }

            $sourceBadge = '';
            if ($payout->source_capital_withdrawal_id || $payout->payout_type === 'ICW') {
                $capId = $payout->source_capital_withdrawal_id ?: $payout->id;
                $sourceBadge = '<span class="badge bg-label-danger ms-1"><i class="ti ti-cash me-1"></i>سحب رأس مال #' . $capId . '</span>';
            } elseif ($payout->source_commission_withdrawal_id) {
                $sourceBadge = '<span class="badge bg-label-info ms-1"><i class="ti ti-file-text me-1"></i>طلب سحب عمولات #' . $payout->source_commission_withdrawal_id . '</span>';
            } elseif ($payout->payout_type === 'IPW') {
                $sourceBadge = '<span class="badge bg-label-primary ms-1"><i class="ti ti-wallet me-1"></i>محفظة العمولات</span>';
            }

            $bankHtml = "<div class='d-flex flex-column'>
                <span class='fw-semibold text-truncate' style='max-width: 180px;' title='{$beneficiaryName}'>{$beneficiaryName}</span>
                <small class='text-muted font-monospace'>{$iban}</small>
                <small class='text-secondary'>{$bankName}</small>
            </div>";

            // Status Badge
            $statusBadge = $payout->status_badge;

            // Audit
            $auditHtml = "<div class='d-flex flex-column small'>";
            if ($payout->creator) {
                $auditHtml .= "<span class='text-muted'>بواسطة: " . e($payout->creator->name) . "</span>";
            }
            if ($payout->approved_at && $payout->approver) {
                $auditHtml .= "<span class='text-success'>اعتماد: " . e($payout->approver->name) . "</span>";
            }
            if ($payout->rejected_at && $payout->rejector) {
                $auditHtml .= "<span class='text-danger'>رفض: " . e($payout->rejector->name) . "</span>";
            }
            $auditHtml .= "</div>";

            // Actions
            $actionsHtml = "<div class='d-inline-flex gap-1'>";
            
            // View Details Button
            $actionsHtml .= "<button type='button' class='btn btn-sm btn-icon btn-label-secondary view-details-btn' data-id='{$payout->id}' title='" . __('عرض التفاصيل') . "'>
                <i class='ti ti-eye'></i>
            </button>";

            if ($payout->status === 'pending_approval' && $canApprove) {
                // Approve Button (Triggers Manager Password Modal)
                $actionsHtml .= "<button type='button' class='btn btn-sm btn-icon btn-label-success approve-btn' data-id='{$payout->id}' data-reference='{$payout->reference_id}' data-amount='{$payout->amount}' data-investor='{$beneficiaryName}' title='" . __('اعتماد وصرف HyperPay') . "'>
                    <i class='ti ti-check'></i>
                </button>";

                // Reject Button
                $actionsHtml .= "<button type='button' class='btn btn-sm btn-icon btn-label-danger reject-btn' data-id='{$payout->id}' data-reference='{$payout->reference_id}' title='" . __('رفض الطلب') . "'>
                    <i class='ti ti-x'></i>
                </button>";
            }

            if (in_array($payout->status, ['pending', 'processing']) && $canApprove) {
                $actionsHtml .= "<button type='button' class='btn btn-sm btn-icon btn-label-info btn-check-status' data-id='{$payout->id}' data-reference='{$payout->reference_id}' title='" . __('الاستعلام المباشر من البنك') . "'>
                    <i class='ti ti-refresh'></i>
                </button>";
            }

            $actionsHtml .= "</div>";

            return [
                'id'              => $payout->id,
                'reference_id'    => "<span class='fw-bold text-heading font-monospace'>{$payout->reference_id}</span>" . $sourceBadge,
                'investor'        => $investorHtml,
                'bank_details'    => $bankHtml,
                'amount'          => "<span class='fw-bold text-success fs-6'>" . number_format($payout->amount, 2) . "</span> <small class='text-muted'>ر.س</small>",
                'status'          => $statusBadge,
                'created_at'      => $payout->created_at->format('Y-m-d H:i'),
                'audit'           => $auditHtml,
                'actions'         => $actionsHtml,
            ];
        });

        return response()->json([
            'draw'            => intval($request->input('draw')),
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data'            => $data,
        ]);
    }

    /**
     * Show full payout request details.
     */
    public function show($id)
    {
        $payout = $this->baseInvestorPayoutQuery()
            ->with(['user', 'userWallet', 'investorWallet', 'creator', 'approver', 'rejector', 'commissionWithdrawal', 'capitalWithdrawal'])
            ->findOrFail($id);

        $details = $payout->transaction_details ?? [];

        // Check for attached file (receipt/invoice)
        $attachment = null;
        if (!empty($details['image'])) {
            $filePath = $details['image'];
            $fileUrl = asset('storage/' . $filePath);
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
            $isPdf = ($extension === 'pdf');

            $attachment = [
                'file_url'  => $fileUrl,
                'extension' => $extension,
                'is_image'  => $isImage,
                'is_pdf'    => $isPdf,
            ];
        }

        $isCapital = ($payout->payout_type === 'ICW' || $payout->source_capital_withdrawal_id);
        $walletUrl = $payout->user ? ($isCapital ? route('admin.investors.invest-wallet', $payout->user->id) : route('admin.user-wallets.show', $payout->user->id)) : null;
        $balance = $isCapital
            ? ($payout->user?->investorWallet ? number_format($payout->user->investorWallet->balance, 2) : '0.00')
            : ($payout->userWallet ? number_format($payout->userWallet->balance, 2) : '0.00');

        return response()->json([
            'success' => true,
            'data'    => [
                'id'               => $payout->id,
                'reference_id'     => $payout->reference_id,
                'payout_id'        => $payout->payout_id ?? '—',
                'bulk_id'          => $payout->bulk_id ?? '—',
                'amount'           => number_format($payout->amount, 2),
                'status'           => $payout->status,
                'status_badge'     => $payout->status_badge,
                'payout_type'      => $payout->payout_type_name,
                'source_withdrawal_id' => $payout->source_commission_withdrawal_id ?? $payout->source_capital_withdrawal_id,
                'is_capital'       => $isCapital,
                'created_at'       => $payout->created_at->format('Y-m-d H:i:s'),
                'created_by'       => $payout->creator?->name ?? '—',
                'approved_at'      => $payout->approved_at ? $payout->approved_at->format('Y-m-d H:i:s') : null,
                'approved_by'      => $payout->approver?->name ?? null,
                'rejected_at'      => $payout->rejected_at ? $payout->rejected_at->format('Y-m-d H:i:s') : null,
                'rejected_by'      => $payout->rejector?->name ?? null,
                'rejection_reason' => $payout->rejection_reason ?? '—',
                'failure_reason'   => $payout->failure_reason ?? '—',
                'investor'         => [
                    'id'            => $payout->user?->id,
                    'name'          => $payout->user?->name ?? '—',
                    'phone'         => $payout->user?->phone ?? '—',
                    'email'         => $payout->user?->email ?? '—',
                    'wallet_url'    => $walletUrl,
                    'balance'       => $balance,
                ],
                'bank_details'     => [
                    'beneficiary_name' => $details['beneficiary_name'] ?? ($payout->user?->beneficiary_name ?? '—'),
                    'iban'             => $details['iban'] ?? ($payout->user?->iban_number ?? '—'),
                    'bic'              => $details['bic'] ?? ($payout->user?->bic_code ?? '—'),
                    'bank_name'        => $details['bank_name'] ?? ($payout->user?->bank_name ?? '—'),
                    'country'          => $details['country'] ?? ($payout->user?->bank_country ?? 'SA'),
                    'city'             => $details['city'] ?? ($payout->user?->bank_city ?? 'Riyadh'),
                    'address'          => $details['address1'] ?? ($payout->user?->bank_address1 ?? ($payout->user?->address ?? '—')),
                    'purpose'          => $details['purpose'] ?? 'BA',
                ],
                'notes'            => $details['description'] ?? '—',
                'image_url'        => $attachment && $attachment['is_image'] ? $attachment['file_url'] : null,
                'attachment'       => $attachment,
                'details'          => $details,
            ]
        ]);
    }

    /**
     * Approve and execute investor payout request to HyperPay API.
     */
    public function approve(Request $request, $id)
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        // 1. Verify Manager Password
        if (!Hash::check($request->password, auth()->user()->password)) {
            return response()->json([
                'success' => false,
                'message' => __('كلمة المرور الخاصة بك غير صحيحة.')
            ], 422);
        }

        $payout = $this->baseInvestorPayoutQuery()
            ->with(['user', 'userWallet', 'investorWallet', 'commissionWithdrawal', 'capitalWithdrawal'])
            ->findOrFail($id);

        if ($payout->status !== 'pending_approval') {
            return response()->json([
                'success' => false,
                'message' => __('هذا الطلب ليس بحالة بانتظار المصادقة.')
            ], 422);
        }

        $user = $payout->user;
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => __('تعذر العثور على بيانات المستثمر المرتبط بهذا الطلب.')
            ], 422);
        }

        $details = $payout->transaction_details ?? [];
        $beneficiaryName = $details['beneficiary_name'] ?? HyperPayPayoutService::formatBeneficiaryName($user->beneficiary_name ?: $user->name);
        $iban = str_replace(' ', '', $details['iban'] ?? $user->iban_number);
        $bic = $details['bic'] ?? $user->bic_code;
        
        // Ensure Saudi IBAN always has the verified official BIC
        if (str_starts_with(strtoupper($iban), 'SA')) {
            $saudiBank = HyperPayPayoutService::getSaudiBankInfoFromIban($iban);
            if (!empty($saudiBank['bic'])) {
                $bic = $saudiBank['bic'];
            }
        }

        $country = $details['country'] ?? ($user->bank_country ?? 'SA');
        $city = $details['city'] ?? ($user->bank_city ?? 'Riyadh');
        $address1 = $details['address1'] ?? ($user->bank_address1 ?? ($user->address ?: 'Riyadh'));
        $address2 = $details['address2'] ?? '.';
        $purpose = $details['purpose'] ?? 'BA';

        if (!$iban || !$bic || !$beneficiaryName) {
            return response()->json([
                'success' => false,
                'message' => __('بيانات التحويل البنكية غير مكتملة (اسم المستفيد أو الآيبان أو كود BIC).')
            ], 422);
        }

        // التحقق من صحة رقم الآيبان ومعيار Checksum قبل الإرسال
        $ibanCheck = HyperPayPayoutService::validateIbanChecksum($iban, 'المستثمر');
        if (!$ibanCheck['valid']) {
            $payout->update([
                'failure_reason' => $ibanCheck['message']
            ]);

            return response()->json([
                'success' => false,
                'message' => $ibanCheck['message']
            ], 422);
        }

        // 2. Dispatch to HyperPay Payout API
        $payoutService = app(HyperPayPayoutService::class);
        $payoutResponse = $payoutService->sendPayout([
            'amount'           => $payout->amount,
            'currency'         => 'SAR',
            'externalId'       => $payout->reference_id,
            'beneficiary_name' => $beneficiaryName,
            'address1'         => $address1,
            'address2'         => $address2,
            'city'             => $city,
            'country'          => $country,
            'iban'             => $iban,
            'bic'              => $bic,
            'purpose'          => $purpose,
            'description'      => "Payout Investor #{$user->id} " . substr($beneficiaryName, 0, 20)
        ]);

        if (!$payoutResponse['status']) {
            $payout->update([
                'failure_reason' => $payoutResponse['message']
            ]);

            return response()->json([
                'success' => false,
                'message' => $payoutResponse['message']
            ], 422);
        }

        $payoutId = $payoutResponse['data']['payoutId'] ?? 'N/A';
        $bulkId = $payoutResponse['data']['bulkId'] ?? 'N/A';

        // 3. Update Payout record to 'processing'
        $payout->update([
            'status'      => 'processing',
            'payout_id'   => $payoutId,
            'bulk_id'     => $bulkId,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        if ($payout->source_capital_withdrawal_id && $payout->capitalWithdrawal) {
            $payout->capitalWithdrawal->update([
                'status' => 'approved',
                'admin_notes' => ($payout->capitalWithdrawal->admin_notes ? $payout->capitalWithdrawal->admin_notes . ' | ' : '') . "تم إرسال التحويل للبنك عبر HyperPay (رقم العملية: {$payoutId})"
            ]);
        }

        if ($payout->source_commission_withdrawal_id && $payout->commissionWithdrawal) {
            $payout->commissionWithdrawal->update([
                'status' => 'processing',
                'admin_notes' => ($payout->commissionWithdrawal->admin_notes ? $payout->commissionWithdrawal->admin_notes . ' | ' : '') . "تم إرسال التحويل للبنك عبر HyperPay (رقم العملية: {$payoutId})"
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => __('تمت المصادقة على طلب الدفع للمستثمر وإرسال التحويل المالي إلى HyperPay بنجاح! العملية الآن قيد المعالجة البنكية وسيتم قيد الخصم في المحفظة فور تأكيدها.'),
            'data'    => [
                'payout_id' => $payoutId,
                'bulk_id'   => $bulkId,
            ]
        ]);
    }

    /**
     * Reject an investor payout request.
     */
    public function reject(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $payout = $this->baseInvestorPayoutQuery()->findOrFail($id);

        if ($payout->status !== 'pending_approval') {
            return response()->json([
                'success' => false,
                'message' => __('هذا الطلب ليس بحالة بانتظار المصادقة.')
            ], 422);
        }

        $payout->update([
            'status'           => 'rejected',
            'rejected_by'      => auth()->id(),
            'rejected_at'      => now(),
            'rejection_reason' => $request->reason,
        ]);

        if ($payout->source_capital_withdrawal_id) {
            $withdrawal = \App\Models\InvestorCapitalWithdrawal::find($payout->source_capital_withdrawal_id);
            if ($withdrawal && in_array($withdrawal->status, ['pending', 'approved', 'processing'])) {
                $withdrawal->update([
                    'status'           => 'rejected',
                    'admin_notes'      => ($withdrawal->admin_notes ? $withdrawal->admin_notes . ' | ' : '') . "تم رفض طلب الـ Payout: " . $request->reason,
                    'processed_by'     => auth()->id(),
                    'processed_at'     => now(),
                ]);
            }
        }

        if ($payout->source_commission_withdrawal_id) {
            $withdrawal = InvestorCommissionWithdrawal::find($payout->source_commission_withdrawal_id);
            if ($withdrawal && in_array($withdrawal->status, ['pending', 'processing'])) {
                $withdrawal->update([
                    'status'           => 'rejected',
                    'rejection_reason' => $request->reason,
                    'processed_by'     => auth()->id(),
                    'processed_at'     => now(),
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => __('تم رفض طلب الدفع عبر الـ Payout للمستثمر بنجاح دون أي مساس بمحفظة المستثمر.'),
        ]);
    }

    /**
     * Check live investor payout status directly from HyperPay API.
     */
    public function checkStatus($id)
    {
        try {
            $payout = $this->baseInvestorPayoutQuery()->findOrFail($id);

            if (!$payout->reference_id) {
                return response()->json(['success' => false, 'message' => __('لا يوجد رقم مرجع صحيح لهذا الطلب.')], 422);
            }

            $payoutService = app(HyperPayPayoutService::class);
            $response = $payoutService->checkPayoutStatus($payout->reference_id, $payout->payout_id);

            if (!$response['status'] && !in_array($response['code'] ?? '', ['63000', '90000', '77000'])) {
                return response()->json([
                    'success' => false,
                    'message' => $response['message'] ?? __('تعذر الاستعلام عن حالة الحوالة لدى بوابة HyperPay.')
                ], 422);
            }

            $statusCode = $response['code'] ?? '';
            $hyperpayStatus = $response['message'] ?? 'Unknown';

            if (in_array($payout->status, ['pending', 'processing'])) {
                if ($statusCode === '00000' || in_array($statusCode, ['63000', '77000'])) {
                    $payoutIdVal = $response['data']['payoutId'] ?? ($response['data']['payouts'][0]['payoutId'] ?? $payout->payout_id);
                    $webhookToken = \App\Models\Settings::getValue('hyperpay_webhook_token');
                    $webhookPayload = [
                        'payoutReference' => $payout->reference_id,
                        'responseCode'    => $statusCode,
                        'payoutId'        => $payoutIdVal,
                        'amount'          => $payout->amount,
                        'responseMessage' => $hyperpayStatus,
                        'hyperpayDetails' => $response['data'] ?? [],
                        'token'           => $webhookToken,
                    ];
                    $webhookRequest = new \Illuminate\Http\Request();
                    $webhookRequest->replace($webhookPayload);
                    app(\App\Http\Controllers\Api\HyperPayWebhookController::class)->handlePayout($webhookRequest);

                    $payout->refresh();
                }
            }

            return response()->json([
                'success' => true,
                'message' => __('الحالة المحدثة من HyperPay: ') . $hyperpayStatus,
                'data'    => [
                    'status'          => $payout->status,
                    'code'            => $statusCode,
                    'responseMessage' => $hyperpayStatus,
                    'raw'             => $response['data'] ?? [],
                ]
            ]);
        } catch (\Exception $e) {
            Log::error("[InvestorPayoutCheckStatus] Failed: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => __('حدث خطأ أثناء الاستعلام: ') . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Export Investor Payout Requests to Excel with KPI statistics.
     */
    public function exportExcel(Request $request)
    {
        $query = $this->baseInvestorPayoutQuery()
            ->with(['user', 'userWallet', 'investorWallet', 'creator', 'approver', 'rejector'])
            ->orderBy('id', 'desc');

        $filtersMeta = [];

        if ($request->filled('status')) {
            if ($request->status === 'processing') {
                $query->whereIn('status', ['pending', 'processing']);
            } else {
                $query->where('status', $request->status);
            }
            $filtersMeta['status_label'] = match ($request->status) {
                'pending_approval' => 'بانتظار المصادقة',
                'processing'       => 'قيد المعالجة بالبنك',
                'completed'        => 'مكتملة ومحولة بنجاح',
                'rejected'         => 'مرفوضة',
                'failed'           => 'فاشلة بالبوابة',
                default            => $request->status,
            };
        }

        if ($request->filled('investor_id')) {
            $query->where('user_id', $request->investor_id);
            $inv = User::find($request->investor_id);
            $filtersMeta['entity_name'] = $inv ? $inv->name : ('#' . $request->investor_id);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
            $filtersMeta['from_date'] = $request->from_date;
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
            $filtersMeta['to_date'] = $request->to_date;
        }

        $search = $request->input('search');
        if (is_array($search)) {
            $search = $search['value'] ?? null;
        }
        if (!empty($search)) {
            $filtersMeta['search'] = $search;
            $query->where(function ($q) use ($search) {
                $q->where('reference_id', 'like', "%{$search}%")
                  ->orWhere('payout_id', 'like', "%{$search}%")
                  ->orWhere('amount', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%")
                         ->orWhere('iban_number', 'like', "%{$search}%")
                         ->orWhere('beneficiary_name', 'like', "%{$search}%");
                  });
            });
        }

        $stats = [
            'total_count'             => (clone $query)->count(),
            'total_amount'            => (float) (clone $query)->sum('amount'),
            'completed_count'         => (clone $query)->where('status', 'completed')->count(),
            'completed_amount'        => (float) (clone $query)->where('status', 'completed')->sum('amount'),
            'pending_approval_count'  => (clone $query)->where('status', 'pending_approval')->count(),
            'pending_approval_amount' => (float) (clone $query)->where('status', 'pending_approval')->sum('amount'),
            'processing_count'        => (clone $query)->whereIn('status', ['pending', 'processing'])->count(),
            'processing_amount'       => (float) (clone $query)->whereIn('status', ['pending', 'processing'])->sum('amount'),
            'rejected_count'          => (clone $query)->where('status', 'rejected')->count(),
            'rejected_amount'         => (float) (clone $query)->where('status', 'rejected')->sum('amount'),
            'failed_count'            => (clone $query)->where('status', 'failed')->count(),
            'failed_amount'           => (float) (clone $query)->where('status', 'failed')->sum('amount'),
        ];

        $payouts = $query->get();
        $filename = 'investors_payout_requests_' . now()->format('Y-m-d_H-i-s') . '.xlsx';

        return Excel::download(new PayoutRequestsExport($payouts, 'investors', $stats, $filtersMeta), $filename);
    }
}
