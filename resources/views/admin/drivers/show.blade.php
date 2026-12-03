@extends('layouts/layoutMaster')

@section('title', __('Driver Profile') . ' - ' . $data->name)

@section('vendor-style')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css">
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'
    ])
@endsection

@section('page-style')
    @vite(['resources/assets/vendor/scss/pages/cards-advance.scss'])
    <style>
        .driver-hero-card {
            border: 0;
            border-radius: 0.75rem;
            overflow: hidden;
        }
        .driver-hero-banner {
            background: #ffffff;
            color: #1e293b;
            padding: 1.5rem 1.75rem;
        }
        .driver-avatar-wrap {
            position: relative;
            width: 84px;
            height: 84px;
            flex-shrink: 0;
        }
        .driver-avatar-img {
            width: 84px;
            height: 84px;
            object-fit: cover;
            border-radius: 0.75rem;
            border: 2px solid #e2e8f0;
            background: #f8fafc;
        }
        .driver-online-dot {
            position: absolute;
            bottom: -3px;
            left: -3px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 3px solid #ffffff;
        }
        .kpi-mini-card {
            border-radius: 0.65rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .kpi-mini-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
        }
        .wallet-metric-box {
            border-radius: 0.65rem;
            padding: 1rem 1.15rem;
            height: 100%;
            border: 1px solid rgba(148, 163, 184, 0.2);
            background: rgba(248, 250, 252, 0.7);
        }
        .info-list-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.6rem 0;
            border-bottom: 1px dashed rgba(148, 163, 184, 0.25);
            gap: 0.75rem;
        }
        .info-list-row:last-child {
            border-bottom: 0;
            padding-bottom: 0;
        }
        .info-list-label {
            color: #64748b;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            white-space: nowrap;
        }
        .info-list-value {
            font-weight: 600;
            font-size: 0.88rem;
            text-align: end;
            word-break: break-word;
        }
        .iban-box {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            letter-spacing: 0.5px;
            font-size: 0.82rem;
        }
    </style>
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/moment/moment.js',
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'
    ])
    <script>
        const customerID = {{ $data->id }};
    </script>
@endsection

@section('page-script')
    @vite(['resources/js/admin/drivers/show.js'])
    <script>
        function copyDriverIban(text, btn) {
            if (!text) return;
            navigator.clipboard.writeText(text).then(function () {
                const orig = btn.innerHTML;
                btn.innerHTML = '<i class="ti ti-check text-success"></i>';
                setTimeout(() => { btn.innerHTML = orig; }, 1500);
            });
        }
    </script>
@endsection

@section('drivers.isactive')
    active
@endsection

@section('content')
    @php
        $statusMap = [
            'active'   => ['label' => __('نشط'), 'class' => 'bg-success'],
            'inactive' => ['label' => __('غير نشط'), 'class' => 'bg-secondary'],
            'pending'  => ['label' => __('بانتظار التفعيل'), 'class' => 'bg-warning text-dark'],
            'blocked'  => ['label' => __('محظور'), 'class' => 'bg-danger'],
            'verified' => ['label' => __('موثق'), 'class' => 'bg-info'],
        ];
        $driverStatus = $statusMap[$data->status] ?? ['label' => $data->status ?: '—', 'class' => 'bg-secondary'];

        $vehicleLabel = collect([
            $data->vehicle_size?->type?->vehicle?->name,
            $data->vehicle_size?->type?->name,
            $data->vehicle_size?->name,
        ])->filter()->implode(' / ');
    @endphp

    {{-- 1. Hero Header & Quick Actions --}}
    <div class="card driver-hero-card shadow-sm mb-4">
        <div class="driver-hero-banner">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="driver-avatar-wrap">
                        <img class="driver-avatar-img"
                             src="{{ $data->image ? asset($data->image) : asset('assets/img/person.png') }}"
                             alt="{{ $data->name }}">
                        <span class="driver-online-dot {{ $data->online ? 'bg-success' : 'bg-secondary' }}"
                              title="{{ $data->online ? __('متصل الآن') : __('غير متصل') }}"></span>
                    </div>
                    <div>
                        <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                            <h4 class="text-heading fw-bold mb-0">{{ $data->name }}</h4>
                            <span class="badge {{ $driverStatus['class'] }}">{{ $driverStatus['label'] }}</span>
                            @if($data->online)
                                <span class="badge bg-label-success">
                                    <i class="ti ti-point-filled me-1"></i>{{ $data->free ? __('متصل ومتاح') : __('متصل (مشغول بمهمة)') }}
                                </span>
                            @else
                                <span class="badge bg-label-secondary">
                                    <i class="ti ti-moon me-1"></i>{{ __('غير متصل') }}
                                </span>
                            @endif
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-3 text-muted small mt-2">
                            <span><i class="ti ti-id me-1 text-primary"></i>{{ __('المعرف:') }} <strong class="text-heading">#{{ $data->id }}</strong></span>
                            @if($data->driver_code)
                                <span><i class="ti ti-barcode me-1 text-primary"></i>{{ __('الكود:') }} <strong class="text-heading">{{ $data->driver_code }}</strong></span>
                            @endif
                            @if($data->team)
                                <span>
                                    <i class="ti ti-users-group me-1 text-primary"></i>{{ __('الفريق:') }}
                                    <a href="{{ route('teams.dashboard.index', $data->team->id) }}" class="text-primary fw-semibold text-decoration-none">
                                        {{ $data->team->name }}
                                    </a>
                                </span>
                            @endif
                            @if($vehicleLabel)
                                <span><i class="ti ti-truck me-1 text-primary"></i>{{ $vehicleLabel }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    @if($walletStats['exists'])
                        <a href="{{ route('wallets.transaction', ['id' => $walletStats['wallet_id'], 'name' => $data->name]) }}"
                           class="btn btn-success btn-sm shadow-sm">
                            <i class="ti ti-wallet me-1"></i> {{ __('فتح المحفظة الكاملة') }}
                        </a>
                    @endif
                    @if($data->team && $data->team->teamWallet)
                        <a href="{{ route('teams.wallet', [$data->team->id, urlencode($data->team->name)]) }}"
                           class="btn btn-warning btn-sm text-dark fw-semibold shadow-sm">
                            <i class="ti ti-building-bank me-1"></i> {{ __('محفظة الفريق') }}
                        </a>
                    @endif
                    @if($data->full_whatsapp_number)
                        <a href="https://wa.me/{{ str_replace(['+', ' ', '-'], '', $data->full_whatsapp_number) }}"
                           target="_blank" class="btn btn-outline-success btn-sm">
                            <i class="ti ti-brand-whatsapp me-1"></i> {{ __('واتساب') }}
                        </a>
                    @endif
                    <a href="{{ route('drivers.drivers') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="ti ti-arrow-back-up me-1"></i> {{ __('قائمة السائقين') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Dedicated Wallet & Financial Summary Section --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="avatar avatar-sm">
                    <span class="avatar-initial rounded bg-label-success">
                        <i class="ti ti-wallet ti-sm"></i>
                    </span>
                </span>
                <div>
                    <h5 class="mb-0 fw-bold">{{ __('الملخص المالي ومحفظة السائق') }}</h5>
                    <small class="text-muted">
                        @if($walletStats['exists'])
                            {{ __('محفظة رقم') }} #{{ $walletStats['wallet_id'] }}
                            @if($walletStats['last_transaction'])
                                • {{ __('آخر حركة:') }} {{ $walletStats['last_transaction'] }}
                            @endif
                        @else
                            {{ __('لا توجد محفظة شخصية منشأة لهذا السائق بعد') }}
                        @endif
                    </small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                @if($walletStats['exists'])
                    <span class="badge {{ $walletStats['status'] ? 'bg-label-success' : 'bg-label-danger' }}">
                        {{ $walletStats['status'] ? __('المحفظة مفعلة') : __('المحفظة موقوفة') }}
                    </span>
                    <a href="{{ route('wallets.transaction', ['id' => $walletStats['wallet_id'], 'name' => $data->name]) }}"
                       class="btn btn-sm btn-label-primary">
                        <i class="ti ti-external-link me-1"></i> {{ __('إدارة الحركات والصرف') }}
                    </a>
                @endif
            </div>
        </div>

        <div class="card-body pt-4">
            @if($walletStats['exists'])
                <div class="row g-3">
                    {{-- Current Balance --}}
                    <div class="col-sm-6 col-xl-3">
                        <div class="wallet-metric-box border-top border-3 {{ $walletStats['balance'] >= 0 ? 'border-success' : 'border-danger' }}">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="text-muted small fw-semibold">{{ __('الرصيد الحالي في المحفظة') }}</span>
                                <span class="badge {{ $walletStats['balance'] >= 0 ? 'bg-label-success' : 'bg-label-danger' }} rounded p-1_5">
                                    <i class="ti ti-scale ti-xs"></i>
                                </span>
                            </div>
                            <h3 class="mb-1 fw-bold {{ $walletStats['balance'] >= 0 ? 'text-success' : 'text-danger' }}" dir="ltr" style="text-align: start;">
                                {{ number_format($walletStats['balance'], 2) }} <small class="fs-6 fw-normal text-muted">SAR</small>
                            </h3>
                            <small class="text-muted">
                                {{ __('إجمالي الحركات:') }} <strong>{{ $walletStats['total_transactions'] }}</strong>
                                @if($walletStats['debt_ceiling'] > 0)
                                    | {{ __('سقف المديونية:') }} {{ number_format($walletStats['debt_ceiling'], 2) }}
                                @endif
                            </small>
                        </div>
                    </div>

                    {{-- Total Credits --}}
                    <div class="col-sm-6 col-xl-3">
                        <div class="wallet-metric-box border-top border-3 border-primary">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="text-muted small fw-semibold">{{ __('إجمالي الإيداعات (Credit)') }}</span>
                                <span class="badge bg-label-primary rounded p-1_5">
                                    <i class="ti ti-arrow-down-left ti-xs"></i>
                                </span>
                            </div>
                            <h3 class="mb-1 fw-bold text-primary">
                                {{ number_format($walletStats['credit'], 2) }} <small class="fs-6 fw-normal text-muted">SAR</small>
                            </h3>
                            <small class="text-muted">{{ __('عدد عمليات الإيداع:') }} <strong>{{ $walletStats['credit_count'] }}</strong></small>
                        </div>
                    </div>

                    {{-- Total Debits --}}
                    <div class="col-sm-6 col-xl-3">
                        <div class="wallet-metric-box border-top border-3 border-danger">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="text-muted small fw-semibold">{{ __('إجمالي السحوبات والخصم (Debit)') }}</span>
                                <span class="badge bg-label-danger rounded p-1_5">
                                    <i class="ti ti-arrow-up-right ti-xs"></i>
                                </span>
                            </div>
                            <h3 class="mb-1 fw-bold text-danger">
                                {{ number_format($walletStats['debit'], 2) }} <small class="fs-6 fw-normal text-muted">SAR</small>
                            </h3>
                            <small class="text-muted">{{ __('عدد عمليات السحب:') }} <strong>{{ $walletStats['debit_count'] }}</strong></small>
                        </div>
                    </div>

                    {{-- HyperPay Payouts & Pending Withdrawals --}}
                    <div class="col-sm-6 col-xl-3">
                        <div class="wallet-metric-box border-top border-3 border-info">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="text-muted small fw-semibold">{{ __('التحويلات البنكية (Payouts)') }}</span>
                                <span class="badge bg-label-info rounded p-1_5">
                                    <i class="ti ti-send ti-xs"></i>
                                </span>
                            </div>
                            <h3 class="mb-1 fw-bold text-info">
                                {{ number_format($payoutStats['completed_amount'], 2) }} <small class="fs-6 fw-normal text-muted">SAR</small>
                            </h3>
                            <small class="text-muted">
                                {{ __('مكتملة:') }} <strong>{{ $payoutStats['completed_count'] }}</strong>
                                @if($payoutStats['pending_count'] > 0)
                                    | <span class="text-warning fw-semibold">{{ __('قيد التنفيذ:') }} {{ $payoutStats['pending_count'] }}</span>
                                @endif
                                @if($payoutStats['pending_withdrawals_count'] > 0)
                                    | <span class="text-danger fw-semibold">{{ __('طلبات سحب معلقة:') }} {{ $payoutStats['pending_withdrawals_count'] }}</span>
                                @endif
                            </small>
                        </div>
                    </div>
                </div>
            @else
                <div class="alert alert-warning d-flex align-items-center mb-0">
                    <i class="ti ti-alert-triangle me-2 fs-4"></i>
                    <div>
                        {{ __('لم يتم إنشاء محفظة مالية شخصية لهذا السائق حتى الآن.') }}
                    </div>
                </div>
            @endif

            @if($data->team)
                <div class="alert alert-info d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3 mb-0 py-2">
                    <div class="small">
                        <i class="ti ti-info-circle me-1"></i>
                        {{ __('هذا السائق مرتبط بفريق:') }} <strong>{{ $data->team->name }}</strong>
                        @if($data->team->teamWallet)
                            — {{ __('رصيد محفظة الفريق:') }}
                            <strong>{{ number_format($data->team->teamWallet->balance ?? 0, 2) }} SAR</strong>
                        @endif
                    </div>
                    @if($data->team->teamWallet)
                        <a href="{{ route('teams.wallet', [$data->team->id, urlencode($data->team->name)]) }}" class="btn btn-xs btn-info">
                            <i class="ti ti-wallet me-1"></i>{{ __('عرض محفظة الفريق') }}
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- 3. Performance & Tasks KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card kpi-mini-card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="text-muted small d-block mb-1">{{ __('إجمالي المهام') }}</span>
                            <h4 class="mb-1 fw-bold">{{ number_format($taskStats['total']) }}</h4>
                            <small class="text-muted">
                                {{ __('هذا الشهر:') }} <strong class="text-primary">{{ $taskStats['this_month_tasks'] }}</strong>
                            </small>
                        </div>
                        <span class="badge bg-label-primary rounded p-2">
                            <i class="ti ti-list-check ti-md"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card kpi-mini-card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1 me-2">
                            <span class="text-muted small d-block mb-1">{{ __('المهام المكتملة') }}</span>
                            <h4 class="mb-1 fw-bold text-success">{{ number_format($taskStats['completed']) }}</h4>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height: 6px;">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: {{ $taskStats['completion_rate'] }}%"></div>
                                </div>
                                <small class="fw-semibold text-success">{{ $taskStats['completion_rate'] }}%</small>
                            </div>
                        </div>
                        <span class="badge bg-label-success rounded p-2">
                            <i class="ti ti-circle-check ti-md"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card kpi-mini-card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="text-muted small d-block mb-1">{{ __('المهام الجارية حالياً') }}</span>
                            <h4 class="mb-1 fw-bold text-warning">{{ number_format($taskStats['running']) }}</h4>
                            <small class="text-muted">
                                {{ __('الملغاة / المستردة:') }} <strong class="text-danger">{{ $taskStats['canceled'] }}</strong>
                            </small>
                        </div>
                        <span class="badge bg-label-warning rounded p-2">
                            <i class="ti ti-truck-delivery ti-md"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card kpi-mini-card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="text-muted small d-block mb-1">{{ __('إجمالي مستحقات المهام المكتملة') }}</span>
                            <h4 class="mb-1 fw-bold text-info">
                                {{ number_format($taskStats['total_driver_earnings'], 2) }} <small class="fs-tiny">SAR</small>
                            </h4>
                            <small class="text-muted">
                                {{ __('إجمالي قيمة المهام:') }} {{ number_format($taskStats['total_tasks_value'], 2) }} SAR
                            </small>
                        </div>
                        <span class="badge bg-label-info rounded p-2">
                            <i class="ti ti-cash ti-md"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Main Two-Column Content --}}
    <div class="row g-4">
        {{-- Left Sidebar: Personal Info + Bank Details --}}
        <div class="col-xl-4 col-lg-5">
            {{-- Personal & Operational Details --}}
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header border-bottom py-3">
                    <h6 class="mb-0 fw-bold">
                        <i class="ti ti-user-circle me-1 text-primary"></i> {{ __('البيانات الشخصية والتشغيلية') }}
                    </h6>
                </div>
                <div class="card-body pt-3">
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-at"></i> {{ __('اسم المستخدم') }}</span>
                        <span class="info-list-value">{{ $data->username ?: '—' }}</span>
                    </div>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-phone"></i> {{ __('رقم الجوال') }}</span>
                        <span class="info-list-value" dir="ltr">{{ trim(($data->phone_code ?? '') . ' ' . ($data->phone ?? '')) ?: '—' }}</span>
                    </div>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-brand-whatsapp text-success"></i> {{ __('واتساب') }}</span>
                        <span class="info-list-value">
                            @if ($data->full_whatsapp_number)
                                <a href="https://wa.me/{{ str_replace(['+', ' ', '-'], '', $data->full_whatsapp_number) }}"
                                   target="_blank" class="text-success text-decoration-none" dir="ltr">
                                    {{ $data->whatsapp_display }} <i class="ti ti-external-link ms-1"></i>
                                </a>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </span>
                    </div>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-mail"></i> {{ __('البريد الإلكتروني') }}</span>
                        <span class="info-list-value">{{ $data->email ?: '—' }}</span>
                    </div>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-map-pin"></i> {{ __('العنوان') }}</span>
                        <span class="info-list-value">{{ $data->address ?: '—' }}</span>
                    </div>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-truck"></i> {{ __('المركبة / الحجم') }}</span>
                        <span class="info-list-value">{{ $vehicleLabel ?: '—' }}</span>
                    </div>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-shield"></i> {{ __('الدور / الصلاحية') }}</span>
                        <span class="info-list-value">{{ $data->role?->name ?? '—' }}</span>
                    </div>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-percentage"></i> {{ __('عمولة المنصة') }}</span>
                        <span class="info-list-value">
                            @if($data->commission_type)
                                {{ $data->commission_value ?? 0 }} {{ $data->commission_type === 'percentage' ? '%' : 'SAR' }}
                            @else
                                <span class="text-muted">{{ __('افتراضي') }}</span>
                            @endif
                        </span>
                    </div>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-clock"></i> {{ __('آخر ظهور') }}</span>
                        <span class="info-list-value">
                            {{ $data->last_seen_at ? \Carbon\Carbon::parse($data->last_seen_at)->diffForHumans() : '—' }}
                        </span>
                    </div>
                    @if($data->app_version)
                        <div class="info-list-row">
                            <span class="info-list-label"><i class="ti ti-device-mobile"></i> {{ __('إصدار التطبيق') }}</span>
                            <span class="info-list-value"><span class="badge bg-label-secondary">v{{ $data->app_version }}</span></span>
                        </div>
                    @endif
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-calendar-plus"></i> {{ __('تاريخ التسجيل') }}</span>
                        <span class="info-list-value">{{ $data->created_at ? $data->created_at->format('Y-m-d') : '—' }}</span>
                    </div>
                </div>
            </div>

            {{-- Bank & Payout Details Card --}}
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header border-bottom py-3">
                    <h6 class="mb-0 fw-bold">
                        <i class="ti ti-building-bank me-1 text-success"></i> {{ __('البيانات البنكية للتحويلات') }}
                    </h6>
                </div>
                <div class="card-body pt-3">
                    @if($data->iban_number || $data->bank_name || $data->beneficiary_name || $data->account_number)
                        <div class="info-list-row">
                            <span class="info-list-label"><i class="ti ti-user-check"></i> {{ __('اسم المستفيد') }}</span>
                            <span class="info-list-value">{{ $data->beneficiary_name ?: '—' }}</span>
                        </div>
                        <div class="info-list-row">
                            <span class="info-list-label"><i class="ti ti-building-bank"></i> {{ __('البنك') }}</span>
                            <span class="info-list-value">{{ $data->bank_name ?: '—' }}</span>
                        </div>
                        <div class="info-list-row">
                            <span class="info-list-label"><i class="ti ti-credit-card"></i> {{ __('رقم الآيبان') }}</span>
                            <span class="info-list-value d-flex align-items-center gap-1">
                                <span class="iban-box" dir="ltr">{{ $data->iban_number ?: '—' }}</span>
                                @if($data->iban_number)
                                    <button type="button" class="btn btn-xs btn-icon btn-label-secondary"
                                            onclick="copyDriverIban('{{ $data->iban_number }}', this)"
                                            title="{{ __('نسخ الآيبان') }}">
                                        <i class="ti ti-copy"></i>
                                    </button>
                                @endif
                            </span>
                        </div>
                        @if($data->bic_code)
                            <div class="info-list-row">
                                <span class="info-list-label"><i class="ti ti-code"></i> {{ __('رمز السويفت (BIC)') }}</span>
                                <span class="info-list-value iban-box">{{ $data->bic_code }}</span>
                            </div>
                        @endif
                        @if($data->account_number)
                            <div class="info-list-row">
                                <span class="info-list-label"><i class="ti ti-hash"></i> {{ __('رقم الحساب') }}</span>
                                <span class="info-list-value iban-box">{{ $data->account_number }}</span>
                            </div>
                        @endif
                    @else
                        <div class="text-center py-3 text-muted">
                            <i class="ti ti-building-bank-off fs-2 d-block mb-2 opacity-50"></i>
                            <small>{{ __('لم يتم تسجيل بيانات بنكية لهذا السائق بعد.') }}</small>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right Column: Tabbed Content --}}
        <div class="col-xl-8 col-lg-7">
            <div class="nav-align-top mb-4">
                <ul class="nav nav-pills mb-3 flex-wrap gap-2" role="tablist">
                    <li class="nav-item">
                        <button type="button" class="nav-link active" role="tab" data-bs-toggle="tab"
                                data-bs-target="#tab-driver-tasks" aria-controls="tab-driver-tasks" aria-selected="true">
                            <i class="ti ti-truck-delivery ti-sm me-1"></i>{{ __('المهام') }}
                            <span class="badge rounded-pill bg-label-light text-dark ms-1">{{ $taskStats['total'] }}</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link" role="tab" data-bs-toggle="tab"
                                data-bs-target="#tab-driver-wallet" aria-controls="tab-driver-wallet" aria-selected="false">
                            <i class="ti ti-wallet ti-sm me-1"></i>{{ __('حركات المحفظة') }}
                            <span class="badge rounded-pill bg-label-success ms-1">{{ $walletStats['total_transactions'] }}</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link" role="tab" data-bs-toggle="tab"
                                data-bs-target="#tab-driver-payouts" aria-controls="tab-driver-payouts" aria-selected="false">
                            <i class="ti ti-send ti-sm me-1"></i>{{ __('التحويلات وطلبات السحب') }}
                            <span class="badge rounded-pill bg-label-info ms-1">{{ $payoutStats['total_count'] + $recentWithdrawals->count() }}</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link" role="tab" data-bs-toggle="tab"
                                data-bs-target="#tab-driver-details" aria-controls="tab-driver-details" aria-selected="false">
                            <i class="ti ti-file-description ti-sm me-1"></i>{{ __('المستندات والتفاصيل') }}
                        </button>
                    </li>
                </ul>

                <div class="tab-content shadow-sm border-0 p-3 p-md-4">
                    {{-- Tab 1: Tasks DataTable --}}
                    <div class="tab-pane fade show active" id="tab-driver-tasks" role="tabpanel">
                        <div class="row g-2 mb-3">
                            <div class="col-sm-6 col-md-5">
                                <select id="statusFilter" class="form-select form-select-sm">
                                    <option value="">{{ __('جميع حالات المهام') }}</option>
                                    <option value="advertised">{{ __('معلن عنها') }}</option>
                                    <option value="assign">{{ __('معينة للسائق') }}</option>
                                    <option value="in_progress">{{ __('قيد التنفيذ') }}</option>
                                    <option value="started">{{ __('بدأت') }}</option>
                                    <option value="in pickup point">{{ __('في نقطة الاستلام') }}</option>
                                    <option value="loading">{{ __('جاري التحميل') }}</option>
                                    <option value="in the way">{{ __('في الطريق') }}</option>
                                    <option value="in delivery point">{{ __('في نقطة التسليم') }}</option>
                                    <option value="unloading">{{ __('جاري التفريغ') }}</option>
                                    <option value="completed">{{ __('مكتملة') }}</option>
                                    <option value="canceled">{{ __('ملغاة') }}</option>
                                    <option value="refund">{{ __('مستردة') }}</option>
                                </select>
                            </div>
                            <div class="col-sm-6 col-md-5">
                                <input id="searchFilter" type="text" class="form-control form-control-sm" placeholder="{{ __('بحث برقم المهمة...') }}">
                            </div>
                        </div>

                        <div class="card-datatable table-responsive">
                            <table class="table datatables-users-tasks table-hover align-middle w-100">
                                <thead class="table-light">
                                    <tr>
                                        <th></th>
                                        <th>#</th>
                                        <th>{{ __('الحالة') }}</th>
                                        <th>{{ __('صافي السائق') }}</th>
                                        <th>{{ __('تاريخ الإنشاء') }}</th>
                                        <th>{{ __('إجراء') }}</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>

                    {{-- Tab 2: Recent Wallet Transactions --}}
                    <div class="tab-pane fade" id="tab-driver-wallet" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                            <div>
                                <h6 class="mb-0 fw-bold">{{ __('آخر حركات المحفظة') }}</h6>
                                <small class="text-muted">{{ __('عرض أحدث 30 حركة مسجلة في محفظة السائق') }}</small>
                            </div>
                            @if($walletStats['exists'])
                                <a href="{{ route('wallets.transaction', ['id' => $walletStats['wallet_id'], 'name' => $data->name]) }}"
                                   class="btn btn-sm btn-primary">
                                    <i class="ti ti-wallet me-1"></i>{{ __('فتح المحفظة الكاملة') }}
                                </a>
                            @endif
                        </div>

                        @if($recentTransactions->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover align-middle border-top">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>{{ __('النوع') }}</th>
                                            <th>{{ __('المبلغ') }}</th>
                                            <th>{{ __('المهمة') }}</th>
                                            <th>{{ __('الوصف') }}</th>
                                            <th>{{ __('التاريخ') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($recentTransactions as $tx)
                                            <tr>
                                                <td class="fw-semibold text-muted">#{{ $tx->sequence ?? $tx->id }}</td>
                                                <td>
                                                    @if($tx->transaction_type === 'credit')
                                                        <span class="badge bg-label-success">
                                                            <i class="ti ti-arrow-down-left me-1"></i>{{ __('إيداع') }}
                                                        </span>
                                                    @else
                                                        <span class="badge bg-label-danger">
                                                            <i class="ti ti-arrow-up-right me-1"></i>{{ __('سحب / خصم') }}
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="fw-bold text-nowrap {{ $tx->transaction_type === 'credit' ? 'text-success' : 'text-danger' }}">
                                                    {{ $tx->transaction_type === 'credit' ? '+' : '-' }}{{ number_format($tx->amount, 2) }} SAR
                                                </td>
                                                <td>
                                                    @if($tx->task_id)
                                                        <a href="{{ url('admin/tasks/list/show/' . $tx->task_id) }}" target="_blank" class="badge bg-label-primary">
                                                            #{{ $tx->task_id }}
                                                        </a>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td style="max-width: 260px;">
                                                    <span class="small">{{ $tx->description ?: '—' }}</span>
                                                </td>
                                                <td class="text-nowrap small text-muted">
                                                    {{ $tx->created_at ? $tx->created_at->format('Y-m-d H:i') : '—' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-5 text-muted">
                                <i class="ti ti-receipt-off fs-1 d-block mb-2 opacity-50"></i>
                                <p class="mb-0">{{ __('لا توجد حركات مالية مسجلة في محفظة هذا السائق حتى الآن.') }}</p>
                            </div>
                        @endif
                    </div>

                    {{-- Tab 3: Payouts & Withdrawals --}}
                    <div class="tab-pane fade" id="tab-driver-payouts" role="tabpanel">
                        <h6 class="fw-bold mb-3">
                            <i class="ti ti-send me-1 text-primary"></i>{{ __('التحويلات البنكية (HyperPay Payouts)') }}
                        </h6>
                        @if($recentPayouts->count() > 0)
                            <div class="table-responsive mb-4">
                                <table class="table table-hover align-middle border-top">
                                    <thead class="table-light">
                                        <tr>
                                            <th>{{ __('رقم المرجع') }}</th>
                                            <th>{{ __('النوع') }}</th>
                                            <th>{{ __('المبلغ') }}</th>
                                            <th>{{ __('الحالة') }}</th>
                                            <th>{{ __('التاريخ') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($recentPayouts as $payout)
                                            <tr>
                                                <td><span class="badge bg-label-dark">{{ $payout->reference_id }}</span></td>
                                                <td class="small">{{ $payout->payout_type_name }}</td>
                                                <td class="fw-bold text-success text-nowrap">{{ number_format($payout->amount, 2) }} SAR</td>
                                                <td>{!! $payout->status_badge !!}</td>
                                                <td class="small text-muted text-nowrap">{{ $payout->created_at?->format('Y-m-d H:i') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-secondary py-2 small mb-4">
                                {{ __('لا توجد تحويلات بنكية عبر HyperPay لهذا السائق.') }}
                            </div>
                        @endif

                        <h6 class="fw-bold mb-3">
                            <i class="ti ti-cash-banknote me-1 text-warning"></i>{{ __('طلبات السحب المقدمة من السائق') }}
                        </h6>
                        @if($recentWithdrawals->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover align-middle border-top">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>{{ __('المبلغ المطلوب') }}</th>
                                            <th>{{ __('المبلغ المصروف') }}</th>
                                            <th>{{ __('الحالة') }}</th>
                                            <th>{{ __('التاريخ') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($recentWithdrawals as $wd)
                                            <tr>
                                                <td>#{{ $wd->id }}</td>
                                                <td class="fw-semibold">{{ number_format($wd->amount_requested ?? 0, 2) }} SAR</td>
                                                <td class="fw-semibold text-success">{{ number_format($wd->amount_paid ?? 0, 2) }} SAR</td>
                                                <td>
                                                    @php
                                                        $wdBadge = match($wd->status) {
                                                            'completed', 'approved' => 'bg-label-success',
                                                            'pending' => 'bg-label-warning',
                                                            'rejected', 'failed' => 'bg-label-danger',
                                                            default => 'bg-label-secondary'
                                                        };
                                                    @endphp
                                                    <span class="badge {{ $wdBadge }}">{{ $wd->status }}</span>
                                                </td>
                                                <td class="small text-muted text-nowrap">{{ $wd->created_at?->format('Y-m-d H:i') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-secondary py-2 small mb-0">
                                {{ __('لا توجد طلبات سحب مسجلة لهذا السائق.') }}
                            </div>
                        @endif
                    </div>

                    {{-- Tab 4: Additional Details & Documents --}}
                    <div class="tab-pane fade" id="tab-driver-details" role="tabpanel">
                        <h6 class="fw-bold mb-3">{{ __('البيانات والمستندات الإضافية') }}</h6>
                        <div class="row g-3">
                            @if ($data->additional_data != null && count($data->additional_data) > 0)
                                @foreach ($data->additional_data as $key => $field)
                                    <div class="col-12 col-md-6">
                                        <div class="card h-100 border shadow-none">
                                            <div class="card-body">
                                                <h6 class="card-title text-muted small mb-2">{{ $field['label'] ?? $key }}</h6>

                                                @switch($field['type'] ?? 'text')
                                                    @case('text')
                                                    @case('string')
                                                    @case('number')
                                                        <p class="card-text fw-semibold mb-0">{{ $field['value'] ?? '—' }}</p>
                                                    @break

                                                    @case('image')
                                                        @if(!empty($field['value']))
                                                            <a href="{{ asset('storage/' . $field['value']) }}" target="_blank">
                                                                <img src="{{ asset('storage/' . $field['value']) }}"
                                                                     alt="{{ $field['label'] ?? '' }}"
                                                                     class="img-fluid rounded border"
                                                                     style="max-height: 220px; object-fit: cover;">
                                                            </a>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    @break

                                                    @case('file')
                                                        @if(!empty($field['value']))
                                                            @php
                                                                $ext = strtolower(pathinfo($field['value'], PATHINFO_EXTENSION));
                                                                $icons = [
                                                                    'pdf' => 'ti ti-file-text',
                                                                    'doc' => 'ti ti-file-description',
                                                                    'docx' => 'ti ti-file-description',
                                                                    'xls' => 'ti ti-file-spreadsheet',
                                                                    'xlsx' => 'ti ti-file-spreadsheet',
                                                                    'ppt' => 'ti ti-presentation',
                                                                    'pptx' => 'ti ti-presentation',
                                                                ];
                                                                $iconClass = $icons[$ext] ?? 'ti ti-file';
                                                            @endphp
                                                            <a href="{{ asset('storage/' . $field['value']) }}" target="_blank"
                                                               class="d-flex align-items-center text-decoration-none">
                                                                <i class="{{ $iconClass }} me-2 fs-4 text-primary"></i>
                                                                <span class="text-truncate">{{ basename($field['value']) }}</span>
                                                            </a>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    @break

                                                    @case('file_with_text')
                                                        @if (!empty($field['value']))
                                                            <div class="mb-2">
                                                                <a href="{{ asset('storage/' . $field['value']) }}" target="_blank" class="text-decoration-none">
                                                                    <i class="ti ti-file me-1"></i>{{ basename($field['value']) }}
                                                                </a>
                                                            </div>
                                                        @endif
                                                        @if (!empty($field['text']))
                                                            <div class="mt-2">
                                                                <small class="text-muted">{{ __('ملاحظة:') }}</small>
                                                                <p class="card-text fw-medium mb-0">{{ $field['text'] }}</p>
                                                            </div>
                                                        @endif
                                                    @break

                                                    @case('file_expiration_date')
                                                        @if (!empty($field['value']))
                                                            <div class="mb-2">
                                                                <a href="{{ asset('storage/' . $field['value']) }}" target="_blank" class="text-decoration-none">
                                                                    <i class="ti ti-file me-1"></i>{{ basename($field['value']) }}
                                                                </a>
                                                            </div>
                                                        @endif
                                                        @if (!empty($field['expiration']))
                                                            <div class="mt-2">
                                                                <small class="text-muted">{{ __('تاريخ الانتهاء:') }}</small>
                                                                <p class="card-text fw-medium mb-0">
                                                                    {{ \Carbon\Carbon::parse($field['expiration'])->format('Y-m-d') }}
                                                                </p>
                                                            </div>
                                                        @endif
                                                    @break

                                                    @default
                                                        <p class="card-text fw-semibold mb-0">{{ $field['value'] ?? '—' }}</p>
                                                @endswitch
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="col-12">
                                    <div class="text-center py-4 text-muted">
                                        <i class="ti ti-folder-off fs-1 d-block mb-2 opacity-50"></i>
                                        <p class="mb-0">{{ __('لا توجد بيانات أو مستندات إضافية مسجلة لهذا السائق.') }}</p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals -->
    @include('_partials/_modals/modal-edit-user')
    @include('_partials/_modals/modal-upgrade-plan')
@endsection
