<?php $__env->startSection('title', __('Driver Profile') . ' - ' . $data->name); ?>

<?php $__env->startSection('vendor-style'); ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css">
    <?php echo app('Illuminate\Foundation\Vite')([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'
    ]); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-style'); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/scss/pages/cards-advance.scss']); ?>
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
<?php $__env->stopSection(); ?>

<?php $__env->startSection('vendor-script'); ?>
    <?php echo app('Illuminate\Foundation\Vite')([
        'resources/assets/vendor/libs/moment/moment.js',
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'
    ]); ?>
    <script>
        const customerID = <?php echo e($data->id); ?>;
    </script>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/js/admin/drivers/show.js']); ?>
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
<?php $__env->stopSection(); ?>

<?php $__env->startSection('drivers.isactive'); ?>
    active
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php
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
    ?>

    
    <div class="card driver-hero-card shadow-sm mb-4">
        <div class="driver-hero-banner">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="driver-avatar-wrap">
                        <img class="driver-avatar-img"
                             src="<?php echo e($data->image ? asset($data->image) : asset('assets/img/person.png')); ?>"
                             alt="<?php echo e($data->name); ?>">
                        <span class="driver-online-dot <?php echo e($data->online ? 'bg-success' : 'bg-secondary'); ?>"
                              title="<?php echo e($data->online ? __('متصل الآن') : __('غير متصل')); ?>"></span>
                    </div>
                    <div>
                        <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                            <h4 class="text-heading fw-bold mb-0"><?php echo e($data->name); ?></h4>
                            <span class="badge <?php echo e($driverStatus['class']); ?>"><?php echo e($driverStatus['label']); ?></span>
                            <?php if($data->online): ?>
                                <span class="badge bg-label-success">
                                    <i class="ti ti-point-filled me-1"></i><?php echo e($data->free ? __('متصل ومتاح') : __('متصل (مشغول بمهمة)')); ?>

                                </span>
                            <?php else: ?>
                                <span class="badge bg-label-secondary">
                                    <i class="ti ti-moon me-1"></i><?php echo e(__('غير متصل')); ?>

                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-3 text-muted small mt-2">
                            <span><i class="ti ti-id me-1 text-primary"></i><?php echo e(__('المعرف:')); ?> <strong class="text-heading">#<?php echo e($data->id); ?></strong></span>
                            <?php if($data->driver_code): ?>
                                <span><i class="ti ti-barcode me-1 text-primary"></i><?php echo e(__('الكود:')); ?> <strong class="text-heading"><?php echo e($data->driver_code); ?></strong></span>
                            <?php endif; ?>
                            <?php if($data->team): ?>
                                <span>
                                    <i class="ti ti-users-group me-1 text-primary"></i><?php echo e(__('الفريق:')); ?>

                                    <a href="<?php echo e(route('teams.dashboard.index', $data->team->id)); ?>" class="text-primary fw-semibold text-decoration-none">
                                        <?php echo e($data->team->name); ?>

                                    </a>
                                </span>
                            <?php endif; ?>
                            <?php if($vehicleLabel): ?>
                                <span><i class="ti ti-truck me-1 text-primary"></i><?php echo e($vehicleLabel); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <?php if($walletStats['exists']): ?>
                        <a href="<?php echo e(route('wallets.transaction', ['id' => $walletStats['wallet_id'], 'name' => $data->name])); ?>"
                           class="btn btn-success btn-sm shadow-sm">
                            <i class="ti ti-wallet me-1"></i> <?php echo e(__('فتح المحفظة الكاملة')); ?>

                        </a>
                    <?php endif; ?>
                    <?php if($data->team && $data->team->teamWallet): ?>
                        <a href="<?php echo e(route('teams.wallet', [$data->team->id, urlencode($data->team->name)])); ?>"
                           class="btn btn-warning btn-sm text-dark fw-semibold shadow-sm">
                            <i class="ti ti-building-bank me-1"></i> <?php echo e(__('محفظة الفريق')); ?>

                        </a>
                    <?php endif; ?>
                    <?php if($data->full_whatsapp_number): ?>
                        <a href="https://wa.me/<?php echo e(str_replace(['+', ' ', '-'], '', $data->full_whatsapp_number)); ?>"
                           target="_blank" class="btn btn-outline-success btn-sm">
                            <i class="ti ti-brand-whatsapp me-1"></i> <?php echo e(__('واتساب')); ?>

                        </a>
                    <?php endif; ?>
                    <a href="<?php echo e(route('drivers.drivers')); ?>" class="btn btn-outline-secondary btn-sm">
                        <i class="ti ti-arrow-back-up me-1"></i> <?php echo e(__('قائمة السائقين')); ?>

                    </a>
                </div>
            </div>
        </div>
    </div>

    
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="avatar avatar-sm">
                    <span class="avatar-initial rounded bg-label-success">
                        <i class="ti ti-wallet ti-sm"></i>
                    </span>
                </span>
                <div>
                    <h5 class="mb-0 fw-bold"><?php echo e(__('الملخص المالي ومحفظة السائق')); ?></h5>
                    <small class="text-muted">
                        <?php if($walletStats['exists']): ?>
                            <?php echo e(__('محفظة رقم')); ?> #<?php echo e($walletStats['wallet_id']); ?>

                            <?php if($walletStats['last_transaction']): ?>
                                • <?php echo e(__('آخر حركة:')); ?> <?php echo e($walletStats['last_transaction']); ?>

                            <?php endif; ?>
                        <?php else: ?>
                            <?php echo e(__('لا توجد محفظة شخصية منشأة لهذا السائق بعد')); ?>

                        <?php endif; ?>
                    </small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <?php if($walletStats['exists']): ?>
                    <span class="badge <?php echo e($walletStats['status'] ? 'bg-label-success' : 'bg-label-danger'); ?>">
                        <?php echo e($walletStats['status'] ? __('المحفظة مفعلة') : __('المحفظة موقوفة')); ?>

                    </span>
                    <a href="<?php echo e(route('wallets.transaction', ['id' => $walletStats['wallet_id'], 'name' => $data->name])); ?>"
                       class="btn btn-sm btn-label-primary">
                        <i class="ti ti-external-link me-1"></i> <?php echo e(__('إدارة الحركات والصرف')); ?>

                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body pt-4">
            <?php if($walletStats['exists']): ?>
                <div class="row g-3">
                    
                    <div class="col-sm-6 col-xl-3">
                        <div class="wallet-metric-box border-top border-3 <?php echo e($walletStats['balance'] >= 0 ? 'border-success' : 'border-danger'); ?>">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="text-muted small fw-semibold"><?php echo e(__('الرصيد الحالي في المحفظة')); ?></span>
                                <span class="badge <?php echo e($walletStats['balance'] >= 0 ? 'bg-label-success' : 'bg-label-danger'); ?> rounded p-1_5">
                                    <i class="ti ti-scale ti-xs"></i>
                                </span>
                            </div>
                            <h3 class="mb-1 fw-bold <?php echo e($walletStats['balance'] >= 0 ? 'text-success' : 'text-danger'); ?>" dir="ltr" style="text-align: start;">
                                <?php echo e(number_format($walletStats['balance'], 2)); ?> <small class="fs-6 fw-normal text-muted">SAR</small>
                            </h3>
                            <small class="text-muted">
                                <?php echo e(__('إجمالي الحركات:')); ?> <strong><?php echo e($walletStats['total_transactions']); ?></strong>
                                <?php if($walletStats['debt_ceiling'] > 0): ?>
                                    | <?php echo e(__('سقف المديونية:')); ?> <?php echo e(number_format($walletStats['debt_ceiling'], 2)); ?>

                                <?php endif; ?>
                            </small>
                        </div>
                    </div>

                    
                    <div class="col-sm-6 col-xl-3">
                        <div class="wallet-metric-box border-top border-3 border-primary">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="text-muted small fw-semibold"><?php echo e(__('إجمالي الإيداعات (Credit)')); ?></span>
                                <span class="badge bg-label-primary rounded p-1_5">
                                    <i class="ti ti-arrow-down-left ti-xs"></i>
                                </span>
                            </div>
                            <h3 class="mb-1 fw-bold text-primary">
                                <?php echo e(number_format($walletStats['credit'], 2)); ?> <small class="fs-6 fw-normal text-muted">SAR</small>
                            </h3>
                            <small class="text-muted"><?php echo e(__('عدد عمليات الإيداع:')); ?> <strong><?php echo e($walletStats['credit_count']); ?></strong></small>
                        </div>
                    </div>

                    
                    <div class="col-sm-6 col-xl-3">
                        <div class="wallet-metric-box border-top border-3 border-danger">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="text-muted small fw-semibold"><?php echo e(__('إجمالي السحوبات والخصم (Debit)')); ?></span>
                                <span class="badge bg-label-danger rounded p-1_5">
                                    <i class="ti ti-arrow-up-right ti-xs"></i>
                                </span>
                            </div>
                            <h3 class="mb-1 fw-bold text-danger">
                                <?php echo e(number_format($walletStats['debit'], 2)); ?> <small class="fs-6 fw-normal text-muted">SAR</small>
                            </h3>
                            <small class="text-muted"><?php echo e(__('عدد عمليات السحب:')); ?> <strong><?php echo e($walletStats['debit_count']); ?></strong></small>
                        </div>
                    </div>

                    
                    <div class="col-sm-6 col-xl-3">
                        <div class="wallet-metric-box border-top border-3 border-info">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="text-muted small fw-semibold"><?php echo e(__('التحويلات البنكية (Payouts)')); ?></span>
                                <span class="badge bg-label-info rounded p-1_5">
                                    <i class="ti ti-send ti-xs"></i>
                                </span>
                            </div>
                            <h3 class="mb-1 fw-bold text-info">
                                <?php echo e(number_format($payoutStats['completed_amount'], 2)); ?> <small class="fs-6 fw-normal text-muted">SAR</small>
                            </h3>
                            <small class="text-muted">
                                <?php echo e(__('مكتملة:')); ?> <strong><?php echo e($payoutStats['completed_count']); ?></strong>
                                <?php if($payoutStats['pending_count'] > 0): ?>
                                    | <span class="text-warning fw-semibold"><?php echo e(__('قيد التنفيذ:')); ?> <?php echo e($payoutStats['pending_count']); ?></span>
                                <?php endif; ?>
                                <?php if($payoutStats['pending_withdrawals_count'] > 0): ?>
                                    | <span class="text-danger fw-semibold"><?php echo e(__('طلبات سحب معلقة:')); ?> <?php echo e($payoutStats['pending_withdrawals_count']); ?></span>
                                <?php endif; ?>
                            </small>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning d-flex align-items-center mb-0">
                    <i class="ti ti-alert-triangle me-2 fs-4"></i>
                    <div>
                        <?php echo e(__('لم يتم إنشاء محفظة مالية شخصية لهذا السائق حتى الآن.')); ?>

                    </div>
                </div>
            <?php endif; ?>

            <?php if($data->team): ?>
                <div class="alert alert-info d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3 mb-0 py-2">
                    <div class="small">
                        <i class="ti ti-info-circle me-1"></i>
                        <?php echo e(__('هذا السائق مرتبط بفريق:')); ?> <strong><?php echo e($data->team->name); ?></strong>
                        <?php if($data->team->teamWallet): ?>
                            — <?php echo e(__('رصيد محفظة الفريق:')); ?>

                            <strong><?php echo e(number_format($data->team->teamWallet->balance ?? 0, 2)); ?> SAR</strong>
                        <?php endif; ?>
                    </div>
                    <?php if($data->team->teamWallet): ?>
                        <a href="<?php echo e(route('teams.wallet', [$data->team->id, urlencode($data->team->name)])); ?>" class="btn btn-xs btn-info">
                            <i class="ti ti-wallet me-1"></i><?php echo e(__('عرض محفظة الفريق')); ?>

                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card kpi-mini-card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="text-muted small d-block mb-1"><?php echo e(__('إجمالي المهام')); ?></span>
                            <h4 class="mb-1 fw-bold"><?php echo e(number_format($taskStats['total'])); ?></h4>
                            <small class="text-muted">
                                <?php echo e(__('هذا الشهر:')); ?> <strong class="text-primary"><?php echo e($taskStats['this_month_tasks']); ?></strong>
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
                            <span class="text-muted small d-block mb-1"><?php echo e(__('المهام المكتملة')); ?></span>
                            <h4 class="mb-1 fw-bold text-success"><?php echo e(number_format($taskStats['completed'])); ?></h4>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height: 6px;">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo e($taskStats['completion_rate']); ?>%"></div>
                                </div>
                                <small class="fw-semibold text-success"><?php echo e($taskStats['completion_rate']); ?>%</small>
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
                            <span class="text-muted small d-block mb-1"><?php echo e(__('المهام الجارية حالياً')); ?></span>
                            <h4 class="mb-1 fw-bold text-warning"><?php echo e(number_format($taskStats['running'])); ?></h4>
                            <small class="text-muted">
                                <?php echo e(__('الملغاة / المستردة:')); ?> <strong class="text-danger"><?php echo e($taskStats['canceled']); ?></strong>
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
                            <span class="text-muted small d-block mb-1"><?php echo e(__('إجمالي مستحقات المهام المكتملة')); ?></span>
                            <h4 class="mb-1 fw-bold text-info">
                                <?php echo e(number_format($taskStats['total_driver_earnings'], 2)); ?> <small class="fs-tiny">SAR</small>
                            </h4>
                            <small class="text-muted">
                                <?php echo e(__('إجمالي قيمة المهام:')); ?> <?php echo e(number_format($taskStats['total_tasks_value'], 2)); ?> SAR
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

    
    <div class="row g-4">
        
        <div class="col-xl-4 col-lg-5">
            
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header border-bottom py-3">
                    <h6 class="mb-0 fw-bold">
                        <i class="ti ti-user-circle me-1 text-primary"></i> <?php echo e(__('البيانات الشخصية والتشغيلية')); ?>

                    </h6>
                </div>
                <div class="card-body pt-3">
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-at"></i> <?php echo e(__('اسم المستخدم')); ?></span>
                        <span class="info-list-value"><?php echo e($data->username ?: '—'); ?></span>
                    </div>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-phone"></i> <?php echo e(__('رقم الجوال')); ?></span>
                        <span class="info-list-value" dir="ltr"><?php echo e(trim(($data->phone_code ?? '') . ' ' . ($data->phone ?? '')) ?: '—'); ?></span>
                    </div>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-brand-whatsapp text-success"></i> <?php echo e(__('واتساب')); ?></span>
                        <span class="info-list-value">
                            <?php if($data->full_whatsapp_number): ?>
                                <a href="https://wa.me/<?php echo e(str_replace(['+', ' ', '-'], '', $data->full_whatsapp_number)); ?>"
                                   target="_blank" class="text-success text-decoration-none" dir="ltr">
                                    <?php echo e($data->whatsapp_display); ?> <i class="ti ti-external-link ms-1"></i>
                                </a>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-mail"></i> <?php echo e(__('البريد الإلكتروني')); ?></span>
                        <span class="info-list-value"><?php echo e($data->email ?: '—'); ?></span>
                    </div>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-map-pin"></i> <?php echo e(__('العنوان')); ?></span>
                        <span class="info-list-value"><?php echo e($data->address ?: '—'); ?></span>
                    </div>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-truck"></i> <?php echo e(__('المركبة / الحجم')); ?></span>
                        <span class="info-list-value"><?php echo e($vehicleLabel ?: '—'); ?></span>
                    </div>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-shield"></i> <?php echo e(__('الدور / الصلاحية')); ?></span>
                        <span class="info-list-value"><?php echo e($data->role?->name ?? '—'); ?></span>
                    </div>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-percentage"></i> <?php echo e(__('عمولة المنصة')); ?></span>
                        <span class="info-list-value">
                            <?php if($data->commission_type): ?>
                                <?php echo e($data->commission_value ?? 0); ?> <?php echo e($data->commission_type === 'percentage' ? '%' : 'SAR'); ?>

                            <?php else: ?>
                                <span class="text-muted"><?php echo e(__('افتراضي')); ?></span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-clock"></i> <?php echo e(__('آخر ظهور')); ?></span>
                        <span class="info-list-value">
                            <?php echo e($data->last_seen_at ? \Carbon\Carbon::parse($data->last_seen_at)->diffForHumans() : '—'); ?>

                        </span>
                    </div>
                    <?php if($data->app_version): ?>
                        <div class="info-list-row">
                            <span class="info-list-label"><i class="ti ti-device-mobile"></i> <?php echo e(__('إصدار التطبيق')); ?></span>
                            <span class="info-list-value"><span class="badge bg-label-secondary">v<?php echo e($data->app_version); ?></span></span>
                        </div>
                    <?php endif; ?>
                    <div class="info-list-row">
                        <span class="info-list-label"><i class="ti ti-calendar-plus"></i> <?php echo e(__('تاريخ التسجيل')); ?></span>
                        <span class="info-list-value"><?php echo e($data->created_at ? $data->created_at->format('Y-m-d') : '—'); ?></span>
                    </div>
                </div>
            </div>

            
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header border-bottom py-3">
                    <h6 class="mb-0 fw-bold">
                        <i class="ti ti-building-bank me-1 text-success"></i> <?php echo e(__('البيانات البنكية للتحويلات')); ?>

                    </h6>
                </div>
                <div class="card-body pt-3">
                    <?php if($data->iban_number || $data->bank_name || $data->beneficiary_name || $data->account_number): ?>
                        <div class="info-list-row">
                            <span class="info-list-label"><i class="ti ti-user-check"></i> <?php echo e(__('اسم المستفيد')); ?></span>
                            <span class="info-list-value"><?php echo e($data->beneficiary_name ?: '—'); ?></span>
                        </div>
                        <div class="info-list-row">
                            <span class="info-list-label"><i class="ti ti-building-bank"></i> <?php echo e(__('البنك')); ?></span>
                            <span class="info-list-value"><?php echo e($data->bank_name ?: '—'); ?></span>
                        </div>
                        <div class="info-list-row">
                            <span class="info-list-label"><i class="ti ti-credit-card"></i> <?php echo e(__('رقم الآيبان')); ?></span>
                            <span class="info-list-value d-flex align-items-center gap-1">
                                <span class="iban-box" dir="ltr"><?php echo e($data->iban_number ?: '—'); ?></span>
                                <?php if($data->iban_number): ?>
                                    <button type="button" class="btn btn-xs btn-icon btn-label-secondary"
                                            onclick="copyDriverIban('<?php echo e($data->iban_number); ?>', this)"
                                            title="<?php echo e(__('نسخ الآيبان')); ?>">
                                        <i class="ti ti-copy"></i>
                                    </button>
                                <?php endif; ?>
                            </span>
                        </div>
                        <?php if($data->bic_code): ?>
                            <div class="info-list-row">
                                <span class="info-list-label"><i class="ti ti-code"></i> <?php echo e(__('رمز السويفت (BIC)')); ?></span>
                                <span class="info-list-value iban-box"><?php echo e($data->bic_code); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if($data->account_number): ?>
                            <div class="info-list-row">
                                <span class="info-list-label"><i class="ti ti-hash"></i> <?php echo e(__('رقم الحساب')); ?></span>
                                <span class="info-list-value iban-box"><?php echo e($data->account_number); ?></span>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="text-center py-3 text-muted">
                            <i class="ti ti-building-bank-off fs-2 d-block mb-2 opacity-50"></i>
                            <small><?php echo e(__('لم يتم تسجيل بيانات بنكية لهذا السائق بعد.')); ?></small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        
        <div class="col-xl-8 col-lg-7">
            <div class="nav-align-top mb-4">
                <ul class="nav nav-pills mb-3 flex-wrap gap-2" role="tablist">
                    <li class="nav-item">
                        <button type="button" class="nav-link active" role="tab" data-bs-toggle="tab"
                                data-bs-target="#tab-driver-tasks" aria-controls="tab-driver-tasks" aria-selected="true">
                            <i class="ti ti-truck-delivery ti-sm me-1"></i><?php echo e(__('المهام')); ?>

                            <span class="badge rounded-pill bg-label-light text-dark ms-1"><?php echo e($taskStats['total']); ?></span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link" role="tab" data-bs-toggle="tab"
                                data-bs-target="#tab-driver-wallet" aria-controls="tab-driver-wallet" aria-selected="false">
                            <i class="ti ti-wallet ti-sm me-1"></i><?php echo e(__('حركات المحفظة')); ?>

                            <span class="badge rounded-pill bg-label-success ms-1"><?php echo e($walletStats['total_transactions']); ?></span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link" role="tab" data-bs-toggle="tab"
                                data-bs-target="#tab-driver-payouts" aria-controls="tab-driver-payouts" aria-selected="false">
                            <i class="ti ti-send ti-sm me-1"></i><?php echo e(__('التحويلات وطلبات السحب')); ?>

                            <span class="badge rounded-pill bg-label-info ms-1"><?php echo e($payoutStats['total_count'] + $recentWithdrawals->count()); ?></span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link" role="tab" data-bs-toggle="tab"
                                data-bs-target="#tab-driver-details" aria-controls="tab-driver-details" aria-selected="false">
                            <i class="ti ti-file-description ti-sm me-1"></i><?php echo e(__('المستندات والتفاصيل')); ?>

                        </button>
                    </li>
                </ul>

                <div class="tab-content shadow-sm border-0 p-3 p-md-4">
                    
                    <div class="tab-pane fade show active" id="tab-driver-tasks" role="tabpanel">
                        <div class="row g-2 mb-3">
                            <div class="col-sm-6 col-md-5">
                                <select id="statusFilter" class="form-select form-select-sm">
                                    <option value=""><?php echo e(__('جميع حالات المهام')); ?></option>
                                    <option value="advertised"><?php echo e(__('معلن عنها')); ?></option>
                                    <option value="assign"><?php echo e(__('معينة للسائق')); ?></option>
                                    <option value="in_progress"><?php echo e(__('قيد التنفيذ')); ?></option>
                                    <option value="started"><?php echo e(__('بدأت')); ?></option>
                                    <option value="in pickup point"><?php echo e(__('في نقطة الاستلام')); ?></option>
                                    <option value="loading"><?php echo e(__('جاري التحميل')); ?></option>
                                    <option value="in the way"><?php echo e(__('في الطريق')); ?></option>
                                    <option value="in delivery point"><?php echo e(__('في نقطة التسليم')); ?></option>
                                    <option value="unloading"><?php echo e(__('جاري التفريغ')); ?></option>
                                    <option value="completed"><?php echo e(__('مكتملة')); ?></option>
                                    <option value="canceled"><?php echo e(__('ملغاة')); ?></option>
                                    <option value="refund"><?php echo e(__('مستردة')); ?></option>
                                </select>
                            </div>
                            <div class="col-sm-6 col-md-5">
                                <input id="searchFilter" type="text" class="form-control form-control-sm" placeholder="<?php echo e(__('بحث برقم المهمة...')); ?>">
                            </div>
                        </div>

                        <div class="card-datatable table-responsive">
                            <table class="table datatables-users-tasks table-hover align-middle w-100">
                                <thead class="table-light">
                                    <tr>
                                        <th></th>
                                        <th>#</th>
                                        <th><?php echo e(__('الحالة')); ?></th>
                                        <th><?php echo e(__('صافي السائق')); ?></th>
                                        <th><?php echo e(__('تاريخ الإنشاء')); ?></th>
                                        <th><?php echo e(__('إجراء')); ?></th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>

                    
                    <div class="tab-pane fade" id="tab-driver-wallet" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                            <div>
                                <h6 class="mb-0 fw-bold"><?php echo e(__('آخر حركات المحفظة')); ?></h6>
                                <small class="text-muted"><?php echo e(__('عرض أحدث 30 حركة مسجلة في محفظة السائق')); ?></small>
                            </div>
                            <?php if($walletStats['exists']): ?>
                                <a href="<?php echo e(route('wallets.transaction', ['id' => $walletStats['wallet_id'], 'name' => $data->name])); ?>"
                                   class="btn btn-sm btn-primary">
                                    <i class="ti ti-wallet me-1"></i><?php echo e(__('فتح المحفظة الكاملة')); ?>

                                </a>
                            <?php endif; ?>
                        </div>

                        <?php if($recentTransactions->count() > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle border-top">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th><?php echo e(__('النوع')); ?></th>
                                            <th><?php echo e(__('المبلغ')); ?></th>
                                            <th><?php echo e(__('المهمة')); ?></th>
                                            <th><?php echo e(__('الوصف')); ?></th>
                                            <th><?php echo e(__('التاريخ')); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $__currentLoopData = $recentTransactions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tx): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <tr>
                                                <td class="fw-semibold text-muted">#<?php echo e($tx->sequence ?? $tx->id); ?></td>
                                                <td>
                                                    <?php if($tx->transaction_type === 'credit'): ?>
                                                        <span class="badge bg-label-success">
                                                            <i class="ti ti-arrow-down-left me-1"></i><?php echo e(__('إيداع')); ?>

                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-label-danger">
                                                            <i class="ti ti-arrow-up-right me-1"></i><?php echo e(__('سحب / خصم')); ?>

                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="fw-bold text-nowrap <?php echo e($tx->transaction_type === 'credit' ? 'text-success' : 'text-danger'); ?>">
                                                    <?php echo e($tx->transaction_type === 'credit' ? '+' : '-'); ?><?php echo e(number_format($tx->amount, 2)); ?> SAR
                                                </td>
                                                <td>
                                                    <?php if($tx->task_id): ?>
                                                        <a href="<?php echo e(url('admin/tasks/list/show/' . $tx->task_id)); ?>" target="_blank" class="badge bg-label-primary">
                                                            #<?php echo e($tx->task_id); ?>

                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td style="max-width: 260px;">
                                                    <span class="small"><?php echo e($tx->description ?: '—'); ?></span>
                                                </td>
                                                <td class="text-nowrap small text-muted">
                                                    <?php echo e($tx->created_at ? $tx->created_at->format('Y-m-d H:i') : '—'); ?>

                                                </td>
                                            </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5 text-muted">
                                <i class="ti ti-receipt-off fs-1 d-block mb-2 opacity-50"></i>
                                <p class="mb-0"><?php echo e(__('لا توجد حركات مالية مسجلة في محفظة هذا السائق حتى الآن.')); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>

                    
                    <div class="tab-pane fade" id="tab-driver-payouts" role="tabpanel">
                        <h6 class="fw-bold mb-3">
                            <i class="ti ti-send me-1 text-primary"></i><?php echo e(__('التحويلات البنكية (HyperPay Payouts)')); ?>

                        </h6>
                        <?php if($recentPayouts->count() > 0): ?>
                            <div class="table-responsive mb-4">
                                <table class="table table-hover align-middle border-top">
                                    <thead class="table-light">
                                        <tr>
                                            <th><?php echo e(__('رقم المرجع')); ?></th>
                                            <th><?php echo e(__('النوع')); ?></th>
                                            <th><?php echo e(__('المبلغ')); ?></th>
                                            <th><?php echo e(__('الحالة')); ?></th>
                                            <th><?php echo e(__('التاريخ')); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $__currentLoopData = $recentPayouts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $payout): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <tr>
                                                <td><span class="badge bg-label-dark"><?php echo e($payout->reference_id); ?></span></td>
                                                <td class="small"><?php echo e($payout->payout_type_name); ?></td>
                                                <td class="fw-bold text-success text-nowrap"><?php echo e(number_format($payout->amount, 2)); ?> SAR</td>
                                                <td><?php echo $payout->status_badge; ?></td>
                                                <td class="small text-muted text-nowrap"><?php echo e($payout->created_at?->format('Y-m-d H:i')); ?></td>
                                            </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-secondary py-2 small mb-4">
                                <?php echo e(__('لا توجد تحويلات بنكية عبر HyperPay لهذا السائق.')); ?>

                            </div>
                        <?php endif; ?>

                        <h6 class="fw-bold mb-3">
                            <i class="ti ti-cash-banknote me-1 text-warning"></i><?php echo e(__('طلبات السحب المقدمة من السائق')); ?>

                        </h6>
                        <?php if($recentWithdrawals->count() > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle border-top">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th><?php echo e(__('المبلغ المطلوب')); ?></th>
                                            <th><?php echo e(__('المبلغ المصروف')); ?></th>
                                            <th><?php echo e(__('الحالة')); ?></th>
                                            <th><?php echo e(__('التاريخ')); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $__currentLoopData = $recentWithdrawals; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wd): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <tr>
                                                <td>#<?php echo e($wd->id); ?></td>
                                                <td class="fw-semibold"><?php echo e(number_format($wd->amount_requested ?? 0, 2)); ?> SAR</td>
                                                <td class="fw-semibold text-success"><?php echo e(number_format($wd->amount_paid ?? 0, 2)); ?> SAR</td>
                                                <td>
                                                    <?php
                                                        $wdBadge = match($wd->status) {
                                                            'completed', 'approved' => 'bg-label-success',
                                                            'pending' => 'bg-label-warning',
                                                            'rejected', 'failed' => 'bg-label-danger',
                                                            default => 'bg-label-secondary'
                                                        };
                                                    ?>
                                                    <span class="badge <?php echo e($wdBadge); ?>"><?php echo e($wd->status); ?></span>
                                                </td>
                                                <td class="small text-muted text-nowrap"><?php echo e($wd->created_at?->format('Y-m-d H:i')); ?></td>
                                            </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-secondary py-2 small mb-0">
                                <?php echo e(__('لا توجد طلبات سحب مسجلة لهذا السائق.')); ?>

                            </div>
                        <?php endif; ?>
                    </div>

                    
                    <div class="tab-pane fade" id="tab-driver-details" role="tabpanel">
                        <h6 class="fw-bold mb-3"><?php echo e(__('البيانات والمستندات الإضافية')); ?></h6>
                        <div class="row g-3">
                            <?php if($data->additional_data != null && count($data->additional_data) > 0): ?>
                                <?php $__currentLoopData = $data->additional_data; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="col-12 col-md-6">
                                        <div class="card h-100 border shadow-none">
                                            <div class="card-body">
                                                <h6 class="card-title text-muted small mb-2"><?php echo e($field['label'] ?? $key); ?></h6>

                                                <?php switch($field['type'] ?? 'text'):
                                                    case ('text'): ?>
                                                    <?php case ('string'): ?>
                                                    <?php case ('number'): ?>
                                                        <p class="card-text fw-semibold mb-0"><?php echo e($field['value'] ?? '—'); ?></p>
                                                    <?php break; ?>

                                                    <?php case ('image'): ?>
                                                        <?php if(!empty($field['value'])): ?>
                                                            <a href="<?php echo e(asset('storage/' . $field['value'])); ?>" target="_blank">
                                                                <img src="<?php echo e(asset('storage/' . $field['value'])); ?>"
                                                                     alt="<?php echo e($field['label'] ?? ''); ?>"
                                                                     class="img-fluid rounded border"
                                                                     style="max-height: 220px; object-fit: cover;">
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="text-muted">—</span>
                                                        <?php endif; ?>
                                                    <?php break; ?>

                                                    <?php case ('file'): ?>
                                                        <?php if(!empty($field['value'])): ?>
                                                            <?php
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
                                                            ?>
                                                            <a href="<?php echo e(asset('storage/' . $field['value'])); ?>" target="_blank"
                                                               class="d-flex align-items-center text-decoration-none">
                                                                <i class="<?php echo e($iconClass); ?> me-2 fs-4 text-primary"></i>
                                                                <span class="text-truncate"><?php echo e(basename($field['value'])); ?></span>
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="text-muted">—</span>
                                                        <?php endif; ?>
                                                    <?php break; ?>

                                                    <?php case ('file_with_text'): ?>
                                                        <?php if(!empty($field['value'])): ?>
                                                            <div class="mb-2">
                                                                <a href="<?php echo e(asset('storage/' . $field['value'])); ?>" target="_blank" class="text-decoration-none">
                                                                    <i class="ti ti-file me-1"></i><?php echo e(basename($field['value'])); ?>

                                                                </a>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if(!empty($field['text'])): ?>
                                                            <div class="mt-2">
                                                                <small class="text-muted"><?php echo e(__('ملاحظة:')); ?></small>
                                                                <p class="card-text fw-medium mb-0"><?php echo e($field['text']); ?></p>
                                                            </div>
                                                        <?php endif; ?>
                                                    <?php break; ?>

                                                    <?php case ('file_expiration_date'): ?>
                                                        <?php if(!empty($field['value'])): ?>
                                                            <div class="mb-2">
                                                                <a href="<?php echo e(asset('storage/' . $field['value'])); ?>" target="_blank" class="text-decoration-none">
                                                                    <i class="ti ti-file me-1"></i><?php echo e(basename($field['value'])); ?>

                                                                </a>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if(!empty($field['expiration'])): ?>
                                                            <div class="mt-2">
                                                                <small class="text-muted"><?php echo e(__('تاريخ الانتهاء:')); ?></small>
                                                                <p class="card-text fw-medium mb-0">
                                                                    <?php echo e(\Carbon\Carbon::parse($field['expiration'])->format('Y-m-d')); ?>

                                                                </p>
                                                            </div>
                                                        <?php endif; ?>
                                                    <?php break; ?>

                                                    <?php default: ?>
                                                        <p class="card-text fw-semibold mb-0"><?php echo e($field['value'] ?? '—'); ?></p>
                                                <?php endswitch; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <?php else: ?>
                                <div class="col-12">
                                    <div class="text-center py-4 text-muted">
                                        <i class="ti ti-folder-off fs-1 d-block mb-2 opacity-50"></i>
                                        <p class="mb-0"><?php echo e(__('لا توجد بيانات أو مستندات إضافية مسجلة لهذا السائق.')); ?></p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals -->
    <?php echo $__env->make('_partials/_modals/modal-edit-user', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('_partials/_modals/modal-upgrade-plan', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/admin/drivers/show.blade.php ENDPATH**/ ?>