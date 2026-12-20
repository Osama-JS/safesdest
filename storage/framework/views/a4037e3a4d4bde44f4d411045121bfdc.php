<?php $__env->startSection('title', __('System Activity Logs')); ?>

<?php $__env->startSection('vendor-style'); ?>
    <?php echo app('Illuminate\Foundation\Vite')([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss',
        'resources/assets/vendor/libs/select2/select2.scss',
        'resources/assets/vendor/libs/flatpickr/flatpickr.scss'
    ]); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('vendor-script'); ?>
    <?php echo app('Illuminate\Foundation\Vite')([
        'resources/assets/vendor/libs/moment/moment.js',
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.js',
        'resources/assets/vendor/libs/select2/select2.js',
        'resources/assets/vendor/libs/flatpickr/flatpickr.js'
    ]); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light"><?php echo e(__('Administration')); ?> /</span> <?php echo e(__('System Activity Logs')); ?>

</h4>

<div class="row g-4 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="card">
      <div class="card-body">
        <div class="d-flex align-items-start justify-content-between">
          <div class="content-left">
            <span><?php echo e(__('Total Activities')); ?></span>
            <div class="d-flex align-items-center my-2">
              <h3 class="mb-0 me-2"><?php echo e($totalLogs); ?></h3>
            </div>
            <p class="mb-0"><?php echo e(__('In database')); ?></p>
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
    <h5 class="card-title mb-0"><?php echo e(__('Search Filters')); ?></h5>
  </div>
  <div class="card-body py-3">
    <div class="row g-3">
      <!-- User Filter -->
      <div class="col-12 col-md-2">
        <label class="form-label" for="filter-user"><?php echo e(__('User')); ?></label>
        <select id="filter-user" class="select2 form-select" data-allow-clear="true">
          <option value=""><?php echo e(__('All Users')); ?></option>
          <?php $__currentLoopData = \App\Models\User::all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($u->id); ?>"><?php echo e($u->name); ?></option>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
      </div>

      <!-- Action Type Filter -->
      <div class="col-12 col-md-2">
        <label class="form-label" for="filter-action"><?php echo e(__('Action Type')); ?></label>
        <select id="filter-action" class="select2 form-select" data-allow-clear="true">
          <option value=""><?php echo e(__('All Actions')); ?></option>
          <option value="إنشاء"><?php echo e(__('Create')); ?></option>
          <option value="تحديث"><?php echo e(__('Update')); ?></option>
          <option value="حذف"><?php echo e(__('Delete')); ?></option>
          <option value="تعديل إجباري"><?php echo e(__('Forced Adjustment')); ?></option>
          <option value="تعديل بالقوة على الفاتورة"><?php echo e(__('Force Edit Invoice')); ?></option>
        </select>
      </div>

      <!-- Table Filter -->
      <div class="col-12 col-md-2">
        <label class="form-label" for="filter-table"><?php echo e(__('Affected Table')); ?></label>
        <select id="filter-table" class="select2 form-select" data-allow-clear="true">
          <option value=""><?php echo e(__('All Tables')); ?></option>
          <!-- Using distinct table names from ActivityLog -->
          <?php $__currentLoopData = \App\Models\ActivityLog::select('table_name')->distinct()->pluck('table_name'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $table): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($table); ?>"><?php echo e($table); ?></option>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
      </div>

      <!-- Date Filter -->
      <div class="col-12 col-md-2">
        <label class="form-label" for="filter-date"><?php echo e(__('Date')); ?></label>
        <input type="text" id="filter-date" class="form-control flatpickr-date" placeholder="<?php echo e(__('Select date range')); ?>" />
      </div>

      <!-- General Search -->
      <div class="col-12 col-md-3">
        <label class="form-label" for="filter-search"><?php echo e(__('General Search')); ?></label>
        <input type="text" id="filter-search" class="form-control" placeholder="<?php echo e(__('Search in logs...')); ?>" />
      </div>

      <!-- Submit Button -->
      <div class="col-12 col-md-1 d-flex align-items-end">
        <button id="btn-filter" class="btn btn-primary w-100" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo e(__('Filter Results')); ?>">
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
          <th><?php echo e(__('ID')); ?></th>
          <th><?php echo e(__('User')); ?></th>
          <th><?php echo e(__('Action')); ?></th>
          <th><?php echo e(__('Table')); ?></th>
          <th><?php echo e(__('Record ID')); ?></th>
          <th><?php echo e(__('IP Address')); ?></th>
          <th><?php echo e(__('Date and Time')); ?></th>
          <th><?php echo e(__('Details')); ?></th>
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
          <span><?php echo e(__('Activity Details')); ?></span>
          <span id="logModalRecordBadge" class="badge bg-label-primary font-monospace" style="display: none;"></span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php echo e(__('Close')); ?>"></button>
      </div>
      <div class="modal-body" id="logDetailsBody">
        <div class="text-center">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden"><?php echo e(__('Loading...')); ?></span>
            </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal"><?php echo e(__('Close')); ?></button>
      </div>
    </div>
  </div>
</div>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
<?php
    $activityLogTranslations = [
        'loading' => __('Loading...'),
        'affectedRecordId' => __('Affected Record ID:'),
        'fetchError' => __('An error occurred while fetching details.'),
    ];
?>
<script type="module">
$(function () {
  const T = <?php echo json_encode($activityLogTranslations, 15, 512) ?>;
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
        url: "<?php echo e(route('admin.activity_logs.data')); ?>",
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
          url: "<?php echo e(url('admin/activity-logs/show')); ?>/" + logId,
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
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/admin/activity-logs/index.blade.php ENDPATH**/ ?>