@extends('layouts/layoutMaster')

@section('title', __('Investor Commission Withdrawal Management'))

@section('vendor-style')
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/sweetalert2/sweetalert2.css') }}" />
@endsection

@section('vendor-script')
<script src="{{ asset('assets/vendor/libs/sweetalert2/sweetalert2.js') }}"></script>
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- رأس الصفحة --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="ti ti-cash-banknote me-2 text-primary"></i>{{ __('Investor Commission Withdrawal Requests') }}
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-0">
                    <li class="breadcrumb-item"><a href="{{ url('/') }}">{{ __('Home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.investors.index') }}">{{ __('Investors') }}</a></li>
                    <li class="breadcrumb-item active">{{ __('Commission Withdrawal Requests') }}</li>
                </ol>
            </nav>
        </div>
        <div>
            <a href="{{ route('investors.payout-requests.index') }}" class="btn btn-label-warning">
                <i class="ti ti-cash me-1"></i> {{ __('طلبات دفع المستثمرين عبر Payout') }}
            </a>
        </div>
    </div>

    {{-- كروت الإحصائيات --}}
    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <div class="avatar me-2">
                            <span class="avatar-initial rounded bg-label-primary"><i class="ti ti-files ti-md"></i></span>
                        </div>
                        <h4 class="ms-1 mb-0">{{ $stats['total'] }}</h4>
                    </div>
                    <p class="mb-0 fw-medium text-muted">{{ __('Total Registered Requests') }}</p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm" style="border-top: 3px solid #ffab00 !important;">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <div class="avatar me-2">
                            <span class="avatar-initial rounded bg-label-warning"><i class="ti ti-clock ti-md"></i></span>
                        </div>
                        <h4 class="ms-1 mb-0 text-warning">{{ $stats['pending'] }}</h4>
                    </div>
                    <p class="mb-0 fw-medium text-muted">{{ __('Pending Review and Disbursement') }}</p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm" style="border-top: 3px solid #28a745 !important;">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <div class="avatar me-2">
                            <span class="avatar-initial rounded bg-label-success"><i class="ti ti-check ti-md"></i></span>
                        </div>
                        <h4 class="ms-1 mb-0 text-success">{{ $stats['approved'] }}</h4>
                    </div>
                    <p class="mb-0 fw-medium text-muted">{{ __('Approved and Disbursed Requests') }}</p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm" style="border-top: 3px solid #7367f0 !important;">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <div class="avatar me-2">
                            <span class="avatar-initial rounded bg-label-info"><i class="ti ti-cash ti-md"></i></span>
                        </div>
                        <h4 class="ms-1 mb-0 text-info">{{ number_format($stats['total_approved_amount'], 2) }}</h4>
                    </div>
                    <p class="mb-0 fw-medium text-muted">{{ __('Total Disbursed Amounts (SAR)') }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- بطاقة التصفية والبحث --}}
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.investors.commission-withdrawals.index') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-bold">{{ __('Search Investor') }}</label>
                    <input type="text" name="search" class="form-control" placeholder="{{ __('Investor name, email, or phone...') }}" value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">{{ __('Status') }}</label>
                    <select name="status" class="form-select">
                        <option value="">{{ __('All Statuses') }}</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>{{ __('Under Review') }}</option>
                        <option value="processing" {{ request('status') === 'processing' ? 'selected' : '' }}>{{ __('Processing via Payout') }}</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>{{ __('Approved and Disbursed') }}</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>{{ __('Rejected') }}</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">{{ __('From Date') }}</label>
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">{{ __('To Date') }}</label>
                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="ti ti-filter me-1"></i> {{ __('Filter') }}
                    </button>
                    @if(request()->anyFilled(['search', 'status', 'date_from', 'date_to']))
                        <a href="{{ route('admin.investors.commission-withdrawals.index') }}" class="btn btn-label-secondary" title="{{ __('Reset') }}">
                            <i class="ti ti-refresh"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- جدول الطلبات --}}
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="py-3">{{ __('# Request') }}</th>
                        <th class="py-3">{{ __('Investor') }}</th>
                        <th class="py-3">{{ __('Requested Amount') }}</th>
                        <th class="py-3">{{ __('Available Balance') }}</th>
                        <th class="py-3">{{ __('Bank Transfer Details') }}</th>
                        <th class="py-3">{{ __('Request Date') }}</th>
                        <th class="py-3 text-center">{{ __('Status') }}</th>
                        <th class="py-3">{{ __('Receipt / Notes') }}</th>
                        <th class="py-3 text-center">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($withdrawals as $w)
                    <tr>
                        <td class="fw-bold">#{{ $w->id }}</td>
                        <td>
                            @if($w->user)
                                <div class="d-flex align-items-center">
                                    <div>
                                        <a href="{{ route('admin.user-wallets.show', $w->user->id) }}" class="fw-bold text-heading text-decoration-none">
                                            {{ $w->user->name }}
                                        </a>
                                        <div class="text-muted small">{{ $w->user->phone ?: $w->user->email }}</div>
                                    </div>
                                </div>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            <strong class="text-primary fs-6">{{ number_format($w->amount, 2) }}</strong>
                            <small class="text-muted">{{ __('SAR') }}</small>
                        </td>
                        <td>
                            @php
                                $withdrawable = (float) ($w->wallet?->withdrawable_balance ?? 0);
                            @endphp
                            <span class="badge {{ $withdrawable >= $w->amount ? 'bg-label-success' : 'bg-label-danger' }}">
                                {{ number_format($withdrawable, 2) }} {{ __('SAR') }}
                            </span>
                        </td>
                        <td>
                            @if($w->bank_name || $w->iban_number)
                                <div class="fw-medium small">{{ $w->bank_name ?: __('Not specified') }}</div>
                                <div class="font-monospace small text-muted" style="font-size: 0.78rem;">{{ $w->iban_number ?: $w->account_number }}</div>
                                @if($w->account_holder)
                                    <small class="text-muted">{{ $w->account_holder }}</small>
                                @endif
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            <div>{{ $w->created_at->format('Y-m-d') }}</div>
                            <small class="text-muted">{{ $w->created_at->format('H:i') }}</small>
                        </td>
                        <td class="text-center">
                            @if($w->status === 'pending')
                                <span class="badge bg-label-warning px-2 py-1">
                                    <i class="ti ti-clock me-1"></i> {{ __('Under Review') }}
                                </span>
                            @elseif($w->status === 'processing')
                                <span class="badge bg-label-info px-2 py-1">
                                    <i class="ti ti-refresh ti-spin me-1"></i> {{ __('Awaiting Payout Authorization') }}
                                </span>
                            @elseif($w->status === 'approved')
                                <span class="badge bg-label-success px-2 py-1">
                                    <i class="ti ti-check me-1"></i> {{ __('Approved and Disbursed') }}
                                </span>
                            @elseif($w->status === 'rejected')
                                <span class="badge bg-label-danger px-2 py-1">
                                    <i class="ti ti-x me-1"></i> {{ __('Rejected') }}
                                </span>
                            @endif
                        </td>
                        <td>
                            @if($w->receipt_image)
                                <button type="button" class="btn btn-xs btn-label-info mb-1" onclick="previewReceipt('{{ $w->receipt_url }}')">
                                    <i class="ti ti-file-certificate me-1"></i> {{ __('Receipt') }}
                                </button>
                            @endif

                            @if($w->status === 'rejected' && $w->rejection_reason)
                                <div class="text-danger small fw-medium" title="{{ $w->rejection_reason }}">
                                    <i class="ti ti-alert-circle me-1"></i>{{ \Illuminate\Support\Str::limit($w->rejection_reason, 35) }}
                                </div>
                            @endif

                            @if($w->admin_notes)
                                <div class="text-muted small" style="font-size: 0.75rem;">{{ \Illuminate\Support\Str::limit($w->admin_notes, 30) }}</div>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($w->status === 'pending')
                                <div class="d-flex justify-content-center gap-1">
                                    @canany(['approve_investor_withdrawals', 'manage_investor_withdrawals', 'save_investors'])
                                    <button type="button" class="btn btn-sm btn-success px-2"
                                            onclick="openApproveModal(
                                                {{ $w->id }},
                                                '{{ addslashes($w->user?->name ?? '—') }}',
                                                '{{ addslashes($w->user?->phone ?: ($w->user?->email ?? '—')) }}',
                                                {{ $w->amount }},
                                                {{ $withdrawable }},
                                                '{{ addslashes($w->bank_name ?: __('Not specified')) }}',
                                                '{{ addslashes($w->account_holder ?: ($w->user?->name ?? __('Not specified'))) }}',
                                                '{{ addslashes($w->iban_number ?: ($w->account_number ?: __('Not specified'))) }}',
                                                '{{ addslashes(str_replace(["\r", "\n"], ' ', $w->investor_notes ?? '')) }}'
                                            )"
                                            title="{{ __('Process Request & Disbursement') }}">
                                        <i class="ti ti-check me-1"></i> {{ __('Process') }}
                                    </button>
                                    @endcanany
                                    @canany(['reject_investor_withdrawals', 'manage_investor_withdrawals', 'save_investors'])
                                    <button type="button" class="btn btn-sm btn-danger px-2"
                                            onclick="openRejectModal(
                                                {{ $w->id }},
                                                '{{ addslashes($w->user?->name ?? '—') }}',
                                                {{ $w->amount }},
                                                '{{ addslashes($w->bank_name ?: __('Not specified')) }}',
                                                '{{ addslashes($w->iban_number ?: ($w->account_number ?: __('Not specified'))) }}'
                                            )"
                                            title="{{ __('Reject Request with Reason') }}">
                                        <i class="ti ti-x me-1"></i> {{ __('Reject') }}
                                    </button>
                                    @endcanany
                                    @cannot('approve_investor_withdrawals')
                                        @cannot('manage_investor_withdrawals')
                                            @cannot('save_investors')
                                                <span class="text-muted small">{{ __('View Only') }}</span>
                                            @endcannot
                                        @endcannot
                                    @endcannot
                                </div>
                            @elseif($w->status === 'processing')
                                <a href="{{ route('investors.payout-requests.index') }}" class="btn btn-sm btn-label-info px-2" title="{{ __('Follow up and authorize in Payout screen') }}">
                                    <i class="ti ti-send me-1"></i> {{ __('Authorize Payout') }}
                                </a>
                            @else
                                <span class="text-muted small">
                                    {{ $w->processor?->name ? __('By:') . ' ' . $w->processor->name : __('Completed') }}
                                </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5">
                            <div class="text-muted">
                                <i class="ti ti-files-off display-4 text-light mb-3"></i>
                                <h5>{{ __('No matching commission withdrawal requests found') }}</h5>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($withdrawals->hasPages())
        <div class="card-footer border-top py-3">
            {{ $withdrawals->links() }}
        </div>
        @endif
    </div>

</div>

{{-- نافذة الموافقة على السحب ورفع الإيصال --}}
<div class="modal fade" id="approveWithdrawalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-bottom">
                <h5 class="modal-title d-flex align-items-center text-success">
                    <i class="ti ti-check me-2 ti-md"></i> {{ __('Approve Commission Withdrawal Request') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="approveWithdrawalForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" id="approve_withdrawal_id" name="id">
                <div class="modal-body">
                    <div class="alert alert-success d-flex align-items-start mb-3">
                        <i class="ti ti-info-circle me-2 mt-1"></i>
                        <div class="small">
                            {{ __('Upon confirming approval, a debit transaction will be automatically recorded in the investor commission wallet for the withdrawal amount, linking the uploaded receipt and sending an email notification to the investor.') }}
                        </div>
                    </div>

                    <div class="card bg-label-secondary mb-3 border-0">
                        <div class="card-body p-3">
                            <div class="row g-3">
                                {{-- عمود بيانات المستثمر والطلب --}}
                                <div class="col-md-6 border-end-md">
                                    <h6 class="fw-bold mb-2 text-primary d-flex align-items-center">
                                        <i class="ti ti-user me-1"></i> {{ __('Investor and Request Details') }}
                                    </h6>
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="text-muted small">{{ __('Investor:') }}</span>
                                        <strong id="approve_investor_name" class="small text-heading"></strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="text-muted small">{{ __('Contact:') }}</span>
                                        <span id="approve_investor_contact" class="small text-muted"></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="text-muted small">{{ __('Requested Amount:') }}</span>
                                        <strong id="approve_amount" class="text-primary small"></strong>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted small">{{ __('Available Balance for Withdrawal:') }}</span>
                                        <strong id="approve_available_balance" class="text-success small"></strong>
                                    </div>
                                </div>

                                {{-- عمود بيانات الحساب البنكي --}}
                                <div class="col-md-6 ps-md-3">
                                    <h6 class="fw-bold mb-2 text-info d-flex align-items-center">
                                        <i class="ti ti-building-bank me-1"></i> {{ __('Bank Transfer Details') }}
                                    </h6>
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="text-muted small">{{ __('Bank:') }}</span>
                                        <strong id="approve_bank_name" class="small text-heading"></strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="text-muted small">{{ __('Beneficiary Name:') }}</span>
                                        <strong id="approve_account_holder" class="small text-heading"></strong>
                                    </div>
                                    <div class="mb-1">
                                        <span class="text-muted small d-block mb-1">{{ __('IBAN / Account Number:') }}</span>
                                        <div class="d-flex align-items-center justify-content-between bg-white rounded px-2 py-1 border">
                                            <span id="approve_iban_number" class="font-monospace small fw-bold text-dark text-break"></span>
                                            <button type="button" class="btn btn-xs btn-label-primary ms-1 px-1 py-0" onclick="copyApproveIban()" title="{{ __('Copy IBAN') }}">
                                                <i class="ti ti-copy" style="font-size: 0.85rem;"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div id="approve_notes_wrapper" class="d-none mt-2 pt-1 border-top">
                                        <span class="text-muted small d-block">{{ __('Investor Note:') }}</span>
                                        <span id="approve_investor_notes" class="small text-muted fst-italic"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">{{ __('Disburse Method / Withdrawal') }} <span class="text-danger">*</span></label>
                        <select name="withdrawal_method" id="approve_withdrawal_method" class="form-select border-primary fw-bold" required onchange="toggleWithdrawalMethod(this.value)">
                            <option value="payout" selected>{{ __('Automated Bank Transfer (HyperPay Payout - Sarie)') }}</option>
                            <option value="bank_transfer">{{ __('Manual Bank Transfer (upload receipt)') }}</option>
                            <option value="cash">{{ __('Cash (upload receipt)') }}</option>
                            <option value="check">{{ __('Certified Check (upload receipt)') }}</option>
                        </select>
                    </div>

                    {{-- تنبيه خاص بمسار الـ Payout --}}
                    <div id="payout_method_alert" class="alert alert-primary d-flex align-items-start mb-3">
                        <i class="ti ti-send me-2 mt-1 fs-5"></i>
                        <div class="small">
                            <strong>{{ __('Dual-Control Authorization (HyperPay Payout):') }}</strong>
                            <p class="mb-0 mt-1">
                                {{ __('An authorized bank Payout request will be created immediately for this amount and transferred to the HyperPay Investor Payouts screen for final manager password authorization and instant dispatch via Sarie network.') }}
                            </p>
                        </div>
                    </div>

                    {{-- حقول الصرف اليدوي فقط --}}
                    <div id="manual_method_fields" class="d-none">
                        <div class="mb-3">
                            <label class="form-label fw-bold">{{ __('Transfer Receipt Image / File') }} <span class="text-danger">*</span></label>
                            <input type="file" name="receipt" id="approve_receipt_input" class="form-control" accept="image/jpeg,image/png,image/jpg,application/pdf">
                            <small class="text-muted">{{ __('Allowed: JPG, PNG, PDF (Max 5MB)') }}</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small">{{ __('Reference / Transfer Number (Optional)') }}</label>
                            <input type="text" name="reference_number" class="form-control" placeholder="{{ __('Example: REF-92834723') }}">
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small">{{ __('Administrative Notes (Optional)') }}</label>
                        <textarea name="admin_notes" class="form-control" rows="2" placeholder="{{ __('Any notes recorded on the transaction...') }}"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary" id="btnConfirmApprove">
                        <span class="spinner-border spinner-border-sm d-none me-1" role="status"></span>
                        <span id="btnConfirmApproveText"><i class="ti ti-send me-1"></i> {{ __('Transfer to HyperPay Payout') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- نافذة رفض طلب السحب --}}
<div class="modal fade" id="rejectWithdrawalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-bottom">
                <h5 class="modal-title d-flex align-items-center text-danger">
                    <i class="ti ti-x me-2 ti-md"></i> {{ __('Reject Commission Withdrawal Request') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="rejectWithdrawalForm">
                @csrf
                <input type="hidden" id="reject_withdrawal_id" name="id">
                <div class="modal-body">
                    <div class="alert alert-danger d-flex align-items-start mb-3">
                        <i class="ti ti-alert-triangle me-2 mt-1"></i>
                        <div class="small">
                            {{ __('Rejection reason must be clearly specified so it appears in the investor dashboard and is sent to them via email.') }}
                        </div>
                    </div>

                    <div class="card bg-label-secondary mb-3 border-0">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted small">{{ __('Investor:') }}</span>
                                <strong id="reject_investor_name" class="small"></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted small">{{ __('Request Amount:') }}</span>
                                <strong id="reject_amount" class="text-danger small"></strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted small">{{ __('Bank / IBAN:') }}</span>
                                <span id="reject_bank_info" class="small font-monospace text-muted"></span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">{{ __('Rejection Reason') }} <span class="text-danger">*</span></label>
                        <textarea name="rejection_reason" id="rejection_reason" class="form-control" rows="3" required
                            placeholder="{{ __('Write the rejection reason here to show to the investor...') }}"></textarea>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small">{{ __('Internal Administrative Notes (Optional)') }}</label>
                        <textarea name="admin_notes" class="form-control" rows="2" placeholder="{{ __('Internal notes not visible to the client...') }}"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-danger" id="btnConfirmReject">
                        <span class="spinner-border spinner-border-sm d-none me-1" role="status"></span>
                        <i class="ti ti-x me-1"></i> {{ __('Confirm Request Rejection') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- نافذة معاينة الإيصال --}}
<div class="modal fade" id="adminReceiptModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header border-bottom">
                <h5 class="modal-title d-flex align-items-center">
                    <i class="ti ti-file-certificate text-primary me-2 ti-md"></i> {{ __('Withdrawal Transfer Receipt') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-3" id="adminReceiptBody"></div>
            <div class="modal-footer border-top">
                <a href="#" id="adminDownloadReceiptBtn" class="btn btn-primary" download>
                    <i class="ti ti-download me-1"></i> {{ __('Download') }}
                </a>
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('page-script')
@php
    $commWithdrawalsTranslations = [
        'sar' => __('SAR'),
        'notSpecified' => __('Not specified'),
        'transferToPayout' => __('Transfer to HyperPay Payout'),
        'approveDisbursement' => __('Approve Disbursement & Debit Wallet'),
        'downloadToView' => __('Please download the file to view it.'),
        'goToPayoutScreen' => __('Go to Authorization Screen (Payout)'),
        'approveError' => __('An error occurred while processing the request.'),
        'rejectError' => __('An error occurred while rejecting the request.'),
    ];
@endphp
<script>
    const T = @json($commWithdrawalsTranslations);
    let approveModalInstance = null;
    let rejectModalInstance = null;
    let receiptModalInstance = null;

    document.addEventListener('DOMContentLoaded', function () {
        approveModalInstance = new bootstrap.Modal(document.getElementById('approveWithdrawalModal'));
        rejectModalInstance  = new bootstrap.Modal(document.getElementById('rejectWithdrawalModal'));
        receiptModalInstance = new bootstrap.Modal(document.getElementById('adminReceiptModal'));
    });

    let currentApproveIban = '';

    function openApproveModal(id, name, contact, amount, available, bankName, accountHolder, iban, notes) {
        document.getElementById('approve_withdrawal_id').value = id;
        document.getElementById('approve_investor_name').innerText = name || '—';
        document.getElementById('approve_investor_contact').innerText = contact || '—';
        document.getElementById('approve_amount').innerText = parseFloat(amount).toLocaleString('en-US', {minimumFractionDigits: 2}) + ' ' + T.sar;
        document.getElementById('approve_available_balance').innerText = parseFloat(available).toLocaleString('en-US', {minimumFractionDigits: 2}) + ' ' + T.sar;

        document.getElementById('approve_bank_name').innerText = bankName || T.notSpecified;
        document.getElementById('approve_account_holder').innerText = accountHolder || name || T.notSpecified;
        document.getElementById('approve_iban_number').innerText = iban || T.notSpecified;
        currentApproveIban = iban || '';

        const notesWrapper = document.getElementById('approve_notes_wrapper');
        const notesElem = document.getElementById('approve_investor_notes');
        if (notes && notes.trim() !== '') {
            notesElem.innerText = notes;
            notesWrapper.classList.remove('d-none');
        } else {
            notesElem.innerText = '';
            notesWrapper.classList.add('d-none');
        }

        document.getElementById('approveWithdrawalForm').reset();
        document.getElementById('approve_withdrawal_id').value = id;
        document.getElementById('approve_withdrawal_method').value = 'payout';
        toggleWithdrawalMethod('payout');
        approveModalInstance.show();
    }

    function toggleWithdrawalMethod(val) {
        const payoutAlert = document.getElementById('payout_method_alert');
        const manualFields = document.getElementById('manual_method_fields');
        const receiptInput = document.getElementById('approve_receipt_input');
        const btn = document.getElementById('btnConfirmApprove');
        const btnText = document.getElementById('btnConfirmApproveText');

        if (val === 'payout') {
            if (payoutAlert) payoutAlert.classList.remove('d-none');
            if (manualFields) manualFields.classList.add('d-none');
            if (receiptInput) receiptInput.removeAttribute('required');
            if (btn) {
                btn.classList.remove('btn-success');
                btn.classList.add('btn-primary');
            }
            if (btnText) btnText.innerHTML = '<i class="ti ti-send me-1"></i> ' + T.transferToPayout;
        } else {
            if (payoutAlert) payoutAlert.classList.add('d-none');
            if (manualFields) manualFields.classList.remove('d-none');
            if (receiptInput) receiptInput.setAttribute('required', 'required');
            if (btn) {
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-success');
            }
            if (btnText) btnText.innerHTML = '<i class="ti ti-check me-1"></i> ' + T.approveDisbursement;
        }
    }

    function copyApproveIban() {
        if (!currentApproveIban || currentApproveIban === T.notSpecified) {
            Swal.fire({
                icon: 'info',
                title: '{{ __('Notice') }}',
                text: '{{ __('No IBAN number to copy.') }}',
                timer: 1500,
                showConfirmButton: false
            });
            return;
        }
        navigator.clipboard.writeText(currentApproveIban).then(() => {
            Swal.fire({
                icon: 'success',
                title: '{{ __('Copied') }}',
                text: '{{ __('IBAN copied to clipboard successfully: ') }}' + currentApproveIban,
                timer: 2000,
                showConfirmButton: false
            });
        }).catch(() => {
            // fallback
            const tempInput = document.createElement('input');
            tempInput.value = currentApproveIban;
            document.body.appendChild(tempInput);
            tempInput.select();
            document.execCommand('copy');
            document.body.removeChild(tempInput);
            Swal.fire({
                icon: 'success',
                title: '{{ __('Copied') }}',
                text: '{{ __('IBAN copied successfully.') }}',
                timer: 1500,
                showConfirmButton: false
            });
        });
    }

    function openRejectModal(id, name, amount, bankName, iban) {
        document.getElementById('reject_withdrawal_id').value = id;
        if (document.getElementById('reject_investor_name')) {
            document.getElementById('reject_investor_name').innerText = name || '—';
            document.getElementById('reject_amount').innerText = parseFloat(amount).toLocaleString('en-US', {minimumFractionDigits: 2}) + ' ' + T.sar;
            document.getElementById('reject_bank_info').innerText = (bankName ? bankName + ' - ' : '') + (iban || '—');
        }
        document.getElementById('rejectWithdrawalForm').reset();
        document.getElementById('reject_withdrawal_id').value = id;
        rejectModalInstance.show();
    }

    function previewReceipt(url) {
        const body = document.getElementById('adminReceiptBody');
        const download = document.getElementById('adminDownloadReceiptBtn');
        const ext = url.split('.').pop().toLowerCase();

        download.href = url;
        if (['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(ext)) {
            body.innerHTML = `<img src="${url}" class="img-fluid rounded shadow-sm" style="max-height: 70vh;" alt="Receipt">`;
        } else if (ext === 'pdf') {
            body.innerHTML = `<iframe src="${url}" width="100%" height="520px" style="border: none;"></iframe>`;
        } else {
            body.innerHTML = `<p class="py-5 text-muted">${T.downloadToView}</p>`;
        }
        receiptModalInstance.show();
    }

    // إرسال نموذج الموافقة
    document.getElementById('approveWithdrawalForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const id = document.getElementById('approve_withdrawal_id').value;
        const btn = document.getElementById('btnConfirmApprove');
        const spinner = btn.querySelector('.spinner-border');

        btn.disabled = true;
        if (spinner) spinner.classList.remove('d-none');

        const formData = new FormData(this);

        fetch(`{{ url('admin/investors/commission-withdrawals') }}/${id}/approve`, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            btn.disabled = false;
            if (spinner) spinner.classList.add('d-none');

            if (data.status === 1) {
                approveModalInstance.hide();
                if (data.is_payout && data.payout_url) {
                    Swal.fire({
                        icon: 'success',
                        title: '{{ __('Payout request created successfully!') }}',
                        text: data.success,
                        showCancelButton: true,
                        confirmButtonText: '<i class="ti ti-external-link me-1"></i> ' + T.goToPayoutScreen,
                        cancelButtonText: '{{ __('Stay here and refresh page') }}',
                        customClass: {
                            confirmButton: 'btn btn-primary me-2',
                            cancelButton: 'btn btn-label-secondary'
                        },
                        buttonsStyling: false
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = data.payout_url;
                        } else {
                            window.location.reload();
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'success',
                        title: '{{ __('Completed Successfully!') }}',
                        text: data.success,
                        confirmButtonText: '{{ __('OK') }}'
                    }).then(() => {
                        window.location.reload();
                    });
                }
            } else {
                Swal.fire({
                    icon: 'error',
                    title: '{{ __('Error!') }}',
                    text: data.error || T.approveError
                });
            }
        })
        .catch(err => {
            btn.disabled = false;
            if (spinner) spinner.classList.add('d-none');
            Swal.fire({
                icon: 'error',
                title: '{{ __('Connection Error') }}',
                text: '{{ __('Unable to connect to server, please try again later.') }}'
            });
        });
    });

    // إرسال نموذج الرفض
    document.getElementById('rejectWithdrawalForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const id = document.getElementById('reject_withdrawal_id').value;
        const btn = document.getElementById('btnConfirmReject');
        const spinner = btn.querySelector('.spinner-border');

        btn.disabled = true;
        if (spinner) spinner.classList.remove('d-none');

        const formData = new FormData(this);

        fetch(`{{ url('admin/investors/commission-withdrawals') }}/${id}/reject`, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            btn.disabled = false;
            if (spinner) spinner.classList.add('d-none');

            if (data.status === 1) {
                rejectModalInstance.hide();
                Swal.fire({
                    icon: 'success',
                    title: '{{ __('Rejected successfully') }}',
                    text: data.success,
                    confirmButtonText: '{{ __('OK') }}'
                }).then(() => {
                    window.location.reload();
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: '{{ __('Error!') }}',
                    text: data.error || T.rejectError
                });
            }
        })
        .catch(err => {
            btn.disabled = false;
            if (spinner) spinner.classList.add('d-none');
            Swal.fire({
                icon: 'error',
                title: '{{ __('Connection Error') }}',
                text: '{{ __('Unable to connect to server, please try again later.') }}'
            });
        });
    });
</script>
@endsection
