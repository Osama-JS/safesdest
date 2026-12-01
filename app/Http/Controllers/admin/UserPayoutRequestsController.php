<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\HyperpayPayout;
use App\Models\User;
use App\Models\UserWallet;
use App\Services\HyperPayPayoutService;
use App\Exports\PayoutRequestsExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UserPayoutRequestsController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view_payout_requests|view_admins', ['only' => ['index', 'getData', 'show', 'exportExcel']]);
        $this->middleware('permission:approve_payout_requests|save_admins', ['only' => ['approve', 'reject', 'checkStatus']]);
    }

    /**
     * Base query for user payouts
     */
    protected function baseUserPayoutQuery()
    {
        return HyperpayPayout::where(function ($q) {
            $q->where('payout_type', 'UWP')
              ->orWhere(function ($uq) {
                  $uq->whereNotNull('user_wallet_id')
                     ->whereNull('team_id')
                     ->whereNull('driver_id')
                     ->whereNull('source_withdrawal_id')
                     ->whereNull('source_commission_withdrawal_id')
                     ->whereNotIn('payout_type', ['TPW', 'TWM', 'TWP', 'MT', 'WP', 'WD', 'INV', 'IPW', 'IWD']);
              });
        })->where(function ($q) {
            $q->whereDoesntHave('user', fn($uq) => $uq->where('investor', true))
              ->orWhereNull('user_id');
        });
    }

    /**
     * Display the User Payout Requests listing and metrics.
     */
    public function index()
    {
        $metrics = [
            'pending_approval_count'  => $this->baseUserPayoutQuery()->where('status', 'pending_approval')->count(),
            'pending_approval_amount' => $this->baseUserPayoutQuery()->where('status', 'pending_approval')->sum('amount'),
            'processing_count'        => $this->baseUserPayoutQuery()->whereIn('status', ['pending', 'processing'])->count(),
            'processing_amount'       => $this->baseUserPayoutQuery()->whereIn('status', ['pending', 'processing'])->sum('amount'),
            'completed_count'         => $this->baseUserPayoutQuery()->where('status', 'completed')->count(),
            'completed_amount'        => $this->baseUserPayoutQuery()->where('status', 'completed')->sum('amount'),
            'rejected_count'          => $this->baseUserPayoutQuery()->where('status', 'rejected')->count(),
            'failed_count'            => $this->baseUserPayoutQuery()->where('status', 'failed')->count(),
        ];

        // Fetch non-investor users who have user wallets
        $users = User::where(function ($q) {
                $q->where('investor', false)->orWhereNull('investor');
            })
            ->whereHas('userWallet')
            ->select('id', 'name', 'phone')
            ->orderBy('name')
            ->get();

        return view('admin.users.payout_requests.index', compact('metrics', 'users'));
    }

    /**
     * Get DataTables JSON data for User Payout Requests.
     */
    public function getData(Request $request)
    {
        $query = $this->baseUserPayoutQuery()
            ->with(['user', 'userWallet', 'creator', 'approver', 'rejector'])
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            if ($request->status === 'processing') {
                $query->whereIn('status', ['pending', 'processing']);
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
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

        $canApprove = auth()->user()->can('approve_payout_requests') || auth()->user()->can('save_admins');

        $data = $payouts->map(function ($payout) use ($canApprove) {
            $details = $payout->transaction_details ?? [];
            $beneficiaryName = $details['beneficiary_name'] ?? ($payout->user?->beneficiary_name ?? '—');
            $iban = $details['iban'] ?? ($payout->user?->iban_number ?? '—');
            $bankName = $details['bank_name'] ?? ($payout->user?->bank_name ?? '—');

            $userHtml = '—';
            $walletUrl = null;
            if ($payout->user) {
                $userName = e($payout->user->name ?? '—');
                $userPhone = e($payout->user->phone ?? '');
                $walletUrl = route('admin.user-wallets.show', $payout->user->id);
                $userHtml = "<div class='d-flex flex-column'>
                    <a href='{$walletUrl}' class='fw-bold text-primary text-decoration-none'>{$userName}</a>
                    <small class='text-muted'><i class='ti ti-phone me-1'></i>{$userPhone}</small>
                </div>";
            }

            $sourceBadge = '<span class="badge bg-label-primary ms-1"><i class="ti ti-wallet me-1"></i>محفظة المستخدم</span>';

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
                $actionsHtml .= "<button type='button' class='btn btn-sm btn-icon btn-label-success approve-btn' data-id='{$payout->id}' data-reference='{$payout->reference_id}' data-amount='{$payout->amount}' data-user='{$beneficiaryName}' title='" . __('اعتماد وصرف HyperPay') . "'>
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
                'id'           => $payout->id,
                'reference_id' => "<span class='fw-bold text-heading font-monospace'>{$payout->reference_id}</span>" . $sourceBadge,
                'user'         => $userHtml,
                'bank_details' => $bankHtml,
                'amount'       => "<span class='fw-bold text-success fs-6'>" . number_format($payout->amount, 2) . "</span> <small class='text-muted'>ر.س</small>",
                'status'       => $statusBadge,
                'created_at'   => $payout->created_at->format('Y-m-d H:i'),
                'audit'        => $auditHtml,
                'actions'      => $actionsHtml,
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
        $payout = $this->baseUserPayoutQuery()
            ->with(['user', 'userWallet', 'creator', 'approver', 'rejector'])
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

        $walletUrl = $payout->user ? route('admin.user-wallets.show', $payout->user->id) : null;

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
                'created_at'       => $payout->created_at->format('Y-m-d H:i:s'),
                'created_by'       => $payout->creator?->name ?? '—',
                'approved_at'      => $payout->approved_at ? $payout->approved_at->format('Y-m-d H:i:s') : null,
                'approved_by'      => $payout->approver?->name ?? null,
                'rejected_at'      => $payout->rejected_at ? $payout->rejected_at->format('Y-m-d H:i:s') : null,
                'rejected_by'      => $payout->rejector?->name ?? null,
                'rejection_reason' => $payout->rejection_reason ?? '—',
                'failure_reason'   => $payout->failure_reason ?? '—',
                'user'             => [
                    'id'            => $payout->user?->id,
                    'name'          => $payout->user?->name ?? '—',
                    'phone'         => $payout->user?->phone ?? '—',
                    'email'         => $payout->user?->email ?? '—',
                    'wallet_url'    => $walletUrl,
                    'balance'       => $payout->userWallet ? number_format($payout->userWallet->balance, 2) : '0.00',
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
     * Approve and execute user payout request to HyperPay API.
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

        $payout = $this->baseUserPayoutQuery()
            ->with(['user', 'userWallet'])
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
                'message' => __('تعذر العثور على بيانات المستخدم المرتبط بهذا الطلب.')
            ], 422);
        }

        $details = $payout->transaction_details ?? [];
        $beneficiaryName = $details['beneficiary_name'] ?? HyperPayPayoutService::formatBeneficiaryName($user->beneficiary_name);
        $iban = str_replace(' ', '', $details['iban'] ?? $user->iban_number);
        $bic = $details['bic'] ?? $user->bic_code;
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
        $ibanCheck = HyperPayPayoutService::validateIbanChecksum($iban, 'المستخدم');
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
            'description'      => "Payout User #{$user->id} " . substr($beneficiaryName, 0, 20)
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

        return response()->json([
            'success' => true,
            'message' => __('تمت المصادقة على طلب الدفع للمستخدم وإرسال التحويل المالي إلى HyperPay بنجاح! العملية الآن قيد المعالجة البنكية وسيتم قيد الخصم في محفظة المستخدم فور تأكيدها.'),
            'data'    => [
                'payout_id' => $payoutId,
                'bulk_id'   => $bulkId,
            ]
        ]);
    }

    /**
     * Reject a user payout request.
     */
    public function reject(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $payout = $this->baseUserPayoutQuery()->findOrFail($id);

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

        return response()->json([
            'success' => true,
            'message' => __('تم رفض طلب الدفع عبر الـ Payout للمستخدم بنجاح دون أي مساس برصيد المحفظة.'),
        ]);
    }

    /**
     * Check live user payout status directly from HyperPay API.
     */
    public function checkStatus($id)
    {
        try {
            $payout = $this->baseUserPayoutQuery()->findOrFail($id);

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
            Log::error("[UserPayoutCheckStatus] Failed: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => __('حدث خطأ أثناء الاستعلام: ') . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Export User Payout Requests to Excel with KPI statistics.
     */
    public function exportExcel(Request $request)
    {
        $query = $this->baseUserPayoutQuery()
            ->with(['user', 'userWallet', 'creator', 'approver', 'rejector'])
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
                'completed'        => 'مكتملة',
                'rejected'         => 'مرفوضة',
                'failed'           => 'فاشلة',
                default            => $request->status,
            };
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
            $usr = User::find($request->user_id);
            $filtersMeta['entity_name'] = $usr ? $usr->name : ('#' . $request->user_id);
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
        $filename = 'users_payout_requests_' . now()->format('Y-m-d_H-i-s') . '.xlsx';

        return Excel::download(new PayoutRequestsExport($payouts, 'users', $stats, $filtersMeta), $filename);
    }
}
