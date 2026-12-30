<?php $__env->startSection('title', __('Comprehensive Tasks Report')); ?>

<?php $__env->startSection('vendor-style'); ?>
    <?php echo app('Illuminate\Foundation\Vite')([
        'resources/assets/vendor/libs/select2/select2.scss',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss',
        'resources/assets/vendor/libs/flatpickr/flatpickr.scss'
    ]); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('vendor-script'); ?>
    <?php echo app('Illuminate\Foundation\Vite')([
        'resources/assets/vendor/libs/select2/select2.js',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.js',
        'resources/assets/vendor/libs/flatpickr/flatpickr.js'
    ]); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-style'); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css']); ?>
    <style>
        .preset-badge {
            cursor: pointer;
            transition: all 0.2s;
            user-select: none;
        }
        .preset-badge:hover {
            transform: scale(1.05);
        }
        .preset-badge.active {
            box-shadow: 0 2px 6px rgba(115, 103, 240, 0.4);
        }
    </style>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <!-- Breadcrumb & Header (matching Payouts Report) -->
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between py-3">
            <div class="d-flex align-items-center mb-2 mb-md-0">
                <div class="avatar avatar-md me-3 bg-label-primary rounded p-2">
                    <i class="ti ti-report-analytics fs-2"></i>
                </div>
                <div>
                    <h5 class="card-title mb-1 text-primary fw-bold"><?php echo e(__('Comprehensive Tasks Report')); ?></h5>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb breadcrumb-style1 mb-0 py-0">
                            <li class="breadcrumb-item">
                                <a href="<?php echo e(url('admin')); ?>"><?php echo e(__('Dashboard')); ?></a>
                            </li>
                            <li class="breadcrumb-item">
                                <a href="<?php echo e(route('admin.reports.index')); ?>"><?php echo e(__('Platform Reports')); ?></a>
                            </li>
                            <li class="breadcrumb-item active text-muted"><?php echo e(__('Comprehensive Tasks Report')); ?></li>
                        </ol>
                    </nav>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="<?php echo e(route('admin.reports.index')); ?>" class="btn btn-label-secondary">
                    <i class="ti ti-arrow-left me-1"></i> <?php echo e(__('Back to Reports')); ?>

                </a>
            </div>
        </div>
    </div>

    <!-- Filter Form Card -->
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-header border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h6 class="card-title mb-0 d-flex align-items-center fw-bold">
                <i class="ti ti-filter me-2 text-primary"></i>
                <?php echo e(__('Report Filters and Criteria')); ?>

            </h6>
            <!-- Quick Date Presets -->
            <div class="d-flex gap-1 flex-wrap">
                <span class="badge bg-label-primary preset-badge" data-range="today"><?php echo e(__('Today')); ?></span>
                <span class="badge bg-label-info preset-badge" data-range="week"><?php echo e(__('This Week')); ?></span>
                <span class="badge bg-label-success preset-badge" data-range="month"><?php echo e(__('This Month')); ?></span>
                <span class="badge bg-label-warning preset-badge" data-range="year"><?php echo e(__('This Year')); ?></span>
                <span class="badge bg-label-secondary preset-badge" data-range="clear"><?php echo e(__('Clear')); ?></span>
            </div>
        </div>
        <div class="card-body pt-4">
            <form id="ctrFilterForm">
                <?php echo csrf_field(); ?>
                <div class="row g-3">
                    <!-- Date From (flatpickr matching Payouts Report) -->
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold" for="date_from"><?php echo e(__('From Date')); ?></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="ti ti-calendar"></i></span>
                            <input type="text" class="form-control flatpickr-date" id="date_from" name="date_from" placeholder="YYYY-MM-DD" autocomplete="off" />
                        </div>
                    </div>

                    <!-- Date To (flatpickr matching Payouts Report) -->
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold" for="date_to"><?php echo e(__('To Date')); ?></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="ti ti-calendar"></i></span>
                            <input type="text" class="form-control flatpickr-date" id="date_to" name="date_to" placeholder="YYYY-MM-DD" autocomplete="off" />
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold"><?php echo e(__('Funding Status')); ?></label>
                        <select name="funding_status" class="form-select">
                            <option value="all"><?php echo e(__('All (Funded & Not Funded)')); ?></option>
                            <option value="funded"><?php echo e(__('Funded Only')); ?></option>
                            <option value="not_funded"><?php echo e(__('Not Funded Only')); ?></option>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold"><?php echo e(__('Previously Invoiced? (History)')); ?></label>
                        <select name="was_invoiced" class="form-select">
                            <option value="all"><?php echo e(__('All Statuses')); ?></option>
                            <option value="yes"><?php echo e(__('Yes — Recorded as invoiced before')); ?></option>
                            <option value="no"><?php echo e(__('No — Never invoiced')); ?></option>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold"><?php echo e(__('Closure Status')); ?></label>
                        <select name="closed_status" class="form-select">
                            <option value="all"><?php echo e(__('All (Closed & Open)')); ?></option>
                            <option value="closed"><?php echo e(__('Closed Only')); ?></option>
                            <option value="open"><?php echo e(__('Open Only')); ?></option>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold"><?php echo e(__('Payment Status')); ?></label>
                        <select name="payment_status" class="form-select">
                            <option value="all"><?php echo e(__('All Statuses')); ?></option>
                            <?php $__currentLoopData = $paymentStatuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $lbl): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($k); ?>"><?php echo e($lbl); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold"><?php echo e(__('Attachments')); ?></label>
                        <select name="has_attachments" class="form-select">
                            <option value="all"><?php echo e(__('All Statuses')); ?></option>
                            <option value="yes"><?php echo e(__('With Attachments')); ?></option>
                            <option value="no"><?php echo e(__('Without Attachments')); ?></option>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold"><?php echo e(__('Search (Task ID / Delivery No)')); ?></label>
                        <input type="text" name="search" class="form-control" placeholder="<?php echo e(__('Example: 4226')); ?>">
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold"><?php echo e(__('Current Task Status (Multiple)')); ?></label>
                        <select name="statuses[]" id="ctr_statuses" class="form-select ctr-select2" multiple="multiple" data-placeholder="<?php echo e(__('Select one or more statuses...')); ?>">
                            <?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $lbl): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($k); ?>"><?php echo e($lbl); ?> (<?php echo e($k); ?>)</option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold"><?php echo e(__('Customer')); ?></label>
                        <select name="customer_id" class="form-select ctr-select2">
                            <option value="all"><?php echo e(__('All Customers')); ?></option>
                            <?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($c->id); ?>"><?php echo e($c->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold"><?php echo e(__('Driver')); ?></label>
                        <select name="driver_id" class="form-select ctr-select2">
                            <option value="all"><?php echo e(__('All Drivers')); ?></option>
                            <?php $__currentLoopData = $drivers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($d->id); ?>"><?php echo e($d->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold"><?php echo e(__('Investor')); ?></label>
                        <select name="investor_id" class="form-select ctr-select2">
                            <option value="all"><?php echo e(__('All Investors')); ?></option>
                            <?php $__currentLoopData = $investors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $inv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($inv->id); ?>"><?php echo e($inv->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-end gap-2 mt-4 pt-3 border-top">
                    <button type="button" id="btnCtrReset" class="btn btn-outline-secondary">
                        <i class="ti ti-refresh me-1"></i> <?php echo e(__('Reset')); ?>

                    </button>
                    <button type="submit" id="btnCtrPreview" class="btn btn-primary">
                        <i class="ti ti-search me-1"></i> <?php echo e(__('Show Report')); ?>

                    </button>
                    <button type="button" id="btnCtrExportExcel" class="btn btn-success">
                        <i class="ti ti-file-spreadsheet me-1"></i> <?php echo e(__('Export to Excel')); ?>

                    </button>
                </div>
            </form>
        </div>
    </div>

    
    <div class="row g-3 mb-4" id="ctrSummaryRow">
        <div class="col-md-2 col-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-3 text-center">
                    <small class="text-muted d-block"><?php echo e(__('Total Tasks')); ?></small>
                    <h4 class="mb-0 fw-bold text-primary" id="kpi_total_tasks">0</h4>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-3 text-center">
                    <small class="text-muted d-block"><?php echo e(__('Funded Tasks')); ?></small>
                    <h4 class="mb-0 fw-bold text-success" id="kpi_funded_count">0</h4>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-3 text-center">
                    <small class="text-muted d-block"><?php echo e(__('Not Funded')); ?></small>
                    <h4 class="mb-0 fw-bold text-warning" id="kpi_not_funded_count">0</h4>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-3 text-center">
                    <small class="text-muted d-block"><?php echo e(__('Previously Invoiced')); ?></small>
                    <h4 class="mb-0 fw-bold text-info" id="kpi_invoiced_count">0</h4>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-3 text-center">
                    <small class="text-muted d-block"><?php echo e(__('Closed Tasks')); ?></small>
                    <h4 class="mb-0 fw-bold text-dark" id="kpi_closed_count">0</h4>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-3 text-center">
                    <small class="text-muted d-block"><?php echo e(__('Total Price')); ?></small>
                    <h5 class="mb-0 fw-bold text-primary" id="kpi_total_price">0.00</h5>
                </div>
            </div>
        </div>
    </div>

    
    <div class="card border-0 shadow-sm">
        <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="mb-0 fw-bold"><?php echo e(__('Report Results')); ?></h6>
            <div class="d-flex align-items-center gap-2 small text-muted">
                <span id="ctr_pagination_info"></span>
                <select id="ctr_per_page" class="form-select form-select-sm" style="width: auto;">
                    <option value="25" selected>25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><?php echo e(__('Task #')); ?></th>
                        <th><?php echo e(__('Date')); ?></th>
                        <th><?php echo e(__('Current Status')); ?></th>
                        <th><?php echo e(__('Customer / Driver')); ?></th>
                        <th><?php echo e(__('Funding / Investor')); ?></th>
                        <th><?php echo e(__('Invoicing (History)')); ?></th>
                        <th><?php echo e(__('Closure & Delivery No')); ?></th>
                        <th><?php echo e(__('Payment Status')); ?></th>
                        <th><?php echo e(__('Price / Commission')); ?></th>
                        <th><?php echo e(__('Attachments')); ?></th>
                    </tr>
                </thead>
                <tbody id="ctr_tbody">
                    <tr><td colspan="10" class="text-center py-4 text-muted"><?php echo e(__('Click Show Report or loading...')); ?></td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white border-top py-2 d-flex justify-content-end">
            <ul class="pagination pagination-sm mb-0" id="ctr_pagination"></ul>
        </div>
    </div>

    
    <div class="modal fade" id="ctrAttachmentsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content bg-white border-0 shadow-lg">
                <div class="modal-header bg-white border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="ti ti-paperclip fs-3 text-primary"></i>
                        <div>
                            <h5 class="modal-title mb-0 fw-bold" id="ctrAttModalTitle"><?php echo e(__('Task Attachments')); ?></h5>
                            <small class="text-muted" id="ctrAttModalSubtitle"></small>
                        </div>
                    </div>
                    <button type="button" class="btn-close bg-white" data-bs-dismiss="modal" aria-label="<?php echo e(__('Close')); ?>"></button>
                </div>
                <div class="modal-body bg-white p-3">
                    <div class="row g-3">
                        <div class="col-md-4 col-lg-3">
                            <div class="border rounded bg-white p-2" style="max-height: 520px; overflow-y: auto;">
                                <div class="small fw-bold text-muted mb-2 px-1">
                                    <?php echo e(__('Attachments List')); ?> (<span id="ctrAttCount">0</span>)
                                </div>
                                <div class="list-group list-group-flush" id="ctrAttList"></div>
                            </div>
                        </div>
                        <div class="col-md-8 col-lg-9">
                            <div class="border rounded bg-white d-flex flex-column" style="min-height: 460px; max-height: 520px;">
                                <div class="d-flex align-items-center justify-content-between gap-2 px-3 py-2 border-bottom flex-wrap">
                                    <div class="text-truncate" style="max-width: 60%;">
                                        <span class="fw-semibold small" id="ctrAttActiveName">—</span>
                                        <span class="badge bg-label-info ms-1" id="ctrAttActiveType"></span>
                                    </div>
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-secondary bg-white" id="ctrAttPrevBtn" title="<?php echo e(__('Previous')); ?>">
                                            <i class="ti ti-chevron-right"></i>
                                        </button>
                                        <span class="small text-muted px-1" id="ctrAttIndexLabel">0 / 0</span>
                                        <button type="button" class="btn btn-sm btn-outline-secondary bg-white" id="ctrAttNextBtn" title="<?php echo e(__('Next')); ?>">
                                            <i class="ti ti-chevron-left"></i>
                                        </button>
                                        <a href="#" download class="btn btn-sm btn-primary ms-2" id="ctrAttDownloadBtn">
                                            <i class="ti ti-download me-1"></i> <?php echo e(__('Download')); ?>

                                        </a>
                                    </div>
                                </div>
                                <div class="flex-grow-1 d-flex align-items-center justify-content-center p-2 overflow-auto" id="ctrAttPreviewArea" style="min-height: 390px;">
                                    <span class="text-muted small"><?php echo e(__('Select an attachment to preview')); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-2">
                    <button type="button" class="btn btn-outline-secondary bg-white btn-sm" data-bs-dismiss="modal"><?php echo e(__('Close')); ?></button>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const previewUrl = "<?php echo e(route('admin.reports.comprehensive-tasks.preview')); ?>";
    const exportUrl  = "<?php echo e(route('admin.reports.comprehensive-tasks.export')); ?>";
    const csrfToken  = "<?php echo e(csrf_token()); ?>";

    const t = {
        loading: <?php echo json_encode(__('Loading data...'), 15, 512) ?>,
        noData: <?php echo json_encode(__('No tasks match the selected filters.'), 15, 512) ?>,
        funded: <?php echo json_encode(__('Funded'), 15, 512) ?>,
        notFunded: <?php echo json_encode(__('Not Funded Badge'), 15, 512) ?>,
        yes: <?php echo json_encode(__('Yes'), 15, 512) ?>,
        no: <?php echo json_encode(__('No'), 15, 512) ?>,
        closed: <?php echo json_encode(__('Closed'), 15, 512) ?>,
        open: <?php echo json_encode(__('Open'), 15, 512) ?>,
        commission: <?php echo json_encode(__('Commission'), 15, 512) ?>,
        sar: <?php echo json_encode(__('SAR'), 15, 512) ?>,
        view: <?php echo json_encode(__('View'), 15, 512) ?>,
        prev: <?php echo json_encode(__('Previous'), 15, 512) ?>,
        next: <?php echo json_encode(__('Next'), 15, 512) ?>,
        taskAttachments: <?php echo json_encode(__('Task Attachments'), 15, 512) ?>,
        deliveryNo: <?php echo json_encode(__('Delivery No'), 15, 512) ?>,
        downloadFile: <?php echo json_encode(__('Download File'), 15, 512) ?>,
        exporting: <?php echo json_encode(__('Exporting...'), 15, 512) ?>,
        exportError: <?php echo json_encode(__('Failed to export Excel file'), 15, 512) ?>,
        loadError: <?php echo json_encode(__('Failed to load report'), 15, 512) ?>,
        errorTitle: <?php echo json_encode(__('Error'), 15, 512) ?>,
        showingTpl: <?php echo json_encode(__('Showing :from to :to of :total tasks'), 15, 512) ?>,
    };

    if ($.fn.select2) {
        $('.ctr-select2').select2({ width: '100%' });
    }

    // Flatpickr date pickers (matching Payouts Report)
    let fpFrom = null, fpTo = null;
    if (typeof flatpickr !== 'undefined') {
        fpFrom = flatpickr('#date_from', { dateFormat: 'Y-m-d', allowInput: true });
        fpTo   = flatpickr('#date_to',   { dateFormat: 'Y-m-d', allowInput: true });
    }

    function fmtDate(d) {
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    }

    $('.preset-badge').on('click', function () {
        $('.preset-badge').removeClass('active');
        $(this).addClass('active');
        const range = $(this).data('range');
        const now = new Date();
        let from = '', to = '';

        if (range === 'today') {
            from = to = fmtDate(now);
        } else if (range === 'week') {
            const first = new Date(now);
            first.setDate(now.getDate() - now.getDay());
            from = fmtDate(first);
            to = fmtDate(now);
        } else if (range === 'month') {
            from = fmtDate(new Date(now.getFullYear(), now.getMonth(), 1));
            to = fmtDate(now);
        } else if (range === 'year') {
            from = fmtDate(new Date(now.getFullYear(), 0, 1));
            to = fmtDate(now);
        }

        if (fpFrom) fpFrom.setDate(from || null, false);
        else $('#date_from').val(from);
        if (fpTo) fpTo.setDate(to || null, false);
        else $('#date_to').val(to);

        loadReport(1);
    });

    function esc(s) {
        return $('<div>').text(s == null ? '' : String(s)).html();
    }

    function fmtNum(n) {
        return Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function getFormData(page = 1) {
        const fd = new FormData(document.getElementById('ctrFilterForm'));
        fd.append('page', String(page));
        fd.append('per_page', $('#ctr_per_page').val() || '25');
        return fd;
    }

    function renderSummary(s) {
        if (!s) return;
        $('#kpi_total_tasks').text(s.total_tasks);
        $('#kpi_funded_count').text(s.funded_count);
        $('#kpi_not_funded_count').text(s.not_funded_count);
        $('#kpi_invoiced_count').text(s.invoiced_history_count);
        $('#kpi_closed_count').text(s.closed_count);
        $('#kpi_total_price').text(fmtNum(s.total_price));
    }

    let ctrRowAttachmentsMap = {};
    let ctrCurrentAtts = [];
    let ctrCurrentAttIdx = 0;

    function getFileKind(url, name) {
        const s = ((url || '') + ' ' + (name || '')).toLowerCase();
        if (/\.(jpg|jpeg|png|webp|gif|bmp|heic)(\?|$|\s)/.test(s)) return 'image';
        if (/\.pdf(\?|$|\s)/.test(s)) return 'pdf';
        return 'other';
    }

    function renderActiveAttachment(idx) {
        if (!ctrCurrentAtts.length) return;
        if (idx < 0) idx = ctrCurrentAtts.length - 1;
        if (idx >= ctrCurrentAtts.length) idx = 0;
        ctrCurrentAttIdx = idx;

        const att = ctrCurrentAtts[idx];
        const kind = getFileKind(att.url, att.name);

        $('#ctrAttActiveName').text(att.name || '');
        $('#ctrAttActiveType').text(att.action_type || '');
        $('#ctrAttIndexLabel').text(`${idx + 1} / ${ctrCurrentAtts.length}`);
        $('#ctrAttDownloadBtn').attr('href', att.url).attr('download', att.name || 'attachment');
        $('#ctrAttPrevBtn, #ctrAttNextBtn').prop('disabled', ctrCurrentAtts.length <= 1);

        $('#ctrAttList .ctr-att-item').removeClass('active');
        $(`#ctrAttList .ctr-att-item[data-idx="${idx}"]`).addClass('active');

        const $area = $('#ctrAttPreviewArea');
        if (kind === 'image') {
            $area.html(`<img src="${esc(att.url)}" alt="${esc(att.name)}" class="img-fluid rounded border" style="max-height: 430px; object-fit: contain;">`);
        } else if (kind === 'pdf') {
            $area.html(`<iframe src="${esc(att.url)}" class="w-100 border rounded" style="height: 430px;"></iframe>`);
        } else {
            $area.html(`
                <div class="text-center p-4">
                    <i class="ti ti-file-description text-primary" style="font-size: 56px;"></i>
                    <div class="fw-semibold mt-2">${esc(att.name)}</div>
                    <div class="text-muted small mb-3">${esc(att.description || '')}</div>
                    <a href="${esc(att.url)}" download class="btn btn-primary btn-sm">
                        <i class="ti ti-download me-1"></i> ${esc(t.downloadFile)}
                    </a>
                </div>
            `);
        }
    }

    $(document).on('click', '.ctr-open-atts-btn', function () {
        const taskId = $(this).data('task-id');
        const info = ctrRowAttachmentsMap[taskId];
        if (!info || !info.attachments || !info.attachments.length) return;

        ctrCurrentAtts = info.attachments;
        $('#ctrAttModalTitle').text(`${t.taskAttachments} #${taskId}`);
        $('#ctrAttModalSubtitle').text(`${info.customer_name || ''} ${info.delivery_number && info.delivery_number !== '—' ? '| ' + t.deliveryNo + ': ' + info.delivery_number : ''}`);
        $('#ctrAttCount').text(ctrCurrentAtts.length);

        let listHtml = '';
        ctrCurrentAtts.forEach((a, i) => {
            const kind = getFileKind(a.url, a.name);
            const icon = kind === 'image' ? 'ti-photo' : (kind === 'pdf' ? 'ti-file-type-pdf' : 'ti-file');
            listHtml += `
                <button type="button" class="list-group-item list-group-item-action ctr-att-item py-2 px-2 text-start" data-idx="${i}">
                    <div class="d-flex align-items-start gap-2">
                        <i class="ti ${icon} fs-5 mt-1"></i>
                        <div class="overflow-hidden flex-grow-1">
                            <div class="small fw-semibold text-truncate">${esc(a.name)}</div>
                            <div class="small opacity-75">${esc(a.action_type || '')}${a.date ? ' • ' + esc(a.date) : ''}</div>
                        </div>
                    </div>
                </button>
            `;
        });
        $('#ctrAttList').html(listHtml);
        renderActiveAttachment(0);
        $('#ctrAttachmentsModal').modal('show');
    });

    $(document).on('click', '.ctr-att-item', function () {
        renderActiveAttachment(parseInt($(this).data('idx'), 10));
    });
    $('#ctrAttPrevBtn').on('click', () => renderActiveAttachment(ctrCurrentAttIdx - 1));
    $('#ctrAttNextBtn').on('click', () => renderActiveAttachment(ctrCurrentAttIdx + 1));

    function renderRows(rows) {
        ctrRowAttachmentsMap = {};
        if (!rows || !rows.length) {
            $('#ctr_tbody').html(`<tr><td colspan="10" class="text-center py-4 text-muted">${esc(t.noData)}</td></tr>`);
            return;
        }
        let html = '';
        rows.forEach(r => {
            ctrRowAttachmentsMap[r.id] = r;

            const fundedHtml = r.is_funded
                ? `<span class="badge bg-label-success">${esc(t.funded)}</span><div class="small text-muted">${esc(r.investor_name || '')}</div>`
                : `<span class="badge bg-label-warning">${esc(t.notFunded)}</span>`;

            const invoicedHtml = r.was_invoiced
                ? `<span class="badge bg-label-info">${esc(t.yes)}</span><div class="small text-muted">${esc(r.invoiced_at || '')}</div>`
                : `<span class="badge bg-label-secondary">${esc(t.no)}</span>`;

            const closedHtml = r.closed
                ? `<span class="badge bg-label-dark">${esc(t.closed)}</span><div class="small text-muted">${esc(r.delivery_number)}</div><div class="small text-muted">${esc(r.closed_at || '')}</div>`
                : `<span class="badge bg-label-primary">${esc(t.open)}</span><div class="small text-muted">${esc(r.delivery_number)}</div>`;

            let attHtml = '<span class="text-muted small">—</span>';
            if (r.attachments && r.attachments.length) {
                attHtml = `
                    <button type="button" class="btn btn-sm btn-outline-primary bg-white ctr-open-atts-btn text-nowrap" data-task-id="${r.id}">
                        <i class="ti ti-paperclip me-1"></i> ${esc(t.view)} (${r.attachments.length})
                    </button>
                `;
            }

            html += `
                <tr>
                    <td class="fw-bold">#${r.id}</td>
                    <td class="small text-nowrap">${esc(r.created_at)}</td>
                    <td><span class="badge bg-label-info">${esc(r.status_label)}</span></td>
                    <td>
                        <div class="fw-semibold small">${esc(r.customer_name)}</div>
                        <div class="text-muted small"><i class="ti ti-steering-wheel ti-xs"></i> ${esc(r.driver_name)}</div>
                    </td>
                    <td>${fundedHtml}</td>
                    <td>${invoicedHtml}</td>
                    <td>${closedHtml}</td>
                    <td><span class="badge bg-label-secondary">${esc(r.payment_label)}</span></td>
                    <td class="small text-nowrap">
                        <div class="fw-bold">${fmtNum(r.total_price)} ${esc(t.sar)}</div>
                        <div class="text-muted">${esc(t.commission)}: ${fmtNum(r.commission)}</div>
                    </td>
                    <td>${attHtml}</td>
                </tr>
            `;
        });
        $('#ctr_tbody').html(html);
    }

    function renderPagination(pg) {
        if (!pg) return;
        const info = t.showingTpl
            .replace(':from', pg.from)
            .replace(':to', pg.to)
            .replace(':total', pg.total);
        $('#ctr_pagination_info').text(info);

        const cur = pg.current_page, last = pg.last_page;
        if (last <= 1) { $('#ctr_pagination').html(''); return; }
        let html = `<li class="page-item ${cur <= 1 ? 'disabled' : ''}"><a class="page-link ctr-pg" href="javascript:;" data-page="${cur - 1}">${esc(t.prev)}</a></li>`;
        const start = Math.max(1, cur - 2), end = Math.min(last, cur + 2);
        for (let p = start; p <= end; p++) {
            html += `<li class="page-item ${p === cur ? 'active' : ''}"><a class="page-link ctr-pg" href="javascript:;" data-page="${p}">${p}</a></li>`;
        }
        html += `<li class="page-item ${cur >= last ? 'disabled' : ''}"><a class="page-link ctr-pg" href="javascript:;" data-page="${cur + 1}">${esc(t.next)}</a></li>`;
        $('#ctr_pagination').html(html);
    }

    function loadReport(page = 1) {
        $('#ctr_tbody').html(`<tr><td colspan="10" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div>${esc(t.loading)}</td></tr>`);
        fetch(previewUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
            body: getFormData(page)
        })
        .then(r => r.json())
        .then(j => {
            if (!j.success) throw new Error(j.message || t.loadError);
            renderSummary(j.summary);
            renderRows(j.data);
            renderPagination(j.pagination);
        })
        .catch(err => {
            $('#ctr_tbody').html(`<tr><td colspan="10" class="text-center py-4 text-danger">${esc(err.message)}</td></tr>`);
        });
    }

    $('#ctrFilterForm').on('submit', function (e) {
        e.preventDefault();
        loadReport(1);
    });

    $('#ctr_per_page').on('change', () => loadReport(1));

    $(document).on('click', '.ctr-pg', function () {
        const p = parseInt($(this).data('page'), 10);
        if (!Number.isNaN(p) && p >= 1) loadReport(p);
    });

    $('#btnCtrReset').on('click', function () {
        document.getElementById('ctrFilterForm').reset();
        $('.ctr-select2').val(null).trigger('change');
        $('.preset-badge').removeClass('active');
        if (fpFrom) fpFrom.clear();
        if (fpTo) fpTo.clear();
        loadReport(1);
    });

    $('#btnCtrExportExcel').on('click', function () {
        const $btn = $(this);
        const orig = $btn.html();
        $btn.prop('disabled', true).html(`<span class="spinner-border spinner-border-sm me-1"></span> ${esc(t.exporting)}`);

        fetch(exportUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken },
            body: getFormData(1)
        })
        .then(async res => {
            if (!res.ok) throw new Error(t.exportError);
            const disp = res.headers.get('Content-Disposition') || '';
            const match = disp.match(/filename="?([^"]+)"?/i);
            const filename = match ? match[1] : 'COMPREHENSIVE_TASKS_REPORT.xlsx';
            const blob = await res.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            a.remove();
            window.URL.revokeObjectURL(url);
        })
        .catch(err => {
            Swal.fire({ icon: 'error', title: t.errorTitle, text: err.message });
        })
        .finally(() => $btn.prop('disabled', false).html(orig));
    });

    // Initial load
    loadReport(1);
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/admin/reports/comprehensive-tasks.blade.php ENDPATH**/ ?>