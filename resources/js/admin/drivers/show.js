/**
 * Driver Account Profile - Tasks DataTable
 */

'use strict';

$(function () {
  var dt_data_table = $('.datatables-users-tasks');

  $.ajaxSetup({
    headers: {
      'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
  });

  function renderTaskStatusBadge(status) {
    const map = {
      completed: { label: 'مكتملة', cls: 'bg-label-success' },
      canceled: { label: 'ملغاة', cls: 'bg-label-danger' },
      refund: { label: 'مستردة', cls: 'bg-label-danger' },
      assign: { label: 'معينة للسائق', cls: 'bg-label-warning' },
      advertised: { label: 'معلن عنها', cls: 'bg-label-secondary' },
      in_progress: { label: 'قيد التنفيذ', cls: 'bg-label-info' },
      started: { label: 'بدأت', cls: 'bg-label-info' },
      'in pickup point': { label: 'في نقطة الاستلام', cls: 'bg-label-primary' },
      loading: { label: 'جاري التحميل', cls: 'bg-label-primary' },
      'in the way': { label: 'في الطريق', cls: 'bg-label-info' },
      'in delivery point': { label: 'في نقطة التسليم', cls: 'bg-label-primary' },
      unloading: { label: 'جاري التفريغ', cls: 'bg-label-primary' }
    };
    const item = map[status] || { label: status || '—', cls: 'bg-label-secondary' };
    return `<span class="badge ${item.cls}">${item.label}</span>`;
  }

  if (dt_data_table.length) {
    var dt_data = dt_data_table.DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'admin/drivers/tasks',
        data: function (d) {
          d.status = $('#statusFilter').val();
          d.search = $('#searchFilter').val();
          d.driver = customerID;
        }
      },
      columns: [
        { data: '' },
        { data: 'task_id' },
        { data: 'status' },
        { data: 'price' },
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
          render: function () {
            return '';
          }
        },
        {
          targets: 1,
          searchable: false,
          orderable: false,
          render: function (data, type, full) {
            return `<a href="${baseUrl}admin/tasks/list/show/${full.task_id}" class="fw-bold text-primary">#${full.task_id}</a>`;
          }
        },
        {
          targets: 2,
          render: function (data, type, full) {
            return renderTaskStatusBadge(full.status);
          }
        },
        {
          targets: 3,
          render: function (data, type, full) {
            const net = (parseFloat(full.price || 0) - parseFloat(full.commission || 0)).toFixed(2);
            return `<span class="fw-semibold text-success text-nowrap">${net} SAR</span>`;
          }
        },
        {
          targets: 4,
          render: function (data, type, full) {
            return `<span class="small text-muted text-nowrap">${full.created_at}</span>`;
          }
        },
        {
          targets: 5,
          searchable: false,
          orderable: false,
          render: function (data, type, full) {
            return `
              <a href="${baseUrl}admin/tasks/list/show/${full.task_id}" class="btn btn-sm btn-icon btn-label-primary" title="عرض المهمة">
                <i class="ti ti-eye"></i>
              </a>`;
          }
        }
      ],
      order: [[1, 'desc']],
      dom: '<"row mb-2"<"col-sm-12 col-md-6"l>>t<"row mt-3"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
      lengthMenu: [10, 25, 50, 100],
      language: {
        lengthMenu: 'عرض _MENU_ مهمة',
        info: 'عرض _START_ إلى _END_ من أصل _TOTAL_ مهمة',
        infoEmpty: 'لا توجد مهام',
        zeroRecords: 'لم يتم العثور على مهام مطابقة',
        emptyTable: 'لا توجد مهام مسجلة لهذا السائق',
        paginate: {
          next: '<i class="ti ti-chevron-right"></i>',
          previous: '<i class="ti ti-chevron-left"></i>'
        }
      }
    });

    $('#statusFilter').on('change', function () {
      dt_data.draw();
    });

    let searchTimer = null;
    $('#searchFilter').on('input', function () {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(function () {
        dt_data.draw();
      }, 300);
    });

    document.dispatchEvent(new CustomEvent('dtUserReady', { detail: dt_data }));
  }
});
