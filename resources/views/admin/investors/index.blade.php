@extends('layouts/layoutMaster')

@section('title', __('Investor Management'))

@section('vendor-style')
    @vite(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss', 'resources/assets/vendor/libs/select2/select2.scss', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'])
@endsection

@section('vendor-script')
    @vite(['resources/assets/vendor/libs/moment/moment.js', 'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js', 'resources/assets/vendor/libs/select2/select2.js', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'])
@endsection

@section('page-script')
    <script>
        window.customers = @json($customers);
    </script>
    @vite(['resources/js/admin/investors.js'])
@endsection

@section('content')
    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span>{{ __('Total Investors') }}</span>
                            <div class="d-flex align-items-center my-2">
                                <h4 class="mb-0 me-2" id="total-investors">0</h4>
                            </div>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="ti ti-users ti-md"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span>{{ __('Active Investors') }}</span>
                            <div class="d-flex align-items-center my-2">
                                <h4 class="mb-0 me-2" id="active-investors">0</h4>
                            </div>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-success">
                                <i class="ti ti-user-check ti-md"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span>{{ __('Task-based Investment') }}</span>
                            <div class="d-flex align-items-center my-2">
                                <h4 class="mb-0 me-2" id="task-based-investors">0</h4>
                            </div>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-warning">
                                <i class="ti ti-settings ti-md"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span>{{ __('General Investment') }}</span>
                            <div class="d-flex align-items-center my-2">
                                <h4 class="mb-0 me-2" id="general-based-investors">0</h4>
                            </div>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-info">
                                <i class="ti ti-chart-bar ti-md"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="card-title mb-0">{{ __('Investors List') }}</h5>
            <div class="d-flex gap-2 flex-wrap">
                @can('view_investors_audit')
                    <a href="{{ route('admin.investors.audit') }}" class="btn btn-outline-primary">
                        <i class="ti ti-calculator me-1"></i> {{ __('Audit & Tasks Matching') }}
                    </a>
                @endcan
                <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#exportInvestorsModal" id="btn-export-investors">
                    <i class="ti ti-file-spreadsheet me-1"></i> {{ __('Comprehensive Excel Report') }}
                </button>
                @can('save_investors')
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#investorModal" id="btn-add-investor">
                        <i class="ti ti-plus me-1"></i> {{ __('Add New Investor') }}
                    </button>
                @endcan
            </div>
        </div>
        <div class="card-datatable table-responsive">
            <table class="datatables-investors table border-top">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('Investor') }}</th>
                        <th>{{ __('Email') }}</th>
                        <th>{{ __('Wallet Balance') }}</th>
                        <th>{{ __('Contract Type') }}</th>
                        <th>{{ __('Commission') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Reset Password') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    {{-- Modal لإضافة/تعديل مضارب --}}
    @can('save_investors')
        <div class="modal fade" id="investorModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-transparent">
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body px-sm-5 pb-5">
                        <div class="text-center mb-4">
                            <h3 class="mb-2" id="modalTitle">{{ __('Add New Investor') }}</h3>
                            <p class="text-muted">{{ __('Manage investor data and active contract settings') }}</p>
                        </div>
                        <form id="investorForm" class="row g-3 form_submit" onsubmit="return false" method="POST" action="{{ route('admin.investors.store') }}" enctype="multipart/form-data">
                            <input type="hidden" name="id" id="investor_id">
                            
                            <div class="nav-align-top mb-6">
                                <ul class="nav nav-tabs" role="tablist">
                                    <li class="nav-item">
                                        <button type="button" class="nav-link active" role="tab" data-bs-toggle="tab"
                                            data-bs-target="#navs-main" aria-controls="navs-main"
                                            aria-selected="true">
                                            <i class="tf-icons ti ti-grid-dots ti-sm me-1"></i> {{ __('Main') }}
                                        </button>
                                    </li>
                                    <li class="nav-item">
                                        <button type="button" class="nav-link" role="tab" data-bs-toggle="tab"
                                            data-bs-target="#navs-bank" aria-controls="navs-bank"
                                            aria-selected="false">
                                            <i class="tf-icons ti ti-building-bank ti-sm me-1"></i> {{ __('Banking') }}
                                        </button>
                                    </li>
                                    <li class="nav-item">
                                        <button type="button" class="nav-link" role="tab" data-bs-toggle="tab"
                                            data-bs-target="#navs-additional" aria-controls="navs-additional"
                                            aria-selected="false">
                                            <i class="tf-icons ti ti-file-plus ti-sm me-1"></i> {{ __('Additional') }}
                                        </button>
                                    </li>
                                </ul>
                                <div class="tab-content border-0 p-0 pt-4">
                                    <div class="tab-pane fade show active" id="navs-main" role="tabpanel">
                                        <div class="row g-3">
                                            <div class="col-12"><h5 class="border-bottom pb-2">{{ __('Basic Information') }}</h5></div>
                                            <div class="col-md-6">
                                                <label class="form-label">{{ __('Full Name') }}</label>
                                                <input type="text" name="name" class="form-control" placeholder="{{ __('Enter name') }}">
                                                <span class="name-error text-danger text-error"></span>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">{{ __('Email') }}</label>
                                                <input type="email" name="email" class="form-control" placeholder="example@mail.com">
                                                <span class="email-error text-danger text-error"></span>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">{{ __('Phone Number') }}</label>
                                                <div class="input-group">
                                                    <select name="phone_code" class="form-select" style="max-width: 100px;">
                                                        <option value="+966">🇸🇦 +966</option>
                                                        <option value="+971">🇦🇪 +971</option>
                                                        <option value="+20">🇪🇬 +20</option>
                                                        <option value="+1">🇺🇸 +1</option>
                                                    </select>
                                                    <input type="text" name="phone" class="form-control" placeholder="5xxxxxxxx">
                                                </div>
                                                <span class="phone-error text-danger text-error"></span>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">{{ __('Password') }}</label>
                                                <input type="password" name="password" class="form-control" placeholder="••••••••">
                                                <span class="password-error text-danger text-error"></span>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">{{ __('Confirm Password') }}</label>
                                                <input type="password" name="password_confirmation" class="form-control" placeholder="••••••••">
                                                <span class="password_confirmation-error text-danger text-error"></span>
                                            </div>
                                            <div class="col-12">
                                                <small class="text-muted" id="pass-hint">{{ __('Leave blank when editing to keep unchanged') }}</small>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">{{ __('Status') }}</label>
                                                <select name="status" class="form-select">
                                                    <option value="active">{{ __('Active') }}</option>
                                                    <option value="inactive">{{ __('Inactive') }}</option>
                                                    <option value="pending">{{ __('Pending Review') }}</option>
                                                </select>
                                                <span class="status-error text-danger text-error"></span>
                                            </div>
                                            <div class="col-md-6 d-flex align-items-end">
                                                <div class="form-check form-switch mb-2">
                                                    <input type="hidden" name="can_view_task_customer_names" value="0">
                                                    <input class="form-check-input" type="checkbox" id="can_view_task_customer_names" name="can_view_task_customer_names" value="1">
                                                    <label class="form-check-label fw-semibold" for="can_view_task_customer_names">
                                                        السماح برؤية أسماء العملاء أصحاب المهام
                                                    </label>
                                                </div>
                                            </div>

                                            <div class="col-12 mt-4"><h5 class="border-bottom pb-2">{{ __('Investment Contract Settings') }}</h5></div>
                                            <div class="col-md-6">
                                                <label class="form-label">{{ __('Investment Type') }}</label>
                                                <select name="contract_type" class="form-select" id="contract_type">
                                                    <option value="task_investment">{{ __('Task investment (manual payment per task)') }}</option>
                                                    <option value="general_investment">{{ __('General investment (periodic cumulative commissions)') }}</option>
                                                </select>
                                                <span class="contract_type-error text-danger text-error"></span>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">{{ __('Commission Type') }}</label>
                                                <select name="commission_type" class="form-select">
                                                    <option value="percentage">{{ __('Percentage (%)') }}</option>
                                                    <option value="fixed">{{ __('Fixed Amount (SAR)') }}</option>
                                                </select>
                                                <span class="commission_type-error text-danger text-error"></span>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">{{ __('Commission Value') }}</label>
                                                <input type="number" step="0.01" name="commission_value" class="form-control" placeholder="0.00">
                                                <span class="commission_value-error text-danger text-error"></span>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">{{ __('Contract Start Date') }}</label>
                                                <input type="date" name="start_date" class="form-control" value="{{ date('Y-m-d') }}">
                                                <span class="start_date-error text-danger text-error"></span>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">{{ __('Contract End Date (optional)') }}</label>
                                                <input type="date" name="end_date" class="form-control">
                                                <span class="end_date-error text-danger text-error"></span>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">{{ __('Filter by Customers (optional)') }}</label>
                                                <select name="customer_ids[]" class="form-select select2" multiple id="customer_ids">
                                                    @foreach($customers as $customer)
                                                        <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                                                    @endforeach
                                                </select>
                                                <small class="text-muted">{{ __('Leave empty for all customers') }}</small>
                                                <span class="customer_ids-error text-danger text-error"></span>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">{{ __('Minimum Platform Commission (optional)') }}</label>
                                                <input type="number" step="0.01" name="min_commission_threshold" class="form-control" placeholder="0.00">
                                                <small class="text-muted">{{ __('Tasks below this platform commission are not eligible') }}</small>
                                                <span class="min_commission_threshold-error text-danger text-error"></span>
                                            </div>

                                            <div class="col-12 mt-4">
                                                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                                                    <h5 class="mb-0">{{ __('Brokers & Marketing Settings (optional)') }}</h5>
                                                    <button type="button" class="btn btn-sm btn-outline-primary" id="btn-add-contract-broker">
                                                        <i class="ti ti-plus me-1"></i>{{ __('Add Broker') }}
                                                    </button>
                                                </div>
                                                <p class="text-muted small mb-3">{{ __('You can link one or more brokers to this investment contract with custom commission rates.') }}</p>
                                                <div id="investor-brokers-container">
                                                    <!-- Dynamic broker rows -->
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="tab-pane fade" id="navs-bank" role="tabpanel">
                                        <div class="row g-3">
                                            <div class="col-12"><h5 class="border-bottom pb-2">{{ __('Banking Information') }}</h5></div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="user-bank-name">{{ __('Bank Name') }}</label>
                                                <select id="user-bank-name" name="bank_name" class="form-select">
                                                    <option value="">{{ __('Select Bank') }}</option>
                                                    @foreach($banks as $bank)
                                                        <option value="{{ $bank->name }}" data-code="{{ $bank->code }}">{{ $bank->name }}</option>
                                                    @endforeach
                                                    <option value="other">{{ __('Other') }}</option>
                                                </select>
                                                <span class="bank_name-error text-danger text-error"></span>
                                            </div>

                                            <div class="col-md-6" id="user-custom-bank-field" style="display: none;">
                                                <label class="form-label" for="user-custom-bank-name">{{ __('Custom Bank Name') }}</label>
                                                <input type="text" id="user-custom-bank-name" name="custom_bank_name" class="form-control" placeholder="{{ __('Enter bank name') }}">
                                                <span class="custom_bank_name-error text-danger text-error"></span>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label" for="user-account-number">{{ __('Account Number') }}</label>
                                                <input type="text" id="user-account-number" name="account_number" class="form-control" placeholder="{{ __('Enter account number') }}">
                                                <span class="account_number-error text-danger text-error"></span>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label" for="user-iban-number">{{ __('IBAN Number') }}</label>
                                                <input type="text" id="user-iban-number" name="iban_number" class="form-control" placeholder="SA00 0000 0000 0000 0000 0000" dir="ltr">
                                                <span class="iban_number-error text-danger text-error"></span>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label" for="user-bic-code">{{ __('BIC/SWIFT Code') }}</label>
                                                <input type="text" id="user-bic-code" name="bic_code" class="form-control" placeholder="{{ __('Enter BIC code') }}">
                                                <span class="bic_code-error text-danger text-error"></span>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label" for="user-beneficiary-name">{{ __('Beneficiary Name (official)') }}</label>
                                                <input type="text" id="user-beneficiary-name" name="beneficiary_name" class="form-control" placeholder="{{ __('Enter beneficiary name as in bank') }}">
                                                <span class="beneficiary_name-error text-danger text-error"></span>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label" for="user-bank-address1">{{ __('Bank Address 1') }}</label>
                                                <input type="text" id="user-bank-address1" name="bank_address1" class="form-control" placeholder="{{ __('Bank Address 1') }}">
                                                <span class="bank_address1-error text-danger text-error"></span>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label" for="user-bank-address2">{{ __('Bank Address 2') }}</label>
                                                <input type="text" id="user-bank-address2" name="bank_address2" class="form-control" placeholder="{{ __('Bank Address 2') }}">
                                                <span class="bank_address2-error text-danger text-error"></span>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label" for="user-bank-city">{{ __('City') }}</label>
                                                <input type="text" id="user-bank-city" name="bank_city" class="form-control" placeholder="{{ __('Enter city') }}">
                                                <span class="bank_city-error text-danger text-error"></span>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label" for="user-bank-country">{{ __('Country') }}</label>
                                                <select id="user-bank-country" name="bank_country" class="form-select">
                                                    <option value="السعودية">🇸🇦 {{ __('Saudi Arabia') }}</option>
                                                    <option value="الإمارات">🇦🇪 {{ __('United Arab Emirates') }}</option>
                                                    <option value="الكويت">🇰🇼 {{ __('Kuwait') }}</option>
                                                    <option value="عمان">🇴🇲 {{ __('Oman') }}</option>
                                                    <option value="البحرين">🇧🇭 {{ __('Bahrain') }}</option>
                                                    <option value="قطر">🇶🇦 {{ __('Qatar') }}</option>
                                                    <option value="مصر">🇪🇬 {{ __('Egypt') }}</option>
                                                    <option value="الأردن">🇯🇴 {{ __('Jordan') }}</option>
                                                    <option value="أخرى">🌐 {{ __('Other') }}</option>
                                                </select>
                                                <span class="bank_country-error text-danger text-error"></span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="tab-pane fade" id="navs-additional" role="tabpanel">
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <label class="form-label">{{ __('Select Template') }}</label>
                                                <select name="template" id="select-template" class="form-select">
                                                    <option value="">{{ __('Choose template') }}</option>
                                                    @foreach ($templates as $template)
                                                        <option value="{{ $template->id }}">{{ $template->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div id="additional-form" class="row mt-4">
                                                <!-- سيتم تعبئتها ديناميكياً -->
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 text-center mt-4">
                                <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">{{ __('Save Data') }}</button>
                                <button type="reset" class="btn btn-label-secondary" data-bs-dismiss="modal" aria-label="Close">{{ __('Cancel') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endcan

    {{-- Modal لعرض تفاصيل المضارب --}}
    <div class="modal fade" id="viewInvestorModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-transparent">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-sm-5 pb-5">
                    <div class="text-center mb-4">
                        <h3 class="mb-2">{{ __('Investor Details') }}</h3>
                        <p class="text-muted">{{ __('Full personal and financial data') }}</p>
                    </div>
                    
                    <div class="row g-4">
                        <!-- Personal Info -->
                        <div class="col-md-6">
                            <div class="info-container">
                                <h5 class="border-bottom pb-2">{{ __('Personal Information') }}</h5>
                                <ul class="list-unstyled">
                                    <li class="mb-2"><span class="fw-medium me-1">{{ __('Name') }}:</span> <span id="view-name"></span></li>
                                    <li class="mb-2"><span class="fw-medium me-1">{{ __('Email') }}:</span> <span id="view-email"></span></li>
                                    <li class="mb-2"><span class="fw-medium me-1">{{ __('Mobile') }}:</span> <span id="view-phone"></span></li>
                                    <li class="mb-2"><span class="fw-medium me-1">{{ __('Status') }}:</span> <span id="view-status"></span></li>
                                </ul>
                                <div class="mt-3" id="view-signature-container" style="display: none;">
                                    <span class="fw-medium d-block mb-1">{{ __('Signature') }}:</span>
                                    <div class="border rounded p-2 text-center bg-light mb-2">
                                        <img id="view-signature" src="" alt="{{ __('Signature') }}" style="max-height: 80px; max-width: 100%;">
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary w-100" id="view-modal-manage-signature">
                                    <i class="ti ti-signature me-1"></i> {{ __('Manage Signature') }}
                                </button>
                            </div>
                        </div>
                        
                        <!-- Wallets Info -->
                        <div class="col-md-6">
                            <div class="info-container">
                                <h5 class="border-bottom pb-2">{{ __('Financial Wallets') }}</h5>
                                <div class="d-flex align-items-center mb-3 p-2 border rounded bg-light">
                                    <div class="avatar me-3">
                                        <span class="avatar-initial rounded bg-label-primary"><i class="ti ti-wallet"></i></span>
                                    </div>
                                    <div>
                                        <small class="d-block text-muted">{{ __('Investment Wallet (available balance)') }}</small>
                                        <h5 class="mb-0 text-primary" id="view-invest-balance">0.00 {{ __('SAR') }}</h5>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center p-2 border rounded bg-light">
                                    <div class="avatar me-3">
                                        <span class="avatar-initial rounded bg-label-success"><i class="ti ti-coins"></i></span>
                                    </div>
                                    <div>
                                        <small class="d-block text-muted">{{ __('Commission Wallet (personal balance)') }}</small>
                                        <h5 class="mb-0 text-success" id="view-commission-balance">0.00 {{ __('SAR') }}</h5>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Contract Info -->
                        <div class="col-12">
                            <h5 class="border-bottom pb-2 mt-2">{{ __('Active Contract') }}</h5>
                            <div class="table-responsive border rounded">
                                <table class="table table-sm">
                                    <thead class="table-light">
                                        <tr>
                                            <th>{{ __('Type') }}</th>
                                            <th>{{ __('Commission') }}</th>
                                            <th>{{ __('Start Date') }}</th>
                                            <th>{{ __('End Date') }}</th>
                                            <th>{{ __('Minimum') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td id="view-contract-type"></td>
                                            <td id="view-contract-commission"></td>
                                            <td id="view-contract-start"></td>
                                            <td id="view-contract-end"></td>
                                            <td id="view-contract-min"></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal لربط المهام التاريخية --}}
    <div class="modal fade" id="linkTasksModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-transparent">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-sm-5 pb-5">
                    <div class="text-center mb-4">
                        <h3 class="mb-2">{{ __('Link Historical Tasks') }}</h3>
                        <p class="text-muted">{{ __('Select tasks previously funded by the investor') }}</p>
                        <h5 id="investor-name-modal" class="text-primary mt-2"></h5>
                    </div>
                    
                    <div class="alert alert-warning mb-4">
                        <div class="d-flex">
                            <i class="ti ti-alert-triangle me-2"></i>
                            <div>
                                {{ __('Note: selected task amounts will be debited from the investment wallet and investor commission recorded (for task-based contracts).') }}
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive border rounded" style="max-height: 400px; overflow-y: auto;">
                        <table class="table table-hover" id="historicalTasksTable">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th><input type="checkbox" class="form-check-input" id="selectAllTasks"></th>
                                    <th>{{ __('Task #') }}</th>
                                    <th>{{ __('Customer') }}</th>
                                    <th>{{ __('Driver') }}</th>
                                    <th>{{ __('Truck') }}</th>
                                    <th>{{ __('Route (from - to)') }}</th>
                                    <th>{{ __('Total Amount') }}</th>
                                    <th>{{ __('Date') }}</th>
                                </tr>
                            </thead>
                            <tbody id="historicalTasksBody">
                                <!-- سيتم تعبئتها عبر AJAX -->
                            </tbody>
                        </table>
                    </div>

                    <div class="col-12 text-center mt-4">
                        <button type="button" class="btn btn-primary me-sm-3 me-1" id="btnLinkTasks">{{ __('Link Selected Tasks') }}</button>
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal لتصدير تقرير المستثمرين الشامل إلى ملف Excel --}}
    <div class="modal fade" id="exportInvestorsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-transparent">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-sm-5 pb-5">
                    <div class="text-center mb-4">
                        <div class="avatar avatar-lg bg-label-success mx-auto mb-3">
                            <span class="avatar-initial rounded-circle"><i class="ti ti-file-spreadsheet fs-2"></i></span>
                        </div>
                        <h3 class="mb-2">{{ __('Comprehensive Investors Report') }}</h3>
                        <p class="text-muted">{{ __('Export all investment wallets, commission wallets, and statistics into a single Excel file.') }}</p>
                    </div>

                    <form id="exportInvestorsForm" method="GET" action="{{ route('admin.investors.export-all-excel') }}">
                        <div class="row g-3">
                            {{-- تحديد المستثمرين (متعدد أو الكل) --}}
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label mb-0" for="export_investor_ids">{{ __('Investors') }}</label>
                                    <button type="button" class="btn btn-xs btn-label-primary" id="btn-toggle-all-investors">
                                        <i class="ti ti-checks me-1"></i>{{ __('Select All / Clear') }}
                                    </button>
                                </div>
                                <select name="investor_ids[]" id="export_investor_ids" class="form-select select2" multiple="multiple">
                                    @php
                                        $allInvestors = \App\Models\User::where('investor', true)->where('status', '!=', 'deleted')->orderBy('name')->get();
                                    @endphp
                                    @foreach ($allInvestors as $inv)
                                        <option value="{{ $inv->id }}">{{ $inv->name }} ({{ $inv->phone ?? $inv->email }})</option>
                                    @endforeach
                                </select>
                                <small class="text-muted d-block mt-1">{{ __('Leave empty to export for all investors, or select multiple investors.') }}</small>
                            </div>

                            {{-- تاريخ البداية --}}
                            <div class="col-md-6">
                                <label class="form-label" for="export_from_date">{{ __('From Date') }}</label>
                                <input type="date" name="from_date" id="export_from_date" class="form-control">
                            </div>

                            {{-- تاريخ النهاية --}}
                            <div class="col-md-6">
                                <label class="form-label" for="export_to_date">{{ __('To Date') }}</label>
                                <input type="date" name="to_date" id="export_to_date" class="form-control">
                            </div>

                            {{-- اختصارات الفترات السريعة --}}
                            <div class="col-12">
                                <label class="form-label text-muted small d-block mb-2">{{ __('Quick Date Presets') }}</label>
                                <div class="btn-group btn-group-sm w-100 flex-wrap" role="group">
                                    <button type="button" class="btn btn-outline-secondary btn-preset-date" data-preset="all">{{ __('All Periods') }}</button>
                                    <button type="button" class="btn btn-outline-secondary btn-preset-date" data-preset="today">{{ __('Today') }}</button>
                                    <button type="button" class="btn btn-outline-secondary btn-preset-date" data-preset="this_month">{{ __('This Month') }}</button>
                                    <button type="button" class="btn btn-outline-secondary btn-preset-date" data-preset="last_month">{{ __('Last Month') }}</button>
                                    <button type="button" class="btn btn-outline-secondary btn-preset-date" data-preset="this_year">{{ __('This Year') }}</button>
                                </div>
                            </div>

                            <div class="col-12 text-center mt-4">
                                <button type="submit" class="btn btn-success me-sm-3 me-1" id="btnSubmitExport">
                                    <i class="ti ti-download me-1"></i> {{ __('Download Excel Report') }}
                                </button>
                                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

<script type="text/template" id="investor-broker-row-template">
    <div class="border rounded p-3 mb-3 broker-row bg-lighter" data-index="{index}">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge bg-label-primary"><i class="ti ti-user-check me-1"></i>{{ __('Broker') }} #{number}</span>
            <button type="button" class="btn btn-xs btn-label-danger remove-broker-row">
                <i class="ti ti-trash me-1"></i>{{ __('Remove') }}
            </button>
        </div>
        <div class="row g-2">
            <div class="col-md-4">
                <label class="form-label required">{{ __('Broker') }}</label>
                <select name="brokers[{index}][broker_id]" class="form-select select2 broker-select" required>
                    <option value="">{{ __('Select Broker') }}</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label required">{{ __('Commission Source') }}</label>
                <select name="brokers[{index}][broker_commission_source]" class="form-select">
                    <option value="investor_commission">{{ __('From investor profit') }}</option>
                    <option value="task_commission">{{ __('From total task commission (platform bears)') }}</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label required">{{ __('Calculation Type') }}</label>
                <select name="brokers[{index}][broker_commission_type]" class="form-select">
                    <option value="percentage">{{ __('Percentage (%)') }}</option>
                    <option value="fixed">{{ __('Fixed (SAR)') }}</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label required">{{ __('Commission Value') }}</label>
                <input type="number" step="0.01" min="0" name="brokers[{index}][broker_commission_value]" class="form-control" placeholder="0.00" value="0.00" required>
            </div>
        </div>
    </div>
</script>

{{-- Include Signature Modal --}}
@include('admin.partials.signature-modal')
@endsection

