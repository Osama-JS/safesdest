<?php $__env->startSection('title', 'مستلمو ملفات الفسح والتصاريح'); ?>

<?php $__env->startSection('vendor-style'); ?>
    <?php echo app('Illuminate\Foundation\Vite')([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
        'resources/assets/vendor/libs/animate-css/animate.scss',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'
    ]); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('vendor-script'); ?>
    <?php echo app('Illuminate\Foundation\Vite')([
        'resources/assets/vendor/libs/moment/moment.js',
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'
    ]); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<?php
    $canSave = auth()->user()?->can('save_clearance_recipients') ?? false;
    $canDelete = auth()->user()?->can('delete_clearance_recipients') ?? false;
?>

    
    <div class="row g-6 mb-6">
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading">إجمالي المستلمين</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2" id="total">0</h4>
                            </div>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="ti ti-users ti-26px"></i>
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
                            <span class="text-heading">المستلمون النشطون</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2" id="total-active">0</h4>
                                <p class="text-success mb-0" id="total-active-pct"></p>
                            </div>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-success">
                                <i class="ti ti-user-check ti-26px"></i>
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
                            <span class="text-heading">مستلمو ملف الفسح</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2" id="total-clearance">0</h4>
                                <p class="text-info mb-0" id="total-clearance-pct"></p>
                            </div>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-info">
                                <i class="ti ti-file-certificate ti-26px"></i>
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
                            <span class="text-heading">مستلمو ملف التصريح</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2" id="total-permit">0</h4>
                                <p class="text-warning mb-0" id="total-permit-pct"></p>
                            </div>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-warning">
                                <i class="ti ti-id-badge-2 ti-26px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="recipientsAlert"></div>

    
    <div class="card">
        <div class="card-header border-bottom">
            <h5 class="card-title mb-0">
                <i class="tf-icons ti ti-file-certificate me-2 fs-3 text-white bg-primary rounded p-1"></i>
                مستلمو ملفات الفسح والتصاريح
            </h5>
            <?php if($canSave): ?>
                <button class="add-new btn btn-primary waves-effect waves-light mt-5 mx-4" id="btnAddRecipient">
                    <i class="ti ti-plus me-0 me-sm-1 ti-xs"></i>
                    <span class="d-none d-sm-inline-block">إضافة شخص جديد</span>
                </button>
            <?php endif; ?>
        </div>
        <div class="card-datatable table-responsive">
            <table class="datatables-clearance-recipients table">
                <thead class="table-light">
                    <tr>
                        <th></th>
                        <th>#</th>
                        <th>الاسم</th>
                        <th>البريد الإلكتروني</th>
                        <th>أرقام الواتساب</th>
                        <th>أنواع الملفات</th>
                        <th>الحالة</th>
                        <th>تاريخ الإضافة</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    
    <div class="modal fade" id="recipientModal" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content" id="recipientForm">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="recipientModalTitle">
                        <i class="ti ti-user-plus me-2 text-primary"></i>إضافة شخص جديد
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php echo e(__('Close')); ?>"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" id="rc_id">

                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="rc_name">الاسم <span class="text-danger">*</span></label>
                            <div class="input-group input-group-merge">
                                <span class="input-group-text"><i class="ti ti-user"></i></span>
                                <input type="text" id="rc_name" class="form-control" placeholder="أدخل اسم المستلم..." required maxlength="150">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="rc_title">المسمى / الجهة</label>
                            <div class="input-group input-group-merge">
                                <span class="input-group-text"><i class="ti ti-briefcase"></i></span>
                                <input type="text" id="rc_title" class="form-control" placeholder="مثال: مسؤول الفسح الجمركي" maxlength="150">
                            </div>
                        </div>
                    </div>

                    
                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label fw-semibold mb-0">
                                        <i class="ti ti-mail text-primary me-1"></i>عناوين البريد الإلكتروني
                                    </label>
                                    <button type="button" class="btn btn-xs btn-label-primary" id="btnAddEmailField">
                                        <i class="ti ti-plus me-1"></i>إضافة بريد
                                    </button>
                                </div>
                                <div id="rc_emails_container" class="d-flex flex-column gap-2"></div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label fw-semibold mb-0">
                                        <i class="ti ti-brand-whatsapp text-success me-1"></i>أرقام الواتساب
                                    </label>
                                    <button type="button" class="btn btn-xs btn-label-success" id="btnAddPhoneField">
                                        <i class="ti ti-plus me-1"></i>إضافة رقم
                                    </button>
                                </div>
                                <div id="rc_phones_container" class="d-flex flex-column gap-2"></div>
                                <small class="text-muted d-block mt-2">الإرسال عبر الواتساب سيُفعّل لاحقاً.</small>
                            </div>
                        </div>
                    </div>

                    
                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold d-block mb-2">يستلم الملفات التالية <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <div class="border rounded p-2 px-3 d-flex align-items-center justify-content-between" style="min-height: 54px;">
                                        <label class="mb-0 cursor-pointer" for="rc_type_clearance">
                                            <span class="fw-semibold d-block">ملف الفسح</span>
                                            <small class="text-muted">Clearance File</small>
                                        </label>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input rc-type" type="checkbox" id="rc_type_clearance" value="clearance" checked>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="border rounded p-2 px-3 d-flex align-items-center justify-content-between" style="min-height: 54px;">
                                        <label class="mb-0 cursor-pointer" for="rc_type_permit">
                                            <span class="fw-semibold d-block">ملف التصريح</span>
                                            <small class="text-muted">Permit File</small>
                                        </label>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input rc-type" type="checkbox" id="rc_type_permit" value="permit" checked>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold d-block mb-2">حالة المستلم</label>
                            <div class="border rounded p-2 px-3 d-flex align-items-center justify-content-between" style="min-height: 54px;">
                                <label class="form-check-label fw-semibold mb-0 cursor-pointer" for="rc_active">تفعيل المستلم</label>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="rc_active" checked>
                                </div>
                            </div>
                        </div>
                    </div>

                    
                    <div class="row">
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="rc_notes">ملاحظات</label>
                            <textarea id="rc_notes" class="form-control" rows="2" placeholder="أي ملاحظات إضافية..." maxlength="1000"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary" id="rcSaveBtn">
                        <i class="ti ti-device-floppy me-1"></i>حفظ
                    </button>
                </div>
            </form>
        </div>
    </div>

    
    <div class="modal fade" id="recipientLogsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">سجل إرسال الملفات — <span id="logsRecipientName"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php echo e(__('Close')); ?>"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light">
                                <tr><th>#</th><th>المهمة</th><th>السائق</th><th>الملف</th><th>الوسيلة</th><th>الحالة</th><th>بواسطة</th><th>التاريخ</th></tr>
                            </thead>
                            <tbody id="logsTbody"><tr><td colspan="8" class="text-center py-4 text-muted">جاري التحميل...</td></tr></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const $ = window.jQuery;
    const csrf = $('meta[name="csrf-token"]').attr('content');
    const base = "<?php echo e(url('admin/settings/clearance-recipients')); ?>";
    const dataUrl = "<?php echo e(route('settings.clearance-recipients.data')); ?>";
    const canSave = <?php echo e($canSave ? 'true' : 'false'); ?>;
    const canDelete = <?php echo e($canDelete ? 'true' : 'false'); ?>;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': csrf } });

    function esc(s) {
        return $('<div>').text(s == null ? '' : String(s)).html();
    }

    function pct(part, total) {
        return total > 0 ? `(${((part / total) * 100).toFixed(1)}%)` : '(0.0%)';
    }

    let dt_data = null;
    const dt_table = $('.datatables-clearance-recipients');
    if (dt_table.length) {
        dt_data = dt_table.DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: dataUrl,
                data: function (d) {
                    d.status = $('#statusFilter').val();
                    d.doc_type = $('#docTypeFilter').val();
                    d.searchFilter = $('#searchFilter').val();
                },
                dataSrc: function (json) {
                    const s = json.summary || {};
                    const tot = s.total || 0;
                    $('#total').text(tot);
                    $('#total-active').text(s.total_active || 0);
                    $('#total-active-pct').text(pct(s.total_active || 0, tot));
                    $('#total-clearance').text(s.total_clearance || 0);
                    $('#total-clearance-pct').text(pct(s.total_clearance || 0, tot));
                    $('#total-permit').text(s.total_permit || 0);
                    $('#total-permit-pct').text(pct(s.total_permit || 0, tot));
                    return json.data;
                }
            },
            columns: [
                { data: '' },
                { data: 'fake_id' },
                { data: 'name' },
                { data: 'emails' },
                { data: 'whatsapp_numbers' },
                { data: 'document_types' },
                { data: 'is_active' },
                { data: 'created_at' },
                { data: null }
            ],
            columnDefs: [
                {
                    targets: 0,
                    className: 'control',
                    searchable: false,
                    orderable: false,
                    responsivePriority: 1,
                    render: () => ''
                },
                {
                    targets: 1,
                    searchable: false,
                    orderable: false,
                    render: (data, type, full) => `<span class="fw-semibold">${full.fake_id}</span>`
                },
                {
                    targets: 2,
                    responsivePriority: 2,
                    render: (data, type, full) => {
                        const titleHtml = full.title ? `<small class="text-muted d-block">${esc(full.title)}</small>` : '';
                        return `<div class="d-flex flex-column"><span class="fw-medium text-heading">${esc(full.name)}</span>${titleHtml}</div>`;
                    }
                },
                {
                    targets: 3,
                    orderable: false,
                    render: (data, type, full) => {
                        const emails = full.emails || [];
                        if (!emails.length) return '<span class="text-muted">—</span>';
                        return emails.map(e => `<span class="badge bg-label-info d-inline-block mb-1 me-1" dir="ltr">${esc(e)}</span>`).join('');
                    }
                },
                {
                    targets: 4,
                    orderable: false,
                    render: (data, type, full) => {
                        const phones = full.whatsapp_numbers || [];
                        if (!phones.length) return '<span class="text-muted">—</span>';
                        return phones.map(p => `<span class="badge bg-label-success d-inline-block mb-1 me-1" dir="ltr">${esc(p)}</span>`).join('');
                    }
                },
                {
                    targets: 5,
                    orderable: false,
                    render: (data, type, full) => {
                        const map = { clearance: 'ملف الفسح', permit: 'ملف التصريح' };
                        return (full.document_types || []).map(t => `<span class="badge bg-label-primary me-1">${map[t] || esc(t)}</span>`).join('');
                    }
                },
                {
                    targets: 6,
                    render: (data, type, full) => full.is_active
                        ? '<span class="badge bg-label-success">نشط</span>'
                        : '<span class="badge bg-label-secondary">موقوف</span>'
                },
                {
                    targets: 7,
                    render: (data, type, full) => `<span class="text-nowrap small">${esc(full.created_at)}</span>`
                },
                {
                    targets: -1,
                    searchable: false,
                    orderable: false,
                    render: (data, type, full) => {
                        const payload = esc(JSON.stringify({
                            id: full.id,
                            name: full.name,
                            title: full.title,
                            emails: full.emails || [],
                            whatsapp_numbers: full.whatsapp_numbers || [],
                            document_types: full.document_types || [],
                            notes: full.notes,
                            is_active: full.is_active
                        }));
                        let html = `<div class="d-flex align-items-center gap-1">
                            <button type="button" class="btn btn-sm btn-icon btn-label-info btn-recipient-logs" data-id="${full.id}" data-name="${esc(full.name)}" title="سجل الإرسال"><i class="ti ti-history"></i></button>`;
                        if (canSave) {
                            html += `
                            <button type="button" class="btn btn-sm btn-icon btn-label-primary btn-edit-recipient" data-recipient="${payload}" title="تعديل"><i class="ti ti-pencil"></i></button>
                            <button type="button" class="btn btn-sm btn-icon btn-label-warning btn-toggle-recipient" data-id="${full.id}" title="تفعيل/إيقاف"><i class="ti ti-power"></i></button>`;
                        }
                        if (canDelete) {
                            html += `<button type="button" class="btn btn-sm btn-icon btn-label-danger btn-delete-recipient" data-id="${full.id}" data-name="${esc(full.name)}" title="حذف"><i class="ti ti-trash"></i></button>`;
                        }
                        html += '</div>';
                        return html;
                    }
                }
            ],
            order: [[1, 'desc']],
            dom:
                '<"row"' +
                '<"col-md-2"l>' +
                '<"col-md-10 d-flex justify-content-end flex-wrap"fB>' +
                '>t' +
                '<"row mt-3"' +
                '<"col-md-6"i>' +
                '<"col-md-6"p>' +
                '>',
            lengthMenu: [10, 25, 50, 100],
            language: {
                sLengthMenu: '_MENU_',
                search: '',
                searchPlaceholder: 'بحث...',
                info: 'عرض _START_ إلى _END_ من أصل _TOTAL_ سجل',
                infoEmpty: 'عرض 0 إلى 0 من أصل 0 سجل',
                emptyTable: 'لا يوجد مستلمون مسجلون بعد',
                zeroRecords: 'لم يتم العثور على نتائج مطابقة',
                paginate: {
                    next: '<i class="ti ti-chevron-right"></i>',
                    previous: '<i class="ti ti-chevron-left"></i>'
                }
            },
            buttons: [
                `<label class="me-2">
                    <select id="statusFilter" class="form-select d-inline-block w-auto ms-2 mt-5">
                        <option value="">جميع الحالات</option>
                        <option value="active">نشط</option>
                        <option value="inactive">موقوف</option>
                    </select>
                </label>`,
                `<label class="me-2">
                    <select id="docTypeFilter" class="form-select d-inline-block w-auto ms-2 mt-5">
                        <option value="">جميع الملفات</option>
                        <option value="clearance">ملف الفسح</option>
                        <option value="permit">ملف التصريح</option>
                    </select>
                </label>`,
                `<label class="me-2">
                    <input id="searchFilter" class="form-control d-inline-block w-auto ms-2 mt-5" placeholder="بحث بالاسم أو الإيميل..." />
                </label>`
            ],
            responsive: {
                details: {
                    display: $.fn.dataTable.Responsive.display.modal({
                        header: function (row) {
                            return 'تفاصيل ' + (row.data().name || '');
                        }
                    }),
                    type: 'column',
                    renderer: function (api, rowIdx, columns) {
                        var data = $.map(columns, function (col) {
                            return col.title ? `<tr data-dt-row="${col.rowIndex}" data-dt-column="${col.columnIndex}"><td>${col.title}:</td><td>${col.data}</td></tr>` : '';
                        }).join('');
                        return $('<table class="table"/><tbody />').append(data);
                    }
                }
            }
        });

        $('.dataTables_filter').hide();

        $(document).on('change', '#statusFilter, #docTypeFilter', () => dt_data.draw());
        let searchTimer = null;
        $(document).on('input', '#searchFilter', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => dt_data.draw(), 300);
        });
    }

    function flash(type, msg) {
        $('#recipientsAlert').html(`<div class="alert alert-${type} alert-dismissible" role="alert">${msg}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`);
    }

    async function api(url, method, body) {
        const res = await fetch(url, {
            method,
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: body ? JSON.stringify(body) : undefined
        });
        let data = {};
        try { data = await res.json(); } catch (e) {}
        if (!res.ok) {
            const firstErr = data.errors ? Object.values(data.errors)[0][0] : null;
            throw new Error(data.message || firstErr || 'حدث خطأ غير متوقع.');
        }
        return data;
    }

    function addEmailRow(value = '') {
        const row = $(`
            <div class="input-group input-group-sm rc-email-row">
                <input type="email" class="form-control rc-email-input" dir="ltr" placeholder="name@example.com" value="${esc(value)}">
                <button type="button" class="btn btn-label-danger btn-remove-field" title="حذف"><i class="ti ti-trash"></i></button>
            </div>
        `);
        $('#rc_emails_container').append(row);
        updateRemoveButtons('#rc_emails_container', '.rc-email-row');
    }

    function addPhoneRow(value = '') {
        const row = $(`
            <div class="input-group input-group-sm rc-phone-row">
                <input type="text" class="form-control rc-phone-input" dir="ltr" placeholder="9665XXXXXXXX" value="${esc(value)}">
                <button type="button" class="btn btn-label-danger btn-remove-field" title="حذف"><i class="ti ti-trash"></i></button>
            </div>
        `);
        $('#rc_phones_container').append(row);
        updateRemoveButtons('#rc_phones_container', '.rc-phone-row');
    }

    function updateRemoveButtons(containerSelector, rowSelector) {
        const rows = $(containerSelector).find(rowSelector);
        rows.find('.btn-remove-field').prop('disabled', rows.length <= 1);
    }

    $('#btnAddEmailField').on('click', () => addEmailRow(''));
    $('#btnAddPhoneField').on('click', () => addPhoneRow(''));

    $(document).on('click', '.btn-remove-field', function () {
        const container = $(this).closest('#rc_emails_container, #rc_phones_container');
        const rowSelector = container.is('#rc_emails_container') ? '.rc-email-row' : '.rc-phone-row';
        if (container.find(rowSelector).length > 1) {
            $(this).closest(rowSelector).remove();
            updateRemoveButtons('#' + container.attr('id'), rowSelector);
        } else {
            $(this).closest(rowSelector).find('input').val('');
        }
    });

    function resetForm() {
        $('#rc_id').val('');
        $('#rc_name, #rc_title, #rc_notes').val('');
        $('#rc_emails_container').empty();
        $('#rc_phones_container').empty();
        addEmailRow('');
        addPhoneRow('');
        $('.rc-type').prop('checked', true);
        $('#rc_active').prop('checked', true);
    }

    $('#btnAddRecipient').on('click', () => {
        resetForm();
        $('#recipientModalTitle').html('<i class="ti ti-user-plus me-2 text-primary"></i>إضافة شخص جديد');
        $('#recipientModal').modal('show');
    });

    $(document).on('click', '.btn-edit-recipient', function () {
        const r = JSON.parse($(this).attr('data-recipient'));
        resetForm();
        $('#recipientModalTitle').html('<i class="ti ti-pencil me-2 text-primary"></i>تعديل: ' + esc(r.name));
        $('#rc_id').val(r.id);
        $('#rc_name').val(r.name || '');
        $('#rc_title').val(r.title || '');
        $('#rc_notes').val(r.notes || '');
        $('#rc_active').prop('checked', !!r.is_active);
        $('.rc-type').each(function () { $(this).prop('checked', (r.document_types || []).includes($(this).val())); });

        const emails = Array.isArray(r.emails) ? r.emails : [];
        $('#rc_emails_container').empty();
        if (emails.length) {
            emails.forEach(em => addEmailRow(em));
        } else {
            addEmailRow('');
        }

        const phones = Array.isArray(r.whatsapp_numbers) ? r.whatsapp_numbers : [];
        $('#rc_phones_container').empty();
        if (phones.length) {
            phones.forEach(ph => addPhoneRow(ph));
        } else {
            addPhoneRow('');
        }

        $('#recipientModal').modal('show');
    });

    $('#recipientForm').on('submit', async function (e) {
        e.preventDefault();
        const id = $('#rc_id').val();
        const types = $('.rc-type:checked').map(function () { return $(this).val(); }).get();
        const emails = $('.rc-email-input').map(function () { return $(this).val().trim(); }).get().filter(Boolean);
        const phones = $('.rc-phone-input').map(function () { return $(this).val().trim(); }).get().filter(Boolean);

        const payload = {
            name: $('#rc_name').val(),
            title: $('#rc_title').val(),
            emails: emails,
            whatsapp_numbers: phones,
            document_types: types,
            notes: $('#rc_notes').val(),
            is_active: $('#rc_active').is(':checked') ? 1 : 0
        };
        const btn = $('#rcSaveBtn').prop('disabled', true);
        try {
            const res = await api(id ? `${base}/${id}/update` : base, 'POST', payload);
            $('#recipientModal').modal('hide');
            flash('success', res.message);
            if (dt_data) dt_data.draw(false);
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'تنبيه', text: err.message });
        } finally { btn.prop('disabled', false); }
    });

    $(document).on('click', '.btn-toggle-recipient', async function () {
        try {
            await api(`${base}/${$(this).data('id')}/toggle`, 'POST');
            if (dt_data) dt_data.draw(false);
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'خطأ', text: err.message });
        }
    });

    $(document).on('click', '.btn-delete-recipient', function () {
        const id = $(this).data('id');
        const name = $(this).data('name');
        Swal.fire({
            title: 'تأكيد الحذف',
            text: `هل أنت متأكد من حذف "${name}"؟`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'نعم، حذف',
            cancelButtonText: 'إلغاء',
            confirmButtonColor: '#d33'
        }).then(async (r) => {
            if (!r.isConfirmed) return;
            try {
                const res = await api(`${base}/${id}`, 'DELETE');
                flash('success', res.message);
                if (dt_data) dt_data.draw(false);
            } catch (err) {
                Swal.fire({ icon: 'error', title: 'خطأ', text: err.message });
            }
        });
    });

    $(document).on('click', '.btn-recipient-logs', async function () {
        const id = $(this).data('id');
        $('#logsRecipientName').text($(this).data('name'));
        const tbody = $('#logsTbody').html('<tr><td colspan="8" class="text-center py-4 text-muted">جاري التحميل...</td></tr>');
        $('#recipientLogsModal').modal('show');
        try {
            const res = await api(`${base}/logs?recipient_id=${id}`, 'GET');
            if (!res.data.length) {
                tbody.html('<tr><td colspan="8" class="text-center py-4 text-muted">لا توجد عمليات إرسال.</td></tr>');
                return;
            }
            tbody.html(res.data.map(l => `
                <tr>
                    <td>${l.id}</td>
                    <td><a href="<?php echo e(url('admin/tasks/list/show')); ?>/${l.task_id}" target="_blank">#${l.task_id}</a></td>
                    <td>${esc(l.driver)}</td>
                    <td>${esc(l.type)}</td>
                    <td>${l.channel === 'email' ? 'بريد إلكتروني' : esc(l.channel)}</td>
                    <td>${l.status === 'sent' ? '<span class="badge bg-label-success">تم</span>' : `<span class="badge bg-label-danger" title="${esc(l.error || '')}">فشل</span>`}</td>
                    <td>${esc(l.sender)}</td>
                    <td class="text-nowrap">${esc(l.date)}</td>
                </tr>`).join(''));
        } catch (err) {
            tbody.html(`<tr><td colspan="8" class="text-danger text-center py-4">${esc(err.message)}</td></tr>`);
        }
    });
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/admin/clearance-recipients/index.blade.php ENDPATH**/ ?>