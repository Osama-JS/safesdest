<?php $__env->startSection('title', $selectedInvestor ? __('Investor Invoices - :name', ['name' => $selectedInvestor->name]) : __('Investor Investment Invoices')); ?>

<?php $__env->startSection('vendor-style'); ?>
    <?php echo app('Illuminate\Foundation\Vite')([
        'resources/assets/vendor/libs/select2/select2.scss',
        'resources/assets/vendor/libs/flatpickr/flatpickr.scss',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'
    ]); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('vendor-script'); ?>
    <?php echo app('Illuminate\Foundation\Vite')([
        'resources/assets/vendor/libs/select2/select2.js',
        'resources/assets/vendor/libs/flatpickr/flatpickr.js',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'
    ]); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $isScoped = !empty($selectedInvestor);
        $colSpan  = $isScoped ? 7 : 8;
    ?>

    <!-- Hero Info Card -->
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card bg-white border-0 shadow-sm">
                <div class="card-body d-flex align-items-center flex-wrap gap-3">
                    <div class="avatar avatar-xl me-2 rounded-circle">
                        <span class="avatar-initial rounded-circle bg-label-primary">
                            <i class="ti <?php echo e($isScoped ? 'ti-user' : 'ti-file-invoice'); ?> ti-lg"></i>
                        </span>
                    </div>
                    <div>
                        <?php if($isScoped): ?>
                            <h4 class="mb-1 text-heading fw-bold"><?php echo e($selectedInvestor->name); ?></h4>
                            <p class="mb-0 text-muted"><?php echo e($selectedInvestor->email); ?></p>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                <span class="badge bg-label-primary"><?php echo e(__('Investor #:id', ['id' => $selectedInvestor->id])); ?></span>
                                <span class="badge bg-label-info"><?php echo e(__('Investor Investment Invoices')); ?></span>
                            </div>
                        <?php else: ?>
                            <h4 class="mb-1 text-heading fw-bold"><?php echo e(__('Investor Investment Invoices')); ?></h4>
                            <p class="mb-0 text-muted"><?php echo e(__('Comprehensive view of all customer invoices linked to investor-funded tasks and their profits')); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="ms-auto d-flex flex-wrap gap-2">
                        <?php if($isScoped): ?>
                            <a href="<?php echo e(route('admin.investors.invest-wallet', $selectedInvestor->id)); ?>" class="btn btn-outline-primary btn-sm bg-white">
                                <i class="ti ti-wallet me-1"></i> <?php echo e(__('Investment Wallet')); ?>

                            </a>
                            <a href="<?php echo e(url('admin/users/' . $selectedInvestor->id . '/wallet')); ?>" class="btn btn-outline-success btn-sm bg-white">
                                <i class="ti ti-coins me-1"></i> <?php echo e(__('Commission Wallet')); ?>

                            </a>
                        <?php endif; ?>
                        <a href="<?php echo e(route('admin.investors.index')); ?>" class="btn btn-outline-secondary btn-sm bg-white">
                            <i class="ti ti-arrow-right me-1"></i> <?php echo e(__('Back to Investors List')); ?>

                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters (matches Investment Wallet) -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <form id="invInvFilterForm" class="row g-3 align-items-end">
                        <?php if($isScoped): ?>
                            <input type="hidden" name="investor_id" value="<?php echo e($selectedInvestor->id); ?>">
                        <?php else: ?>
                            <div class="col-md-3 col-sm-6">
                                <label class="form-label">المستثمر</label>
                                <select name="investor_id" class="form-select inv-select2">
                                    <option value="all">جميع المستثمرين</option>
                                    <?php $__currentLoopData = $investors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $inv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($inv->id); ?>"><?php echo e($inv->name); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        <div class="col-md-<?php echo e($isScoped ? '3' : '3'); ?> col-sm-6">
                            <label class="form-label">العميل</label>
                            <select name="customer_id" class="form-select inv-select2">
                                <option value="all">جميع العملاء</option>
                                <?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($c->id); ?>"><?php echo e($c->name); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="col-md-2 col-sm-6">
                            <label class="form-label">حالة الفاتورة</label>
                            <select name="status" class="form-select">
                                <option value="all">الكل</option>
                                <?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $lbl): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($k); ?>"><?php echo e($lbl); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="col-md-2 col-sm-6">
                            <label class="form-label">من تاريخ الإصدار</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="ti ti-calendar"></i></span>
                                <input type="text" class="form-control inv-fp-date" name="date_from" placeholder="YYYY-MM-DD" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-2 col-sm-6">
                            <label class="form-label">إلى تاريخ الإصدار</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="ti ti-calendar"></i></span>
                                <input type="text" class="form-control inv-fp-date" name="date_to" placeholder="YYYY-MM-DD" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-<?php echo e($isScoped ? '3' : '4'); ?> col-sm-12">
                            <label class="form-label">بحث (رقم الفاتورة / المرجعي / رقم المهمة)</label>
                            <input type="text" name="search" class="form-control" placeholder="INV-2026-...">
                        </div>
                        <div class="col-md-<?php echo e($isScoped ? '12' : '8'); ?> d-flex gap-2 flex-wrap">
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-filter me-1"></i> تصفية
                            </button>
                            <button type="button" id="btnInvInvReset" class="btn btn-outline-secondary">
                                إعادة ضبط
                            </button>
                            <button type="button" id="btnInvInvExport" class="btn btn-success ms-auto">
                                <i class="ti ti-file-spreadsheet me-1"></i> تصدير Excel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards (matches Investment Wallet) -->
    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm overflow-hidden h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center mb-2">
                            <div class="avatar bg-label-danger rounded me-3">
                                <i class="ti ti-cash ti-md"></i>
                            </div>
                            <div>
                                <span class="text-heading fw-bold d-block">إجمالي المصروف</span>
                                <small class="text-muted" style="font-size: 0.78rem;">من محفظة الاستثمار</small>
                            </div>
                        </div>
                        <div class="d-flex align-items-baseline mt-2">
                            <h3 class="mb-0 fw-bold text-danger" id="ii_kpi_invested">0.00</h3>
                            <span class="ms-2 text-muted">ر.س</span>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top small text-muted">
                        <span><i class="ti ti-truck-delivery text-danger me-1"></i>إجمالي المهام المموّلة: <strong id="ii_kpi_tasks_inline">0</strong></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm overflow-hidden h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center mb-2">
                            <div class="avatar bg-label-success rounded me-3">
                                <i class="ti ti-coins ti-md"></i>
                            </div>
                            <div>
                                <span class="text-heading fw-bold d-block">صافي الأرباح</span>
                                <small class="text-muted" style="font-size: 0.78rem;">من محفظة العمولات</small>
                            </div>
                        </div>
                        <div class="d-flex align-items-baseline mt-2">
                            <h3 class="mb-0 fw-bold text-success" id="ii_kpi_profit">0.00</h3>
                            <span class="ms-2 text-muted">ر.س</span>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top small text-muted">
                        <span><i class="ti ti-percentage text-success me-1"></i>نسبة العائد: <strong id="ii_kpi_roi">0.00%</strong></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm overflow-hidden h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center mb-2">
                            <div class="avatar bg-label-primary rounded me-3">
                                <i class="ti ti-file-invoice ti-md"></i>
                            </div>
                            <div>
                                <span class="text-heading fw-bold d-block">عدد الفواتير</span>
                                <small class="text-muted" style="font-size: 0.78rem;">الفواتير المرتبطة بالمهام</small>
                            </div>
                        </div>
                        <div class="d-flex align-items-baseline mt-2">
                            <h3 class="mb-0 fw-bold text-primary" id="ii_kpi_invoices">0</h3>
                            <span class="ms-2 text-muted">فاتورة</span>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top small text-muted d-flex justify-content-between">
                        <span>مسددة: <strong class="text-success" id="ii_kpi_paid">0</strong></span>
                        <span>غير مسددة: <strong class="text-warning" id="ii_kpi_unpaid">0</strong></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm overflow-hidden h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center mb-2">
                            <div class="avatar bg-label-info rounded me-3">
                                <i class="ti ti-checklist ti-md"></i>
                            </div>
                            <div>
                                <span class="text-heading fw-bold d-block">المهام المستثمرة</span>
                                <small class="text-muted" style="font-size: 0.78rem;">المرتبطة ضمن الفواتير</small>
                            </div>
                        </div>
                        <div class="d-flex align-items-baseline mt-2">
                            <h3 class="mb-0 fw-bold text-info" id="ii_kpi_tasks">0</h3>
                            <span class="ms-2 text-muted">مهمة</span>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top small text-muted">
                        <span><i class="ti ti-alert-triangle text-danger me-1"></i>فواتير متأخرة: <strong class="text-danger" id="ii_kpi_overdue">0</strong></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Invoices Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="card-title mb-0 fw-bold">
                <i class="ti ti-list-details text-primary me-1"></i>
                <?php echo e($isScoped ? 'سجل فواتير استثمارات ' . $selectedInvestor->name : 'سجل الفواتير المستثمر فيها'); ?>

            </h5>
            <div class="d-flex align-items-center gap-2 small text-muted">
                <span id="ii_pagination_info"></span>
                <select id="ii_per_page" class="form-select form-select-sm" style="width: auto;">
                    <option value="25" selected>25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
        </div>
        <div class="card-datatable table-responsive">
            <table class="table table-hover align-middle border-top mb-0">
                <thead class="table-light">
                    <tr>
                        <th>الفاتورة / المرجعي</th>
                        <?php if(!$isScoped): ?>
                            <th>المستثمر</th>
                        <?php endif; ?>
                        <th>العميل</th>
                        <th>الحالة والاستحقاق</th>
                        <th class="text-center">المهام المستثمرة</th>
                        <th>المصروف (الاستثمار)</th>
                        <th>صافي الأرباح</th>
                        <th class="text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody id="ii_tbody">
                    <tr><td colspan="<?php echo e($colSpan); ?>" class="text-center py-4 text-muted">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white border-top py-2 d-flex justify-content-end">
            <ul class="pagination pagination-sm mb-0" id="ii_pagination"></ul>
        </div>
    </div>

    
    <div class="modal fade" id="investorInvoiceDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content bg-white border-0 shadow-lg">
                <div class="modal-header bg-white border-bottom py-3">
                    <div>
                        <h5 class="modal-title mb-0 fw-bold" id="iid_title">تفاصيل الفاتورة</h5>
                        <small class="text-muted" id="iid_subtitle"></small>
                    </div>
                    <button type="button" class="btn-close bg-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body bg-white p-4">
                    <div class="row g-3 mb-3" id="iid_header_cards"></div>
                    <div class="d-flex gap-2 mb-3 flex-wrap" id="iid_files"></div>

                    <div class="border rounded bg-white">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th># المهمة</th>
                                        <th>المستثمر</th>
                                        <th>السائق</th>
                                        <th>البوليصة</th>
                                        <th>الحالة</th>
                                        <th>مبلغ البند</th>
                                        <th>المصروف (الاستثمار)</th>
                                        <th>العمولة المكتسبة</th>
                                        <th>المسترد / العكسي</th>
                                        <th>صافي العمولة</th>
                                    </tr>
                                </thead>
                                <tbody id="iid_tasks_tbody"></tbody>
                                <tfoot class="table-light fw-bold" id="iid_tasks_tfoot"></tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-2">
                    <button type="button" class="btn btn-outline-secondary bg-white btn-sm" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const isScoped    = <?php echo e($isScoped ? 'true' : 'false'); ?>;
    const colSpan     = <?php echo e($colSpan); ?>;
    const dataUrl     = "<?php echo e(route('admin.investors.invoices.data')); ?>";
    const exportUrl   = "<?php echo e(route('admin.investors.invoices.export')); ?>";
    const detailsBase = "<?php echo e(url('admin/investors/invoices')); ?>";

    if ($.fn.select2) {
        $('.inv-select2').select2({ width: '100%' });
    }
    let fpInstances = [];
    if (typeof flatpickr !== 'undefined') {
        document.querySelectorAll('.inv-fp-date').forEach(el => {
            fpInstances.push(flatpickr(el, { dateFormat: 'Y-m-d', allowInput: true }));
        });
    }

    const esc = s => $('<div>').text(s == null ? '' : String(s)).html();
    const fmt = n => Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function getParams(page = 1) {
        const fd = new FormData(document.getElementById('invInvFilterForm'));
        const p = new URLSearchParams();
        for (const [k, v] of fd.entries()) {
            if (v !== null && v !== '') p.append(k, v);
        }
        p.set('page', String(page));
        p.set('per_page', $('#ii_per_page').val() || '25');
        return p;
    }

    function statusBadge(status, label, overdue) {
        const cls = {
            paid: 'bg-label-success',
            unpaid: overdue ? 'bg-label-danger' : 'bg-label-warning',
            approved: 'bg-label-info',
            cancelled: 'bg-label-secondary'
        }[status] || 'bg-label-primary';
        return `<span class="badge ${cls}">${esc(label)}${overdue ? ' (متأخرة)' : ''}</span>`;
    }

    function loadData(page = 1) {
        $('#ii_tbody').html(`<tr><td colspan="${colSpan}" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div>جاري التحميل...</td></tr>`);
        fetch(`${dataUrl}?${getParams(page).toString()}`, { headers: { Accept: 'application/json' } })
            .then(r => r.json())
            .then(j => {
                const s = j.summary || {};
                const totalInv = Number(s.total_invested || 0);
                const totalNet = Number(s.total_net_profit || 0);
                const overallRoi = totalInv > 0 ? ((totalNet / totalInv) * 100).toFixed(2) : '0.00';

                $('#ii_kpi_invoices').text(s.invoices_count || 0);
                $('#ii_kpi_tasks').text(s.total_funded_tasks || 0);
                $('#ii_kpi_tasks_inline').text(s.total_funded_tasks || 0);
                $('#ii_kpi_invested').text(fmt(totalInv));
                $('#ii_kpi_profit').text(fmt(totalNet));
                $('#ii_kpi_roi').text(overallRoi + '%');
                $('#ii_kpi_paid').text(s.paid_invoices || 0);
                $('#ii_kpi_unpaid').text(s.unpaid_invoices || 0);
                $('#ii_kpi_overdue').text(s.overdue_invoices || 0);

                const rows = j.data || [];
                if (!rows.length) {
                    $('#ii_tbody').html(`<tr><td colspan="${colSpan}" class="text-center py-4 text-muted">لا توجد فواتير مطابقة للبحث.</td></tr>`);
                } else {
                    let html = '';
                    rows.forEach(r => {
                        html += `
                            <tr>
                                <td>
                                    <div class="fw-bold text-primary">${esc(r.invoice_number)}</div>
                                    <small class="text-muted">${esc(r.accounting_reference_no)}</small>
                                </td>
                                ${!isScoped ? `<td class="fw-semibold">${esc(r.investor_name)}</td>` : ''}
                                <td>${esc(r.customer_name)}</td>
                                <td>
                                    ${statusBadge(r.invoice_status, r.status_label, r.is_overdue)}
                                    <div class="small text-muted mt-1">استحقاق: ${esc(r.due_date)}</div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-label-info">${r.funded_tasks_count} / ${r.total_invoice_tasks_count}</span>
                                </td>
                                <td class="fw-bold text-danger text-nowrap">${fmt(r.total_invested)} ر.س</td>
                                <td class="text-nowrap">
                                    <div class="fw-bold text-success">${fmt(r.net_profit)} ر.س</div>
                                    <small class="text-muted">${r.roi_pct}% عائد</small>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-primary bg-white btn-ii-details"
                                        data-invoice-id="${r.invoice_id}" data-investor-id="${r.investor_id}">
                                        <i class="ti ti-eye me-1"></i> التفاصيل
                                    </button>
                                </td>
                            </tr>
                        `;
                    });
                    $('#ii_tbody').html(html);
                }

                const pg = j.pagination;
                if (pg) {
                    $('#ii_pagination_info').text(`عرض ${pg.from} إلى ${pg.to} من أصل ${pg.total} سجل`);
                    if (pg.last_page <= 1) {
                        $('#ii_pagination').html('');
                    } else {
                        let pHtml = `<li class="page-item ${pg.current_page <= 1 ? 'disabled' : ''}"><a class="page-link ii-pg" href="javascript:;" data-page="${pg.current_page - 1}">السابق</a></li>`;
                        const start = Math.max(1, pg.current_page - 2), end = Math.min(pg.last_page, pg.current_page + 2);
                        for (let i = start; i <= end; i++) {
                            pHtml += `<li class="page-item ${i === pg.current_page ? 'active' : ''}"><a class="page-link ii-pg" href="javascript:;" data-page="${i}">${i}</a></li>`;
                        }
                        pHtml += `<li class="page-item ${pg.current_page >= pg.last_page ? 'disabled' : ''}"><a class="page-link ii-pg" href="javascript:;" data-page="${pg.current_page + 1}">التالي</a></li>`;
                        $('#ii_pagination').html(pHtml);
                    }
                }
            })
            .catch(() => {
                $('#ii_tbody').html(`<tr><td colspan="${colSpan}" class="text-center py-4 text-danger">تعذر تحميل البيانات.</td></tr>`);
            });
    }

    $(document).on('click', '.btn-ii-details', function () {
        const invId = $(this).data('invoice-id');
        const investorId = $(this).data('investor-id');

        $('#iid_tasks_tbody').html('<tr><td colspan="10" class="text-center py-4 text-muted">جاري تحميل تفاصيل الفاتورة...</td></tr>');
        $('#iid_tasks_tfoot').html('');
        $('#iid_header_cards').html('');
        $('#iid_files').html('');
        $('#investorInvoiceDetailsModal').modal('show');

        fetch(`${detailsBase}/${invId}/details?investor_id=${investorId}`, { headers: { Accept: 'application/json' } })
            .then(r => r.json())
            .then(j => {
                if (!j.status) throw new Error(j.message || 'Error');
                const inv = j.invoice;
                $('#iid_title').text(`فاتورة رقم: ${inv.invoice_number}`);
                $('#iid_subtitle').text(`العميل: ${inv.customer_name} | المرجعي: ${inv.accounting_reference_no} | الإصدار: ${inv.issue_date} | الاستحقاق: ${inv.due_date}`);

                $('#iid_header_cards').html(`
                    <div class="col-md-3 col-6"><div class="border rounded p-2 text-center"><small class="text-muted d-block">إجمالي الفاتورة</small><strong>${fmt(inv.total_amount)} ر.س</strong></div></div>
                    <div class="col-md-3 col-6"><div class="border rounded p-2 text-center"><small class="text-muted d-block">المدفوع</small><strong class="text-success">${fmt(inv.paid_amount)} ر.س</strong></div></div>
                    <div class="col-md-3 col-6"><div class="border rounded p-2 text-center"><small class="text-muted d-block">المتبقي</small><strong class="text-danger">${fmt(inv.remaining_amount)} ر.س</strong></div></div>
                    <div class="col-md-3 col-6"><div class="border rounded p-2 text-center"><small class="text-muted d-block">الحالة</small>${statusBadge(inv.status, inv.status_label, false)}</div></div>
                `);

                let filesHtml = '';
                if (inv.attachment_url) {
                    filesHtml += `<a href="${esc(inv.attachment_url)}" target="_blank" class="btn btn-sm btn-outline-primary bg-white"><i class="ti ti-file-invoice me-1"></i> عرض ملف الفاتورة</a>`;
                }
                if (inv.receipt_url) {
                    filesHtml += `<a href="${esc(inv.receipt_url)}" target="_blank" class="btn btn-sm btn-outline-success bg-white"><i class="ti ti-receipt me-1"></i> عرض إيصال السداد</a>`;
                }
                $('#iid_files').html(filesHtml);

                let rowsHtml = '';
                (j.tasks || []).forEach(t => {
                    rowsHtml += `
                        <tr>
                            <td class="fw-bold">#${t.task_id}</td>
                            <td>${esc(t.investor_name)}</td>
                            <td>${esc(t.driver_name)}</td>
                            <td class="small">${esc(t.delivery_number)}</td>
                            <td><span class="badge bg-label-info">${esc(t.task_status)}</span></td>
                            <td class="text-nowrap">${fmt(t.item_amount)}</td>
                            <td class="text-danger fw-semibold text-nowrap">${fmt(t.invested)}</td>
                            <td class="text-success text-nowrap">${fmt(t.gross_profit)}</td>
                            <td class="text-warning text-nowrap">${fmt(t.rev_profit)}</td>
                            <td class="text-success fw-bold text-nowrap">${fmt(t.net_profit)}</td>
                        </tr>
                    `;
                });
                $('#iid_tasks_tbody').html(rowsHtml || '<tr><td colspan="10" class="text-center py-3 text-muted">لا توجد مهام.</td></tr>');

                const tot = j.totals || {};
                $('#iid_tasks_tfoot').html(`
                    <tr>
                        <td colspan="5">الإجمالي (${tot.tasks_count || 0} مهمة)</td>
                        <td>${fmt(tot.item_amount)}</td>
                        <td class="text-danger">${fmt(tot.invested)}</td>
                        <td class="text-success">${fmt(tot.gross_profit)}</td>
                        <td class="text-warning">${fmt(tot.rev_profit)}</td>
                        <td class="text-success">${fmt(tot.net_profit)}</td>
                    </tr>
                `);
            })
            .catch(err => {
                $('#iid_tasks_tbody').html(`<tr><td colspan="10" class="text-center py-3 text-danger">${esc(err.message)}</td></tr>`);
            });
    });

    $('#invInvFilterForm').on('submit', e => { e.preventDefault(); loadData(1); });
    $('#ii_per_page').on('change', () => loadData(1));
    $(document).on('click', '.ii-pg', function () {
        const p = parseInt($(this).data('page'), 10);
        if (!Number.isNaN(p) && p >= 1) loadData(p);
    });
    $('#btnInvInvReset').on('click', function () {
        document.getElementById('invInvFilterForm').reset();
        if (!isScoped) {
            $('.inv-select2').val('all').trigger('change');
        } else {
            $('select[name="customer_id"]').val('all').trigger('change');
        }
        fpInstances.forEach(fp => fp.clear());
        loadData(1);
    });
    $('#btnInvInvExport').on('click', function () {
        window.location.href = `${exportUrl}?${getParams(1).toString()}`;
    });

    loadData(1);
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/admin/investors/invoices.blade.php ENDPATH**/ ?>