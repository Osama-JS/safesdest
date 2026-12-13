@extends('layouts/layoutMaster')

@section('title', __('User Wallet') . ' - ' . $user->name)

@section('vendor-style')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css">

    @vite(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss', 'resources/assets/vendor/libs/@form-validation/form-validation.scss', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'])
@endsection

@section('vendor-script')
    @vite(['resources/assets/vendor/libs/moment/moment.js', 'resources/assets/vendor/libs/daterangepicker/daterangepicker.js', 'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js', 'resources/assets/vendor/libs/@form-validation/popular.js', 'resources/assets/vendor/libs/@form-validation/bootstrap5.js', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.js', 'resources/assets/vendor/libs/@form-validation/auto-focus.js'])
@endsection

@section('page-script')
    <script>
        const walletId = "{{ $wallet->id }}";
        const currentUserId = "{{ $user->id }}";
    </script>
    @vite(['resources/js/admin/user-wallets.js'])
@endsection

@section('content')
    <!-- User Info -->
    <div class="row g-6 mb-6">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-center">
                            <div class="avatar avatar-lg me-4">
                                <span class="avatar-initial rounded bg-label-primary">
                                    <i class="ti ti-user ti-lg"></i>
                                </span>
                            </div>
                            <div>
                                <h4 class="mb-1">{{ $user->name }}</h4>
                                <p class="mb-0 text-muted">{{ $user->email }}</p>
                                <small class="text-muted">{{ __('User ID') }}: #{{ $user->id }}</small>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('users.payout-requests.index') }}" class="btn btn-label-primary">
                                <i class="ti ti-users me-1"></i> {{ __('طلبات دفع المستخدمين (Payout)') }}
                            </a>
                            @if(isset($isInvestor) && $isInvestor)
                                <a href="{{ route('investors.payout-requests.index') }}" class="btn btn-label-warning">
                                    <i class="ti ti-cash me-1"></i> {{ __('طلبات دفع المستثمرين (Payout)') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <form action="{{ route('admin.user-wallets.show', $user->id) }}" method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="from_date" class="form-label">{{ __('From Date') }}</label>
                            <input type="date" class="form-control" id="from_date" name="from_date" value="{{ request('from_date') }}">
                        </div>
                        <div class="col-md-4">
                            <label for="to_date" class="form-label">{{ __('To Date') }}</label>
                            <input type="date" class="form-control" id="to_date" name="to_date" value="{{ request('to_date') }}">
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-filter me-1"></i> {{ __('Filter') }}
                            </button>
                            <a href="{{ route('admin.user-wallets.show', $user->id) }}" class="btn btn-outline-secondary">
                                {{ __('Reset') }}
                            </a>
                            <a href="{{ route('admin.user-wallets.export', ['userId' => $user->id, 'from_date' => request('from_date'), 'to_date' => request('to_date')]) }}" class="btn btn-success ms-auto">
                                <i class="ti ti-file-spreadsheet me-1"></i> {{ __('Export Excel') }}
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Wallet Statistics -->
    <div class="row g-6 mb-6">
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading">{{ __('Current Balance') }}</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2 {{ $balance >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($balance, 2) }}</h4>
                                <small class="text-muted">{{ __('SAR') }}</small>
                            </div>
                            <small class="text-muted">{{ __('Ledger balance') }}</small>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-{{ $balance >= 0 ? 'success' : 'danger' }}">
                                <i class="ti ti-wallet ti-26px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @if($isInvestor)
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading">{{ __('Net Earned Commissions') }}</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2 text-success">{{ number_format($netCommissions, 2) }}</h4>
                                <small class="text-muted">{{ __('SAR') }}</small>
                            </div>
                            <small class="text-muted d-block text-truncate" title="{{ __('Gross Commissions') }}: {{ number_format($grossCredit, 2) }} | {{ __('Commission Reversals') }}: {{ number_format($reversedDebit, 2) }}">
                                {{ __('Gross') }}: {{ number_format($grossCredit, 2) }} | {{ __('Reversed') }}: -{{ number_format($reversedDebit, 2) }}
                            </small>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-success">
                                <i class="ti ti-trending-up ti-26px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading">{{ __('Actual Cash Withdrawals') }}</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2 text-danger">{{ number_format($actualWithdrawalsDebit, 2) }}</h4>
                                <small class="text-muted">{{ __('SAR') }}</small>
                            </div>
                            <small class="text-muted">{{ __('Bank transfers & payout requests') }}</small>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-danger">
                                <i class="ti ti-arrow-down-right ti-26px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading">{{ __('Commission Reversals') }}</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2 text-warning">{{ number_format($reversedDebit, 2) }}</h4>
                                <small class="text-muted">{{ __('SAR') }}</small>
                            </div>
                            <small class="text-muted">{{ __('Cancelled / refunded task commissions') }}</small>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-warning">
                                <i class="ti ti-rotate-2 ti-26px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @else
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading">{{ __('Total Credit') }}</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2">{{ number_format($credit, 2) }}</h4>
                                <small class="text-muted">{{ __('SAR') }}</small>
                            </div>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-success">
                                <i class="ti ti-trending-up ti-26px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading">{{ __('Total Debit') }}</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2">{{ number_format($debit, 2) }}</h4>
                                <small class="text-muted">{{ __('SAR') }}</small>
                            </div>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-warning">
                                <i class="ti ti-trending-down ti-26px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading">{{ __('Debt Ceiling') }}</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2">{{ number_format($wallet->debt_ceiling, 2) }}</h4>
                                <small class="text-muted">{{ __('SAR') }}</small>
                            </div>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-info">
                                <i class="ti ti-shield-check ti-26px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

    @if($isInvestor)
    <!-- Investor-specific wallet stats -->
    <div class="row g-6 mb-6">
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border border-success">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading fw-medium">{{ __('Withdrawable Balance') }}</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2 text-success" id="withdrawableBalanceDisplay">{{ number_format($withdrawableBalance ?? 0, 2) }}</h4>
                                <small class="text-muted">{{ __('SAR') }}</small>
                            </div>
                            <small class="text-muted">
                                @if($activeContract && $activeContract->contract_type === 'task_investment')
                                    {{ __('Settled task commissions + manual deposits − withdrawals and reinvestment') }}
                                @elseif($activeContract && $activeContract->contract_type === 'general_investment')
                                    {{ __('Total profits available for withdrawal or reinvestment') }}
                                @else
                                    {{ __('Profits available for withdrawal or reinvestment') }}
                                @endif
                            </small>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-success">
                                <i class="ti ti-cash ti-26px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border border-warning">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading fw-medium">{{ __('Investment Wallet Balance') }}</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2 text-warning" id="investmentWalletBalanceDisplay">{{ number_format($investmentWalletBalance, 2) }}</h4>
                                <small class="text-muted">{{ __('SAR') }}</small>
                            </div>
                            <small class="text-muted">
                                @if($hasInvestmentWallet)
                                    <a href="{{ route('admin.investors.invest-wallet', $user->id) }}" class="text-primary">{{ __('View Investment Wallet') }}</a>
                                @else
                                    <span class="text-danger">{{ __('Investment wallet not created yet') }}</span>
                                @endif
                            </small>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-warning">
                                <i class="ti ti-wallet ti-26px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border border-info">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading fw-medium">{{ __('Reinvested Profits') }}</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2 text-info">{{ number_format($reinvestDebit, 2) }}</h4>
                                <small class="text-muted">{{ __('SAR') }}</small>
                            </div>
                            <small class="text-muted">{{ __('Profits transferred to investment wallet') }}</small>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-info">
                                <i class="ti ti-refresh ti-26px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @if($activeContract)
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading fw-medium">{{ __('Investment Contract Type') }}</span>
                            <div class="d-flex align-items-center my-1">
                                <h5 class="mb-0 me-2">
                                    {{ $activeContract->contract_type === 'task_investment' ? __('Task-based investment') : __('General investment') }}
                                </h5>
                            </div>
                            <small class="text-muted">
                                {{ __('Commission') }}: {{ $activeContract->commission_value }}{{ $activeContract->commission_type === 'percentage' ? '%' : ' ' . __('SAR') }}
                            </small>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="ti ti-file-invoice ti-26px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @else
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading">{{ __('Debt Ceiling') }}</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2">{{ number_format($wallet->debt_ceiling, 2) }}</h4>
                                <small class="text-muted">{{ __('SAR') }}</small>
                            </div>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-info">
                                <i class="ti ti-shield-check ti-26px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
    @endif

    <!-- Wallet Transactions -->
    <div class="card">
        <div class="card-header border-bottom">
            <h5 class="card-title mb-0">
                <i class="tf-icons ti ti-list me-2 fs-3 text-white bg-primary rounded p-1"></i>
                {{ __('Wallet Transactions') }}
            </h5>
            @if(!$isInvestor)
                @can('generate_user_payment_request')
                    <button type="button" class="btn btn-success waves-effect waves-light mt-5 mx-2" id="user-payment-request">
                        <i class="ti ti-receipt me-0 me-sm-1 ti-xs"></i>
                        <span class="d-none d-sm-inline-block">{{ __('Payment Request') }}</span>
                    </button>
                @endcan
            @endif
            <button class="add-transaction btn btn-primary waves-effect waves-light mt-5 mx-2" data-bs-toggle="modal"
                data-bs-target="#transactionModal">
                <i class="ti ti-plus me-0 me-sm-1 ti-xs"></i>
                <span class="d-none d-sm-inline-block"> {{ __('Add Transaction') }}</span>
            </button>
            @can('clear_user_wallet')
            <button class="clear-wallet btn btn-danger waves-effect waves-light mt-5 mx-2" id="clearWalletBtn">
                <i class="ti ti-trash me-0 me-sm-1 ti-xs"></i>
                <span class="d-none d-sm-inline-block"> {{ __('Clear Wallet') }}</span>
            </button>
            @endcan
            @if($isInvestor)
                <button class="btn btn-info waves-effect waves-light mt-5 mx-2" data-bs-toggle="modal"
                    data-bs-target="#manualCommissionModal">
                    <i class="ti ti-settings me-0 me-sm-1 ti-xs"></i>
                    <span class="d-none d-sm-inline-block"> {{ __('Manual Calculation') }}</span>
                </button>
                @if($activeContract && $activeContract->contract_type === 'general_investment')
                <button class="btn btn-success waves-effect waves-light mt-5 mx-2" id="calculateGeneralBtn">
                    <i class="ti ti-calculator me-0 me-sm-1 ti-xs"></i>
                    <span class="d-none d-sm-inline-block"> {{ __('Calculate General Commissions') }}</span>
                </button>
                @elseif($activeContract && $activeContract->contract_type === 'task_investment')
                <button class="btn btn-success waves-effect waves-light mt-5 mx-2" id="calculateTasksBtn">
                    <i class="ti ti-calculator me-0 me-sm-1 ti-xs"></i>
                    <span class="d-none d-sm-inline-block"> {{ __('Calculate Funded Task Commissions') }}</span>
                </button>
                @endif
                @if(($withdrawableBalance ?? 0) > 0)
                <button class="btn btn-primary waves-effect waves-light mt-5 mx-2" data-bs-toggle="modal"
                    data-bs-target="#reinvestProfitsModal">
                    <i class="ti ti-refresh me-0 me-sm-1 ti-xs"></i>
                    <span class="d-none d-sm-inline-block"> {{ __('Reinvest Investor Profits') }}</span>
                </button>
                @endif
                @if($activeContract)
                <a href="{{ route('admin.user-wallets.tasks-funding', $user->id) }}" class="btn btn-secondary waves-effect waves-light mt-5 mx-2">
                    <i class="ti ti-cash me-0 me-sm-1 ti-xs"></i>
                    <span class="d-none d-sm-inline-block"> {{ __('Task Funding (for Investor)') }}</span>
                </a>
                @endif
                @if((isset($duplicateCommissions) && $duplicateCommissions->isNotEmpty()) || (isset($negativeCommissions) && $negativeCommissions->isNotEmpty()))
                    <button class="btn btn-danger waves-effect waves-light mt-5 mx-2" data-bs-toggle="modal" data-bs-target="#checkErrorsModal">
                        <i class="ti ti-alert-triangle me-0 me-sm-1 ti-xs"></i>
                        <span class="d-none d-sm-inline-block"> {{ __('Check for Errors') }}</span>
                    </button>
                @else
                    <button class="btn btn-outline-danger waves-effect waves-light mt-5 mx-2" onclick="Swal.fire('{{ addslashes(__('No Errors')) }}', '{{ addslashes(__('No duplicate commissions or negative reversal errors found.')) }}', 'success')">
                        <i class="ti ti-shield-check me-0 me-sm-1 ti-xs"></i>
                        <span class="d-none d-sm-inline-block"> {{ __('Check for Errors') }}</span>
                    </button>
                @endif
            @endif
            @if($isBroker)
                <button class="btn btn-warning waves-effect waves-light mt-5 mx-2" id="calculateBrokerBtn">
                    <i class="ti ti-user-check me-0 me-sm-1 ti-xs"></i>
                    <span class="d-none d-sm-inline-block"> {{ __('Calculate Broker Commissions') }} </span>
                </button>
            @endif
            @if(!$isInvestor)
                <button class="btn btn-dark waves-effect waves-light mt-5 mx-2" id="calculateTruckBrokerBtn">
                    <i class="ti ti-truck me-0 me-sm-1 ti-xs"></i>
                    <span class="d-none d-sm-inline-block"> {{ __('Calculate Truck Broker Commissions') }} </span>
                </button>
            @endif
            @if(auth()->check() && auth()->user()->email === 'osama.samomy@gmail.com')
                <button class="btn btn-secondary waves-effect waves-light mt-5 mx-2" id="calculateOldTruckBrokerBtn">
                    <i class="ti ti-history me-0 me-sm-1 ti-xs"></i>
                    <span class="d-none d-sm-inline-block"> {{ __('Legacy System Commissions (Admin)') }} </span>
                </button>
                <button class="btn btn-info waves-effect waves-light mt-5 mx-2" id="previewAllOldTruckBrokerBtn">
                    <i class="ti ti-eye me-0 me-sm-1 ti-xs"></i>
                    <span class="d-none d-sm-inline-block"> {{ __('Preview All Legacy System Commissions') }} </span>
                </button>
            @endif
        </div>
        <div class="card-datatable table-responsive">
            <table class="datatables-transactions table">
                <thead class="border-top">
                    <tr>
                        <th></th>
                        <th>{{ __('#') }}</th>
                        <th>{{ __('amount') }}</th>
                        <th>{{ __('description') }}</th>
                        <th>{{ __('task id') }}</th>
                        <th>{{ __('user') }}</th>
                        <th>{{ __('created at') }}</th>
                        <th>{{ __('action') }}</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <!-- Legacy Broker Commission Preview Modal -->
    <div class="modal fade" id="oldBrokerCommissionModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Preview Legacy System Commissions') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="oldBrokerLoading" class="text-center my-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">{{ __('Loading...') }}</span>
                        </div>
                        <p class="mt-2">{{ __('Searching for matching tasks...') }}</p>
                    </div>
                    
                    <div id="oldBrokerContent" class="d-none">
                        <div class="alert alert-info d-flex align-items-center">
                            <i class="ti ti-info-circle me-2"></i>
                            <div>
                                {{ __('Total Due Commissions:') }} <strong id="oldBrokerTotalCommission">0.00</strong> {{ __('SAR') }}
                            </div>
                        </div>

                        <div class="table-responsive" style="max-height: 300px;">
                            <table class="table table-bordered table-sm" id="oldBrokerTasksTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('Task Number') }}</th>
                                        <th>{{ __('Commission Type') }}</th>
                                        <th>{{ __('Total Price') }}</th>
                                        <th>{{ __('Due Commission') }}</th>
                                        <th>{{ __('Date') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Populated via JS -->
                                </tbody>
                            </table>
                        </div>

                        <hr>
                        <div class="mb-3">
                            <label class="form-label text-danger">{{ __('Password to Confirm Calculation') }}</label>
                            <input type="password" id="oldBrokerPassword" class="form-control" placeholder="{{ __('Enter password to confirm operation') }}" autocomplete="off">
                        </div>
                    </div>

                    <div id="oldBrokerNoData" class="d-none text-center my-4">
                        <i class="ti ti-alert-triangle text-warning fs-1 mb-2"></i>
                        <p>{{ __('No matching uncalculated legacy system commission tasks found so far.') }}</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    <a href="{{ route('admin.user-wallets.export-old-truck-broker', $user->id) }}" target="_blank" class="btn btn-info d-none" id="oldBrokerExportBtn">
                        <i class="ti ti-download me-1"></i> {{ __('Export Excel') }}
                    </a>
                    <button type="button" class="btn btn-danger d-none" id="oldBrokerConfirmBtn">
                        <i class="ti ti-calculator me-1"></i> {{ __('Confirm & Calculate') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- All Old Broker Commissions Modal -->
    <div class="modal fade" id="allOldBrokerCommissionModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Preview All Legacy System Commissions') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="allOldBrokerLoading" class="text-center my-4">
                        <div class="spinner-border text-info" role="status">
                            <span class="visually-hidden">{{ __('Loading...') }}</span>
                        </div>
                        <p class="mt-2">{{ __('Searching for all matching tasks in the system...') }}</p>
                    </div>
                    
                    <div id="allOldBrokerContent" class="d-none">
                        <div class="alert alert-info d-flex align-items-center">
                            <i class="ti ti-info-circle me-2"></i>
                            <div>
                                {{ __('Total Commissions for All Tasks:') }} <strong id="allOldBrokerTotalCommission">0.00</strong> {{ __('SAR') }}
                            </div>
                        </div>

                        <div class="table-responsive" style="max-height: 400px;">
                            <table class="table table-bordered table-sm" id="allOldBrokerTasksTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('Task Number') }}</th>
                                        <th>{{ __('Linked Broker') }}</th>
                                        <th>{{ __('Total Price') }}</th>
                                        <th>{{ __('Due Commission') }}</th>
                                        <th>{{ __('Date') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Populated via JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div id="allOldBrokerNoData" class="d-none text-center my-4">
                        <i class="ti ti-alert-triangle text-warning fs-1 mb-2"></i>
                        <p>{{ __('No matching tasks for legacy system commissions.') }}</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    <a href="{{ route('admin.user-wallets.export-all-old-truck-broker') }}" target="_blank" class="btn btn-info d-none" id="allOldBrokerExportBtn">
                        <i class="ti ti-download me-1"></i> {{ __('Export Excel') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Transaction Modal -->
    <div class="modal fade " id="transactionModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog " role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modelTitle">{{ __('Add New Transaction') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                        aria-label="{{ __('Close') }}"></button>
                </div>
                <form class="add-new-transaction pt-0 form_submit" method="POST"
                    action="{{ route('admin.user-wallets.addTransaction') }}">
                    @csrf
                    <div class="modal-body">
                        <div class="col-xl-12">
                            <div class="nav-align-top mb-6">
                                <div class="tab-content">
                                    <div class="tab-pane fade show active">
                                        <!-- Hidden wallet_id -->
                                        <input type="hidden" name="user" id="wallet_id" value="{{ $user->id }}">
                                        <span class="user-error text-danger text-error"></span>

                                        <input type="hidden" name="id" id="trans_id">

                                        <!-- Amount -->
                                        <div class="mb-4">
                                            <label class="form-label" for="amount">* {{ __('Amount') }}</label>
                                            <input type="number" name="amount" class="form-control" id="trans_amount"
                                                placeholder="{{ __('Enter the amount') }}" step="0.01"
                                                min="0">
                                            <span class="amount-error text-danger text-error"></span>
                                        </div>

                                        <!-- Transaction Type -->
                                        <div class="mb-4">
                                            <label class="form-label d-block">* {{ __('Transaction Type') }}</label>
                                            <div class="row">

                                                <div class="col-12">
                                                    <input type="radio" class="btn-check" name="type"
                                                        id="debit" value="debit" autocomplete="off" required
                                                        readonly checked>
                                                    <label class="btn btn-warning w-100 py-2 btn-debit" for="debit">
                                                        <i class="ti ti-circle-minus me-1"></i> {{ __('Debit') }}
                                                    </label>
                                                </div>
                                            </div>
                                            <span class="type-error text-danger text-error"></span>
                                        </div>

                                        <!-- Payment Method -->
                                        <div class="mb-4" id="paymentMethodSection">
                                            <label class="form-label" for="payment_method">* {{ __('Payment Method') }}</label>
                                            <select name="payment_method" id="payment_method" class="form-select">
                                                <option value="manual">{{ __('Manual (external settlement)') }}</option>
                                                <option value="hyperpay">{{ __('Automated Bank Transfer (HyperPay Payout)') }}</option>
                                            </select>
                                            <div class="form-text mt-2 text-warning d-none" id="hyperPayWarning">
                                                <i class="ti ti-alert-triangle me-1"></i> {{ __('The amount will be transferred immediately to this user\'s bank account using HyperPay gateway.') }}
                                                <div class="mt-3 p-3 bg-light border rounded text-dark">
                                                    <strong>{{ __('Registered Broker Bank Details:') }}</strong>
                                                    <ul class="list-unstyled mt-2 mb-0">
                                                        <li><strong>{{ __('Bank Name:') }}</strong> {{ $user->bank_name ?? __('Not specified') }}</li>
                                                        <li><strong>{{ __('IBAN Number:') }}</strong> <span dir="ltr">{{ $user->iban_number ?? __('Not specified') }}</span></li>
                                                        <li><strong>{{ __('SWIFT Code:') }}</strong> {{ $user->bic_code ?? __('Not specified') }}</li>
                                                        <li><strong>{{ __('Beneficiary Name:') }}</strong> {{ $user->beneficiary_name ?? __('Not specified') }}</li>
                                                    </ul>
                                                    @if(!$user->iban_number || !$user->bic_code || !$user->beneficiary_name)
                                                        <div class="alert alert-danger mt-2 mb-0 py-2">
                                                            <i class="ti ti-ban me-1"></i> {{ __('Automated transfer cannot be completed due to incomplete basic banking details (IBAN, SWIFT code, or beneficiary name).') }}
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="mt-3">
                                                    <label class="form-label text-danger fw-bold" for="hyperpay_password_user">
                                                        <i class="ti ti-lock me-1"></i>{{ __('Admin Password (required to confirm transfer)') }}
                                                    </label>
                                                    <input type="password" name="password" id="hyperpay_password_user" class="form-control border-danger" placeholder="{{ __('Enter your password to confirm payment') }}">
                                                    <span class="password-error text-danger text-error"></span>
                                                </div>
                                                <div class="mt-3 payout-purpose-group">
                                                    <label class="form-label fw-bold" for="user_payout_purpose">
                                                        <i class="ti ti-category me-1"></i>{{ __('الغرض من التحويل (Purpose Code)') }}
                                                    </label>
                                                    <select name="purpose" id="user_payout_purpose" class="form-select payout-purpose-select" onchange="
                                                        var box = this.closest('.payout-purpose-group').querySelector('.custom-purpose-box');
                                                        var input = box.querySelector('.custom-purpose-text');
                                                        if (this.value === 'custom') {
                                                            box.style.display = 'block';
                                                            this.name = '';
                                                            input.name = 'purpose';
                                                            input.focus();
                                                        } else {
                                                            box.style.display = 'none';
                                                            this.name = 'purpose';
                                                            input.name = '';
                                                        }
                                                    ">
                                                        <optgroup label="{{ __('Approved SNB Purpose Codes (Recommended)') }}">
                                                            <option value="BA" selected>{{ __('BA - Payroll & Employee Dues (Approved for Salaries)') }}</option>
                                                            <option value="BC">{{ __('BC - Operating Expenses') }}</option>
                                                            <option value="BD">{{ __('BD - Incentives and Allowances') }}</option>
                                                            <option value="BB">{{ __('BB - Buying Goods and Services') }}</option>
                                                            <option value="BF">{{ __('BF - Claims Settlement') }}</option>
                                                            <option value="BE">{{ __('BE - Dividends Distribution') }}</option>
                                                        </optgroup>
                                                        <optgroup label="{{ __('SAMA / ISO 20022 Standard Codes') }}">
                                                            <option value="SALA">{{ __('SALA - Salary / Payroll') }}</option>
                                                            <option value="COMM">{{ __('COMM - Commission & Fees') }}</option>
                                                            <option value="OTHR">{{ __('OTHR - Other Payments') }}</option>
                                                            <option value="GDSV">{{ __('GDSV - Goods & Services') }}</option>
                                                            <option value="SUPP">{{ __('SUPP - Supplier & Partner Payments') }}</option>
                                                            <option value="BONU">{{ __('BONU - Bonuses & Allowances') }}</option>
                                                            <option value="DIVI">{{ __('DIVI - Dividends') }}</option>
                                                            <option value="INVS">{{ __('INVS - Investment Returns') }}</option>
                                                        </optgroup>
                                                        <optgroup label="{{ __('Numeric Codes (HyperSplits Sandbox)') }}">
                                                            <option value="10">{{ __('10 - Salary Transfer') }}</option>
                                                            <option value="11">{{ __('11 - General Settlement / Payout') }}</option>
                                                        </optgroup>
                                                        <option value="custom">✏️ {{ __('Enter Custom Code...') }}</option>
                                                    </select>
                                                    <div class="custom-purpose-box mt-2" style="display: none;">
                                                        <input type="text" class="form-control custom-purpose-text" placeholder="{{ __('Enter bank purpose code (e.g., BA, SALA, or BC)') }}">
                                                    </div>
                                                    <small class="text-muted d-block mt-1">{{ __('Choose the approved code in your HyperPay portal (default: 11, SALA, or 10)') }}</small>
                                                </div>
                                            </div>
                                        </div>




                                        <!-- Maturity Time (Hidden by default) -->
                                        <div class="mb-4" id="maturity-time-group" style="display: none;">
                                            <label class="form-label" for="maturity">{{ __('Maturity Time') }}</label>
                                            <input type="datetime-local" name="maturity" class="form-control"
                                                id="trans_maturity">
                                            <span class="maturity-error text-danger text-error"></span>
                                        </div>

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

    @if($isInvestor && ($withdrawableBalance ?? 0) > 0)
    <div class="modal fade" id="reinvestProfitsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ti ti-refresh text-primary me-2"></i>
                        {{ __('Reinvest Investor Profits') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="reinvestProfitsForm">
                    @csrf
                    <div class="modal-body">
                        <div class="alert alert-info small">
                            <i class="ti ti-info-circle me-1"></i>
                            {{ __('Amount will be deducted from withdrawable balance in commission wallet and added to investment wallet as new capital.') }}
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium" for="reinvest_amount">{{ __('Top up amount (SAR)') }}</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="reinvest_amount" name="amount"
                                    step="0.01" min="0.01"
                                    max="{{ number_format($withdrawableBalance, 2, '.', '') }}"
                                    value="{{ number_format($withdrawableBalance, 2, '.', '') }}" required>
                                <button type="button" class="btn btn-label-secondary" id="reinvestMaxBtn">{{ __('Maximum') }}</button>
                            </div>
                            <small class="text-muted">{{ __('Withdrawable balance') }}: {{ number_format($withdrawableBalance, 2) }} {{ __('SAR') }}</small>
                            <div class="text-danger small mt-1 d-none" id="reinvest_amount_error"></div>
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-medium" for="reinvest_notes">{{ __('Notes (optional)') }}</label>
                            <textarea class="form-control" id="reinvest_notes" name="notes" rows="2"
                                maxlength="255" placeholder="{{ __('Reason or reference for this operation...') }}"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary" id="reinvestSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none me-1" role="status"></span>
                            {{ __('Confirm Reinvestment Admin') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>
    @endif

    {{-- Check for errors modal --}}
    @if((isset($duplicateCommissions) && $duplicateCommissions->isNotEmpty()) || (isset($negativeCommissions) && $negativeCommissions->isNotEmpty()))
    <div class="modal fade" id="checkErrorsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title d-flex align-items-center text-danger">
                        <i class="ti ti-alert-triangle me-2 ti-md"></i>
                        {{ __('Commission Errors Found') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    
                    @if(isset($duplicateCommissions) && $duplicateCommissions->isNotEmpty())
                    <h6 class="text-danger fw-bold mb-2">{{ __('Duplicate Commissions') }}</h6>
                    <div class="alert alert-warning mb-4">
                        <i class="ti ti-info-circle me-2"></i>
                        {{ __('The following tasks have multiple commissions recorded in your wallet. Please review and delete the duplicates. You can only keep one commission per task.') }}
                    </div>

                    <div class="table-responsive mb-4">
                        <table class="table table-bordered table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('Task #') }}</th>
                                    <th>{{ __('Amount') }}</th>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($duplicateCommissions as $taskId => $transactionsGroup)
                                    @foreach($transactionsGroup as $index => $transaction)
                                        <tr class="duplicate-row" data-task-id="{{ $taskId }}">
                                            <td class="align-middle text-center fw-bold text-primary">
                                                #{{ $taskId }}
                                                @if($transaction->task)
                                                    @if($transaction->task->investor_id == $user->id)
                                                        <br><span class="badge bg-label-info mt-1" style="font-size: 0.7rem;">{{ __('Funded by them') }}</span>
                                                    @else
                                                        <br><span class="badge bg-label-secondary mt-1" style="font-size: 0.7rem;">{{ __('General Investor') }}</span>
                                                    @endif
                                                @endif
                                            </td>
                                            <td>{{ number_format($transaction->amount, 2) }} {{ __('SAR') }}</td>
                                            <td>{{ $transaction->created_at->format('Y-m-d H:i') }}</td>
                                            <td>
                                                <form action="{{ route('admin.user-wallets.destroyDuplicateCommission', $transaction->id) }}" method="POST" class="d-inline delete-duplicate-form" data-task-id="{{ $taskId }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-sm btn-danger delete-duplicate-btn">
                                                        <i class="ti ti-trash"></i> {{ __('Delete') }}
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif

                    @if(isset($negativeCommissions) && $negativeCommissions->isNotEmpty())
                    <h6 class="text-danger fw-bold mb-2 mt-4">{{ __('Negative / Mismatched Commission Reversal Errors') }}</h6>
                    <div class="alert alert-danger mb-4">
                        <i class="ti ti-info-circle me-2"></i>
                        {{ __('There is an issue in the following tasks where total Debit exceeds Credit, causing a balance discrepancy. Please review them and delete the excess debit to correct the balance.') }}
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('Task #') }}</th>
                                    <th>{{ __('Amount') }}</th>
                                    <th>{{ __('Type') }}</th>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($negativeCommissions as $taskId => $transactionsGroup)
                                    @foreach($transactionsGroup as $index => $transaction)
                                        <tr class="duplicate-row" data-task-id="{{ $taskId }}">
                                            <td class="align-middle text-center fw-bold text-primary">
                                                #{{ $taskId }}
                                                @if($transaction->task)
                                                    @if($transaction->task->investor_id == $user->id)
                                                        <br><span class="badge bg-label-info mt-1" style="font-size: 0.7rem;">{{ __('Funded by them') }}</span>
                                                    @else
                                                        <br><span class="badge bg-label-secondary mt-1" style="font-size: 0.7rem;">{{ __('General Investor') }}</span>
                                                    @endif
                                                @endif
                                            </td>
                                            <td class="{{ $transaction->transaction_type == 'credit' ? 'text-success' : 'text-danger' }} fw-bold">
                                                {{ $transaction->transaction_type == 'credit' ? '+' : '-' }}{{ number_format($transaction->amount, 2) }} {{ __('SAR') }}
                                            </td>
                                            <td>
                                                <span class="badge {{ $transaction->transaction_type == 'credit' ? 'bg-label-success' : 'bg-label-danger' }}">
                                                    {{ $transaction->transaction_type == 'credit' ? __('Credit') : __('Debit') }}
                                                </span>
                                            </td>
                                            <td>{{ $transaction->created_at->format('Y-m-d H:i') }}</td>
                                            <td>
                                                @if($transaction->transaction_type == 'debit')
                                                <form action="{{ route('admin.user-wallets.destroyDuplicateCommission', $transaction->id) }}" method="POST" class="d-inline delete-duplicate-form" data-task-id="{{ $taskId }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-sm btn-danger delete-duplicate-btn">
                                                        <i class="ti ti-trash"></i> {{ __('Delete') }}
                                                    </button>
                                                </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
                </div>
            </div>
        </div>
    </div>
    @endif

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


    <script>
        const baseUrl = '{{ url('/') }}/';
        const userId = {{ $user->id }};
        const transactionsDataUrl = '{!! route('admin.user-wallets.getTransactions', ['userId' => $user->id, 'from_date' => request('from_date'), 'to_date' => request('to_date')]) !!}';
        const addTransactionUrl = '{{ route('admin.user-wallets.addTransaction') }}';
        const withdrawalUrl = '{{ route('admin.user-wallets.withdrawal') }}';
        const clearWalletUrl = '{{ route('admin.user-wallets.clear', $user->id) }}';
        const searchTaskUrl = '{{ route('admin.user-wallets.search-task', $user->id) }}';
        const calculateManualUrl = '{{ route('admin.user-wallets.calculate-manual', $user->id) }}';
        const calculateGeneralUrl = '{{ route('admin.user-wallets.calculate-general', $user->id) }}';
        const calculateTasksUrl = '{{ route('admin.user-wallets.calculate-tasks', $user->id) }}';
        const calculateBrokerUrl = '{{ route('admin.user-wallets.calculate-broker', $user->id) }}';
        const calculateTruckBrokerUrl = '{{ route('admin.user-wallets.calculate-truck-broker', $user->id) }}';
        const calculateOldTruckBrokerUrl = '{{ route('admin.user-wallets.calculate-old-truck-broker', $user->id) }}';
        const previewOldTruckBrokerUrl = '{{ route('admin.user-wallets.preview-old-truck-broker', $user->id) }}';
        const previewAllOldTruckBrokerUrl = '{{ route('admin.user-wallets.preview-all-old-truck-broker') }}';
        const reinvestProfitsUrl = '{{ route('admin.user-wallets.reinvest-profits', $user->id) }}';
        const isInvestor = {{ $isInvestor ? 'true' : 'false' }};
        const withdrawableBalance = {{ $isInvestor ? ($withdrawableBalance ?? 0) : 0 }};
        const currentBalance = {{ $wallet->balance }};
        const debtCeiling = {{ $wallet->debt_ceiling }};
        const maxWithdrawal = {{ $wallet->balance + $wallet->debt_ceiling }};

        document.addEventListener('DOMContentLoaded', function() {
            const paymentMethod = document.getElementById('payment_method');
            const hyperPayWarning = document.getElementById('hyperPayWarning');

            if (paymentMethod) {
                paymentMethod.addEventListener('change', function() {
                    if (this.value === 'hyperpay') {
                        hyperPayWarning.classList.remove('d-none');
                    } else {
                        hyperPayWarning.classList.add('d-none');
                    }
                });
            }

            // AJAX Delete for Duplicate Commissions
            const deleteDuplicateBtns = document.querySelectorAll('.delete-duplicate-btn');
            deleteDuplicateBtns.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const formElement = this.closest('form');
                    const actionUrl = formElement.getAttribute('action');
                    const taskId = formElement.getAttribute('data-task-id');
                    const tr = formElement.closest('tr');

                    Swal.fire({
                        title: '{{ __("Are you sure?") }}',
                        text: '{{ __("You will not be able to revert this!") }}',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: '{{ __("Yes, delete it!") }}',
                        cancelButtonText: '{{ __("Cancel") }}',
                        customClass: {
                            confirmButton: 'btn btn-primary me-1',
                            cancelButton: 'btn btn-label-secondary'
                        },
                        buttonsStyling: false
                    }).then((result) => {
                        if (result.isConfirmed) {
                            $.ajax({
                                url: actionUrl,
                                type: 'DELETE',
                                data: {
                                    _token: '{{ csrf_token() }}'
                                },
                                success: function(response) {
                                    if (response.status === 1) {
                                        Swal.fire({
                                            icon: 'success',
                                            title: '{{ __("Deleted!") }}',
                                            text: response.success,
                                            customClass: {
                                                confirmButton: 'btn btn-success'
                                            }
                                        }).then(() => {
                                            // Remove the row from the table
                                            tr.remove();

                                            // Check remaining rows for this task
                                            const remainingRows = document.querySelectorAll('.duplicate-row[data-task-id="' + taskId + '"]');
                                            if (remainingRows.length === 1) {
                                                // If only 1 remains, it is no longer a duplicate
                                                remainingRows[0].remove();
                                            }

                                            // If no duplicates left in the table, close modal and reload to refresh UI
                                            if (document.querySelectorAll('.duplicate-row').length === 0) {
                                                $('#checkErrorsModal').modal('hide');
                                                location.reload();
                                            }
                                        });
                                    } else {
                                        Swal.fire({
                                            title: '{{ __("Error!") }}',
                                            text: response.error,
                                            icon: 'error',
                                            customClass: {
                                                confirmButton: 'btn btn-primary'
                                            }
                                        });
                                    }
                                },
                                error: function(xhr) {
                                    Swal.fire({
                                        title: '{{ __("Error!") }}',
                                        text: '{{ __("An error occurred while deleting the duplicate commission.") }}',
                                        icon: 'error',
                                        customClass: {
                                            confirmButton: 'btn btn-primary'
                                        }
                                    });
                                }
                            });
                        }
                    });
                });
            });
        });
    </script>

    @if(!$isInvestor)
        @can('generate_user_payment_request')
            <div class="modal fade" id="userPaymentRequestModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
                <div class="modal-dialog modal-xl" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">{{ __('Payment Request from User Wallet: ') }} <span id="userPaymentRequestWalletId"
                                    class="bg-info text-white rounded p-1 px-2"></span></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <!-- User & Wallet Information Section -->
                                <div class="col-md-6">
                                    <div class="card h-100 border">
                                        <div class="card-header bg-light">
                                            <h6 class="card-title mb-0"><i class="ti ti-info-circle me-1"></i>{{ __('Wallet Information') }}</h6>
                                        </div>
                                        <div class="card-body pt-3">
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">{{ __('Wallet ID') }}:</label>
                                                <span id="userWalletInfoId" class="text-primary fw-bold"></span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">{{ __('Current Balance') }}:</label>
                                                <span id="userWalletInfoAmount" class="text-success fw-bold"></span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">{{ __('Wallet Owner') }}:</label>
                                                <span id="userWalletInfoOwner" class="fw-semibold"></span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">{{ __('Phone') }}:</label>
                                                <span id="userWalletInfoOwnerPhone" class="text-muted"></span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">{{ __('Email') }}:</label>
                                                <span id="userWalletInfoOwnerEmail" class="text-muted"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Payment Request Form Section -->
                                <div class="col-md-6">
                                    <div class="card h-100 border">
                                        <div class="card-header bg-light">
                                            <h6 class="card-title mb-0"><i class="ti ti-file-text me-1"></i>{{ __('Payment Request Form') }}</h6>
                                        </div>
                                        <div class="card-body pt-3">
                                            <form id="userPaymentRequestForm">
                                                <input type="hidden" id="userPaymentRequestWalletIdInput" name="wallet_id">

                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" for="userRequestedAmount">*
                                                        {{ __('Requested Amount') }}</label>
                                                    <div class="input-group">
                                                        <input type="number" step="0.01" class="form-control"
                                                            id="userRequestedAmount" name="requested_amount" required min="0.01">
                                                        <span class="input-group-text">{{ __('SAR') }}</span>
                                                    </div>
                                                    <div class="form-text">
                                                        <small class="text-muted">{{ __('Available balance') }}: <span
                                                                id="userMaxAmount" class="text-primary fw-bold"></span>
                                                            ({{ __('You can enter a larger amount') }})</small>
                                                    </div>
                                                    <span class="user_requested_amount-error text-error text-danger"></span>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" for="userPaymentMethod">*
                                                        {{ __('Payment Method') }}</label>
                                                    <select name="payment_method" id="userPaymentMethod" class="form-select" required>
                                                        <option value="">{{ __('Select Payment Method') }}</option>
                                                        <option value="bank_transfer" selected>{{ __('Bank Transfer') }}</option>
                                                        <option value="other">{{ __('Other Method') }}</option>
                                                    </select>
                                                    <span class="user_payment_method-error text-error text-danger"></span>
                                                </div>

                                                <!-- Bank Transfer Fields -->
                                                <div id="userBankTransferFields">
                                                    <div class="mb-3">
                                                        <label class="form-label" for="userBankName">{{ __('Bank Name') }}
                                                            ({{ __('Optional') }})</label>
                                                        <select name="bank_name" id="userBankName" class="form-select">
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
                                                        <input type="text" class="form-control mt-2" id="userCustomBankName"
                                                            name="custom_bank_name" placeholder="{{ __('Enter bank name') }}"
                                                            style="display: none;">
                                                        <span class="user_bank_name-error text-danger text-error"></span>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label" for="userAccountNumber">
                                                            {{ __('Account Number') }} ({{ __('Optional') }})</label>
                                                        <input type="text" class="form-control" id="userAccountNumber"
                                                            name="account_number" placeholder="1234567890">
                                                        <span class="user_account_number-error text-danger text-error"></span>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label" for="userIbanNumber">
                                                            {{ __('IBAN Number') }} ({{ __('Optional') }})</label>
                                                        <input type="text" class="form-control font-monospace" id="userIbanNumber"
                                                            name="iban_number" placeholder="SA12 3456 7890 1234 5678 90"
                                                            maxlength="29">
                                                        <div class="form-text">
                                                            <small class="text-muted">{{ __('Format: SA + 22 digits') }}</small>
                                                        </div>
                                                        <span class="user_iban_number-error text-danger text-error"></span>
                                                    </div>
                                                </div>

                                                <!-- Other Payment Method Field -->
                                                <div id="userOtherPaymentField" style="display: none;">
                                                    <div class="mb-3">
                                                        <label class="form-label" for="userOtherPaymentMethod">*
                                                            {{ __('Payment Method Details') }}</label>
                                                        <textarea class="form-control" id="userOtherPaymentMethod" name="other_payment_method" rows="3"
                                                            placeholder="{{ __('مثال: عهدة أو تسليم نقدي أو حوالة عبر جهة محددة') }}"></textarea>
                                                        <span class="user_other_payment_method-error text-error text-danger"></span>
                                                    </div>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label" for="userPaymentNotes">{{ __('Notes') }}</label>
                                                    <textarea class="form-control" id="userPaymentNotes" name="notes" placeholder="{{ __('Optional notes...') }}" maxlength="1000" rows="2"></textarea>
                                                    <span class="user_notes-error text-danger text-error"></span>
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
                                id="generateUserPaymentRequest"><i class="ti ti-printer me-1"></i>{{ __('Generate Payment Request') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        @endcan

        @can('view_user_payment_requests_logs')
            <!-- Payment Request Logs Section -->
            <div class="card shadow-sm border-0 mt-4" id="user-payment-logs-section">
                <div class="card-header py-4 px-3 border-bottom">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-1">
                                <i class="ti ti-file-text me-2 text-primary"></i>
                                {{ __('Payment Request Logs') }}
                            </h5>
                            <p class="text-muted mb-0">{{ __('History of printed payment requests for this user') }}</p>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="loadUserPaymentRefresh">
                                <i class="ti ti-refresh me-1"></i>
                                {{ __('Refresh') }}
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <!-- Logs Container -->
                    <div id="user-payment-logs-container">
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
        @endcan
    @endif

    @include('admin.user-wallets.manual-commission-modal')
@endsection
