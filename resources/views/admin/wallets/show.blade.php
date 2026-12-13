@extends('layouts/layoutMaster')

@section('title', __('Wallets') . ':' . $data->id)

@section('vendor-style')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css">

    @vite(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss', 'resources/assets/vendor/libs/select2/select2.scss', 'resources/assets/vendor/libs/@form-validation/form-validation.scss', 'resources/assets/vendor/libs/animate-css/animate.scss', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss', 'resources/assets/vendor/libs/spinkit/spinkit.scss'])

@endsection

@section('page-style')
<style>
    #settlement-panel .select2-container--default .select2-selection--single {
        height: 38px;
        padding: 4px 10px;
        border: 1px solid #7367f0;
        border-radius: 6px;
        background-color: #ffffff;
    }
    #settlement-panel .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 28px;
        color: #4b465c;
        padding-left: 0;
        padding-right: 0;
    }
    #settlement-panel .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
    }
    #settlement-panel .select2-container {
        width: 100% !important;
    }
    #submitModal .select2-dropdown {
        z-index: 1065 !important;
        border: 1px solid #7367f0 !important;
        border-top: none !important;
        box-shadow: 0 8px 24px rgba(115, 103, 240, 0.15) !important;
        border-radius: 0 0 8px 8px !important;
    }
</style>
@endsection

@section('vendor-script')
    @vite(['resources/assets/vendor/libs/moment/moment.js', 'resources/assets/vendor/libs/daterangepicker/daterangepicker.js', 'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js', 'resources/assets/vendor/libs/select2/select2.js', 'resources/assets/vendor/libs/@form-validation/popular.js', 'resources/assets/vendor/libs/@form-validation/bootstrap5.js', 'resources/assets/vendor/libs/@form-validation/auto-focus.js', 'resources/assets/vendor/libs/cleavejs/cleave.js', 'resources/assets/vendor/libs/cleavejs/cleave-phone.js', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.js', 'resources/assets/vendor/libs/block-ui/block-ui.js'])
@endsection

@section('page-script')
    <script>
        const walletId = "{{ $data->id }}";
        const walletUserType = "{{ $data->user_type }}";
        const canViewCustomerInvoices = {{ auth()->user()->can('view_customer_invoices') ? 'true' : 'false' }};
        const canCreateCustomerInvoices = {{ auth()->user()->can('create_customer_invoices') ? 'true' : 'false' }};
        const canEditCustomerInvoices = {{ auth()->user()->can('edit_customer_invoices') ? 'true' : 'false' }};
        const canPayCustomerInvoices = {{ auth()->user()->can('pay_customer_invoices') ? 'true' : 'false' }};
        const canApproveCustomerInvoices = {{ auth()->user()->can('approve_customer_invoices') ? 'true' : 'false' }};
        const canCancelCustomerInvoices = {{ auth()->user()->can('cancel_customer_invoices') ? 'true' : 'false' }};
        const canForceEditCustomerInvoices = {{ auth()->user()->can('force_edit_customer_invoices') ? 'true' : 'false' }};
    </script>
    @vite(['resources/js/admin/wallets/show.js'])
    @vite(['resources/js/ajax.js'])
    @vite(['resources/js/spical.js'])


@endsection
@section('wallets-isactive')
    active
@endsection
@section('content')

    @php
        $balance = $data->balance;
        $credit = $data->credit;
        $debit = $data->debit;
        $debtCeiling = $data->debt_ceiling;

        $balanceClass = $balance < 0 ? 'text-danger' : 'text-success';
        $balanceSign = $balance < 0 ? '-' : '+';

        // نسبة استخدام سقف الدين
        $usedDebt = abs($balance < 0 ? $balance : 0);
        $debtPercent = $debtCeiling > 0 ? min(100, round(($usedDebt / $debtCeiling) * 100)) : 0;

        $progressBarClass = $debtPercent < 50 ? 'bg-success' : ($debtPercent < 80 ? 'bg-warning' : 'bg-danger');
    @endphp

    <div class="card shadow-sm border-0 mb-4">
        <!-- Header -->
        <div class="card-header  py-4 px-3 border-bottom">
            <div
                class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <!-- Title -->
                <div>
                    <h5 class="card-title mb-1 text-primary fw-bold">
                        <i class="tf-icons ti ti-wallet  me-2 fs-3 text-white bg-primary rounded p-1"></i>
                        {{ __('Wallet') }}
                        <span class="text-muted">| [{{ $data->id }}]</span>
                        <span class="text-dark">{{ $data->owner->name }}</span>
                    </h5>
                </div>

                <!-- Info Section -->
                <div class="d-flex flex-column flex-sm-row gap-3 text-nowrap">

                    <!-- Balance -->
                    <div class="d-flex align-items-center">
                        <i class="ti ti-wallet me-2 fs-5 {{ $balanceClass }}"></i>
                        <span class="fw-semibold">{{ __('Balance') }}:</span>
                        <span class="ms-1 fw-bold {{ $balanceClass }}">
                            {{ $balanceSign }}{{ number_format(abs($balance), 2) }}
                        </span>
                    </div>

                    <!-- Credit -->
                    <div class="d-flex align-items-center">
                        <i class="ti ti-arrow-up-right text-success me-2 fs-5"></i>
                        <span class="fw-semibold">{{ __('Credit') }}:</span>
                        <span class="ms-1 fw-bold text-success">{{ number_format($credit, 2) }}</span>
                    </div>

                    <!-- Debit -->
                    <div class="d-flex align-items-center">
                        <i class="ti ti-arrow-down-left text-danger me-2 fs-5"></i>
                        <span class="fw-semibold">{{ __('Debit') }}:</span>
                        <span class="ms-1 fw-bold text-danger">{{ number_format($debit, 2) }}</span>
                    </div>
                </div>
            </div>

            <!-- Progress Bar for Debt Ceiling -->
            @if ($debtCeiling > 0)
                <div class="mt-4">
                    <small class="text-muted d-block mb-1">
                        {{ __('Debt Usage') }} ({{ $usedDebt }} / {{ $debtCeiling }}) - {{ $debtPercent }}%
                    </small>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar {{ $progressBarClass }}" role="progressbar"
                            style="width: {{ $debtPercent }}%;" aria-valuenow="{{ $debtPercent }}" aria-valuemin="0"
                            aria-valuemax="100">
                        </div>
                    </div>
                </div>
            @endif
            @can('generate_payment_request')
                @if ($data->user_type === 'driver')
                    <div class="mt-4">
                        <a href="javascript:;" class="btn btn-success me-2" id="payment-request"><i
                                class="ti ti-receipt me-1"></i>{{ __('Payment Request') }}</a>

                        <a href="{{ route('wallets.hyperpay_payouts', $data->id) }}" class="btn btn-primary" id="hyperpay-payouts-btn"><i class="ti ti-brand-mastercard me-1"></i>{{ __('HyperPay Payouts') }}</a>
                    </div>
                @endif
            @endcan

            @if ($data->user_type === 'customer')
                <div class="mt-4 d-flex gap-2 flex-wrap">
                    @can('create_customer_invoices')
                        <button type="button" class="btn btn-primary" id="btnOpenCreateInvoiceModal">
                            <i class="ti ti-file-invoice me-1"></i> {{ __('Create Accounting Invoice') }}
                        </button>
                    @endcan
                </div>
            @endif

        </div>

        @if ($data->user_type === 'customer')
            <!-- Tabs for Customer Wallets -->
            <div class="card-header border-bottom py-2 px-3 bg-light">
                <ul class="nav nav-pills" role="tablist">
                    <li class="nav-item">
                        <button type="button" class="nav-link active" role="tab" data-bs-toggle="tab" data-bs-target="#navs-transactions" aria-controls="navs-transactions" aria-selected="true">
                            <i class="ti ti-arrows-left-right me-1"></i> {{ __('Financial Transactions') }}
                        </button>
                    </li>
                    @can('view_customer_invoices')
                        <li class="nav-item">
                            <button type="button" class="nav-link" id="nav-tab-invoices" role="tab" data-bs-toggle="tab" data-bs-target="#navs-invoices" aria-controls="navs-invoices" aria-selected="false">
                                <i class="ti ti-file-invoice me-1"></i> {{ __('Accounting Invoices') }}
                            </button>
                        </li>
                    @endcan
                </ul>
            </div>

            <div class="tab-content p-0 border-0">
                <!-- Transactions Tab -->
                <div class="tab-pane fade show active" id="navs-transactions" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 datatables-users w-100">
                            <thead class="table-light">
                                <tr>
                                    <th></th>
                                    <th>#</th>
                                    <th>{{ __('Amount') }}</th>
                                    <th>{{ __('Description') }}</th>
                                    <th>{{ __('Maturity') }}</th>
                                    <th>{{ __('Task / Clearance') }}</th>
                                    <th>{{ __('User') }}</th>
                                    <th>{{ __('Created At') }}</th>
                                    <th class="text-end">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

                @can('view_customer_invoices')
                    <!-- Customer Invoices Tab -->
                    <div class="tab-pane fade" id="navs-invoices" role="tabpanel">
                        <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 bg-light bg-opacity-25">
                            <div class="d-flex align-items-center gap-2">
                                <label class="form-label mb-0 fw-semibold text-muted">{{ __('Filter by Status') }}:</label>
                                <select class="form-select form-select-sm" id="filter-invoice-status" style="width: 170px;">
                                    <option value="all">{{ __('All Statuses') }}</option>
                                    <option value="unpaid">{{ __('Unpaid') }}</option>
                                    <option value="paid">{{ __('Paid') }}</option>
                                    <option value="approved">{{ __('Approved') }}</option>
                                    <option value="cancelled">{{ __('Cancelled') }}</option>
                                </select>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnRefreshInvoices">
                                    <i class="ti ti-refresh me-1"></i> {{ __('Refresh') }}
                                </button>
                                @can('create_customer_invoices')
                                    <button type="button" class="btn btn-sm btn-primary" id="btnToolbarCreateInvoice">
                                        <i class="ti ti-plus me-1"></i> {{ __('New Accounting Invoice') }}
                                    </button>
                                @endcan
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 datatables-customer-invoices w-100" id="invoicesTable">
                                <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('Invoice Number') }}</th>
                                    <th>{{ __('Accounting Ref') }}</th>
                                    <th>{{ __('Total Amount') }}</th>
                                    <th>{{ __('Paid Amount') }}</th>
                                    <th>{{ __('Remaining') }}</th>
                                    <th>{{ __('Due Date') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Attachment') }}</th>
                                    <th>{{ __('Created By') }}</th>
                                    <th class="text-end">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            @endcan
        </div>
        @else
            <!-- Table for non-customer wallets -->
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 datatables-users w-100">
                        <thead class="table-light">
                            <tr>
                                <th></th>
                                <th>#</th>
                                <th>{{ __('Amount') }}</th>
                                <th>{{ __('Description') }}</th>
                                <th>{{ __('Maturity') }}</th>
                                <th>{{ __('Task / Clearance') }}</th>
                                <th>{{ __('User') }}</th>
                                <th>{{ __('Created At') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>


    <div class="modal fade " id="submitModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog " role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modelTitle">{{ __('Add New Transaction') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                        aria-label="{{ __('Close') }}"></button>
                </div>
                <form class="add-new-transaction pt-0 form_submit" method="POST"
                    action="{{ route('wallets.transaction.store') }}">
                    @csrf
                    <div class="modal-body">
                        <div class="col-xl-12">
                            <div class="nav-align-top mb-6">
                                <div class="tab-content">
                                    <div class="tab-pane fade show active">
                                        <!-- Hidden wallet_id -->
                                        <input type="hidden" name="wallet" id="wallet_id" value="{{ $data->id }}">
                                        <span class="wallet-error text-danger text-error"></span>

                                        <input type="hidden" name="id" id="trans_id">

                                        <!-- Amount -->
                                        <div class="mb-4">
                                            <label class="form-label" for="amount">* {{ __('Amount') }}</label>
                                            <input type="number" name="amount" class="form-control" id="trans_amount"
                                                placeholder="{{ __('Enter the amount') }}" step="0.01" min="0">
                                            <span class="amount-error text-danger text-error"></span>
                                        </div>

                                        <!-- Transaction Type -->
                                        <div class="mb-4">
                                            <label class="form-label d-block">* {{ __('Transaction Type') }}</label>
                                            <div class="row">
                                                <div class="col-6">
                                                    <input type="radio" class="btn-check" name="type" id="credit"
                                                        value="credit" autocomplete="off" required checked
                                                        onchange="
                                                            var mg = document.getElementById('maturity-time-group'); if (mg) mg.style.display = 'none';
                                                            var pmg = document.getElementById('payment-method-group'); if (pmg) pmg.style.display = 'none';
                                                            var hd = document.getElementById('manual-hyperpay-bank-details'); if (hd) hd.style.display = 'none';
                                                        ">
                                                    <label class="btn btn-outline-success w-100 py-2 btn-credit"
                                                        for="credit">
                                                        <i class="ti ti-circle-plus me-1"></i> {{ __('Credit') }}
                                                    </label>
                                                </div>
                                                <div class="col-6">
                                                    <input type="radio" class="btn-check" name="type" id="debit"
                                                        value="debit" autocomplete="off" required
                                                        onchange="
                                                            var mg = document.getElementById('maturity-time-group'); if (mg) mg.style.display = 'block';
                                                            var pmg = document.getElementById('payment-method-group'); if (pmg) pmg.style.display = 'block';
                                                            var pm = document.getElementById('trans_payment_method');
                                                            var hd = document.getElementById('manual-hyperpay-bank-details');
                                                            if (hd && pm && pm.value === 'hyperpay') hd.style.display = 'block';
                                                        ">
                                                    <label class="btn btn-outline-danger w-100 py-2 btn-debit"
                                                        for="debit">
                                                        <i class="ti ti-circle-minus me-1"></i> {{ __('Debit') }}
                                                    </label>
                                                </div>
                                            </div>
                                            <span class="type-error text-danger text-error"></span>
                                        </div>

                                        <!-- Investment Settlement Settings (Only visible for Credit and Customer Wallets) -->
                                        @if ($data->user_type === 'customer')
                                            <div id="investment-settlement-container" class="mb-4">
                                                <button type="button" class="btn btn-outline-primary w-100 mb-2 fw-bold" id="toggleSettlementPanelBtn">
                                                    <i class="ti ti-adjustments-horizontal me-1"></i> {{ __('Investment Settlement Settings') }}
                                                    <span class="badge bg-primary ms-1" id="settlement-tasks-count-badge">0</span>
                                                </button>

                                                <div id="settlement-panel" class="p-3 mb-2" style="display: none; background: #ffffff; border: 1.5px solid #dbeafe; box-shadow: 0 4px 18px rgba(59, 130, 246, 0.08); border-radius: 12px;">
                                                    
                                                    <!-- Panel Header -->
                                                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 pb-2 border-bottom">
                                                        <div class="d-flex align-items-center">
                                                            <div class="avatar avatar-sm me-2 bg-label-primary rounded">
                                                                <i class="ti ti-list-check fs-5"></i>
                                                            </div>
                                                            <div>
                                                                <h6 class="mb-0 text-primary fw-bold">{{ __('Unsettled Investor Tasks') }}</h6>
                                                                <p class="small text-muted mb-0">{{ __('Select tasks to settle with this credit amount.') }}</p>
                                                            </div>
                                                        </div>
                                                        <div class="input-group input-group-sm" style="max-width: 260px;">
                                                            <span class="input-group-text bg-white border-primary border-end-0"><i class="ti ti-search text-primary"></i></span>
                                                            <input type="text" id="searchSettlementTasksInput" class="form-control border-primary border-start-0 border-end-0" placeholder="{{ __('Search by Task #...') }}">
                                                            <button type="button" class="btn btn-outline-secondary border-primary border-start-0" id="clearSearchSettlementTasks" style="display: none;">
                                                                <i class="ti ti-x"></i>
                                                            </button>
                                                        </div>
                                                    </div>

                                                    <!-- Invoice Selection Box -->
                                                    <div class="mb-3 p-3 rounded" style="background: #f0f7ff; border: 1.5px solid #bfdbfe;">
                                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                                            <label class="form-label fw-bold text-dark mb-0 d-flex align-items-center" for="settlement_customer_invoice_id">
                                                                <i class="ti ti-file-invoice text-primary me-1 fs-5"></i>
                                                                <span>{{ __('Link to Customer Accounting Invoice Payment (Optional)') }}</span>
                                                            </label>
                                                            <span class="spinner-border spinner-border-sm text-primary" id="invoiceLoadingSpinner" style="display: none;" role="status"></span>
                                                        </div>
                                                        <div class="position-relative mt-2">
                                                            <select name="customer_invoice_id" id="settlement_customer_invoice_id" class="select2 form-select border-primary bg-white shadow-none" style="width: 100%;" data-placeholder="{{ __('-- Without Invoice Link (Direct Manual Settlement) --') }}" data-allow-clear="true">
                                                                <option value="">{{ __('-- Without Invoice Link (Direct Manual Settlement) --') }}</option>
                                                            </select>
                                                        </div>
                                                        <small class="text-muted d-block mt-2">
                                                            <i class="ti ti-info-circle text-primary me-1"></i> {{ __('When selecting an invoice, it will be automatically marked paid with a copy of the attachment saved, and its linked funded tasks will be settled for investors.') }}
                                                        </small>
                                                    </div>

                                                    <!-- Alert Banner for Funded Tasks in Selected Invoice -->
                                                    <div id="invoiceFundedTasksNotice" class="alert mb-3 p-3" style="display: none; background: #eef2ff; border: 1.5px solid #c7d2fe; color: #3730a3; border-radius: 10px;">
                                                        <div class="d-flex align-items-start gap-2">
                                                            <i class="ti ti-bell-ringing fs-4 text-primary mt-1"></i>
                                                            <div class="flex-grow-1">
                                                                <div class="fw-bold mb-1" id="invoiceNoticeTitle">{{ __('Notice of Funded Tasks Linked to Invoice') }}</div>
                                                                <div class="small" id="invoiceNoticeBody"></div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Settlement Financial Summary Pills -->
                                                    <div class="row g-2 mb-3">
                                                        <div class="col-sm-4">
                                                            <div class="p-2 rounded text-center" style="background: #ecfdf5; border: 1.5px solid #a7f3d0;">
                                                                <small class="d-block text-muted">{{ __('Credit Amount') }}</small>
                                                                <span class="fw-bold fs-6" style="color: #065f46;">
                                                                    <span id="settlement-credit-amount">0.00</span> <small>{{ __('SAR') }}</small>
                                                                </span>
                                                            </div>
                                                        </div>
                                                        <div class="col-sm-4">
                                                            <div class="p-2 rounded text-center" style="background: #eff6ff; border: 1.5px solid #bfdbfe;">
                                                                <small class="d-block text-muted">{{ __('Selected Total') }}</small>
                                                                <span class="fw-bold fs-6" style="color: #1e40af;">
                                                                    <span id="settlement-selected-total">0.00</span> <small>{{ __('SAR') }}</small>
                                                                </span>
                                                            </div>
                                                        </div>
                                                        <div class="col-sm-4">
                                                            <div class="p-2 rounded text-center" id="settlement-remaining-card" style="background: #fffbeb; border: 1.5px solid #fde68a;">
                                                                <small class="d-block text-muted">{{ __('Remaining Amount') }}</small>
                                                                <span class="fw-bold fs-6" id="settlement-remaining-amount-text" style="color: #92400e;">
                                                                    <span id="settlement-remaining-amount">0.00</span> <small>{{ __('SAR') }}</small>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Unsettled Tasks Table with Increased Height -->
                                                    <div class="table-responsive rounded border" style="max-height: 440px; overflow-y: auto; border-color: #e0e7ff !important;">
                                                        <table class="table table-sm table-hover align-middle mb-0">
                                                            <thead class="sticky-top" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: #ffffff;">
                                                                <tr>
                                                                    <th style="width: 40px;" class="text-center">
                                                                        <input type="checkbox" id="selectAllSettlementTasks" class="form-check-input">
                                                                    </th>
                                                                    <th style="color: #ffffff;">{{ __('Task #') }}</th>
                                                                    <th style="color: #ffffff;">{{ __('Unpaid Debt') }}</th>
                                                                    <th style="color: #ffffff;">{{ __('Investor') }}</th>
                                                                    <th style="color: #ffffff;">{{ __('Accounting Invoice') }}</th>
                                                                    <th style="color: #ffffff;">{{ __('تسوية الاستثمار') }}</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody id="settlement-tasks-tbody" class="bg-white">
                                                                <!-- AJAX will load tasks here -->
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif



                                        <!-- Maturity Time (Hidden by default) -->
                                        <div class="mb-4" id="maturity-time-group" style="display: none;">
                                            <label class="form-label" for="maturity">{{ __('Maturity Time') }}</label>
                                            <input type="datetime-local" name="maturity" class="form-control"
                                                id="trans_maturity">
                                            <span class="maturity-error text-danger text-error"></span>
                                        </div>

                                        <!-- Payment Method (Visible only if Debit is selected) -->
                                        <div class="mb-4" id="payment-method-group" style="display: none;">
                                            <label class="form-label fw-bold" for="trans_payment_method">{{ __('Payment Method') }}</label>
                                            <select name="payment_method" class="form-select border-primary" id="trans_payment_method" onchange="
                                                var el = document.getElementById('manual-hyperpay-bank-details');
                                                if (el) el.style.display = (this.value === 'hyperpay') ? 'block' : 'none';
                                            ">
                                                <option value="manual" selected>{{ __('Manual (Cash / Bank Transfer)') }}</option>
                                                @if ($data->user_type === 'driver')
                                                    <option value="hyperpay">⚡ {{ __('HyperPay Payout (تحويل بنكي فوري)') }}</option>
                                                @endif
                                            </select>
                                            <span class="payment_method-error text-danger text-error"></span>
                                        </div>

                                        <!-- Bank Details & Payout Settings (Shown only for HyperPay) -->
                                        @if ($data->user_type === 'driver')
                                            <div id="manual-hyperpay-bank-details" class="p-3 mb-4 rounded border border-primary bg-light shadow-sm"
                                                style="display: none;">
                                                <h6 class="fw-bold text-primary mb-3">
                                                    <i class="ti ti-brand-stripe me-1"></i>{{ __('تفاصيل التحويل البنكي الفوري (HyperPay Payout)') }}
                                                </h6>

                                                <!-- Driver Bank Details Card -->
                                                <div class="card bg-white border mb-3">
                                                    <div class="card-body p-3">
                                                        <h6 class="card-title text-dark fw-bold mb-2">
                                                            <i class="ti ti-building-bank me-1 text-primary"></i>{{ __('Driver Bank Details') }}
                                                        </h6>
                                                        <div class="row small">
                                                            <div class="col-md-6 mb-1"><strong>{{ __('Beneficiary') }}:</strong>
                                                                <span class="text-dark fw-bold">{{ $data->driver->beneficiary_name ?? 'N/A' }}</span>
                                                            </div>
                                                            <div class="col-md-6 mb-1"><strong>{{ __('Bank') }}:</strong>
                                                                <span>{{ $data->driver->bank_name ?? 'N/A' }}</span>
                                                            </div>
                                                            <div class="col-md-12 mb-1"><strong>{{ __('IBAN') }}:</strong>
                                                                <span class="font-monospace text-primary fw-bold">{{ $data->driver->iban_number ?? 'N/A' }}</span>
                                                            </div>
                                                            <div class="col-md-6"><strong>{{ __('BIC/SWIFT') }}:</strong>
                                                                <span class="font-monospace">{{ $data->driver->bic_code ?? 'N/A' }}</span>
                                                            </div>
                                                        </div>
                                                        @if (!$data->driver->iban_number || !$data->driver->bic_code || !$data->driver->beneficiary_name)
                                                            <div class="text-danger mt-2 fw-bold small">
                                                                <i class="ti ti-alert-triangle me-1"></i>{{ __('Incomplete bank details! Payout may fail.') }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>

                                                <!-- Beneficiary Name in English for HyperPay -->
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold text-dark d-flex justify-content-between" for="beneficiary_name_input">
                                                        <span><i class="ti ti-user me-1 text-primary"></i>{{ __('اسم المستفيد بالإنجليزية (Beneficiary Name)') }} <span class="text-danger">*</span></span>
                                                        <small class="text-muted">{{ __('Required in English letters') }}</small>
                                                    </label>
                                                    <input type="text" name="beneficiary_name" id="beneficiary_name_input" class="form-control bg-white text-dark border-primary"
                                                        value="{{ \App\Services\HyperPayPayoutService::formatBeneficiaryName($data->driver->beneficiary_name ?? '') }}"
                                                        placeholder="{{ __('e.g. Amal Salman Al Faifi') }}" required>
                                                    <small class="text-muted d-block mt-1">{{ __('Must be in English as registered with the bank (auto-converted and editable)') }}</small>
                                                </div>

                                                <!-- Admin Password -->
                                                <div class="mb-2">
                                                    <label class="form-label text-danger fw-bold" for="hyperpay_password">
                                                        <i class="ti ti-lock me-1"></i>{{ __('كلمة مرور المشرف (مطلوبة لتأكيد التحويل)') }} <span class="text-danger">*</span>
                                                    </label>
                                                    <input type="password" name="password" id="hyperpay_password" class="form-control border-danger" placeholder="{{ __('Enter your password to confirm payment') }}">
                                                    <span class="password-error text-danger text-error"></span>
                                                </div>
                                            </div>
                                        @endif

                                        <!-- Description -->
                                        <div class="mb-4">
                                            <label class="form-label" for="description">* {{ __('Description') }}</label>
                                            <textarea name="description" class="form-control" id="trans_description" rows="3"
                                                placeholder="{{ __('Optional notes...') }}"></textarea>
                                            <span class="description-error text-danger text-error"></span>
                                        </div>
                                        <div class="mb-6">

                                            <div class="form-group mb-3">
                                                <label for="image" class="form-label">
                                                    <i class="fas fa-file-upload me-1"></i>
                                                    {{ __('Upload File') }}
                                                </label>
                                                <input type="file" name="image" class="form-control" id="image"
                                                    accept=".jpeg,.jpg,.png,.webp,.pdf,.doc,.docx,.txt,.csv">
                                                <div class="form-text text-muted mt-1">
                                                    <small>
                                                        <i class="fas fa-info-circle me-1"></i>
                                                        {{ __('Supported formats: Images (JPEG, PNG, WebP), Documents (PDF). Max size: 10MB') }}
                                                    </small>
                                                </div>
                                                <span class="image-error text-danger text-error"></span>
                                            </div>

                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
                        <button type="submit" class="btn btn-primary me-3 data-submit">{{ __('Submit') }}</button>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imageModalLabel">{{ __('View the File') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                        aria-label="{{ __('close') }}"></button>
                </div>
                <div class="modal-body text-center" id="modalContent">
                    <img id="modalImage" src="" class="img-fluid rounded shadow" alt="{{ __('image') }}" />
                </div>
            </div>
        </div>
    </div>

    @can('generate_payment_request')
        <div class="modal fade" id="paymentRequestModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-xl" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Payment Request from Wallet: ') }} <span id="paymentRequestWalletId"
                                class="bg-info text-white rounded p-1 px-2"></span></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <!-- Task Information Section -->
                            <div class="col-md-6">
                                <div class="card h-100">
                                    <div class="card-header">
                                        <h6 class="card-title mb-0">{{ __('Wallet Information') }}</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">{{ __('Wallet ID') }}:</label>
                                            <span id="walletInfoId" class="text-primary fw-bold"></span>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">{{ __('Wallet Balance') }}:</label>
                                            <span id="walletInfoAmount" class="text-success fw-bold"></span>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">{{ __('Wallet Owner') }}:</label>
                                            <span id="walletInfoOwner"></span>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">{{ __('Phone') }}:</label>
                                            <span id="walletInfoOwnerPhone" class="text-muted"></span>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">{{ __('Email') }}:</label>
                                            <span id="walletInfoOwnerEmail" class="text-muted"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Request Form Section -->
                            <div class="col-md-6">
                                <div class="card h-100">
                                    <div class="card-header">
                                        <h6 class="card-title mb-0">{{ __('Payment Request Form') }}</h6>
                                    </div>
                                    <div class="card-body">
                                        <form id="paymentRequestForm">
                                            <input type="hidden" id="paymentRequestWalletIdInput" name="task_id">

                                            <div class="mb-3">
                                                <label class="form-label" for="requestedAmount">*
                                                    {{ __('Requested Amount') }}</label>
                                                <div class="input-group">
                                                    <input type="number" step="0.01" class="form-control"
                                                        id="requestedAmount" name="requested_amount" required>
                                                    <span class="input-group-text">{{ __('SAR') }}</span>
                                                </div>
                                                <div class="form-text">
                                                    <small class="text-muted">{{ __('Available amount') }}: <span
                                                            id="maxAmount" class="text-primary fw-bold"></span>
                                                        ({{ __('You can enter a larger amount') }})</small>
                                                </div>
                                                <span class="requested_amount-error text-error"></span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label" for="paymentMethod">*
                                                    {{ __('Payment Method') }}</label>
                                                <select name="payment_method" id="paymentMethod" class="form-select"
                                                    required>
                                                    <option value="">{{ __('Select Payment Method') }}</option>
                                                    <option value="bank_transfer">{{ __('Bank Transfer') }}</option>
                                                    <option value="other">{{ __('Other Method') }}</option>
                                                </select>
                                                <span class="payment_method-error text-error"></span>
                                            </div>

                                            <!-- Bank Transfer Fields -->
                                            <div id="bankTransferFields" style="display: none;">
                                                <div class="mb-3">
                                                    <label class="form-label" for="bankName">{{ __('Bank Name') }}
                                                        ({{ __('Optional') }})</label>

                                                    <select name="bank_name" id="bankName" class="form-select">
                                                        <option value="">{{ __('Select Bank') }}</option>
                                                        <option value="البنك الأهلي السعودي">{{ __('Saudi National Bank') }}</option>
                                                        <option value="بنك الراجحي">{{ __('Al Rajhi Bank') }}</option>
                                                        <option value="بنك الرياض">{{ __('Riyad Bank') }}</option>
                                                        <option value="البنك السعودي للاستثمار">{{ __('Saudi Investment Bank') }}</option>
                                                        <option value="البنك السعودي الفرنسي">{{ __('Banque Saudi Fransi') }}</option>
                                                        <option value="البنك السعودي البريطاني">{{ __('Saudi British Bank (SABB)') }}</option>
                                                        <option value="بنك العربي الوطني">{{ __('Arab National Bank') }}</option>
                                                        <option value="بنك سامبا">{{ __('Samba Bank') }}</option>
                                                        <option value="البنك الأول">{{ __('Alawwal Bank') }}</option>
                                                        <option value="بنك الجزيرة">{{ __('Bank AlJazira') }}</option>
                                                        <option value="بنك الإنماء">{{ __('Alinma Bank') }}</option>
                                                        <option value="البنك العربي">{{ __('Arab Bank') }}</option>
                                                        <option value="other">{{ __('Other') }}</option>
                                                    </select>
                                                    <input type="text" class="form-control mt-2" id="customBankName"
                                                        name="custom_bank_name" placeholder="{{ __('Enter bank name') }}"
                                                        style="display: none;">
                                                    <span class="bank_name-error text-danger text-error"></span>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label" for="accountNumber">
                                                        {{ __('Account Number') }} ({{ __('Optional') }})</label>
                                                    <input type="text" class="form-control" id="accountNumber"
                                                        name="account_number" placeholder="1234567890" minlength="8">
                                                    <span class="account_number-error text-danger text-error"></span>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label" for="ibanNumber">
                                                        {{ __('IBAN Number') }} ({{ __('Optional') }})</label>
                                                    <input type="text" class="form-control" id="ibanNumber"
                                                        name="iban_number" placeholder="SA12 3456 7890 1234 5678 90"
                                                        maxlength="29">
                                                    <div class="form-text">
                                                        <small class="text-muted">{{ __('Format: SA + 22 digits') }}</small>
                                                    </div>
                                                    <span class="iban_number-error text-danger text-error"></span>
                                                </div>
                                            </div>

                                            <!-- Other Payment Method Field -->
                                            <div id="otherPaymentField" style="display: none;">
                                                <div class="mb-3">
                                                    <label class="form-label" for="otherPaymentMethod">*
                                                        {{ __('Payment Method Details') }}</label>
                                                    <textarea class="form-control" id="otherPaymentMethod" name="other_payment_method" rows="3"
                                                        placeholder="{{ __('مثال: عهدة إلى الأخ فلان يسلمها إلى السائق محمد فلان') }}"></textarea>
                                                    <span class="other_payment_method-error text-error"></span>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label" for="notes">{{ __('Notes') }}</label>
                                                <textarea type="text" class="form-control" id="notes" name="notes" placeholder="{{ __('Notes') }}" maxlength="1000"></textarea>
                                                <span class="notes-error text-danger text-error"></span>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label" for="selectedTasks">{{ __('Related Tasks') }}
                                                    ({{ __('Optional') }})</label>
                                                <select class="form-select" id="selectedTasks" name="selected_tasks[]"
                                                    multiple>
                                                    <!-- سيتم تحميل المهام ديناميكياً -->
                                                </select>
                                                <div class="form-text">
                                                    <small
                                                        class="text-muted">{{ __('Select tasks related to this payment request') }}</small>
                                                </div>
                                                <span class="selected_tasks-error text-danger text-error"></span>
                                            </div>


                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary"
                            data-bs-dismiss="modal">{{ __('Close') }}</button>
                        <button type="button" class="btn btn-primary"
                            id="generatePaymentRequest">{{ __('Generate Payment Request') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endcan


    @can('view_payment_requests_logs')
        <!-- Payment Request Logs Section -->
        @if ($data->user_type === 'driver')
            <div class="card shadow-sm border-0 mt-4" id="payment-logs-section">
                <div class="card-header py-4 px-3 border-bottom">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-1">
                                <i class="ti ti-file-text me-2 text-primary"></i>
                                {{ __('Payment Request Logs') }}
                            </h5>
                            <p class="text-muted mb-0">{{ __('History of printed payment requests') }}</p>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="loadRefresh">
                                <i class="ti ti-refresh me-1"></i>
                                {{ __('Refresh') }}
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <!-- Logs Container -->
                    <div id="payment-logs-container">
                        <!-- Loading state -->
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">{{ __('Loading') }}...</span>
                            </div>
                            <p class="text-muted mt-2">{{ __('Loading payment request logs') }}...</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endcan



    @if ($data->user_type === 'customer')
        <!-- Modal: Create Customer Accounting Invoice -->
        <div class="modal fade" id="createCustomerInvoiceModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-xl" role="document">
                <div class="modal-content">
                    <div class="modal-header py-3">
                        <h5 class="modal-title fw-bold text-primary">
                            <i class="ti ti-file-invoice me-2"></i> {{ __('Create Accounting Invoice') }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <form id="formCreateCustomerInvoice" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="wallet_id" value="{{ $data->id }}">

                        <div class="modal-body py-3">
                            <!-- Invoice Meta Fields -->
                            <div class="card mb-4 border">
                                <div class="card-header bg-white border-bottom py-2">
                                    <h6 class="mb-0 fw-semibold text-secondary">
                                        <i class="ti ti-info-circle me-1"></i> {{ __('Invoice Details') }}
                                    </h6>
                                </div>
                                <div class="card-body pt-3 pb-2">
                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <label class="form-label fw-bold">{{ __('Invoice Number Serial') }}</label>
                                            <input type="text" class="form-control bg-white" value="{{ __('Auto-generated (INV-YYYY-XXXX)') }}" readonly>
                                            <small class="text-muted">{{ __('Generated automatically upon saving') }}</small>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" for="accounting_reference_no">{{ __('Accounting Reference Number') }}</label>
                                            <input type="text" class="form-control" id="accounting_reference_no" name="accounting_reference_no" placeholder="{{ __('Example: REF-10928') }}">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" for="issue_date">{{ __('Issue Date') }}</label>
                                            <input type="date" class="form-control" id="issue_date" name="issue_date" value="{{ date('Y-m-d') }}">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label text-danger fw-bold" for="due_date">* {{ __('Due Date (Maturity)') }}</label>
                                            <input type="date" class="form-control border-primary" id="due_date" name="due_date" required>
                                            <small class="text-primary d-block mt-1">{{ __('Will update maturity on all linked transactions') }}</small>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" for="attachment">{{ __('Invoice Attachment File (PDF or Image)') }}</label>
                                            <input type="file" class="form-control" id="attachment" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp">
                                            <small class="text-muted">{{ __('Supported: PDF, JPG, PNG, WEBP (Max: 10MB)') }}</small>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" for="notes">{{ __('Notes / Remarks') }}</label>
                                            <textarea class="form-control" id="notes" name="notes" rows="1" placeholder="{{ __('Optional notes on this invoice') }}"></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Transactions Selection Box -->
                            <div class="card border">
                                <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <h6 class="mb-0 fw-semibold text-secondary">
                                        <i class="ti ti-list-check me-1"></i> {{ __('Select Uninvoiced Debit Transactions') }}
                                    </h6>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <!-- Dedicated Task / Delivery Number Search -->
                                        <div class="input-group input-group-sm" style="min-width: 310px; max-width: 410px;">
                                            <span class="input-group-text bg-white text-primary border-primary">
                                                <i class="ti ti-hash me-1"></i> {{ __('Task / Delivery #') }}
                                            </span>
                                            <input type="text" class="form-control border-primary" id="uninvoiced-task-search" placeholder="{{ __('Search task or delivery numbers (e.g. 101, DEL-99)...') }}" title="{{ __('Search by one or multiple task or delivery numbers separated by comma or space') }}">
                                            <button class="btn btn-primary" type="button" id="btnSelectFilteredTasks" title="{{ __('Select all matching tasks') }}">
                                                <i class="ti ti-checkbox me-1"></i> {{ __('Select Matching') }}
                                            </button>
                                            <button class="btn btn-outline-secondary" type="button" id="btnClearTaskSearch" title="{{ __('Clear') }}">
                                                <i class="ti ti-x"></i>
                                            </button>
                                        </div>

                                        <!-- General search for description / sequence -->
                                        <input type="text" class="form-control form-control-sm" id="uninvoiced-search" placeholder="{{ __('General search...') }}" style="width: 160px;">

                                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnReloadUninvoiced" title="{{ __('Refresh') }}">
                                            <i class="ti ti-refresh"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive" style="max-height: 340px; overflow-y: auto;">
                                        <table class="table table-hover table-sm align-middle mb-0" id="uninvoicedTransactionsTable">
                                            <thead class="bg-white border-bottom sticky-top">
                                                <tr>
                                                    <th style="width: 40px; background-color: #fff;" class="text-center bg-white">
                                                        <input type="checkbox" class="form-check-input" id="checkAllUninvoiced" title="{{ __('Select all visible') }}">
                                                    </th>
                                                    <th style="width: 120px; background-color: #fff;" class="bg-white">{{ __('Sequence / ID') }}</th>
                                                    <th style="width: 130px; background-color: #fff;" class="bg-white">{{ __('Task #') }}</th>
                                                    <th style="width: 140px; background-color: #fff;" class="bg-white">{{ __('Delivery Number') }}</th>
                                                    <th style="background-color: #fff;" class="bg-white">{{ __('Description') }}</th>
                                                    <th style="width: 130px; background-color: #fff;" class="bg-white">{{ __('Current Maturity') }}</th>
                                                    <th style="width: 130px; background-color: #fff;" class="text-end bg-white">{{ __('Amount (SAR)') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody id="uninvoiced-transactions-table-body">
                                                <tr>
                                                    <td colspan="7" class="text-center py-4 text-muted">
                                                        <div class="spinner-border spinner-border-sm text-primary me-1" role="status"></div>
                                                        {{ __('Loading uninvoiced transactions...') }}
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="p-3 bg-white border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div class="d-flex align-items-center gap-3">
                                            <div>
                                                <span class="fw-semibold text-muted">{{ __('Selected Transactions') }}:</span>
                                                <span class="badge bg-primary fs-6 px-2 py-1 ms-1" id="create-invoice-selected-count">0</span>
                                            </div>
                                            <div id="matching-tasks-count-badge" style="display: none;">
                                                <span class="badge bg-label-info">
                                                    <i class="ti ti-search me-1"></i>
                                                    <span id="matching-tasks-count-text"></span>
                                                </span>
                                            </div>
                                        </div>
                                        <div>
                                            <span class="fw-semibold text-muted">{{ __('Total Invoice Amount') }}:</span>
                                            <span class="badge bg-danger fs-5 px-3 py-1 ms-1" id="create-invoice-selected-total">0.00</span>
                                            <span class="fw-bold text-dark">{{ __('SAR') }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer py-2">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-primary" id="btnSubmitCreateInvoice">
                                <i class="ti ti-check me-1"></i> {{ __('Save & Create Invoice') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal: View Customer Invoice Details -->
        <div class="modal fade" id="viewCustomerInvoiceModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header py-3">
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="modal-title fw-bold text-primary mb-0" id="viewInvoiceTitle">
                                <i class="ti ti-file-invoice me-1"></i> {{ __('Invoice Details') }}
                            </h5>
                            <span id="viewInvoiceStatusBadge"></span>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body py-3">
                        <!-- Invoice Info Grid -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-3 col-6">
                                <small class="text-muted d-block">{{ __('Invoice Number') }}</small>
                                <span class="fw-bold fs-6 text-dark" id="viewInvoiceNumber">-</span>
                            </div>
                            <div class="col-md-3 col-6">
                                <small class="text-muted d-block">{{ __('Accounting Ref') }}</small>
                                <span class="fw-bold fs-6 text-dark" id="viewInvoiceRef">-</span>
                            </div>
                            <div class="col-md-3 col-6">
                                <small class="text-muted d-block">{{ __('Issue Date') }}</small>
                                <span class="fw-bold fs-6 text-dark" id="viewInvoiceIssueDate">-</span>
                            </div>
                            <div class="col-md-3 col-6">
                                <small class="text-muted d-block">{{ __('Due Date') }}</small>
                                <span class="fw-bold fs-6" id="viewInvoiceDueDate">-</span>
                            </div>
                            <div class="col-md-4 col-4">
                                <div class="p-2 border rounded text-center">
                                    <small class="text-muted d-block">{{ __('Total Amount') }}</small>
                                    <span class="fw-bold text-dark fs-5" id="viewInvoiceTotal">0.00</span> <small>{{ __('SAR') }}</small>
                                </div>
                            </div>
                            <div class="col-md-4 col-4">
                                <div class="p-2 border rounded text-center">
                                    <small class="text-muted d-block">{{ __('Paid Amount') }}</small>
                                    <span class="fw-bold text-success fs-5" id="viewInvoicePaid">0.00</span> <small>{{ __('SAR') }}</small>
                                </div>
                            </div>
                            <div class="col-md-4 col-4">
                                <div class="p-2 border rounded text-center">
                                    <small class="text-muted d-block">{{ __('Remaining Amount') }}</small>
                                    <span class="fw-bold text-danger fs-5" id="viewInvoiceRemaining">0.00</span> <small>{{ __('SAR') }}</small>
                                </div>
                            </div>
                        </div>

                        <!-- Notes & Attachment & Payment Receipt -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6" id="viewInvoiceNotesBox" style="display: none;">
                                <div class="p-2 border rounded h-100">
                                    <small class="text-muted fw-bold d-block">{{ __('Notes') }}:</small>
                                    <span id="viewInvoiceNotes" class="text-secondary" style="white-space: pre-line;"></span>
                                </div>
                            </div>
                            <div class="col-md-3" id="viewInvoiceAttachmentBox" style="display: none;">
                                <div class="p-2 border rounded text-center h-100 d-flex flex-column justify-content-center align-items-center">
                                    <small class="text-muted fw-bold d-block mb-1">{{ __('Attachment File') }}:</small>
                                    <button type="button" class="btn btn-xs btn-outline-primary btn-preview-attachment" id="viewInvoiceAttachmentBtn" data-url="" data-name="">
                                        <i class="ti ti-eye me-1"></i> {{ __('View Attachment') }}
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-3" id="viewInvoicePaymentReceiptBox" style="display: none;">
                                <div class="p-2 border rounded text-center border-success bg-success bg-opacity-10 h-100 d-flex flex-column justify-content-center align-items-center">
                                    <small class="text-success fw-bold d-block mb-1"><i class="ti ti-receipt me-1"></i>{{ __('Payment Receipt') }}:</small>
                                    <button type="button" class="btn btn-xs btn-success btn-preview-attachment" id="viewInvoicePaymentReceiptBtn" data-url="" data-name="">
                                        <i class="ti ti-eye me-1"></i> {{ __('View Payment Receipt') }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Items Table -->
                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                            <h6 class="fw-bold text-secondary mb-0">
                                <i class="ti ti-list me-1"></i> {{ __('Linked Debit Transactions') }}
                                <span class="badge bg-label-secondary ms-1" id="viewInvoiceItemsCount">0</span>
                            </h6>
                            <div class="input-group input-group-sm" style="max-width: 260px;">
                                <span class="input-group-text bg-white border-end-0"><i class="ti ti-search text-muted"></i></span>
                                <input type="text" id="searchLinkedTransactionsInput" class="form-control border-start-0 border-end-0" placeholder="{{ __('Search by Task #...') }}">
                                <button type="button" class="btn btn-outline-secondary border-start-0" id="clearSearchLinkedTransactions" style="display: none;">
                                    <i class="ti ti-x"></i>
                                </button>
                            </div>
                        </div>
                        <div class="table-responsive border rounded" style="max-height: 250px; overflow-y: auto;">
                            <table class="table table-hover table-sm align-middle mb-0">
                                <thead class="bg-white border-bottom sticky-top">
                                    <tr>
                                        <th style="background-color: #fff;">#</th>
                                        <th style="background-color: #fff;">{{ __('Sequence') }}</th>
                                        <th style="background-color: #fff;">{{ __('Task #') }}</th>
                                        <th style="background-color: #fff;">{{ __('Delivery Number') }}</th>
                                        <th style="background-color: #fff;">{{ __('Description') }}</th>
                                        <th style="background-color: #fff;" class="text-end">{{ __('Amount (SAR)') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="viewInvoiceItemsBody"></tbody>
                            </table>
                        </div>

                        <!-- Audit Info -->
                        <div class="d-flex justify-content-between mt-3 text-muted small">
                            <div>{{ __('Created By') }}: <span id="viewInvoiceCreator">-</span> (<span id="viewInvoiceCreatedAt">-</span>)</div>
                            <div id="viewInvoiceApproverBox" style="display: none;">{{ __('Approved By') }}: <span id="viewInvoiceApprover">-</span></div>
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal: Pay Invoice -->
        <div class="modal fade" id="payCustomerInvoiceModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-md" role="document">
                <div class="modal-content">
                    <div class="modal-header py-3">
                        <h5 class="modal-title fw-bold text-success">
                            <i class="ti ti-cash me-1"></i> {{ __('Register Invoice Payment') }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <form id="formPayCustomerInvoice" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" id="pay_invoice_id">

                        <div class="modal-body py-3">
                            <div class="p-3 rounded border mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">{{ __('Invoice Number') }}:</span>
                                    <span class="fw-bold" id="payInvoiceNumber">-</span>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">{{ __('Total Amount') }}:</span>
                                    <span class="fw-bold" id="payInvoiceTotal">0.00</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">{{ __('Remaining Balance') }}:</span>
                                    <span class="fw-bold text-danger fs-6" id="payInvoiceRemaining">0.00</span>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold text-success" for="pay_amount">* {{ __('Payment Amount (SAR)') }}</label>
                                <input type="number" step="0.01" min="0.01" class="form-control" id="pay_amount" name="amount" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="pay_date">{{ __('Payment Date') }}</label>
                                <input type="date" class="form-control" id="pay_date" name="payment_date" value="{{ date('Y-m-d') }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="wallet_pay_receipt">
                                    <i class="ti ti-receipt me-1 text-success"></i> {{ __('Payment Receipt File') }}
                                </label>
                                <input type="file" class="form-control" id="wallet_pay_receipt" name="receipt" accept=".pdf,.jpg,.jpeg,.png,.webp">
                                <small class="text-muted d-block mt-1">{{ __('Upload payment proof or bank transfer receipt (PDF, JPG, PNG)') }}</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="pay_notes">{{ __('Payment Notes') }}</label>
                                <textarea class="form-control" id="pay_notes" name="notes" rows="2" placeholder="{{ __('e.g. Bank transfer, receipt number...') }}"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer py-2">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-success" id="btnSubmitPayment">
                                <i class="ti ti-check me-1"></i> {{ __('Confirm Payment') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal: Edit Invoice -->
        <div class="modal fade" id="editCustomerInvoiceModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header py-3">
                        <h5 class="modal-title fw-bold text-primary">
                            <i class="ti ti-edit me-1"></i> {{ __('Edit Invoice Details') }} - <span id="editInvoiceNumberTitle"></span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <form id="formEditCustomerInvoice" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" id="edit_invoice_id">
                        <input type="hidden" id="edit_is_force_edit" name="is_force_edit" value="0">

                        <div class="modal-body py-3">
                            <!-- Force Edit Warning Banner (shown only when editing approved invoice) -->
                            <div id="editForceEditBanner" class="alert alert-danger py-2 mb-3 border-danger shadow-xs" style="display: none;">
                                <div class="d-flex align-items-center">
                                    <i class="ti ti-shield-bolt ti-md me-2 text-danger"></i>
                                    <div>
                                        <strong class="d-block text-danger">{{ __('Force Edit on Approved Invoice') }}</strong>
                                        <small class="text-dark">{{ __('Warning: This invoice has already been approved. Any changes will be audited and permanently logged in Activity Logs under Force Edit.') }}</small>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info py-2 mb-3" id="editNormalInfoAlert">
                                <i class="ti ti-info-circle me-1"></i>
                                {{ __('Note: Updating the due date will automatically propagate to all linked wallet transactions.') }}
                            </div>

                            <div class="row g-3 mb-3">
                                <!-- Force Edit Justification Reason & Admin Password Confirmation -->
                                <div class="col-md-12" id="editForceEditReasonContainer" style="display: none;">
                                    <div class="row g-2">
                                        <div class="col-md-7">
                                            <label class="form-label text-danger fw-bold" for="edit_force_edit_reason">
                                                <i class="ti ti-alert-triangle me-1"></i> * {{ __('Force Edit Justification / Reason') }}
                                            </label>
                                            <textarea class="form-control border-danger" id="edit_force_edit_reason" name="force_edit_reason" rows="2" placeholder="{{ __('State the reason for modifying this approved invoice...') }}"></textarea>
                                            <small class="text-muted">{{ __('This reason will be recorded in the system audit logs alongside your identity.') }}</small>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label text-danger fw-bold" for="edit_force_edit_password">
                                                <i class="ti ti-lock me-1"></i> * {{ __('Admin Password Confirmation') }}
                                            </label>
                                            <input type="password" class="form-control border-danger" id="edit_force_edit_password" name="password" autocomplete="current-password" placeholder="{{ __('Enter your account password...') }}">
                                            <small class="text-muted">{{ __('Required to authorize force modification') }}</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="edit_accounting_reference_no">{{ __('Accounting Reference Number') }}</label>
                                    <input type="text" class="form-control" id="edit_accounting_reference_no" name="accounting_reference_no">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-danger fw-bold" for="edit_due_date">* {{ __('Due Date (Maturity)') }}</label>
                                    <input type="date" class="form-control border-primary" id="edit_due_date" name="due_date" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="edit_issue_date">{{ __('Issue Date') }}</label>
                                    <input type="date" class="form-control" id="edit_issue_date" name="issue_date">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="edit_attachment">{{ __('Replace Invoice Attachment File') }}</label>
                                    <input type="file" class="form-control" id="edit_attachment" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp">
                                    <div id="editCurrentAttachmentPreview" class="mt-1 small"></div>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label" for="edit_notes">{{ __('Notes') }}</label>
                                    <textarea class="form-control" id="edit_notes" name="notes" rows="2"></textarea>
                                </div>
                            </div>

                            <!-- Transactions Linking & Management Box -->
                            <div class="card border mb-2">
                                <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <h6 class="mb-0 fw-semibold text-secondary">
                                        <i class="ti ti-list-check me-1"></i> {{ __('Linked Debit Transactions') }}
                                    </h6>
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnToggleAddMoreTransactions">
                                        <i class="ti ti-plus me-1"></i> {{ __('Add More Uninvoiced Transactions') }}
                                    </button>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive" style="max-height: 250px; overflow-y: auto;">
                                        <table class="table table-hover table-sm align-middle mb-0">
                                            <thead class="bg-white border-bottom sticky-top">
                                                <tr>
                                                    <th style="width: 40px; background-color: #fff;" class="text-center bg-white">#</th>
                                                    <th style="width: 120px; background-color: #fff;" class="bg-white">{{ __('Sequence / ID') }}</th>
                                                    <th style="width: 130px; background-color: #fff;" class="bg-white">{{ __('Task #') }}</th>
                                                    <th style="width: 130px; background-color: #fff;" class="bg-white">{{ __('Delivery Number') }}</th>
                                                    <th style="background-color: #fff;" class="bg-white">{{ __('Description') }}</th>
                                                    <th style="width: 130px; background-color: #fff;" class="text-end bg-white">{{ __('Amount (SAR)') }}</th>
                                                    <th style="width: 140px; background-color: #fff;" class="text-center bg-white">{{ __('Actions') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody id="editInvoiceTransactionsBody">
                                                <!-- Dynamic via JS -->
                                            </tbody>
                                        </table>
                                    </div>

                                    <!-- Expandable section for available uninvoiced transactions -->
                                    <div id="editAvailableUninvoicedSection" class="border-top p-2" style="display: none; background-color: #fff;">
                                        <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                                            <small class="fw-bold text-primary">
                                                <i class="ti ti-plus me-1"></i> {{ __('Select Transactions to Add to Invoice') }}
                                            </small>
                                            <input type="text" class="form-control form-control-sm" id="edit-available-task-search" placeholder="{{ __('Search Task # / Delivery #...') }}" style="max-width: 250px;">
                                        </div>
                                        <div class="table-responsive border rounded" style="max-height: 180px; overflow-y: auto;">
                                            <table class="table table-sm table-hover align-middle mb-0">
                                                <thead class="bg-white border-bottom sticky-top">
                                                    <tr>
                                                        <th style="width: 40px; background-color: #fff;" class="text-center bg-white">
                                                            <input type="checkbox" class="form-check-input" id="checkAllAvailableForEdit">
                                                        </th>
                                                        <th style="background-color: #fff;" class="bg-white">{{ __('Sequence') }}</th>
                                                        <th style="background-color: #fff;" class="bg-white">{{ __('Task #') }}</th>
                                                        <th style="background-color: #fff;" class="bg-white">{{ __('Delivery Number') }}</th>
                                                        <th style="background-color: #fff;" class="bg-white">{{ __('Description') }}</th>
                                                        <th style="background-color: #fff;" class="text-end bg-white">{{ __('Amount (SAR)') }}</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="editAvailableUninvoicedBody">
                                                    <!-- Dynamic via JS -->
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <!-- Summary / Live Calculation Bar -->
                                    <div class="p-3 bg-white border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div>
                                            <span class="fw-semibold text-muted">{{ __('Linked Transactions') }}:</span>
                                            <span class="badge bg-primary fs-6 px-2 py-1 ms-1" id="edit-invoice-selected-count">0</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-3">
                                            <div>
                                                <span class="fw-semibold text-muted">{{ __('New Total') }}:</span>
                                                <span class="badge bg-primary fs-6 px-2 py-1 ms-1" id="edit-invoice-new-total">0.00</span>
                                                <small>{{ __('SAR') }}</small>
                                            </div>
                                            <div>
                                                <span class="fw-semibold text-muted">{{ __('Paid') }}:</span>
                                                <span class="badge bg-success fs-6 px-2 py-1 ms-1" id="edit-invoice-paid">0.00</span>
                                                <small>{{ __('SAR') }}</small>
                                            </div>
                                            <div>
                                                <span class="fw-semibold text-muted">{{ __('Remaining') }}:</span>
                                                <span class="badge bg-danger fs-6 px-2 py-1 ms-1" id="edit-invoice-new-remaining">0.00</span>
                                                <small>{{ __('SAR') }}</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer py-2">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-primary" id="btnSubmitEditInvoice">
                                <i class="ti ti-check me-1"></i> {{ __('Save Changes') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal: Preview Invoice Attachment -->
        <div class="modal fade" id="previewAttachmentModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header py-3 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="modal-title fw-bold text-primary mb-0">
                                <i class="ti ti-file-search me-1"></i> <span id="previewAttachmentTitle">{{ __('Attachment Preview') }}</span>
                            </h5>
                        </div>
                        <div class="d-flex align-items-center gap-2 ms-auto me-2">
                            <a href="#" download id="previewAttachmentDownloadBtn" class="btn btn-sm btn-outline-primary" title="{{ __('Download File') }}">
                                <i class="ti ti-download me-1"></i> {{ __('Download') }}
                            </a>
                            <a href="#" target="_blank" id="previewAttachmentExternalBtn" class="btn btn-sm btn-outline-secondary" title="{{ __('Open in New Tab') }}">
                                <i class="ti ti-external-link"></i>
                            </a>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body p-2" id="previewAttachmentBody" style="min-height: 420px; display: flex; align-items: center; justify-content: center; background-color: #fff;">
                        <!-- Dynamic: Image / PDF Iframe / Download Notice -->
                    </div>
                    <div class="modal-footer py-2 border-top">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

@endsection
