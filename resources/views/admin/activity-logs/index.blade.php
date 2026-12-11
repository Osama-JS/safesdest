@extends('layouts/layoutMaster')

@section('title', __('System Activity Logs'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss',
        'resources/assets/vendor/libs/select2/select2.scss',
        'resources/assets/vendor/libs/flatpickr/flatpickr.scss'
    ])
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/moment/moment.js',
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.js',
        'resources/assets/vendor/libs/select2/select2.js',
        'resources/assets/vendor/libs/flatpickr/flatpickr.js'
    ])
@endsection

@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">{{ __('Administration') }} /</span> {{ __('System Activity Logs') }}
</h4>

<div class="row g-4 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="card">
      <div class="card-body">
        <div class="d-flex align-items-start justify-content-between">
          <div class="content-left">
            <span>{{ __('Total Activities') }}</span>
            <div class="d-flex align-items-center my-2">
              <h3 class="mb-0 me-2">{{ $totalLogs }}</h3>
            </div>
            <p class="mb-0">{{ __('In database') }}</p>
          </div>
          <div class="avatar">
            <span class="avatar-initial rounded bg-label-primary">
              <i class="ti ti-activity ti-sm"></i>
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Filters -->
<div class="card mb-4">
  <div class="card-header border-bottom">
    <h5 class="card-title mb-0">{{ __('Search Filters') }}</h5>
  </div>
  <div class="card-body py-3">
    <div class="row g-3">
      <!-- User Filter -->
      <div class="col-12 col-md-2">
        <label class="form-label" for="filter-user">{{ __('User') }}</label>
        <select id="filter-user" class="select2 form-select" data-allow-clear="true">
          <option value="">{{ __('All Users') }}</option>
          @foreach(\App\Models\User::all() as $u)
            <option value="{{ $u->id }}">{{ $u->name }}</option>
          @endforeach
        </select>
      </div>

      <!-- Action Type Filter -->
      <div class="col-12 col-md-2">
        <label class="form-label" for="filter-action">{{ __('Action Type') }}</label>
        <select id="filter-action" class="select2 form-select" data-allow-clear="true">
          <option value="">{{ __('All Actions') }}</option>
          <option value="إنشاء">{{ __('Create') }}</option>
          <option value="تحديث">{{ __('Update') }}</option>
          <option value="حذف">{{ __('Delete') }}</option>
          <option value="تعديل إجباري">{{ __('Forced Adjustment') }}</option>
          <option value="تعديل بالقوة على الفاتورة">{{ __('Force Edit Invoice') }}</option>
        </select>
      </div>

      <!-- Table Filter -->
      <div class="col-12 col-md-2">
        <label class="form-label" for="filter-table">{{ __('Affected Table') }}</label>
        <select id="filter-table" class="select2 form-select" data-allow-clear="true">
          <option value="">{{ __('All Tables') }}</option>
          <!-- Using distinct table names from ActivityLog -->
          @foreach(\App\Models\ActivityLog::select('table_name')->distinct()->pluck('table_name') as $table)
            <option value="{{ $table }}">{{ $table }}</option>
          @endforeach
        </select>
      </div>

      <!-- Date Filter -->
      <div class="col-12 col-md-2">
        <label class="form-label" for="filter-date">{{ __('Date') }}</label>
        <input type="text" id="filter-date" class="form-control flatpickr-date" placeholder="{{ __('Select date range') }}" />
      </div>

      <!-- General Search -->
      <div class="col-12 col-md-3">
        <label class="form-label" for="filter-search">{{ __('General Search') }}</label>
        <input type="text" id="filter-search" class="form-control" placeholder="{{ __('Search in logs...') }}" />
      </div>

      <!-- Submit Button -->
      <div class="col-12 col-md-1 d-flex align-items-end">
        <button id="btn-filter" class="btn btn-primary w-100" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ __('Filter Results') }}">
          <i class="ti ti-filter"></i>
        </button>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-datatable table-responsive">
    <table class="datatables-activity-logs table">
      <thead class="border-top">
        <tr>
          <th>{{ __('ID') }}</th>
          <th>{{ __('User') }}</th>
          <th>{{ __('Action') }}</th>
          <th>{{ __('Table') }}</th>
          <th>{{ __('Record ID') }}</th>
          <th>{{ __('IP Address') }}</th>
          <th>{{ __('Date and Time') }}</th>
          <th>{{ __('Details') }}</th>
        </tr>
      </thead>
    </table>
  </div>
</div>

<!-- Modal لعرض التفاصيل -->
<div class="modal fade" id="logDetailsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header d-flex justify-content-between align-items-center">
        <h5 class="modal-title d-flex align-items-center flex-wrap gap-2" id="logDetailsTitle">
          <span>{{ __('Activity Details') }}</span>
          <span id="logModalRecordBadge" class="badge bg-label-primary font-monospace" style="display: none;"></span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
      </div>
      <div class="modal-body" id="logDetailsBody">
        <div class="text-center">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">{{ __('Loading...') }}</span>
            </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
      </div>
    </div>
  </div>
</div>

@endsection

@section('page-script')
@php
    $activityLogTranslations = [
        'loading' => __('Loading...'),
        'affectedRecordId' => __('Affected Record ID:'),
        'fetchError' => __('An error occurred while fetching details.'),
    ];
@endphp
<script type="module">
$(function () {
  const T = @json($activityLogTranslations);
  // Initialize Select2 & Flatpickr
  if ($('.select2').length) {
    $('.select2').select2();
  }
  if ($('.flatpickr-date').length) {
    $('.flatpickr-date').flatpickr({
      mode: 'range',
      dateFormat: 'Y-m-d',
      altInput: true,
      altFormat: 'Y-m-d'
    });
  }

  var dt_logs_table = $('.datatables-activity-logs');

  if (dt_logs_table.length) {
    var dt_logs = dt_logs_table.DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: "{{ route('admin.activity_logs.data') }}",
        type: 'GET',
        data: function (d) {
          d.user_id = $('#filter-user').val();
          d.date = $('#filter-date').val();
          d.action_type = $('#filter-action').val();
          d.table_name = $('#filter-table').val();
          d.general_search = $('#filter-search').val();
        }
      },
      columns: [
        { data: 'id' },
        { data: 'user' },
        { data: 'action' },
        { data: 'table_name' },
        { data: 'record_id' },
        { data: 'ip_address' },
        { data: 'created_at' },
        { data: 'actions', orderable: false, searchable: false }
      ],
      order: [[0, 'desc']],
      dom:
        '<"row me-2"' +
        '<"col-md-2"<"me-3"l>>' +
        '<"col-md-10"<"dt-action-buttons text-xl-end text-lg-start text-md-end text-start d-flex align-items-center justify-content-end flex-md-row flex-column mb-3 mb-md-0">>' +
        '>t' +
        '<"row mx-2"' +
        '<"col-sm-12 col-md-6"i>' +
        '<"col-sm-12 col-md-6"p>' +
        '>',
      language: {
        sLengthMenu: '_MENU_'
      }
    });
  }

  $('#btn-filter').on('click', function() {
    dt_logs.ajax.reload();
  });

  // عرض تفاصيل الحركة
  $(document).on('click', '.view-record', function() {
      var logId = $(this).data('id');
      $('#logDetailsModal').modal('show');
      $('#logModalRecordBadge').hide().text('');
      $('#logDetailsBody').html('<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">' + T.loading + '</span></div></div>');
      
      $.ajax({
          url: "{{ url('admin/activity-logs/show') }}/" + logId,
          type: 'GET',
          success: function(response) {
              $('#logDetailsBody').html(response.html);
              if (response.record_id) {
                  $('#logModalRecordBadge').text(T.affectedRecordId + ' #' + response.record_id).show();
              } else {
                  $('#logModalRecordBadge').hide();
              }
          },
          error: function() {
              $('#logDetailsBody').html('<div class="alert alert-danger">' + T.fetchError + '</div>');
          }
      });
  });
});
</script>
@endsection
