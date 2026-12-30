@extends('layouts/layoutMaster')

@section('title', __('Comprehensive Tasks Report'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/select2/select2.scss',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss',
        'resources/assets/vendor/libs/flatpickr/flatpickr.scss'
    ])
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/select2/select2.js',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.js',
        'resources/assets/vendor/libs/flatpickr/flatpickr.js'
    ])
@endsection

@section('page-style')
    @vite(['resources/css/app.css'])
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
@endsection

@section('content')
    <!-- Breadcrumb & Header (matching Payouts Report) -->
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between py-3">
            <div class="d-flex align-items-center mb-2 mb-md-0">
                <div class="avatar avatar-md me-3 bg-label-primary rounded p-2">
                    <i class="ti ti-report-analytics fs-2"></i>
                </div>
                <div>
                    <h5 class="card-title mb-1 text-primary fw-bold">{{ __('Comprehensive Tasks Report') }}</h5>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb breadcrumb-style1 mb-0 py-0">
                            <li class="breadcrumb-item">
                                <a href="{{ url('admin') }}">{{ __('Dashboard') }}</a>
                            </li>
                            <li class="breadcrumb-item">
                                <a href="{{ route('admin.reports.index') }}">{{ __('Platform Reports') }}</a>
                            </li>
                            <li class="breadcrumb-item active text-muted">{{ __('Comprehensive Tasks Report') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.reports.index') }}" class="btn btn-label-secondary">
                    <i class="ti ti-arrow-left me-1"></i> {{ __('Back to Reports') }}
                </a>
            </div>
        </div>
    </div>

    <!-- Filter Form Card -->
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-header border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h6 class="card-title mb-0 d-flex align-items-center fw-bold">
                <i class="ti ti-filter me-2 text-primary"></i>
                {{ __('Report Filters and Criteria') }}
            </h6>
            <!-- Quick Date Presets -->
            <div class="d-flex gap-1 flex-wrap">
                <span class="badge bg-label-primary preset-badge" data-range="today">{{ __('Today') }}</span>
                <span class="badge bg-label-info preset-badge" data-range="week">{{ __('This Week') }}</span>
                <span class="badge bg-label-success preset-badge" data-range="month">{{ __('This Month') }}</span>
                <span class="badge bg-label-warning preset-badge" data-range="year">{{ __('This Year') }}</span>
                <span class="badge bg-label-secondary preset-badge" data-range="clear">{{ __('Clear') }}</span>
            </div>
        </div>
        <div class="card-body pt-4">
            <form id="ctrFilterForm">
                @csrf
                <div class="row g-3">
                    <!-- Date From (flatpickr matching Payouts Report) -->
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold" for="date_from">{{ __('From Date') }}</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="ti ti-calendar"></i></span>
                            <input type="text" class="form-control flatpickr-date" id="date_from" name="date_from" placeholder="YYYY-MM-DD" autocomplete="off" />
                        </div>
                    </div>

                    <!-- Date To (flatpickr matching Payouts Report) -->
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold" for="date_to">{{ __('To Date') }}</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="ti ti-calendar"></i></span>
                            <input type="text" class="form-control flatpickr-date" id="date_to" name="date_to" placeholder="YYYY-MM-DD" autocomplete="off" />
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">{{ __('Funding Status') }}</label>
                        <select name="funding_status" class="form-select">
                            <option value="all">{{ __('All (Funded & Not Funded)') }}</option>
                            <option value="funded">{{ __('Funded Only') }}</option>
                            <option value="not_funded">{{ __('Not Funded Only') }}</option>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">{{ __('Previously Invoiced? (History)') }}</label>
                        <select name="was_invoiced" class="form-select">
                            <option value="all">{{ __('All Statuses') }}</option>
                            <option value="yes">{{ __('Yes — Recorded as invoiced before') }}</option>
                            <option value="no">{{ __('No — Never invoiced') }}</option>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">{{ __('Closure Status') }}</label>
                        <select name="closed_status" class="form-select">
                            <option value="all">{{ __('All (Closed & Open)') }}</option>
                            <option value="closed">{{ __('Closed Only') }}</option>
                            <option value="open">{{ __('Open Only') }}</option>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">{{ __('Payment Status') }}</label>
                        <select name="payment_status" class="form-select">
                            <option value="all">{{ __('All Statuses') }}</option>
                            @foreach($paymentStatuses as $k => $lbl)
                                <option value="{{ $k }}">{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">{{ __('Attachments') }}</label>
                        <select name="has_attachments" class="form-select">
                            <option value="all">{{ __('All Statuses') }}</option>
                            <option value="yes">{{ __('With Attachments') }}</option>
                            <option value="no">{{ __('Without Attachments') }}</option>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">{{ __('Search (Task ID / Delivery No)') }}</label>
                        <input type="text" name="search" class="form-control" placeholder="{{ __('Example: 4226') }}">
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">{{ __('Current Task Status (Multiple)') }}</label>
                        <select name="statuses[]" id="ctr_statuses" class="form-select ctr-select2" multiple="multiple" data-placeholder="{{ __('Select one or more statuses...') }}">
                            @foreach($statuses as $k => $lbl)
                                <option value="{{ $k }}">{{ $lbl }} ({{ $k }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">{{ __('Customer') }}</label>
                        <select name="customer_id" class="form-select ctr-select2">
                            <option value="all">{{ __('All Customers') }}</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">{{ __('Driver') }}</label>
                        <select name="driver_id" class="form-select ctr-select2">
                            <option value="all">{{ __('All Drivers') }}</option>
                            @foreach($drivers as $d)
                                <option value="{{ $d->id }}">{{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">{{ __('Investor') }}</label>
                        <select name="investor_id" class="form-select ctr-select2">
                            <option value="all">{{ __('All Investors') }}</option>
                            @foreach($investors as $inv)
                                <option value="{{ $inv->id }}">{{ $inv->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-end gap-2 mt-4 pt-3 border-top">
                    <button type="button" id="btnCtrReset" class="btn btn-outline-secondary">
                        <i class="ti ti-refresh me-1"></i> {{ __('Reset') }}
                    </button>
                    <button type="submit" id="btnCtrPreview" class="btn btn-primary">
                        <i class="ti ti-search me-1"></i> {{ __('Show Report') }}
                    </button>
                    <button type="button" id="btnCtrExportExcel" class="btn btn-success">
                        <i class="ti ti-file-spreadsheet me-1"></i> {{ __('Export to Excel') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Summary KPIs --}}
    <div class="row g-3 mb-4" id="ctrSummaryRow">
        <div class="col-md-2 col-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-3 text-center">
                    <small class="text-muted d-block">{{ __('Total Tasks') }}</small>
                    <h4 class="mb-0 fw-bold text-primary" id="kpi_total_tasks">0</h4>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-3 text-center">
                    <small class="text-muted d-block">{{ __('Funded Tasks') }}</small>
                    <h4 class="mb-0 fw-bold text-success" id="kpi_funded_count">0</h4>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-3 text-center">
                    <small class="text-muted d-block">{{ __('Not Funded') }}</small>
                    <h4 class="mb-0 fw-bold text-warning" id="kpi_not_funded_count">0</h4>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-3 text-center">
                    <small class="text-muted d-block">{{ __('Previously Invoiced') }}</small>
                    <h4 class="mb-0 fw-bold text-info" id="kpi_invoiced_count">0</h4>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-3 text-center">
                    <small class="text-muted d-block">{{ __('Closed Tasks') }}</small>
                    <h4 class="mb-0 fw-bold text-dark" id="kpi_closed_count">0</h4>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-3 text-center">
                    <small class="text-muted d-block">{{ __('Total Price') }}</small>
                    <h5 class="mb-0 fw-bold text-primary" id="kpi_total_price">0.00</h5>
                </div>
            </div>
        </div>
    </div>

    {{-- Results Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="mb-0 fw-bold">{{ __('Report Results') }}</h6>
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
                        <th>{{ __('Task #') }}</th>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Current Status') }}</th>
                        <th>{{ __('Customer / Driver') }}</th>
                        <th>{{ __('Funding / Investor') }}</th>
                        <th>{{ __('Invoicing (History)') }}</th>
                        <th>{{ __('Closure & Delivery No') }}</th>
                        <th>{{ __('Payment Status') }}</th>
                        <th>{{ __('Price / Commission') }}</th>
                        <th>{{ __('Attachments') }}</th>
                    </tr>
                </thead>
                <tbody id="ctr_tbody">
                    <tr><td colspan="10" class="text-center py-4 text-muted">{{ __('Click Show Report or loading...') }}</td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white border-top py-2 d-flex justify-content-end">
            <ul class="pagination pagination-sm mb-0" id="ctr_pagination"></ul>
        </div>
    </div>

    {{-- Attachments Viewer Modal --}}
    <div class="modal fade" id="ctrAttachmentsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content bg-white border-0 shadow-lg">
                <div class="modal-header bg-white border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="ti ti-paperclip fs-3 text-primary"></i>
                        <div>
                            <h5 class="modal-title mb-0 fw-bold" id="ctrAttModalTitle">{{ __('Task Attachments') }}</h5>
                            <small class="text-muted" id="ctrAttModalSubtitle"></small>
                        </div>
                    </div>
                    <button type="button" class="btn-close bg-white" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body bg-white p-3">
                    <div class="row g-3">
                        <div class="col-md-4 col-lg-3">
                            <div class="border rounded bg-white p-2" style="max-height: 520px; overflow-y: auto;">
                                <div class="small fw-bold text-muted mb-2 px-1">
                                    {{ __('Attachments List') }} (<span id="ctrAttCount">0</span>)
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
                                        <button type="button" class="btn btn-sm btn-outline-secondary bg-white" id="ctrAttPrevBtn" title="{{ __('Previous') }}">
                                            <i class="ti ti-chevron-right"></i>
                                        </button>
                                        <span class="small text-muted px-1" id="ctrAttIndexLabel">0 / 0</span>
                                        <button type="button" class="btn btn-sm btn-outline-secondary bg-white" id="ctrAttNextBtn" title="{{ __('Next') }}">
                                            <i class="ti ti-chevron-left"></i>
                                        </button>
                                        <a href="#" download class="btn btn-sm btn-primary ms-2" id="ctrAttDownloadBtn">
                                            <i class="ti ti-download me-1"></i> {{ __('Download') }}
                                        </a>
                                    </div>
                                </div>
                                <div class="flex-grow-1 d-flex align-items-center justify-content-center p-2 overflow-auto" id="ctrAttPreviewArea" style="min-height: 390px;">
                                    <span class="text-muted small">{{ __('Select an attachment to preview') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-2">
                    <button type="button" class="btn btn-outline-secondary bg-white btn-sm" data-bs-dismiss="modal">{{ __('Close') }}</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const previewUrl = "{{ route('admin.reports.comprehensive-tasks.preview') }}";
    const exportUrl  = "{{ route('admin.reports.comprehensive-tasks.export') }}";
    const csrfToken  = "{{ csrf_token() }}";

    const t = {
        loading: @json(__('Loading data...')),
        noData: @json(__('No tasks match the selected filters.')),
        funded: @json(__('Funded')),
        notFunded: @json(__('Not Funded Badge')),
        yes: @json(__('Yes')),
        no: @json(__('No')),
        closed: @json(__('Closed')),
        open: @json(__('Open')),
        commission: @json(__('Commission')),
        sar: @json(__('SAR')),
        view: @json(__('View')),
        prev: @json(__('Previous')),
        next: @json(__('Next')),
        taskAttachments: @json(__('Task Attachments')),
        deliveryNo: @json(__('Delivery No')),
        downloadFile: @json(__('Download File')),
        exporting: @json(__('Exporting...')),
        exportError: @json(__('Failed to export Excel file')),
        loadError: @json(__('Failed to load report')),
        errorTitle: @json(__('Error')),
        showingTpl: @json(__('Showing :from to :to of :total tasks')),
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
@endsection
