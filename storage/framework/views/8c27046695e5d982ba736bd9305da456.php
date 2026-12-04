<?php $__env->startSection('title', __('Wallets') . ':' . $data->id); ?>

<?php $__env->startSection('vendor-style'); ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css">

    <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss', 'resources/assets/vendor/libs/select2/select2.scss', 'resources/assets/vendor/libs/@form-validation/form-validation.scss', 'resources/assets/vendor/libs/animate-css/animate.scss', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss', 'resources/assets/vendor/libs/spinkit/spinkit.scss']); ?>

    <style>
        /* Wallet Statistics Cards Styling */
        .wallet-stats-card {
            transition: all 0.3s ease;
            border-radius: 12px;
            overflow: hidden;
        }

        .wallet-stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15) !important;
        }

        .wallet-stats-card .avatar-initial {
            background: linear-gradient(135deg, var(--bs-primary), var(--bs-primary-dark));
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .wallet-stats-card .bg-success {
            background: linear-gradient(135deg, #28a745, #20c997) !important;
        }

        .wallet-stats-card .bg-primary {
            background: linear-gradient(135deg, #007bff, #6610f2) !important;
        }

        .wallet-stats-card .bg-danger {
            background: linear-gradient(135deg, #dc3545, #e83e8c) !important;
        }

        .wallet-stats-card .progress {
            background-color: rgba(0, 0, 0, 0.1);
            border-radius: 3px;
        }

        .wallet-stats-card .progress-bar {
            border-radius: 3px;
            background: linear-gradient(90deg, rgba(255, 255, 255, 0.2), rgba(255, 255, 255, 0.1));
        }

        .wallet-stats-card h3 {
            font-size: 1.75rem;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        /* Enhanced header styling */
        .wallet-header-card {
            border: none;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .wallet-stats-card h3 {
                font-size: 1.5rem;
            }
        }
    </style>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('vendor-script'); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/moment/moment.js', 'resources/assets/vendor/libs/daterangepicker/daterangepicker.js', 'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js', 'resources/assets/vendor/libs/select2/select2.js', 'resources/assets/vendor/libs/@form-validation/popular.js', 'resources/assets/vendor/libs/@form-validation/bootstrap5.js', 'resources/assets/vendor/libs/@form-validation/auto-focus.js', 'resources/assets/vendor/libs/cleavejs/cleave.js', 'resources/assets/vendor/libs/cleavejs/cleave-phone.js', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.js', 'resources/assets/vendor/libs/block-ui/block-ui.js']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
    <script>
        const walletId = <?php echo e($data->id); ?>;
    </script>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/js/admin/teams/wallet.js']); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/js/ajax.js']); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/js/spical.js']); ?>


<?php $__env->stopSection(); ?>
<?php $__env->startSection('teams-isactive'); ?>
    active
<?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>

    <?php
        $balance = $data->balance ?? 0;
        $credit = $data->credit ?? 0;
        $debit = $data->debit ?? 0;
        $debtCeiling = $data->debt_ceiling;

        $balanceClass = $balance < 0 ? 'text-danger' : 'text-success';
        $balanceSign = $balance < 0 ? '-' : '+';

        // نسبة استخدام سقف الدين
        $usedDebt = abs($balance < 0 ? $balance : 0);
        $debtPercent = $debtCeiling > 0 ? min(100, round(($usedDebt / $debtCeiling) * 100)) : 0;

        $progressBarClass = $debtPercent < 50 ? 'bg-success' : ($debtPercent < 80 ? 'bg-warning' : 'bg-danger');

        // Prepare data for wallet stats cards
        $totalCredit = $credit;
        $totalDebit = $debit;
        $netBalance = $balance;
        $balanceCardClass = $netBalance >= 0 ? 'success' : 'danger';
        $balanceIcon = $netBalance >= 0 ? 'ti-trending-up' : 'ti-trending-down';
    ?>

    <!-- Team Wallet Statistics Cards -->
    <div class="row g-4 mb-6">
        <!-- Total Credit Card -->
        <div class="col-xl-4 col-md-6">
            <div class="card border-0 shadow-sm h-100 wallet-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-lg me-4">
                            <div class="avatar-initial bg-success rounded-circle">
                                <i class="ti ti-arrow-up-right ti-lg text-white"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <h6 class="mb-0 text-success"><?php echo e(__('Total Credit')); ?></h6>
                                <i class="ti ti-info-circle text-muted" data-bs-toggle="tooltip"
                                    title="<?php echo e(__('Total amount credited to team wallet')); ?>"></i>
                            </div>
                            <h3 class="mb-0 text-success fw-bold"><?php echo e(number_format($totalCredit, 2)); ?></h3>
                            <small class="text-muted">
                                <i class="ti ti-currency-riyal me-1"></i><?php echo e(__('Saudi Riyal')); ?>

                            </small>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-success" style="width: 100%"></div>
                        </div>
                        <small class="text-muted mt-1 d-block">
                            <i class="ti ti-wallet me-1"></i><?php echo e(__('Team wallet income')); ?>

                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Debit Card -->
        <div class="col-xl-4 col-md-6">
            <div class="card border-0 shadow-sm h-100 wallet-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-lg me-4">
                            <div class="avatar-initial bg-primary rounded-circle">
                                <i class="ti ti-arrow-down-left ti-lg text-white"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <h6 class="mb-0 text-primary"><?php echo e(__('Total Debit')); ?></h6>
                                <i class="ti ti-info-circle text-muted" data-bs-toggle="tooltip"
                                    title="<?php echo e(__('Total amount debited from team wallet')); ?>"></i>
                            </div>
                            <h3 class="mb-0 text-primary fw-bold"><?php echo e(number_format($totalDebit, 2)); ?></h3>
                            <small class="text-muted">
                                <i class="ti ti-currency-riyal me-1"></i><?php echo e(__('Saudi Riyal')); ?>

                            </small>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-primary" style="width: 100%"></div>
                        </div>
                        <small class="text-muted mt-1 d-block">
                            <i class="ti ti-credit-card me-1"></i><?php echo e(__('Team wallet expenses')); ?>

                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Net Balance Card -->
        <div class="col-xl-4 col-md-12">
            <div class="card border-0 shadow-sm h-100 wallet-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-lg me-4">
                            <div class="avatar-initial bg-<?php echo e($balanceCardClass); ?> rounded-circle">
                                <i class="ti <?php echo e($balanceIcon); ?> ti-lg text-white"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <h6 class="mb-0 text-<?php echo e($balanceCardClass); ?>"><?php echo e(__('Net Balance')); ?></h6>
                                <i class="ti ti-info-circle text-muted" data-bs-toggle="tooltip"
                                    title="<?php echo e(__('Current team wallet balance')); ?>"></i>
                            </div>
                            <h3 class="mb-0 text-<?php echo e($balanceCardClass); ?> fw-bold">
                                <?php echo e($netBalance >= 0 ? '+' : ''); ?><?php echo e(number_format($netBalance, 2)); ?>

                            </h3>
                            <small class="text-muted">
                                <i class="ti ti-currency-riyal me-1"></i><?php echo e(__('Saudi Riyal')); ?>

                            </small>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-<?php echo e($balanceCardClass); ?>" style="width: 100%"></div>
                        </div>
                        <small class="text-muted mt-1 d-block">
                            <i class="ti ti-calculator me-1"></i>
                            <?php if($netBalance >= 0): ?>
                                <?php echo e(__('Positive balance - funds available')); ?>

                            <?php else: ?>
                                <?php echo e(__('Negative balance - deficit')); ?>

                            <?php endif; ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Enhanced Wallet Overview -->
    <div class="card wallet-header-card shadow-sm border-0 mb-4">
        <!-- Header -->
        <div class="card-header  py-4 px-3 border-bottom">
            <div
                class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <!-- Enhanced Title -->
                <div>
                    <h4 class="card-title mb-2 d-flex align-items-center">
                        <div class="avatar avatar-md me-3">
                            <div class="avatar-initial bg-primary rounded-circle">
                                <i class="ti ti-wallet text-white"></i>
                            </div>
                        </div>
                        <div>
                            <span class=" fw-bold"><?php echo e(__('Team Wallet')); ?>: <span
                                    class="text-primary"><?php echo e($data->team?->name); ?></span></span>
                            <br>
                            <small class="text-muted">

                                <span class="badge bg-label-primary ms-2">
                                    <i class="ti ti-hash me-1"></i><?php echo e($data->id); ?>

                                </span>
                            </small>
                        </div>
                    </h4>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('view_payout_requests')): ?>
                        <a href="<?php echo e(route('teams.payout-requests.index')); ?>" class="btn btn-label-primary">
                            <i class="ti ti-building-bank me-1"></i><?php echo e(__('طلبات Payout للفرق')); ?>

                        </a>
                    <?php endif; ?>
                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('generate_payment_request')): ?>
                        <button type="button" class="btn btn-success" onclick="showTeamPaymentRequestOptions()">
                            <i class="ti ti-file-invoice me-1"></i><?php echo e(__('Payment Request')); ?>

                        </button>
                    <?php endif; ?>
                    <a href="<?php echo e(route('teams.teams')); ?>" class="btn btn-outline-secondary">
                        <i class="ti ti-arrow-left me-1"></i><?php echo e(__('Back to Teams')); ?>

                    </a>
                </div>


            </div>

            <!-- Progress Bar for Debt Ceiling -->
            <?php if($debtCeiling > 0): ?>
                <div class="mt-4">
                    <small class="text-muted d-block mb-1">
                        <?php echo e(__('Debt Usage')); ?> (<?php echo e($usedDebt); ?> / <?php echo e($debtCeiling); ?>) - <?php echo e($debtPercent); ?>%
                    </small>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar <?php echo e($progressBarClass); ?>" role="progressbar"
                            style="width: <?php echo e($debtPercent); ?>%;" aria-valuenow="<?php echo e($debtPercent); ?>" aria-valuemin="0"
                            aria-valuemax="100">
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Table -->
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatables-users">
                    <thead class="table-light">
                        <tr>
                            <th></th>
                            <th>#</th>
                            <th><?php echo e(__('Amount')); ?></th>
                            <th><?php echo e(__('Description')); ?></th>
                            <th><?php echo e(__('Maturity')); ?></th>
                            <th><?php echo e(__('Task')); ?></th>
                            <th><?php echo e(__('User')); ?></th>
                            <th><?php echo e(__('Created At')); ?></th>
                            <th class="text-end"><?php echo e(__('Actions')); ?></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>


    <div class="modal fade " id="submitModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog " role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modelTitle"><?php echo e(__('Add New Transaction')); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                        aria-label="<?php echo e(__('Close')); ?>"></button>
                </div>
                <form class="add-new-transaction pt-0 form_submit" method="POST"
                    action="<?php echo e(route('teams.wallet.transaction.store')); ?>">
                    <?php echo csrf_field(); ?>
                    <div class="modal-body">
                        <div class="col-xl-12">
                            <div class="nav-align-top mb-6">
                                <div class="tab-content">
                                    <div class="tab-pane fade show active">
                                        <!-- Hidden wallet_id -->
                                        <input type="hidden" name="wallet" id="wallet_id"
                                            value="<?php echo e($data->id); ?>">
                                        <span class="wallet-error text-danger text-error"></span>

                                        <input type="hidden" name="id" id="trans_id">

                                        <!-- Amount -->
                                        <div class="mb-4">
                                            <label class="form-label" for="amount">* <?php echo e(__('Amount')); ?></label>
                                            <input type="number" name="amount" class="form-control" id="trans_amount"
                                                placeholder="<?php echo e(__('Enter the amount')); ?>" step="0.01"
                                                min="0">
                                            <span class="amount-error text-danger text-error"></span>
                                        </div>

                                        <!-- Transaction Type -->
                                        <div class="mb-4">
                                            <label class="form-label d-block">* <?php echo e(__('Transaction Type')); ?></label>
                                            <div class="row">
                                                <div class="col-6">
                                                    <input type="radio" class="btn-check" name="type"
                                                        id="credit" value="credit" autocomplete="off" required
                                                        checked>
                                                    <label class="btn btn-outline-success w-100 py-2 btn-credit"
                                                        for="credit">
                                                        <i class="ti ti-circle-plus me-1"></i> <?php echo e(__('Credit')); ?>

                                                    </label>
                                                </div>
                                                <div class="col-6">
                                                    <input type="radio" class="btn-check" name="type"
                                                        id="debit" value="debit" autocomplete="off" required>
                                                    <label class="btn btn-outline-danger w-100 py-2 btn-debit"
                                                        for="debit">
                                                        <i class="ti ti-circle-minus me-1"></i> <?php echo e(__('Debit')); ?>

                                                    </label>
                                                </div>
                                            </div>
                                            <span class="type-error text-danger text-error"></span>
                                        </div>



                                        <!-- Maturity Time (Hidden by default) -->
                                        <div class="mb-4" id="maturity-time-group" style="display: none;">
                                            <label class="form-label" for="maturity"><?php echo e(__('Maturity Time')); ?></label>
                                            <input type="datetime-local" name="maturity" class="form-control"
                                                id="trans_maturity">
                                            <span class="maturity-error text-danger text-error"></span>
                                        </div>
                                        
                                        <!-- Payment Method (Visible only if Debit is selected) -->
                                        <div class="mb-4" id="payment-method-group" style="display: none;">
                                            <label class="form-label" for="payment_method"><?php echo e(__('Payment Method')); ?></label>
                                            <select name="payment_method" class="form-select" id="trans_payment_method">
                                                <option value="manual" selected><?php echo e(__('Manual (Cash / Bank Transfer)')); ?></option>
                                                <option value="hyperpay"><?php echo e(__('HyperPay Payout')); ?></option>
                                            </select>
                                            <span class="payment_method-error text-danger text-error"></span>
                                        </div>

                                        <!-- Team Bank Details (Shown only for HyperPay) -->
                                        <div id="manual-hyperpay-bank-details" class="alert alert-info mt-3" style="display: none;">
                                            <h6 class="alert-heading fw-bold mb-2"><i class="ti ti-building-bank me-1"></i><?php echo e(__('Team Bank Details')); ?></h6>
                                            <div class="row small">
                                                <div class="col-md-6 mb-1"><strong><?php echo e(__('Beneficiary')); ?>:</strong> <span id="team-info-beneficiary"><?php echo e($data->team->beneficiary_name ?? 'N/A'); ?></span></div>
                                                <div class="col-md-6 mb-1"><strong><?php echo e(__('Bank')); ?>:</strong> <span id="team-info-bank"><?php echo e($data->team->bank_name ?? 'N/A'); ?></span></div>
                                                <div class="col-md-12 mb-1"><strong><?php echo e(__('IBAN')); ?>:</strong> <span id="team-info-iban" class="font-monospace"><?php echo e($data->team->iban_number ?? 'N/A'); ?></span></div>
                                                <div class="col-md-6"><strong><?php echo e(__('BIC/SWIFT')); ?>:</strong> <span id="team-info-bic"><?php echo e($data->team->bic_code ?? 'N/A'); ?></span></div>
                                            </div>
                                            <?php if(!$data->team->iban_number || !$data->team->bic_code || !$data->team->beneficiary_name): ?>
                                            <div class="text-danger mt-2 fw-bold">
                                                <i class="ti ti-alert-triangle me-1"></i><?php echo e(__('Incomplete bank details! Payout may fail.')); ?>

                                            </div>
                                            <?php endif; ?>

                                            <div class="mt-3 payout-purpose-group">
                                                <label class="form-label fw-bold" for="team_payout_purpose">
                                                    <i class="ti ti-category me-1"></i><?php echo e(__('الغرض من التحويل (Purpose Code)')); ?>

                                                </label>
                                                <select name="purpose" id="team_payout_purpose" class="form-select payout-purpose-select" onchange="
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
                                                        <optgroup label="رموز البنك الأهلي السعودي المعتمدة (SNB Purpose Codes - الموصى بها)">
                                                            <option value="BA" selected>BA - رواتب ومستحقات عاملين (Payroll - المعتمد للرواتب)</option>
                                                            <option value="BC">BC - مصاريف تشغيلية (Operating Expenses)</option>
                                                            <option value="BD">BD - حوافز وبدلات (Incentives and Allowances)</option>
                                                            <option value="BB">BB - شراء بضائع وخدمات (Buying Goods)</option>
                                                            <option value="BF">BF - تسوية مطالبات (Claims)</option>
                                                            <option value="BE">BE - توزيع أرباح (Dividends)</option>
                                                        </optgroup>
                                                        <optgroup label="رموز مؤسسة النقد القياسية (SAMA / ISO 20022)">
                                                            <option value="SALA">SALA - رواتب ومسيرات (Salary / Payroll)</option>
                                                            <option value="COMM">COMM - عمولات وأتعاب (Commission)</option>
                                                            <option value="OTHR">OTHR - مدفوعات أخرى (Other Payments)</option>
                                                            <option value="GDSV">GDSV - سلع وخدمات (Goods & Services)</option>
                                                            <option value="SUPP">SUPP - مستحقات موردين وشركاء (Supplier Payment)</option>
                                                            <option value="BONU">BONU - مكافآت وبدلات (Bonus)</option>
                                                            <option value="DIVI">DIVI - توزيعات أرباح (Dividends)</option>
                                                            <option value="INVS">INVS - عوائد استثمارية (Investment)</option>
                                                        </optgroup>
                                                        <optgroup label="الرموز الرقمية (HyperSplits Sandbox)">
                                                            <option value="10">10 - تحويل رواتب ومستحقات (Salary Transfer)</option>
                                                            <option value="11">11 - تسوية عامة (Settlement / Payout)</option>
                                                        </optgroup>
                                                        <option value="custom">✏️ إدخال رمز مخصص يدوي (Custom Code)...</option>
                                                    </select>
                                                    <div class="custom-purpose-box mt-2" style="display: none;">
                                                        <input type="text" class="form-control custom-purpose-text" placeholder="اكتب رمز الغرض المطلوب من البنك (مثال: BA أو SALA أو BC)">
                                                    </div>
                                                <small class="text-muted d-block mt-1">اختر الرمز المعتمد في بوابة هايبرباي الخاصة بحسابكم (الافتراضي: 11 أو SALA أو 10)</small>
                                            </div>
                                        </div>

                                        <!-- Description -->
                                        <div class="mb-4">
                                            <label class="form-label" for="description">* <?php echo e(__('Description')); ?></label>
                                            <textarea name="description" class="form-control" id="trans_description" rows="3"
                                                placeholder="<?php echo e(__('Optional notes...')); ?>"></textarea>
                                            <span class="description-error text-danger text-error"></span>
                                        </div>
                                        <div class="mb-6" id="file-upload-section">
                                            <div class="form-group mb-3">
                                                <label for="image" class="form-label">
                                                    <i class="fas fa-file-upload me-1"></i>
                                                    <?php echo e(__('Upload File')); ?>

                                                </label>
                                                <input type="file" name="image" class="form-control" id="image"
                                                    accept=".jpeg,.jpg,.png,.webp,.pdf,.doc,.docx,.txt,.csv">
                                                <div class="form-text text-muted mt-1">
                                                    <small>
                                                        <i class="fas fa-info-circle me-1"></i>
                                                        <?php echo e(__('Supported formats: Images (JPEG, PNG, WebP), Documents (PDF). Max size: 10MB')); ?>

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
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal"><?php echo e(__('Close')); ?></button>
                        <button type="submit" class="btn btn-primary me-3 data-submit"><?php echo e(__('Submit')); ?></button>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imageModalLabel"><?php echo e(__('View the File')); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                        aria-label="<?php echo e(__('close')); ?>"></button>
                </div>
                <div class="modal-body text-center" id="modalContent">
                    <img id="modalImage" src="" class="img-fluid rounded shadow" alt="<?php echo e(__('image')); ?>" />
                </div>
            </div>
        </div>
    </div>

    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('generate_payment_request')): ?>
        <!-- Team Payment Request Modal -->
        <div class="modal fade" id="teamPaymentRequestModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-xl" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><?php echo e(__('Payment Request from Team Wallet: ')); ?> <span
                                id="teamPaymentRequestWalletId" class="bg-info text-white rounded p-1 px-2"></span></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <!-- Team Wallet Information Section -->
                            <div class="col-md-6">
                                <div class="card h-100">
                                    <div class="card-header">
                                        <h6 class="card-title mb-0"><?php echo e(__('Team Wallet Information')); ?></h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold"><?php echo e(__('Team Wallet ID')); ?>:</label>
                                            <span id="teamWalletInfoId" class="text-primary fw-bold"></span>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold"><?php echo e(__('Team Wallet Balance')); ?>:</label>
                                            <span id="teamWalletInfoAmount" class="text-success fw-bold"></span>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold"><?php echo e(__('Team Name')); ?>:</label>
                                            <span id="teamWalletInfoName"></span>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold"><?php echo e(__('Team Leader')); ?>:</label>
                                            <span id="teamWalletInfoLeader" class="text-muted"></span>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold"><?php echo e(__('Leader Email')); ?>:</label>
                                            <span id="teamWalletInfoLeaderEmail" class="text-muted"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Request Form Section -->
                            <div class="col-md-6">
                                <div class="card h-100">
                                    <div class="card-header">
                                        <h6 class="card-title mb-0"><?php echo e(__('Payment Request Form')); ?></h6>
                                    </div>
                                    <div class="card-body">
                                        <form id="teamPaymentRequestForm">
                                            <input type="hidden" id="teamPaymentRequestWalletIdInput" name="team_wallet_id">

                                            <div class="mb-3">
                                                <label class="form-label" for="teamRequestedAmount">*
                                                    <?php echo e(__('Requested Amount')); ?></label>
                                                <div class="input-group">
                                                    <input type="number" step="0.01" class="form-control"
                                                        id="teamRequestedAmount" name="requested_amount" required>
                                                    <span class="input-group-text"><?php echo e(__('SAR')); ?></span>
                                                </div>
                                                <div class="form-text">
                                                    <small class="text-muted"><?php echo e(__('Available amount')); ?>: <span
                                                            id="teamMaxAmount" class="text-primary fw-bold"></span>
                                                        (<?php echo e(__('You can enter a larger amount')); ?>)</small>
                                                </div>
                                                <span class="team_requested_amount-error text-error"></span>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label" for="teamPaymentMethod">*
                                                    <?php echo e(__('Payment Method')); ?></label>
                                                <select name="payment_method" id="teamPaymentMethod" class="form-select"
                                                    required>
                                                    <option value=""><?php echo e(__('Select Payment Method')); ?></option>
                                                    <option value="bank_transfer"><?php echo e(__('Bank Transfer')); ?></option>
                                                    <option value="hyperpay"><?php echo e(__('HyperPay Payout')); ?></option>
                                                    <option value="other"><?php echo e(__('Other Method')); ?></option>
                                                </select>
                                                <span class="team_payment_method-error text-error"></span>
                                            </div>

                                            <!-- Bank Transfer Fields -->
                                            <div id="teamBankTransferFields" style="display: none;">
                                                <div class="mb-3">
                                                    <label class="form-label" for="teamBankName"><?php echo e(__('Bank Name')); ?>

                                                        (<?php echo e(__('Optional')); ?>)</label>

                                                    <select name="bank_name" id="teamBankName" class="form-select">
                                                        <option value=""><?php echo e(__('Select Bank')); ?></option>
                                                        <option value="البنك الأهلي السعودي">البنك الأهلي السعودي
                                                        </option>
                                                        <option value="بنك الراجحي">بنك الراجحي</option>
                                                        <option value="بنك الرياض">بنك الرياض</option>
                                                        <option value="البنك السعودي للاستثمار">البنك السعودي
                                                            للاستثمار</option>
                                                        <option value="البنك السعودي الفرنسي">البنك السعودي
                                                            الفرنسي</option>
                                                        <option value="البنك السعودي البريطاني">البنك السعودي
                                                            البريطاني (ساب)</option>
                                                        <option value="بنك العربي الوطني">بنك العربي الوطني
                                                        </option>
                                                        <option value="بنك سامبا">بنك سامبا</option>
                                                        <option value="البنك الأول">البنك الأول</option>
                                                        <option value="بنك الجزيرة">بنك الجزيرة</option>
                                                        <option value="بنك الإنماء">بنك الإنماء</option>
                                                        <option value="البنك العربي">البنك العربي</option>
                                                        <option value="other"><?php echo e(__('Other')); ?></option>
                                                    </select>
                                                    <input type="text" class="form-control mt-2" id="teamCustomBankName"
                                                        name="custom_bank_name" placeholder="<?php echo e(__('Enter bank name')); ?>"
                                                        style="display: none;">
                                                    <span class="team_bank_name-error text-danger text-error"></span>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label" for="teamAccountNumber">
                                                        <?php echo e(__('Account Number')); ?> (<?php echo e(__('Optional')); ?>)</label>
                                                    <input type="text" class="form-control" id="teamAccountNumber"
                                                        name="account_number" placeholder="1234567890" minlength="8">
                                                    <span class="team_account_number-error text-danger text-error"></span>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label" for="teamIbanNumber">
                                                        <?php echo e(__('IBAN Number')); ?> (<?php echo e(__('Optional')); ?>)</label>
                                                    <input type="text" class="form-control" id="teamIbanNumber"
                                                        name="iban_number" placeholder="SA12 3456 7890 1234 5678 90"
                                                        maxlength="29">
                                                    <div class="form-text">
                                                        <small class="text-muted"><?php echo e(__('Format: SA + 22 digits')); ?></small>
                                                    </div>
                                                    <span class="team_iban_number-error text-danger text-error"></span>
                                                </div>
                                            </div>

                                            <!-- HyperPay Details Section -->
                                            <div id="teamHyperPayDetails" class="mt-3 p-3 border rounded bg-light" style="display: none;">
                                                <h6 class="mb-3"><i class="ti ti-credit-card me-2"></i><?php echo e(__('HyperPay Payout Details')); ?></h6>
                                                <div class="row">
                                                    <div class="col-12 mb-2">
                                                        <small class="text-muted d-block"><?php echo e(__('Beneficiary Name')); ?></small>
                                                        <span id="hp-beneficiary-name" class="fw-bold">-</span>
                                                    </div>
                                                    <div class="col-6 mb-2">
                                                        <small class="text-muted d-block"><?php echo e(__('Bank Name')); ?></small>
                                                        <span id="hp-bank-name" class="fw-bold">-</span>
                                                    </div>
                                                    <div class="col-6 mb-2">
                                                        <small class="text-muted d-block"><?php echo e(__('IBAN')); ?></small>
                                                        <span id="hp-iban" class="fw-bold">-</span>
                                                    </div>
                                                    <div class="col-6 mb-2">
                                                        <small class="text-muted d-block"><?php echo e(__('BIC / SWIFT')); ?></small>
                                                        <span id="hp-bic" class="fw-bold">-</span>
                                                    </div>
                                                    <div class="col-6 mb-2">
                                                        <small class="text-muted d-block"><?php echo e(__('City')); ?></small>
                                                        <span id="hp-city" class="fw-bold">-</span>
                                                    </div>
                                                </div>
                                                <div class="alert alert-info d-flex align-items-center mt-2 mb-0" role="alert">
                                                    <span class="alert-icon text-info me-2">
                                                      <i class="ti ti-info-circle ti-xs"></i>
                                                    </span>
                                                    <small><?php echo e(__('Payout will be processed using these team bank details.')); ?></small>
                                                </div>
                                            </div>

                                            <!-- Other Payment Method Field -->
                                            <div id="teamOtherPaymentField" style="display: none;">
                                                <div class="mb-3">
                                                    <label class="form-label" for="teamOtherPaymentMethod">*
                                                        <?php echo e(__('Payment Method Details')); ?></label>
                                                    <textarea class="form-control" id="teamOtherPaymentMethod" name="other_payment_method" rows="3"
                                                        placeholder="<?php echo e(__('مثال: عهدة إلى الأخ فلان يسلمها إلى قائد الفريق محمد فلان')); ?>"></textarea>
                                                    <span class="team_other_payment_method-error text-error"></span>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label" for="teamNotes"><?php echo e(__('Notes')); ?></label>
                                                <textarea type="text" class="form-control" id="teamNotes" name="notes" placeholder="Notes" maxlength="1000"></textarea>
                                                <span class="notes-error text-danger text-error"></span>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label" for="teamSelectedTasks"><?php echo e(__('Related Tasks')); ?>

                                                    (<?php echo e(__('Optional')); ?>)</label>
                                                <select class="form-select" id="teamSelectedTasks" name="selected_tasks[]"
                                                    multiple>
                                                    <!-- سيتم تحميل المهام ديناميكياً -->
                                                </select>
                                                <div class="form-text">
                                                    <small
                                                        class="text-muted"><?php echo e(__('Select tasks related to this payment request')); ?></small>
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
                            data-bs-dismiss="modal"><?php echo e(__('Close')); ?></button>
                        <button type="button" class="btn btn-primary"
                            id="generateTeamPaymentRequest"><?php echo e(__('Generate Payment Request')); ?></button>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>




    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('view_payment_requests_logs')): ?>
        <!-- Team Payment Request Logs Section -->
        <div class="card mt-4">
            <div class="card-header py-4 px-3 border-bottom">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-1">
                            <i class="ti ti-file-text me-2 text-primary"></i>
                            <?php echo e(__('Payment Request Logs')); ?>

                        </h5>
                        <p class="text-muted mb-0"><?php echo e(__('History of printed payment requests')); ?></p>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="loadTeamPaymentRequestLogs()">
                            <i class="ti ti-refresh me-1"></i><?php echo e(__('Refresh')); ?>

                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div id="teamPaymentLogsContainer">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden"><?php echo e(__('Loading...')); ?></span>
                        </div>
                        <p class="mt-2 text-muted"><?php echo e(__('Loading payment request logs...')); ?></p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>



<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/admin/teams/wallets/index.blade.php ENDPATH**/ ?>