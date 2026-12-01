<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\HyperpayPayout;
use App\Models\WithdrawalRequest;
use App\Models\Driver;
use App\Services\HyperPayPayoutService;
use App\Exports\PayoutRequestsExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class PayoutRequestsController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view_payout_requests', ['only' => ['index', 'getData', 'show', 'exportExcel']]);
        $this->middleware('permission:approve_payout_requests', ['only' => ['approve', 'reject', 'checkStatus']]);
    }

    /**
     * Base query for driver payouts only
     */
    protected function baseDriverPayoutQuery()
    {
        return HyperpayPayout::where(function ($q) {
            $q->whereNotNull('driver_id')
              ->orWhereNotNull('wallet_id')
              ->orWhereNotNull('source_withdrawal_id')
              ->orWhereIn('payout_type', ['WD', 'MT', 'WP']);
        })->whereNull('team_id')
          ->whereNull('team_wallet_id')
          ->whereNull('user_id')
          ->whereNull('user_wallet_id')
          ->whereNotIn('payout_type', ['TPW', 'TWM', 'TWP', 'IPW', 'IWD', 'UWP', 'INV']);
    }

    /**
     * Display the Payout Requests listing and metrics.
     */
    public function index()
    {
        $metrics = [
            'pending_approval_count'  => $this->baseDriverPayoutQuery()->where('status', 'pending_approval')->count(),
            'pending_approval_amount' => $this->baseDriverPayoutQuery()->where('status', 'pending_approval')->sum('amount'),
            'processing_count'        => $this->baseDriverPayoutQuery()->whereIn('status', ['pending', 'processing'])->count(),
            'processing_amount'       => $this->baseDriverPayoutQuery()->whereIn('status', ['pending', 'processing'])->sum('amount'),
            'completed_count'         => $this->baseDriverPayoutQuery()->where('status', 'completed')->count(),
            'completed_amount'        => $this->baseDriverPayoutQuery()->where('status', 'completed')->sum('amount'),
            'rejected_count'          => $this->baseDriverPayoutQuery()->where('status', 'rejected')->count(),
            'failed_count'            => $this->baseDriverPayoutQuery()->where('status', 'failed')->count(),
        ];

        return view('admin.wallets.payout_requests.index', compact('metrics'));
    }

    /**
     * Get DataTables JSON data for Payout Requests.
     */
    public function getData(Request $request)
    {
        $query = $this->baseDriverPayoutQuery()
            ->with(['driver', 'wallet', 'creator', 'approver', 'rejector', 'withdrawal'])
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            if ($request->status === 'processing') {
                $query->whereIn('status', ['pending', 'processing']);
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('payout_type')) {
            $query->where('payout_type', $request->payout_type);
        }

        if ($request->filled('driver_id')) {
            $query->where('driver_id', $request->driver_id);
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
                  ->orWhereHas('driver', function ($dq) use ($search) {
                      $dq->where('name', 'like', "%{$search}%")
                        ->orWhere('mobile_number', 'like', "%{$search}%")
                        ->orWhere('iban_number', 'like', "%{$search}%");
                  });
            });
        }

        $filteredRecords = (clone $query)->count();

        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        $payouts = $query->skip($start)->take($length)->get();

        $canApprove = auth()->user()->can('approve_payout_requests');

        $data = $payouts->map(function ($payout) use ($canApprove) {
            $details = $payout->transaction_details ?? [];
            $beneficiaryName = $details['beneficiary_name'] ?? ($payout->driver?->beneficiary_name ?? '—');
            $iban = $details['iban'] ?? ($payout->driver?->iban_number ?? '—');
            $bankName = $details['bank_name'] ?? ($payout->driver?->bank_name ?? '—');

            $driverHtml = '—';
            $walletUrl = null;
            if ($payout->driver) {
                $driverName = e($payout->driver->name ?? '—');
                $driverMobile = e($payout->driver->mobile_number ?? $payout->driver->phone ?? '—');
                $driverSlug = urlencode($payout->driver->name ?? 'driver');
                $driverUrl = url("admin/drivers/account/{$payout->driver->id}/{$driverSlug}");

                $walletId = $payout->wallet_id ?? ($payout->driver->wallet->id ?? \App\Models\Wallet::where('user_type', 'driver')->where('driver_id', $payout->driver->id)->value('id'));
                $walletBtn = '';
                if ($walletId) {
                    $walletUrl = url("admin/wallets/transaction/show/{$walletId}/{$driverSlug}");
                    $walletBtn = '<a href="' . $walletUrl . '" target="_blank" class="badge bg-label-success text-decoration-none ms-1 py-1 px-2" title="' . __('فتح محفظة السائق') . '"><i class="ti ti-wallet me-1"></i>' . __('المحفظة') . '</a>';
                }

                $driverHtml = "<div><div class='d-flex align-items-center flex-wrap gap-1'><a href='{$driverUrl}' target='_blank' class='fw-bold text-primary'>{$driverName}</a>{$walletBtn}</div><small class='text-muted' dir='ltr'>{$driverMobile}</small></div>";
            }

            $creatorName = $payout->creator ? e($payout->creator->name) : '—';
            $approverInfo = '—';
            if ($payout->status === 'completed' || $payout->status === 'processing') {
                if ($payout->approver) {
                    $approverInfo = e($payout->approver->name) . '<br><small class="text-muted">' . ($payout->approved_at ? $payout->approved_at->format('Y-m-d H:i') : '') . '</small>';
                }
            } elseif ($payout->status === 'rejected') {
                if ($payout->rejector) {
                    $approverInfo = '<span class="text-danger">' . e($payout->rejector->name) . '</span><br><small class="text-muted">' . ($payout->rejected_at ? $payout->rejected_at->format('Y-m-d H:i') : '') . '</small>';
                }
            }

            // Actions HTML
            $actions = '<div class="d-flex align-items-center gap-1">';
            
            // View details button
            $actions .= '<button type="button" class="btn btn-sm btn-icon btn-label-info btn-view-payout" data-id="' . $payout->id . '" title="' . __('عرض التفاصيل') . '"><i class="ti ti-eye"></i></button>';

            // Open driver wallet button
            if ($walletUrl) {
                $actions .= '<a href="' . $walletUrl . '" target="_blank" class="btn btn-sm btn-icon btn-label-success" title="' . __('فتح محفظة السائق') . '"><i class="ti ti-wallet"></i></a>';
            }

            // Approve and Reject buttons (Only if pending_approval and user has permission)
            if ($payout->status === 'pending_approval' && $canApprove) {
                $actions .= '<button type="button" class="btn btn-sm btn-icon btn-label-primary btn-approve-payout" data-id="' . $payout->id . '" data-ref="' . e($payout->reference_id) . '" data-amount="' . number_format($payout->amount, 2) . '" data-beneficiary="' . e($beneficiaryName) . '" title="' . __('مصادقة وتحويل') . '"><i class="ti ti-check"></i></button>';
                $actions .= '<button type="button" class="btn btn-sm btn-icon btn-label-danger btn-reject-payout" data-id="' . $payout->id . '" data-ref="' . e($payout->reference_id) . '" title="' . __('رفض الطلب') . '"><i class="ti ti-x"></i></button>';
            }

            // Sync / Check Status button if processing
            if (in_array($payout->status, ['pending', 'processing']) && $canApprove) {
                $actions .= '<button type="button" class="btn btn-sm btn-icon btn-label-warning btn-check-status" data-id="' . $payout->id . '" data-ref="' . e($payout->reference_id) . '" title="' . __('فحص وتحديث الحالة من البنك') . '"><i class="ti ti-refresh"></i></button>';
            }

            $actions .= '</div>';

            return [
                'id'             => $payout->id,
                'reference_id'   => '<span class="badge bg-label-dark fw-bold">' . e($payout->reference_id) . '</span>',
                'created_at'     => $payout->created_at ? $payout->created_at->format('Y-m-d H:i') : '—',
                'driver'         => $driverHtml,
                'payout_type'    => '<span class="badge bg-label-secondary">' . $payout->payout_type_name . '</span>',
                'amount'         => '<span class="fw-bold text-success fs-6">' . number_format($payout->amount, 2) . '</span> <small class="text-muted">' . __('SAR') . '</small>',
                'beneficiary'    => '<div><strong>' . e($beneficiaryName) . '</strong><br><small class="text-muted" dir="ltr">' . e($iban) . '</small><br><span class="badge bg-label-info py-0">' . e($bankName) . '</span></div>',
                'created_by'     => $creatorName,
                'status'         => $payout->status_badge,
                'approver_info'  => $approverInfo,
                'actions'        => $actions,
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
     * Show detailed information of a payout request for modal.
     */
    public function show($id)
    {
        $payout = HyperpayPayout::with(['driver.wallet', 'wallet', 'creator', 'approver', 'rejector', 'withdrawal'])
            ->findOrFail($id);

        // التفويض التلقائي الذكي لطلبات الفرق إذا تم استدعاؤها من هنا
        if ($payout->team_id || $payout->team_wallet_id || in_array($payout->payout_type, ['TPW', 'TWM', 'TWP'])) {
            return app(TeamPayoutRequestsController::class)->show($id);
        }

        // التفويض التلقائي الذكي لطلبات المستخدمين
        if ($payout->payout_type === 'UWP') {
            return app(UserPayoutRequestsController::class)->show($id);
        }

        // التفويض التلقائي الذكي لطلبات المستثمرين إذا تم استدعاؤها من هنا
        if ($payout->user_id || $payout->user_wallet_id || in_array($payout->payout_type, ['IPW', 'IWD', 'INV'])) {
            return app(InvestorPayoutRequestsController::class)->show($id);
        }

        $details = $payout->transaction_details ?? [];

        // Driver Wallet URL
        $walletUrl = null;
        if ($payout->driver) {
            $walletId = $payout->wallet_id ?? ($payout->driver->wallet->id ?? \App\Models\Wallet::where('user_type', 'driver')->where('driver_id', $payout->driver->id)->value('id'));
            if ($walletId) {
                $driverSlug = urlencode($payout->driver->name ?? 'driver');
                $walletUrl = url("admin/wallets/transaction/show/{$walletId}/{$driverSlug}");
            }
        }

        // Resolve Attachment (Image / PDF / Document)
        $rawFilePath = $details['image'] 
            ?? ($details['receipt_image'] 
            ?? ($details['receipt'] 
            ?? ($payout->withdrawal?->receipt_image ?? null)));

        $attachment = null;
        if (!empty($rawFilePath)) {
            $extension = strtolower(pathinfo($rawFilePath, PATHINFO_EXTENSION));
            $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);
            $isPdf = ($extension === 'pdf');

            if (str_starts_with($rawFilePath, 'http://') || str_starts_with($rawFilePath, 'https://')) {
                $fileUrl = $rawFilePath;
            } else {
                $cleanPath = ltrim(str_replace('storage/', '', $rawFilePath), '/');
                $fileUrl = url('storage/' . $cleanPath);
            }

            $attachment = [
                'has_file'  => true,
                'path'      => $rawFilePath,
                'file_name' => basename($rawFilePath),
                'file_url'  => $fileUrl,
                'extension' => $extension,
                'is_image'  => $isImage,
                'is_pdf'    => $isPdf,
            ];
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'id'               => $payout->id,
                'reference_id'     => $payout->reference_id,
                'payout_id'        => $payout->payout_id ?? '—',
                'bulk_id'          => $payout->bulk_id ?? '—',
                'amount'           => number_format($payout->amount, 2),
                'payout_type'      => $payout->payout_type,
                'payout_type_name' => $payout->payout_type_name,
                'status'           => $payout->status,
                'status_badge'     => $payout->status_badge,
                'created_at'       => $payout->created_at ? $payout->created_at->format('Y-m-d H:i:s') : '—',
                'created_by'       => $payout->creator?->name ?? '—',
                'approved_at'      => $payout->approved_at ? $payout->approved_at->format('Y-m-d H:i:s') : '—',
                'approved_by'      => $payout->approver?->name ?? '—',
                'rejected_at'      => $payout->rejected_at ? $payout->rejected_at->format('Y-m-d H:i:s') : '—',
                'rejected_by'      => $payout->rejector?->name ?? '—',
                'rejection_reason' => $payout->rejection_reason ?? '—',
                'failure_reason'   => $payout->failure_reason ?? '—',
                'driver'           => [
                    'id'            => $payout->driver?->id,
                    'name'          => $payout->driver?->name ?? '—',
                    'mobile'        => $payout->driver?->mobile_number ?? $payout->driver?->phone ?? '—',
                    'wallet_url'    => $walletUrl,
                ],
                'bank_details'     => [
                    'beneficiary_name' => $details['beneficiary_name'] ?? ($payout->driver?->beneficiary_name ?? '—'),
                    'iban'             => $details['iban'] ?? ($payout->driver?->iban_number ?? '—'),
                    'bic'              => $details['bic'] ?? ($payout->driver?->bic_code ?? '—'),
                    'bank_name'        => $details['bank_name'] ?? ($payout->driver?->bank_name ?? '—'),
                    'country'          => $details['country'] ?? ($payout->driver?->bank_country ?? 'SA'),
                    'city'             => $details['city'] ?? ($payout->driver?->bank_city ?? 'Riyadh'),
                    'address'          => $details['address1'] ?? ($payout->driver?->bank_address1 ?? '—'),
                ],
                'notes'            => $details['description'] ?? ($details['admin_notes'] ?? '—'),
                'image_url'        => $attachment && $attachment['is_image'] ? $attachment['file_url'] : null,
                'attachment'       => $attachment,
                'details'          => $details,
            ]
        ]);
    }

    /**
     * Approve and execute payout request to HyperPay API.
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

        $payout = HyperpayPayout::with(['driver', 'wallet', 'withdrawal', 'team', 'user'])->findOrFail($id);

        // التفويض التلقائي الذكي لطلبات الفرق إذا تم استدعاؤها عبر هذا المسار
        if ($payout->team_id || $payout->team_wallet_id || in_array($payout->payout_type, ['TPW', 'TWM', 'TWP'])) {
            return app(TeamPayoutRequestsController::class)->approve($request, $id);
        }

        // التفويض التلقائي الذكي لطلبات المستخدمين
        if ($payout->payout_type === 'UWP') {
            return app(UserPayoutRequestsController::class)->approve($request, $id);
        }

        // التفويض التلقائي الذكي لطلبات المستثمرين إذا تم استدعاؤها عبر هذا المسار
        if ($payout->user_id || $payout->user_wallet_id || in_array($payout->payout_type, ['IPW', 'IWD', 'INV'])) {
            return app(InvestorPayoutRequestsController::class)->approve($request, $id);
        }

        if ($payout->status !== 'pending_approval') {
            return response()->json([
                'success' => false,
                'message' => __('هذا الطلب ليس بحالة بانتظار المصادقة.')
            ], 422);
        }

        $driver = $payout->driver ?? $payout->wallet?->driver;
        if (!$driver) {
            return response()->json([
                'success' => false,
                'message' => __('تعذر العثور على بيانات السائق المرتبط بهذا الطلب.')
            ], 422);
        }

        $details = $payout->transaction_details ?? [];
        $beneficiaryName = $details['beneficiary_name'] ?? HyperPayPayoutService::formatBeneficiaryName($driver->beneficiary_name);
        $iban = str_replace(' ', '', $details['iban'] ?? $driver->iban_number);
        $bic = $details['bic'] ?? $driver->bic_code;
        $country = $details['country'] ?? 'SA';
        $city = $details['city'] ?? ($driver->bank_city ?? 'Riyadh');
        $address1 = $details['address1'] ?? ($driver->bank_address1 ?? ($driver->address ?: 'Riyadh'));
        $address2 = $details['address2'] ?? '.';

        if (!$iban || !$bic || !$beneficiaryName) {
            return response()->json([
                'success' => false,
                'message' => __('بيانات التحويل البنكية غير مكتملة (اسم المستفيد أو الآيبان أو كود BIC).')
            ], 422);
        }

        // التحقق من صحة رقم الآيبان ومعيار Checksum قبل الإرسال
        $ibanCheck = HyperPayPayoutService::validateIbanChecksum($iban);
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
            'purpose'          => 'BA',
            'description'      => "Payout " . substr($beneficiaryName, 0, 20)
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

        // 4. Update related models if applicable
        if ($payout->payout_type === 'WD' && $payout->withdrawal) {
            $payout->withdrawal->update([
                'admin_notes' => ($payout->withdrawal->admin_notes ? $payout->withdrawal->admin_notes . ' | ' : '') . "تمت مصادقة التحويل وإرساله إلى HyperPay بواسطة " . auth()->user()->name
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => __('تمت المصادقة على طلب الدفع وإرسال التحويل المالي إلى هايبر باي بنجاح! العملية الآن قيد المعالجة البنكية.'),
            'data'    => [
                'payout_id' => $payoutId,
                'bulk_id'   => $bulkId,
            ]
        ]);
    }

    /**
     * Reject a payout request.
     */
    public function reject(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $payout = HyperpayPayout::with(['withdrawal'])->findOrFail($id);

        // التفويض التلقائي الذكي لطلبات الفرق إذا تم استدعاؤها عبر هذا المسار
        if ($payout->team_id || $payout->team_wallet_id || in_array($payout->payout_type, ['TPW', 'TWM', 'TWP'])) {
            return app(TeamPayoutRequestsController::class)->reject($request, $id);
        }

        // التفويض التلقائي الذكي لطلبات المستخدمين
        if ($payout->payout_type === 'UWP') {
            return app(UserPayoutRequestsController::class)->reject($request, $id);
        }

        // التفويض التلقائي الذكي لطلبات المستثمرين إذا تم استدعاؤها عبر هذا المسار
        if ($payout->user_id || $payout->user_wallet_id || in_array($payout->payout_type, ['IPW', 'IWD', 'INV'])) {
            return app(InvestorPayoutRequestsController::class)->reject($request, $id);
        }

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

        // If it was linked to a withdrawal request, update withdrawal request
        if ($payout->payout_type === 'WD' && $payout->withdrawal) {
            $payout->withdrawal->update([
                'status'      => 'rejected',
                'admin_notes' => ($payout->withdrawal->admin_notes ? $payout->withdrawal->admin_notes . ' | ' : '') . "تم رفض طلب الـ Payout بواسطة المدير: " . $request->reason
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => __('تم رفض طلب الدفع عبر الـ Payout بنجاح.'),
        ]);
    }

    /**
     * Check live payout status directly from HyperPay API.
     */
    public function checkStatus($id)
    {
        try {
            $payout = HyperpayPayout::findOrFail($id);

            // التفويض التلقائي
            if ($payout->team_id || $payout->team_wallet_id || in_array($payout->payout_type, ['TPW', 'TWM', 'TWP'])) {
                return app(TeamPayoutRequestsController::class)->checkStatus($id);
            }
            if ($payout->payout_type === 'UWP') {
                return app(UserPayoutRequestsController::class)->checkStatus($id);
            }
            if ($payout->user_id || $payout->user_wallet_id || in_array($payout->payout_type, ['IPW', 'IWD', 'INV'])) {
                return app(InvestorPayoutRequestsController::class)->checkStatus($id);
            }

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
                'status'  => $payout->status,
                'badge'   => $payout->status_badge,
            ]);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => $ex->getMessage()], 500);
        }
    }

    /**
     * Export Driver Payout Requests to Excel with KPI statistics.
     */
    public function exportExcel(Request $request)
    {
        $query = $this->baseDriverPayoutQuery()
            ->with(['driver', 'wallet', 'creator', 'approver', 'rejector'])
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
                'completed'        => 'مكتمل بنجاح',
                'rejected'         => 'مرفوض',
                'failed'           => 'فشل التحويل',
                default            => $request->status,
            };
        }

        if ($request->filled('payout_type')) {
            $query->where('payout_type', $request->payout_type);
            $filtersMeta['type_label'] = match ($request->payout_type) {
                'MT' => 'حركة يدوية (سحب/خصم)',
                'WP' => 'تسوية مستحقات',
                'WD' => 'طلب سحب رصيد',
                default => $request->payout_type,
            };
        }

        if ($request->filled('driver_id')) {
            $query->where('driver_id', $request->driver_id);
            $driver = Driver::find($request->driver_id);
            $filtersMeta['entity_name'] = $driver ? $driver->name : ('#' . $request->driver_id);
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
                  ->orWhereHas('driver', function ($dq) use ($search) {
                      $dq->where('name', 'like', "%{$search}%")
                         ->orWhere('mobile_number', 'like', "%{$search}%")
                         ->orWhere('iban_number', 'like', "%{$search}%");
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
        $filename = 'drivers_payout_requests_' . now()->format('Y-m-d_H-i-s') . '.xlsx';

        return Excel::download(new PayoutRequestsExport($payouts, 'drivers', $stats, $filtersMeta), $filename);
    }
}
