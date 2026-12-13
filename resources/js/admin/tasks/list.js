/**
 * Page User List
 */

'use strict';
import { set } from 'lodash';
import { deleteRecord, showAlert, showBlockAlert, generateFields, showFormModal, connectTeam } from '../../ajax';
import writtenNumber from 'written-number';

writtenNumber.defaults.lang = 'ar';

// Datatable (jquery)
$(function () {
  // Variable declaration for table
  var dt_data_table = $('.datatables-tasks'),
    userView = baseUrl + 'admin/customers/account/';

  var select_driver = $('.task-drivers-select2');
  if (select_driver.length) {
    var $this = select_driver;

    $this.wrap('<div class="position-relative"></div>').select2({
      allowClear: true,
      placeholder: 'All drivers',
      dropdownParent: $this.parent(),
      closeOnSelect: false,
      ajax: {
        url: baseUrl + 'admin/drivers/git',
        dataType: 'json',
        delay: 250,
        data: function (params) {
          return {
            search: params.term
          };
        },
        processResults: function (data) {
          console.log(data);
          return {
            results: data.map(driver => ({
              id: driver.id,
              text: driver.name
            }))
          };
        },
        cache: true
      }
    });
  }

  var select_team = $('.task-teams-select2');
  if (select_team.length) {
    var $this = select_team;
    $this.wrap('<div class="position-relative"></div>').select2({
      allowClear: true,
      placeholder: 'Select team',
      dropdownParent: $this.parent(),
      closeOnSelect: false
    });
  }

  // ajax setup
  $.ajaxSetup({
    headers: {
      'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
  });

  var start_from;
  var end_to;

  // Users datatable
  if (dt_data_table.length) {
    var dt_data = dt_data_table.DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'admin/tasks/list/data',
        data: function (d) {
          d.from_date = start_from;
          d.to_date = end_to;
          d.owner = $('#owner-fillter').val();
          d.team = $('#team-fillter').val();
          d.driver = $('#driver-fillter').val();
          d.status_filter = $('#statusFilter').val();
          d.gotech_filter = $('#gotech-fillter').val();
          // البحث من الحقل المخصص
          if ($('#searchFilter').val()) {
            d.search = { value: $('#searchFilter').val() };
          }
        }
      },
      columns: [
        { data: '' }, // للـ control (responsive)
        { data: 'id' }, // للـ checkboxes
        { data: 'id' }, // الترقيم التسلسلي
        { data: 'customer_task_number' },
        { data: 'order' }, // الاسم مع الأفاتار
        { data: 'price', visible: (typeof canViewTotalPrice !== 'undefined' && canViewTotalPrice) }, // السعر الإجمالي (يظهر فقط لمن لديه الصلاحية)
        { data: 'driver_price' }, // الاسم مع الأفاتار
        { data: 'team' }, // البريد
        { data: 'driver' }, // الجوال
        { data: 'vehicle_info' }, // المركبة
        { data: 'owner' }, // المالك
        { data: 'address' }, // العنوان
        { data: 'start' }, // التاريخ
        { data: 'complete' }, // التاريخ
        { data: 'status' }, // الحالة
        { data: 'task' }, // الدفع
        { data: null }, // closed
        { data: null } // actions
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
          responsivePriority: 3,
          render: function (data, type, full, meta) {
            // لا يمكن تحديد المهام المرتبطة بسائق
            if (full.driver !== '-') {
              return '';
            }
            return `<input type="checkbox" class="form-check-input dt-checkboxes" value="${full.id}">`;
          }
        },
        {
          targets: 2,
          searchable: false,
          orderable: false,
          responsivePriority: 1,
          render: function (data, type, full, meta) {
            let html = `<div class="d-flex flex-column align-items-start gap-1">`;
            html += `<span class="fw-bold text-heading">#${full.id}</span>`;

            // ممولة داخلياً
            if (full.investor_name) {
              html += `<span class="badge bg-label-info py-0 px-1 text-wrap" style="font-size:11px;" title="ممولة من مستثمر داخلي"><i class="ti ti-user-dollar me-1"></i>مستثمر: ${full.investor_name}</span>`;
            }

            // حالة Go-Tech / Go-Trans
            const gotechStatus = (full.gotech_status || '').toLowerCase();
            if (gotechStatus === 'available' || gotechStatus === 'pending_funding') {
              html += `<span class="badge bg-warning text-dark py-1 px-1.5 d-inline-flex align-items-center gap-1 shadow-xs" title="مربوطة بـ Go-Tech ومعروضة في سوق التمويل ولم تُموّل بعد">
                <span class="spinner-grow spinner-grow-sm text-dark" style="width: 7px; height: 7px;" role="status"></span>
                <span class="fw-bold" style="font-size: 11px;">Go-Tech: لم تمول بعد</span>
              </span>`;
              if (full.gotech_task_number) {
                html += `<small class="text-muted font-monospace" style="font-size: 10px;">${full.gotech_task_number}</small>`;
              }
            } else if (gotechStatus === 'funded') {
              html += `<span class="badge bg-success py-1 px-1.5 d-inline-flex align-items-center gap-1 shadow-xs" title="تم تمويل هذه المهمة بنجاح من Go-Tech">
                <i class="ti ti-check fs-6"></i>
                <span class="fw-bold" style="font-size: 11px;">Go-Tech: ممولة بنجاح</span>
              </span>`;
              if (full.gotech_task_number) {
                html += `<small class="text-success font-monospace" style="font-size: 10px;">${full.gotech_task_number}</small>`;
              }
            } else if (gotechStatus === 'completed') {
              html += `<span class="badge bg-primary py-1 px-1.5 d-inline-flex align-items-center gap-1" title="مكتملة وممولة">
                <i class="ti ti-circle-check fs-6"></i>
                <span style="font-size: 11px;">Go-Tech: مكتملة وممولة</span>
              </span>`;
            } else if (gotechStatus === 'cancelled' || gotechStatus === 'cancelled_by_company') {
              html += `<span class="badge bg-label-secondary py-0 px-1" title="ملغاة من Go-Tech" style="font-size: 10px;">
                <i class="ti ti-ban me-1"></i>Go-Tech: ملغاة
              </span>`;
            }

            html += `</div>`;
            return html;
          }
        },
        {
          targets: 3,
          render: function (data, type, full, meta) {
            return full.customer_task_number
              ? `<span class="badge bg-info">C#${full.customer_task_number}</span>`
              : `<span>-</span>`;
          }
        },
        {
          targets: 4,
          render: function (data, type, full, meta) {
            return `<span>${full.order || '-'}</span>`;
          }
        },
        {
          targets: 5,
          responsivePriority: 2,
          className: 'text-nowrap w-auto',
          render: function (data, type, full, meta) {
            return `<span class="border border-primary rounded text-primary px-2"><strong>${full.price} SAR</strong></span>`;
          }
        },
        {
          targets: 6,
          responsivePriority: 2,
          className: 'text-nowrap w-auto',
          render: function (data, type, full, meta) {
            return `<span class="border border-info rounded text-info px-2"><strong>${full.driver_price} SAR</strong></span>`;
          }
        },
        {
          targets: 7,
          render: function (data, type, full, meta) {
            return `<span>${full.team}</span>`;
          }
        },
        {
          targets: 8,
          responsivePriority: 7,
          render: function (data, type, full, meta) {
            if (full.driver === '-') {
              return `<span>-</span>`;
            }
            const clearanceBadge = full.clearance_last_sent
              ? `<span class="badge bg-label-primary py-0 px-1" style="font-size:0.68rem;" title="${ddEsc(full.clearance_last_sent.date || '')}"><i class="ti ti-check me-1"></i>فسح: ${ddEsc(full.clearance_last_sent.recipient)}</span>`
              : '';
            const permitBadge = full.permit_last_sent
              ? `<span class="badge bg-label-success py-0 px-1" style="font-size:0.68rem;" title="${ddEsc(full.permit_last_sent.date || '')}"><i class="ti ti-check me-1"></i>تصريح: ${ddEsc(full.permit_last_sent.recipient)}</span>`
              : '';
            const sentHistoryBadges =
              clearanceBadge || permitBadge
                ? `<div class="d-flex gap-1 flex-wrap mt-1">${clearanceBadge}${permitBadge}</div>`
                : '';

            const docButtons =
              typeof canSendClearancePermit !== 'undefined' && canSendClearancePermit
                ? `
              <div class="d-flex gap-1 flex-wrap mt-2">
                <button type="button" class="btn btn-xs btn-label-primary btn-driver-doc" data-type="clearance" data-task-id="${full.id}" data-driver-name="${String(full.driver.name || '').replace(/"/g, '&quot;')}" title="إرسال ملف الفسح">
                  <i class="ti ti-file-certificate me-1"></i>ملف الفسح
                </button>
                <button type="button" class="btn btn-xs btn-label-success btn-driver-doc" data-type="permit" data-task-id="${full.id}" data-driver-name="${String(full.driver.name || '').replace(/"/g, '&quot;')}" title="إرسال ملف التصريح">
                  <i class="ti ti-id-badge-2 me-1"></i>ملف التصريح
                </button>
              </div>${sentHistoryBadges}`
                : sentHistoryBadges;
            return `
            <p class="p-0 m-0">ID: ${full.driver.id}</p>
            <p class="p-0 m-0">Name: ${full.driver.name}</p>
            <p class="p-0 m-0">Email: ${full.driver.email}</p>
            <p class="p-0 m-0">Username: ${full.driver.username}</p>
            ${docButtons}
            `;
          }
        },
        {
          targets: 9,
          render: function (data, type, full, meta) {
            if (!full.vehicle_info) return '<span>-</span>';
            return `
              <div class="d-flex flex-column">
                <span class="text-nowrap fw-medium text-heading">${full.vehicle_info.truck_name}</span>
                <small class="text-truncate text-muted">${full.vehicle_info.type} (${full.vehicle_info.size})</small>
              </div>
            `;
          }
        },
        {
          targets: 10,
          render: function (data, type, full, meta) {
            return `<span>${full.owner} <br> (${full.owner_info})</span>`;
          }
        },
        {
          targets: 11,
          render: function (data, type, full, meta) {
            return `<span>${full.address}</span>`;
          }
        },
        {
          targets: 12,
          render: function (data, type, full, meta) {
            return `<span>${full.start}</span>`;
          }
        },
        {
          targets: 13,
          render: function (data, type, full, meta) {
            return `<span>${full.complete}</span>`;
          }
        },
        {
          targets: 14,
          responsivePriority: 4,
          render: function (data, type, full, meta) {
            let colorClass = '';

            switch (full.status) {
              case 'advertised':
                colorClass = 'badge bg-secondary'; // رمادي
                break;
              case 'in_progress':
                colorClass = 'badge bg-primary'; // أزرق
                break;
              case 'assign':
                colorClass = 'badge bg-info'; // سماوي
                break;
              case 'accepted':
                colorClass = 'badge bg-warning text-dark'; // أصفر
                break;
              case 'start':
                colorClass = 'badge bg-dark'; // أسود
                break;
              case 'completed':
                colorClass = 'badge bg-success'; // أخضر
                break;
              case 'canceled':
                colorClass = 'badge bg-danger'; // أحمر
                break;
              default:
                colorClass = 'badge bg-light text-dark'; // افتراضي
            }

            return `<span class="w-100 text-center ${colorClass} status-record" style="cursor: pointer;" data-id="${full.id}" data-name="${full.id}" data-status="${full.status}" title="${__('Change Status')}">${full.status.replace('_', ' ')}</span>`;
          }
        },
        {
          targets: 15,
          responsivePriority: 5,
          render: function (data, type, full, meta) {
            let colorClass = '';
            switch (full.payment) {
              case 'waiting':
                colorClass = 'badge bg-secondary';
                break;
              case 'completed':
                colorClass = 'badge bg-primary';
                break;
              case 'just_commission':
                colorClass = 'badge bg-info';
                break;
              default:
                colorClass = 'badge bg-light text-dark';
            }

            let html = `<div class="d-flex flex-column align-items-center gap-1">`;
            html += `<span class="w-100 text-center ${colorClass}">${full.payment ? full.payment.replace('_', ' ') : '-'}</span>`;

            const gotechStatus = (full.gotech_status || '').toLowerCase();
            if (gotechStatus === 'funded' || gotechStatus === 'completed') {
              html += `<span class="badge bg-success w-100 py-1 d-inline-flex align-items-center justify-content-center gap-1 shadow-xs" style="font-size:10px;"><i class="ti ti-cash fs-6"></i> ممولة (Go-Tech)</span>`;
            } else if (gotechStatus === 'available' || gotechStatus === 'pending_funding') {
              html += `<span class="badge bg-warning text-dark w-100 py-1 d-inline-flex align-items-center justify-content-center gap-1" style="font-size:10px;"><i class="ti ti-hourglass fs-6"></i> لم تمول بعد (Go-Tech)</span>`;
            }

            html += `</div>`;
            return html;
          }
        },
        {
          targets: 16,
          responsivePriority: 7,
          render: function (data, type, full, meta) {
            if (full.closed) {
              var deliveryHtml = '';
              if (full.delivery) {
                deliveryHtml =
                  '<br><span class="text-muted small fw-medium mt-1 d-block" style="font-size: 0.75rem;">Delivery Number: ' +
                  full.delivery +
                  '</span>';
              }
              return '<span class="badge bg-success">Closed</span>' + deliveryHtml;
            }
            return '<span class="badge bg-danger">No</span>';
          }
        },
        {
          targets: 17,
          title: __('Actions'),
          searchable: false,
          orderable: false,
          responsivePriority: 3,
          render: function (data, type, full, meta) {
            // تحديد إمكانية الحذف بناءً على الحالة
            const canDelete =
              ['in_progress', 'advertised'].includes(full.status) &&
              full.payment !== 'completed' &&
              full.payment !== 'pending' &&
              !full.closed;

            const canForceEdit =
              (typeof canForceUpdateTasks === 'undefined' || canForceUpdateTasks) &&
              !['cancelled', 'cancel', 'canceled', 'refund', 'refunded'].includes((full.status || '').toLowerCase()) &&
              !full.refunded;

            const brokersCount = full.brokers_count ?? 0;
            const canSeeBrokers = typeof canViewCommissions !== 'undefined' && canViewCommissions;

            return `
              <div class="d-flex align-items-center gap-1">
                ${canSeeBrokers ? `
                  <button type="button" class="btn btn-xs btn-outline-info view-task-brokers-breakdown-btn d-inline-flex align-items-center gap-1 px-2 py-1" data-id="${full.id}" data-bs-toggle="tooltip" title="${__('عرض الوسطاء')}">
                    <i class="ti ti-users"></i>
                    <span class="badge ${brokersCount > 0 ? 'bg-info text-white' : 'bg-label-secondary'} rounded-pill ms-1" style="font-size: 11px;">${brokersCount}</span>
                  </button>
                ` : ''}

                <div class="dropdown">
                  <button class="btn btn-sm btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                    <i class="ti ti-dots-vertical"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    ${canSeeBrokers ? `<li><a href="javascript:;" class="dropdown-item view-task-brokers-breakdown-btn" data-id="${full.id}"><i class="ti ti-users me-2"></i>${__('عرض الوسطاء')} (${brokersCount})</a></li>` : ''}
                    <li><a href="javascript:;" class="dropdown-item payment-task"  data-id="${full.id}"><i class="ti ti-credit-card me-2"></i>${__('Payment Task')}</a></li>
                    ${1 == 1 ? `<li><a href="javascript:;" class="dropdown-item connect-task"  data-id="${full.id}">${__('Connect')}</a></li>` : ''}
                    <li><a href="${baseUrl}admin/tasks/list/show/${full.id}" class="dropdown-item" data-id="${full.id}"><i class="ti ti-eye me-2"></i>${__('View Details')}</a></li>
                    <li><a href="javascript:;" class="dropdown-item status-record" data-id="${full.id}" data-name="${full.id}" data-status="${full.status}"><i class="ti ti-switch-horizontal me-2"></i>${__('Change Status')}</a></li>
                    ${full.closed ? '' : `<li><a href="javascript:;" class="dropdown-item closed-record" data-id="${full.id}" ><i class="ti ti-lock me-2"></i>${__('Close Task')}</a></li>`}
                    ${full.status === 'in_progress' && full.driver === '-' ? `<li><a href="javascript:;" class="dropdown-item share-task-whatsapp" data-id="${full.id}" data-price="${full.driver_price}" data-pickup="${full.pickup_address}" data-delivery="${full.delivery_address}" data-truck-name="${full.vehicle_info ? full.vehicle_info.truck_name : '-'}" data-vehicle-type="${full.vehicle_info ? full.vehicle_info.type : '-'}" data-vehicle-size="${full.vehicle_info ? full.vehicle_info.size : '-'}" data-customer="${full.customer_task_number}"><i class="ti ti-brand-whatsapp me-2"></i>${__('Share on WhatsApp')}</a></li>` : ''}
                    ${full.order ? `<li><a href="javascript:;" class="dropdown-item share-order-whatsapp" data-order-id="${full.order}" data-task-id="${full.id}"><i class="ti ti-brand-whatsapp me-2"></i>${__('Share Order on WhatsApp')}</a></li>` : ''}
                    <li><a href="javascript:;" class="dropdown-item  refund-task" data-id="${full.id}"><i class="ti ti-arrow-back me-2"></i>${__('Refund Task')}</a></li>
                    <li><a href="javascript:;" class="dropdown-item  fix-connection-task" data-id="${full.id}">${__('Fix Connection')}</a></li>
                    ${!full.closed ? `<li><a href="${baseUrl}admin/tasks/tracking/${full.id}" target="_blank" class="dropdown-item "><i class="ti ti-map-pin me-2"></i>${__('Tracking Task')}</a></li>` : ``}
                    <li><a href="${baseUrl}admin/tasks/${full.id}/report" class="dropdown-item task-report" data-id="${full.id}"><i class="ti ti-file me-2"></i>${__('download task status report')}</a></li>
                    <li><a href="javascript:;" class="dropdown-item edit-task-broker" data-id="${full.id}"><i class="ti ti-truck me-2"></i>${__('Connect Broker')}</a></li>

                    ${(full.gotech_status === 'available' || full.gotech_status === 'pending_funding') ? `
                      <li><hr class="dropdown-divider"></li>
                      <li><a href="javascript:;" class="dropdown-item text-warning check-gotech-status" data-id="${full.id}"><i class="ti ti-refresh me-2"></i>${__('فحص حالة التمويل (Go-Tech)')}</a></li>
                      ${(typeof canCancelGoTech === 'undefined' || canCancelGoTech) ? `
                        <li><a href="javascript:;" class="dropdown-item text-danger cancel-gotech-task" data-id="${full.id}" data-funded="0"><i class="ti ti-circle-x me-2"></i>${__('إلغاء الطرح في Go-Tech')}</a></li>
                      ` : ''}
                    ` : ''}
                    ${(full.gotech_status === 'funded' || full.gotech_status === 'completed') ? `
                      <li><hr class="dropdown-divider"></li>
                      <li><a href="javascript:;" class="dropdown-item text-success check-gotech-status" data-id="${full.id}"><i class="ti ti-check me-2"></i>${__('تفاصيل التمويل (Go-Tech)')}</a></li>
                      ${(full.gotech_status === 'funded' && (typeof canCancelGoTech === 'undefined' || canCancelGoTech)) ? `
                        <li><a href="javascript:;" class="dropdown-item text-danger cancel-gotech-task" data-id="${full.id}" data-funded="1"><i class="ti ti-unlink me-2"></i>${__('فك ارتباط Go-Tech وإلغاء التمويل')}</a></li>
                      ` : ''}
                    ` : ''}

                    ${canDelete ? `<li><hr class="dropdown-divider"></li><li><a href="javascript:;" class="dropdown-item text-danger delete-task" data-id="${full.id}" data-status="${full.status}" data-payment="${full.payment}"><i class="ti ti-trash me-1"></i>${__('Delete Task')}</a></li>` : ''}
                  </ul>
                </div>
              </div>`;
          }
        }
      ],
      order: [[1, 'desc']],
      dom:
        '<"row"' +
        '<"col-md-2"l>' +
        '<"col-md-10 d-flex justify-content-end"fB>' +
        '>t' +
        '<"row mt-3"' +
        '<"col-md-6"i>' +
        '<"col-md-6"p>' +
        '>',
      lengthMenu: [10, 25, 50, 100],
      language: {
        sLengthMenu: '_MENU_',
        search: '',
        searchPlaceholder: 'Search...',
        info: 'Showing _START_ to _END_ of _TOTAL_ entries',
        paginate: {
          next: '<i class="ti ti-chevron-right"></i>',
          previous: '<i class="ti ti-chevron-left"></i>'
        }
      },
      buttons: [
        `<label class='me-2'>
          <select id="statusFilter" class="form-select d-inline-block w-auto ms-2 mt-5">
        <option value="">All Status</option>
        <option value="advertised">Advertised</option>
        <option value="in_progress">In Progress</option>
        <option value="assign">Assign</option>
        <option value="started">Started</option>
        <option value="in pickup point">In Pickup Point</option>
        <option value="loading">Loading</option>
        <option value="in the way">In The Way</option>
        <option value="in delivery point">In Delivery Point</option>
        <option value="unloading">Unloading</option>
        <option value="completed">Completed</option>
        <option value="canceleds">canceled</option>
      </select>

        </label>`,
        ` <label class="me-2">
              <input id="searchFilter" class="form-control d-inline-block w-auto ms-2 mt-5" placeholder="Search Tasks" />
          </label>`
      ],
      responsive: {
        details: {
          display: $.fn.dataTable.Responsive.display.modal({
            header: function (row) {
              var data = row.data();
              return 'Details of ' + data.name;
            }
          }),
          type: 'column',
          renderer: function (api, rowIdx, columns) {
            var data = $.map(columns, function (col) {
              return col.hidden && col.title
                ? `<tr data-dt-row="${col.rowIndex}" data-dt-column="${col.columnIndex}">
                      <td>${col.title}:</td>
                      <td>${col.data}</td>
                   </tr>`
                : '';
            }).join('');
            return $('<table class="table"/><tbody />').append(data);
          }
        }
      }
    });

    $('#statusFilter').on('change', function () {
      dt_data.draw();
    });

    $('#searchFilter').on('input', function () {
      dt_data.draw();
    });

    document.dispatchEvent(new CustomEvent('dtUserReady', { detail: dt_data }));
  }

  document.addEventListener('formSubmitted', function (event) {
    $('.form_submit').trigger('reset');

    setTimeout(() => {
      $('#submitModal').modal('hide');
      $('#paymentModal').modal('hide');
      $('#closedModal').modal('hide');
      $('#checkPaymentModal').modal('hide');
      $('#brokerModal').modal('hide');
      $('#assignTitle').html('');
      $('#refundModal').html('');
    }, 1500);

    if (dt_data) {
      dt_data.draw();
    }
  });

  $(document).on('click', '.status-record', function () {
    const id = $(this).data('id');
    const name = $(this).data('name');
    const status = $(this).data('status');

    const fields = `
        <input type="hidden" name="id" value="${id}">
        <select class="form-select" name="status">
          <option value="in_progress" ${status === 'in_progress' ? 'selected' : ''}>in progress</option>
          <option value="started" ${status === 'started' ? 'selected' : ''}>started</option>
          <option value="in pickup point" ${status === 'in pickup point' ? 'selected' : ''}>in pickup point</option>
          <option value="loading" ${status === 'loading' ? 'selected' : ''}>loading</option>
          <option value="in the way" ${status === 'in the way' ? 'selected' : ''}>in the way</option>
          <option value="in delivery point" ${status === 'in delivery point' ? 'selected' : ''}>in delivery point</option>
          <option value="unloading" ${status === 'unloading' ? 'selected' : ''}>unloading</option>
          <option value="completed" ${status === 'completed' ? 'selected' : ''}>completed</option>
          <option value="invoiced" ${status === 'invoiced' ? 'selected' : ''}>Invoiced</option>
          <option value="canceled" ${status === 'canceled' ? 'selected' : ''}>canceled</option>
        </select>
      `;

    showFormModal({
      title: `Change Task: ${name} Status`,
      icon: 'info',
      fields: fields,
      url: `${baseUrl}admin/tasks/status`,
      method: 'POST',
      dataTable: dt_data
    });
  });

  document.addEventListener('statusChange', function (event) {
    if (dt_data) {
      dt_data.draw();
    }
  });

  $(document).on('click', '.edit-task-broker', function () {
    const id = $(this).data('id');

    $.get(`${baseUrl}admin/tasks/broker/edit/${id}`, function (data) {
      if (data.status === 2) {
        showAlert('error', data.error);
        return;
      }
      $('#broker-task-id').val(data.data.id);
      
      $('#task-brokers-container').empty();
      taskBrokerIndex = 0;
      if (data.data.brokers && data.data.brokers.length > 0) {
        data.data.brokers.forEach(broker => {
          let $row = $(createTaskBrokerRow(taskBrokerIndex));
          $row.find('[name="brokers['+taskBrokerIndex+'][broker_id]"]').val(broker.pivot.broker_id);
          $row.find('[name="brokers['+taskBrokerIndex+'][commission_type]"]').val(broker.pivot.commission_type);
          $row.find('[name="brokers['+taskBrokerIndex+'][commission_value]"]').val(broker.pivot.commission_value);
          $('#task-brokers-container').append($row);
          const $select = $row.find('.broker-select');
          $select.wrap('<div class="position-relative"></div>').select2({
            dropdownParent: $select.parent(),
            width: '100%'
          });
          taskBrokerIndex++;
        });
      }
      $('#brokerModal').modal('show');
      $('#brokerTitle').html(`${__('Connect Broker')}: <span class="bg-info text-white px-2 rounded">#${id}</span>`);
    });
  });

  // Handler for View Brokers Breakdown Modal
  $(document).off('click', '.view-task-brokers-breakdown-btn').on('click', '.view-task-brokers-breakdown-btn', function (e) {
    e.preventDefault();
    const $btn = $(this);
    const taskId = $btn.data('id');

    console.group('%c[Brokers Breakdown - list.js] Clicked! Task ID: ' + taskId, 'background: #0d6efd; color: white; padding: 3px 8px; border-radius: 4px; font-weight: bold;');
    console.log('1. Click Target:', this);
    console.log('2. Task ID:', taskId);

    if (!taskId) {
      console.error('[Brokers Breakdown] Error: No task ID found!');
      console.groupEnd();
      return;
    }

    if (typeof canViewCommissions !== 'undefined' && !canViewCommissions) {
      console.warn('[Brokers Breakdown] Permission Denied: view_task_commissions is required!');
      Swal.fire({
        icon: 'error',
        title: 'غير مصرح',
        text: 'ليس لديك صلاحية لعرض عمولات وتفاصيل الوسطاء.'
      });
      console.groupEnd();
      return;
    }

    const modalEl = document.getElementById('viewBrokersBreakdownModal');
    console.log('3. Modal Element (#viewBrokersBreakdownModal):', modalEl);

    if (!modalEl) {
      console.error('[Brokers Breakdown] Modal element #viewBrokersBreakdownModal NOT in DOM!');
      console.groupEnd();
      return;
    }

    const showModal = () => {
      if (typeof $ !== 'undefined' && typeof $('#viewBrokersBreakdownModal').modal === 'function') {
        console.log('4. Opening modal via jQuery: $(\'#viewBrokersBreakdownModal\').modal(\'show\')');
        $('#viewBrokersBreakdownModal').modal('show');
      } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        console.log('4. Opening modal via bootstrap.Modal');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }
    };

    const hideModal = () => {
      if (typeof $ !== 'undefined' && typeof $('#viewBrokersBreakdownModal').modal === 'function') {
        $('#viewBrokersBreakdownModal').modal('hide');
      } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
      }
    };

    showModal();

    $('#vbb-task-id-badge').text('#' + taskId);
    $('#vbb-loading').show();
    $('#vbb-content').hide();

    const apiBase = typeof baseUrl !== 'undefined' ? baseUrl : (typeof window.baseUrl !== 'undefined' ? window.baseUrl : '/');
    const targetUrl = `${apiBase}admin/tasks/brokers-breakdown/${taskId}`;

    console.log('5. Sending AJAX:', targetUrl);

    $.ajax({
      url: targetUrl,
      type: 'GET',
      dataType: 'json',
      success: function (res, _status, xhr) {
        console.log('%c6. AJAX Response (HTTP ' + xhr.status + '):', 'color: green; font-weight: bold;', res);

        if (res.status !== 1) {
          console.warn('[Brokers Breakdown] Non-success response:', res);
          hideModal();
          Swal.fire({
            icon: 'error',
            title: 'خطأ',
            text: res.error || 'تعذر تحميل بيانات الوسطاء'
          });
          console.groupEnd();
          return;
        }

        const d = res.data;
        console.log('7. Loaded Data for Breakdown:', d);

        $('#vbb-loading').hide();
        $('#vbb-content').show();

        const taskStatus = d.closed ? 'مغلقة' : d.status;
        $('#vbb-task-subtitle').text(`حالة المهمة: ${taskStatus} | السائق: ${d.driver ? d.driver.name : '-'}`);

        $('#vbb-total-price').text(parseFloat(d.total_price || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ر.س');
        $('#vbb-driver-price').text(parseFloat(d.driver ? d.driver.driver_price : 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ر.س');
        $('#vbb-driver-name').text((d.driver ? d.driver.name : '-') + (d.driver && d.driver.team && d.driver.team !== '-' ? ` (${d.driver.team})` : ''));
        
        $('#vbb-brokers-share').text(parseFloat(d.total_brokers_share || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ر.س');
        $('#vbb-brokers-count-text').text(`${d.brokers_count} ${d.brokers_count === 1 ? 'وسيط' : 'وسطاء'}`);

        $('#vbb-platform-remaining').text(parseFloat(d.platform_remaining || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ر.س');
        $('#vbb-platform-gross-text').text(`إجمالي العمولة: ${parseFloat(d.platform_gross || 0).toFixed(2)} ر.س`);

        const total = parseFloat(d.total_price) || 1;
        const driverPct = Math.min(100, (parseFloat(d.driver ? d.driver.driver_price : 0) / total) * 100);
        const brokersPct = Math.min(100, (parseFloat(d.total_brokers_share || 0) / total) * 100);
        const platformPct = Math.max(0, 100 - driverPct - brokersPct);

        $('#vbb-bar-driver').css('width', driverPct + '%').attr('title', `السائق: ${driverPct.toFixed(1)}%`);
        $('#vbb-bar-brokers').css('width', brokersPct + '%').attr('title', `الوسطاء: ${brokersPct.toFixed(1)}%`);
        $('#vbb-bar-platform').css('width', platformPct + '%').attr('title', `المنصة: ${platformPct.toFixed(1)}%`);

        const $tbody = $('#vbb-brokers-table-body');
        $tbody.empty();

        if (d.brokers && d.brokers.length > 0) {
          $('#vbb-no-brokers').hide();
          d.brokers.forEach((b, idx) => {
            const paidBadge = b.is_paid
              ? '<span class="badge bg-label-success"><i class="ti ti-check me-1"></i>تم الإيداع بالمحفظة</span>'
              : '<span class="badge bg-label-warning"><i class="ti ti-clock me-1"></i>بانتظار الصرف</span>';

            const sourceBadge = b.source_type === 'direct'
              ? '<span class="badge bg-label-primary">مباشر على المهمة</span>'
              : '<span class="badge bg-label-info">' + b.source + '</span>';

            const row = `
              <tr>
                <td class="fw-bold">${idx + 1}</td>
                <td>
                  <div class="fw-bold text-dark">${b.name}</div>
                  <small class="text-muted"><i class="ti ti-phone me-1"></i>${b.phone}</small>
                </td>
                <td>${sourceBadge}</td>
                <td>
                  <span class="badge bg-label-secondary font-monospace">${b.commission_text}</span>
                </td>
                <td>
                  <span class="fw-bold text-success fs-6">${parseFloat(b.share).toLocaleString('en-US', {minimumFractionDigits: 2})} ر.س</span>
                </td>
                <td>${paidBadge}</td>
              </tr>
            `;
            $tbody.append(row);
          });
        } else {
          $('#vbb-no-brokers').show();
        }

        $('#vbb-connect-more-btn, #vbb-empty-connect-btn').off('click').on('click', function () {
          hideModal();
          $(`.edit-task-broker[data-id="${taskId}"]`).first().trigger('click');
        });

        console.groupEnd();
      },
      error: function (xhr, status, error) {
        console.error('%c[Brokers Breakdown] Request FAILED:', 'background: red; color: white;', {
          status: xhr.status,
          statusText: xhr.statusText,
          responseText: xhr.responseText,
          error: error
        });
        hideModal();
        Swal.fire({
          icon: 'error',
          title: 'خطأ (' + xhr.status + ')',
          text: 'فشل الاتصال بالخادم لجلب بيانات الوسطاء: ' + (xhr.responseJSON?.message || error || 'خطأ غير معروف')
        });
        console.groupEnd();
      }
    });
  });

  let taskBrokerIndex = 0;
  function createTaskBrokerRow(index) {
    return $('#task-broker-row-template').html().replaceAll('{index}', index);
  }

  $(document).on('click', '#add-task-broker-row', function() {
    const $newRow = $(createTaskBrokerRow(taskBrokerIndex++));
    $('#task-brokers-container').append($newRow);
    const $select = $newRow.find('.broker-select');
    $select.wrap('<div class="position-relative"></div>').select2({
      dropdownParent: $select.parent(),
      width: '100%'
    });
  });

  $(document).on('click', '.remove-task-broker-row', function() {
    $(this).closest('.broker-row').remove();
  });

  $('#owner-fillter').on('change', function () {
    dt_data.draw();
  });
  $('#team-fillter').on('change', function () {
    dt_data.draw();
  });
  $('#driver-fillter').on('change', function () {
    dt_data.draw();
  });
  $('#gotech-fillter').on('change', function () {
    dt_data.draw();
  });
  $('.dataTables_filter').hide();

  $(document).on('click', '.payment-task', function () {
    const id = $(this).data('id');
    $.get(`${baseUrl}admin/tasks/payment/${id}`, function (data) {
      console.log(data);
      if (data.owner !== 'customer') {
        $('#wallet-option').hide();
      } else {
        $('#wallet-option').show();
      }
      if (data.status === 2) {
        showAlert('error', data.error);
        return;
      } else if (data.status === 3) {
        showAlert('success', data.message);
        $('#assignTitle').html(`Check Payment Task: <span class="bg-info text-white px-2 rounded">#${id}</span>`);
        $('#checkPaymentModal').modal('show');
        $('#task-payment-id').val(id);

        if (!data.data) {
          showAlert('error', 'Payment details not found.');
          return;
        }

        var checkButtons = '';
        if (data.data.status === 'pending') {
          checkButtons = `
            <button type="button" data-id="${data.data.reference_id}"  class="btn btn-primary confirm-payment">Confirm the payment</button>
            <button type="button" data-id="${data.data.reference_id}"  class="btn btn-danger cancel-payment">Undo the process</button>

            <div class="alert alert-danger mt-2">When you cancel a payment, it will be completely deleted along with its files.</div>`;
        } else if (data.data.status === 'failed') {
          checkButtons = `
            <div class="alert alert-danger mt-2">The payment attempt has failed. You can try paying again.</div>
            <button type="button" data-id="${data.data.reference_id}" class="btn btn-danger cancel-payment">Try Again</button>`;
        }

        var checkHtml = `
        <div class="alert alert-light alert-dismissible">
          <h4 class="alert-heading">Check Payment</h4>
          ${
            data.data.is_investor_payment
              ? `<div class="alert alert-info py-2 mb-3 shadow-sm border-start border-4 border-info">
                  <i class="ti ti-user-check me-1"></i>
                  This task was funded by investor: <strong>${data.data.investor_name}</strong>
                 </div>`
              : ''
          }
          <p>Task ID: <span class="px-3 py-0 bg-info text-white rounded">#${data.data.reference_id}</span></p>
          <p>Transaction ID: <span class="px-3 py-0 bg-info text-white rounded">#${data.data.id}</span></p>
          <p>Amount: <span class="px-3 py-0 bg-info text-white rounded">${data.data.amount} SAR </span></p>
          <p>Payment Method: <span class="px-3 py-0 bg-info text-white rounded"> ${data.data.payment_type} </span></p>
          <p>Payment Status: <span class="px-3 py-0 bg-warning text-white rounded">${data.data.status}</span></p>
          ${
            data.data.payment_type !== 'credit' && data.data.receipt_image
              ? `
             <p>Payment Receipt: <span class="px-3 py-0 bg-info text-white rounded">${data.data.receipt_number}</span></p>
          <img src="${baseUrl + data.data.receipt_image}" alt="Receipt" class="img-fluid mb-2" style="max-width: 100%; height: auto; "/>

            `
              : ''
          }

          <p>Payment Note: <span class="px-3 py-0 bg-info text-white rounded">${data.data.note}</span></p>
          <p>Payment Created At: <span class="px-3 py-0 bg-info text-white rounded">${data.data.created_at}</span></p>
          <p>Payment Checked By: <span class="px-3 py-0 bg-info text-white rounded">${data.data.user ? data.data.user.name : 'not checked yet'}</span></p>

          <div class="d-flex gap-2">
            ${checkButtons}
            ${
              data.data.status === 'paid' || data.data.status === 'completed'
                ? `<button type="button" data-id="${data.data.reference_id}" class="btn btn-warning cancel-paid-payment"><i class="ti ti-refresh me-1"></i>Cancel Completed Payment</button>`
                : ''
            }
          </div>

        </div>

        `;
        $('#checkPaymentContainer').html(checkHtml);

        console.log(data);
        return;
      } else {
        $('#task-payment-commission').val(data.commission);
        $('#task-payment-total').val(data.total_price);
        $('#assignTitle').html(`Payment Task: <span class="bg-info text-white px-2 rounded">#${id}</span>`);
        $('#paymentModal').modal('show');
        $('#task-payment-id').val(id);
        $('#pay-price').text(data.total_price + ' SAR');
      }
    });
  });

  $(document).on('click', '.confirm-payment', function () {
    console.log('confirm payment');
    const id = $(this).data('id');
    fetch(baseUrl + 'admin/tasks/payment/confirm/' + id, {
      method: 'GET',
      headers: {
        Accept: 'application/json'
      }
    })
      .then(response => response.json())
      .then(data => {
        if (data.status === 1) {
          showAlert('success', data.message, 5000, true);
          $('#checkPaymentModal').modal('hide');
          dt_data.draw();
        } else {
          showAlert('danger', data.message, 5000, true);
        }
      })
      .catch(error => {
        showAlert('danger', 'Error to connect with server', 5000, true);
        console.error(error);
      });
  });

  $(document).on('click', '.cancel-paid-payment', function () {
    const id = $(this).data('id');
    const $btn = $(this);

    Swal.fire({
      title: 'Are you sure?',
      text: 'This will revert the payment, restore the wallet balance (if applicable), and delete the payment records!',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Yes, cancel it!',
      customClass: {
        confirmButton: 'btn btn-primary me-3',
        cancelButton: 'btn btn-label-secondary'
      },
      buttonsStyling: false
    }).then(function (result) {
      if (result.value) {
        $btn.prop('disabled', true).html('<i class="ti ti-loader rotate"></i> Processing...');

        const doCancelRequest = (password = '') => {
          let url = baseUrl + 'admin/tasks/payment/cancel-paid/' + id;
          if (password) {
            url += '?password=' + encodeURIComponent(password);
          }
          
          fetch(url, {
            method: 'GET',
            headers: {
              Accept: 'application/json'
            }
          })
            .then(response => response.json())
            .then(data => {
              if (data.status === 1) {
                showAlert('success', data.message, 5000, true);
                $('#paymentModal').modal('hide');
                $('#checkPaymentModal').modal('hide');
                if (dt_data) {
                  dt_data.draw();
                }
              } else if (data.status === 3) {
                // Requires password
                Swal.fire({
                  title: 'Admin Password Required',
                  text: data.message,
                  input: 'password',
                  inputPlaceholder: 'Enter admin password',
                  showCancelButton: true,
                  confirmButtonText: 'Submit',
                  customClass: {
                    confirmButton: 'btn btn-primary me-3',
                    cancelButton: 'btn btn-label-secondary'
                  },
                  buttonsStyling: false,
                  preConfirm: (pwd) => {
                    if (!pwd) {
                      Swal.showValidationMessage('Password cannot be empty');
                    }
                    return pwd;
                  }
                }).then((pwdResult) => {
                  if (pwdResult.isConfirmed) {
                    $btn.prop('disabled', true).html('<i class="ti ti-loader rotate"></i> Processing...');
                    doCancelRequest(pwdResult.value);
                  } else {
                    $btn.prop('disabled', false).html('<i class="ti ti-refresh me-1"></i>Cancel Completed Payment');
                  }
                });
              } else {
                showAlert('danger', data.message, 5000, true);
                $btn.prop('disabled', false).html('<i class="ti ti-refresh me-1"></i>Cancel Completed Payment');
              }
            })
            .catch(error => {
              showAlert('danger', 'Error connecting to server', 5000, true);
              $btn.prop('disabled', false).html('<i class="ti ti-refresh me-1"></i>Cancel Completed Payment');
              console.error(error);
            });
        };

        doCancelRequest();
      }
    });
  });

  $(document).on('click', '.cancel-payment', function () {
    console.log('confirm payment');
    const id = $(this).data('id');
    fetch(baseUrl + 'admin/tasks/payment/cancel/' + id, {
      method: 'GET',
      headers: {
        Accept: 'application/json'
      }
    })
      .then(response => response.json())
      .then(data => {
        if (data.status === 1) {
          showAlert('success', data.message, 5000, true);
          $('#checkPaymentModal').modal('hide');
          dt_data.draw();
        } else {
          showAlert('danger', data.message, 5000, true);
        }
      })
      .catch(error => {
        showAlert('danger', 'Error to connect with server', 5000, true);
        console.error(error);
      });
  });

  $(document).on('change', '#task-payment-method', function () {
    const method = $(this).val();
    $('#receipt-section').hide();
    $('#mtahd-section').hide();

    if (method === 'credit' || method === 'hyperpay_mada') {
      $('#pay-price').text($('#task-payment-total').val() + ' SAR');
    } else if (method === 'mtahd') {
      $('#mtahd-section').show();
      $('#pay-price').text($('#task-payment-total').val() + ' SAR (' + __('Mtahd Escrow') + ')');
    } else if (method === 'cash') {
      $('#pay-price').text('You need to Pay :' + $('#task-payment-commission').val() + ' SAR by credit card');
    } else if (method === 'wallet') {
      $('#pay-price').html(
        'You need to Pay ' +
          $('#task-payment-total').val() +
          ' SAR From your wallet </br> <h6 class="alert alert-info">Check if your wallet has enough balance</h6>'
      );
    } else {
      $('#receipt-section').show();
      $('#pay-price').text($('#task-payment-total').val() + ' SAR');
    }
  });

  $('#dateRange').daterangepicker(
    {
      opens: 'left',
      locale: {
        format: 'YYYY-MM-DD',
        separator: ' to ',
        applyLabel: 'Apply',
        cancelLabel: 'Cancel',
        fromLabel: 'From',
        toLabel: 'To',
        customRangeLabel: 'Custom',
        weekLabel: 'W',
        daysOfWeek: ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'],
        monthNames: [
          'January',
          'February',
          'March',
          'April',
          'May',
          'June',
          'July',
          'August',
          'September',
          'October',
          'November',
          'December'
        ],
        firstDay: 1
      },
      ranges: {
        Today: [moment(), moment()],
        Yesterday: [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
        'Last 7 Days': [moment().subtract(6, 'days'), moment()],
        'Last 30 Days': [moment().subtract(29, 'days'), moment()],
        'This Month': [moment().startOf('month'), moment().endOf('month')],
        'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
      },
      startDate: moment().startOf('month'),
      endDate: moment().endOf('month')
    },
    function (start, end, label) {
      const startDate = start.format('YYYY-MM-DD');
      const endDate = end.format('YYYY-MM-DD');
      start_from = startDate;
      end_to = endDate;
      dt_data.draw();
    }
  );

  $(document)
    .off('submit', '.payment_submit')
    .on('submit', '.payment_submit', function (e) {
      e.preventDefault();
      const $this = $(this);

      if ($this.hasClass('submitting')) return;
      $this.addClass('submitting');

      $this.block({
        message:
          '<div class="d-flex justify-content-center"><p class="mb-0">Please wait...</p> <div class="sk-wave m-0"><div class="sk-rect sk-wave-rect"></div> <div class="sk-rect sk-wave-rect"></div> <div class="sk-rect sk-wave-rect"></div> <div class="sk-rect sk-wave-rect"></div> <div class="sk-rect sk-wave-rect"></div></div> </div>',
        css: {
          backgroundColor: 'transparent',
          color: '#fff',
          border: '0'
        },
        overlayCSS: {
          opacity: 0.5
        }
      });

      // إرسال الطلب Ajax
      $.ajax({
        url: $this.attr('action'),
        method: $this.attr('method'),
        data: new FormData(this),
        processData: false,
        dataType: 'json',
        contentType: false,
        success: function (data) {
          $('span.text-error').text(''); // إعادة تعيين الأخطاء
          console.log(data);
          $this.unblock({
            onUnblock: function () {
              $this.removeClass('submitting'); // إتاحة الإرسال مرة أخرى

              if (data.status === 0) {
                console.log(data.error);
                handleErrors(data.error);
                showBlockAlert('warning', 'حدث خطأ أثناء الإرسال!');
              } else if (data.status === 1) {
                $('#paymentModal').modal('hide');
                $('.payment_submit').trigger('reset');
                if (typeof dt_data !== 'undefined' && dt_data) {
                  dt_data.draw();
                }

                // إذا كانت العملية متعهد: عرض رابط السداد ورقم الصفقة
                if (data.deal_number || data.payment_url) {
                  Swal.fire({
                    icon: 'success',
                    title: __('تم إنشاء صفقة الضمان المالي في متعهد'),
                    html: `
                      <p class="mb-2">${__('رقم الصفقة')}: <b class="font-monospace">${data.deal_number || '-'}</b></p>
                      <div class="input-group mb-3">
                        <input type="text" class="form-control form-control-sm font-monospace" id="mtahd_pay_url_val" value="${data.payment_url || data.url}" readonly>
                        <button class="btn btn-sm btn-outline-primary" type="button" onclick="navigator.clipboard.writeText('${data.payment_url || data.url}'); Swal.fire({icon: 'success', title: 'تم نسخ الرابط بنجاح', timer: 1500, showConfirmButton: false});">
                          <i class="ti ti-copy"></i>
                        </button>
                        <a href="${data.payment_url || data.url}" target="_blank" class="btn btn-sm btn-primary">
                          <i class="ti ti-external-link"></i>
                        </a>
                      </div>
                      <small class="text-muted">${__('يمكنك مشاركة الرابط أعلاه مع العميل لسداد قيمة المهمة.')}</small>
                    `,
                    customClass: { confirmButton: 'btn btn-primary' },
                    buttonsStyling: false
                  });
                } else if (data.hyperpay && data.url) {
                  showBlockAlert('success', data.message || data.success, 1700);
                  showAlert('success', data.message || data.success, 5000, true);
                  setTimeout(function () {
                    window.location.href = data.url;
                  }, 2000);
                } else {
                  showBlockAlert('success', data.message || data.success, 1700);
                  showAlert('success', data.message || data.success, 5000, true);
                }
              } else if (data.status === 2) {
                showAlert('error', data.error, 10000, true);
                showBlockAlert('warning', data.error);
              }
            }
          });
        },
        error: function (jqXHR, textStatus, errorThrown) {
          $this.unblock({
            onUnblock: function () {
              $this.removeClass('submitting');
              console.log(errorThrown);
              showAlert('error', `فشل الطلب: ${textStatus}, ${errorThrown}`);
            }
          });
        }
      });
    });

  $(document).on('click', '.closed-record', function () {
    var id = $(this).data('id');
    $('#task-id').val(id);
    $('#modelTitle').html('#' + id);
    $('#closedModal').modal('show');
  });

  $(document).on('click', '.refund-task', function () {
    var id = $(this).data('id');
    $('#task-refund-id').val(id);
    $('#modelRefundTitle').html('#' + id);
    $('#refundModal').modal('show');
  });

  $(document).on('click', '.connect-task', function () {
    let url = baseUrl + 'admin/tasks/connect/' + $(this).data('id');
    connectTeam($(this).data('name'), url);
  });

  //   // Payment Request Handler
  //   $(document).on('click', '.payment-request-task', function () {
  //     const taskId = $(this).data('id');

  //     // Get task details for payment request
  //     $.get(`${baseUrl}admin/tasks/payment-request/${taskId}`, function (data) {
  //       if (data.status === 0) {
  //         showAlert('error', data.error);
  //         return;
  //       }

  //       const task = data.task;
  //       const driverAmount = task.total_price - task.commission;

  //       // Fill task information
  //       $('#paymentRequestTaskId').text(`#${task.id}`);
  //       $('#taskInfoId').text(`#${task.id}`);
  //       $('#taskInfoDriverAmount').text(`${driverAmount.toFixed(2)} SAR`);
  //       $('#taskInfoOwner').text(task.owner_name || 'N/A');
  //       $('#taskInfoPickup').text(task.pickup_address || 'N/A');
  //       $('#taskInfoDelivery').text(task.delivery_address || 'N/A');

  //       // Set maximum amount
  //       $('#maxAmount').text(`${driverAmount.toFixed(2)} SAR`);
  //       $('#requestedAmount').attr('max', driverAmount);

  //       // Set hidden task ID
  //       $('#paymentRequestTaskIdInput').val(task.id);

  //       // Store task data for later use
  //       $('#paymentRequestModal').data('taskData', {
  //         id: task.id,
  //         total_price: task.total_price,
  //         commission: task.commission,
  //         driver_amount: driverAmount,
  //         driver_name: task.driver_name,
  //         driver_phone: task.driver_phone,
  //         driver_bank_name: task.driver_bank_name,
  //         driver_account_number: task.driver_account_number,
  //         driver_iban_number: task.driver_iban_number,
  //         driver_has_team: task.driver_has_team,
  //         team_leader_name: task.team_leader_name,
  //         team_leader_phone: task.team_leader_phone,
  //         team_leader_bank_name: task.team_leader_bank_name,
  //         team_leader_account_number: task.team_leader_account_number,
  //         team_leader_iban_number: task.team_leader_iban_number,
  //         owner_name: task.owner_name,
  //         pickup_address: task.pickup_address,
  //         delivery_address: task.delivery_address
  //       });

  //       // Handle team leader option visibility
  //       const teamLeaderOption = $('#paymentRecipient option[value="team_leader"]');
  //       if (task.driver_has_team) {
  //         teamLeaderOption.show();
  //       } else {
  //         teamLeaderOption.hide();
  //         // If team_leader was selected but driver has no team, reset to empty
  //         if ($('#paymentRecipient').val() === 'team_leader') {
  //           $('#paymentRecipient').val('');
  //         }
  //       }

  //       // Show modal
  //       $('#paymentRequestModal').modal('show');

  //       // Reset form
  //       $('#paymentRequestForm')[0].reset();
  //       $('.text-error').text('');
  //     }).fail(function () {
  //       showAlert('error', 'Error loading task details');
  //     });
  //   });

  //   // Format IBAN input
  //   $(document).on('input', '#ibanNumber', function () {
  //     let value = $(this).val().replace(/\s/g, '').toUpperCase();
  //     // Ensure it starts with SA
  //     if (value && !value.startsWith('SA')) {
  //       value = 'SA' + value.replace(/^SA/i, '');
  //     }
  //     let formatted = value.replace(/(.{4})/g, '$1 ').trim();
  //     $(this).val(formatted);
  //   });

  //   // Format Account Number input
  //   $(document).on('input', '#accountNumber', function () {
  //     let value = $(this).val().replace(/\D/g, '');
  //     $(this).val(value);
  //   });

  //   // Validate requested amount in real-time
  //   $(document).on('input', '#requestedAmount', function () {
  //     const value = parseFloat($(this).val());
  //     const maxAmount = parseFloat($(this).attr('max'));

  //     if (value > maxAmount) {
  //       $('.requested_amount-error').text(`المبلغ لا يمكن أن يكون أكبر من ${maxAmount.toFixed(2)} ريال`);
  //     } else {
  //       $('.requested_amount-error').text('');
  //     }
  //   });

  //   // Handle payment recipient change to auto-fill bank details
  //   $(document).on('change', '#paymentRecipient', function () {
  //     const recipient = $(this).val();
  //     const taskData = $('#paymentRequestModal').data('taskData');

  //     if (!taskData) return;

  //   });

  $(document).on('click', '.share-task-whatsapp', function () {
    var id = $(this).data('id');
    var price = $(this).data('price');
    var pickup = $(this).data('pickup');
    var delivery = $(this).data('delivery');
    var truckName = $(this).data('truck-name');
    var vehicleType = $(this).data('vehicle-type');
    var vehicleSize = $(this).data('vehicle-size');
    var customerRef = $(this).data('customer') || '';

    // Clean up HTML tags if present (just in case they come from elsewhere, though addresses should be clean now)
    var div = document.createElement('div');

    div.innerHTML = pickup;
    pickup = div.textContent || div.innerText || '';

    div.innerHTML = delivery;
    delivery = div.textContent || div.innerText || '';

    var link = `${baseUrl}share/task/${id}`;

    var message = `مهمة جديدة 🚚\n`;
    if (customerRef && customerRef !== 'undefined' && customerRef !== 'null') message += `رقم مرجعي: #${customerRef}\n`;
    message += `رقم المهمة: #${id}\n\n`;

    // Detailed Addresses
    message += `📍 من (Pickup):\n${pickup.trim()}\n\n`;
    message += `🏁 إلى (Delivery):\n${delivery.trim()}\n\n`;

    // Vehicle Info
    if (truckName && truckName !== '-') {
      message += `🚛 المركبة: ${truckName} - ${vehicleType} - ${vehicleSize}\n`;
    }

    message += `💰 السعر: ${price} ريال\n\n`;

    message += `🔗 رابط المهمة (للقبول): ${link}`;

    var whatsappUrl = `https://wa.me/?text=${encodeURIComponent(message)}`;
    window.open(whatsappUrl, '_blank');
  });

  //     // Clear current bank details
  //     $('#bankName').val('');
  //     $('#customBankName').val('').hide();
  //     $('#accountNumber').val('');
  //     $('#ibanNumber').val('');

  //     if (recipient === 'driver') {
  //       // Fill driver bank details
  //       if (taskData.driver_bank_name) {
  //         // Check if bank exists in options
  //         const bankOption = $('#bankName option[value="' + taskData.driver_bank_name + '"]');
  //         if (bankOption.length > 0) {
  //           $('#bankName').val(taskData.driver_bank_name);
  //         } else {
  //           // Use "other" option and show custom field
  //           $('#bankName').val('other');
  //           $('#customBankName').val(taskData.driver_bank_name).show();
  //         }
  //       }

  //       if (taskData.driver_account_number) {
  //         $('#accountNumber').val(taskData.driver_account_number);
  //       }

  //       if (taskData.driver_iban_number) {
  //         // Format IBAN with spaces for display
  //         const formattedIban = taskData.driver_iban_number.replace(/(.{4})/g, '$1 ').trim();
  //         $('#ibanNumber').val(formattedIban);
  //       }
  //     } else if (recipient === 'team_leader') {
  //       // Check if driver has team before filling team leader details
  //       if (!taskData.driver_has_team) {
  //         // Driver has no team, reset selection and show warning
  //         $(this).val('');
  //         showAlert('warning', 'هذا السائق لا ينتمي إلى أي فريق. لا يمكن اختيار قائد الفريق كمستلم للدفع.');
  //         return;
  //       }

  //       // Fill team leader bank details
  //       if (taskData.team_leader_bank_name) {
  //         // Check if bank exists in options
  //         const bankOption = $('#bankName option[value="' + taskData.team_leader_bank_name + '"]');
  //         if (bankOption.length > 0) {
  //           $('#bankName').val(taskData.team_leader_bank_name);
  //         } else {
  //           // Use "other" option and show custom field
  //           $('#bankName').val('other');
  //           $('#customBankName').val(taskData.team_leader_bank_name).show();
  //         }
  //       }

  //       if (taskData.team_leader_account_number) {
  //         $('#accountNumber').val(taskData.team_leader_account_number);
  //       }

  //       if (taskData.team_leader_iban_number) {
  //         // Format IBAN with spaces for display
  //         const formattedIban = taskData.team_leader_iban_number.replace(/(.{4})/g, '$1 ').trim();
  //         $('#ibanNumber').val(formattedIban);
  //       }
  //     }
  //   });

  //   // Handle bank selection
  //   $(document).on('change', '#bankName', function () {
  //     const selectedValue = $(this).val();
  //     if (selectedValue === 'other') {
  //       $('#customBankName').show().attr('required', true);
  //     } else {
  //       $('#customBankName').hide().attr('required', false).val('');
  //     }
  //   });

  //   // Generate Payment Request Handler
  //   $(document).on('click', '#generatePaymentRequest', function () {
  //     const form = $('#paymentRequestForm');
  //     const taskData = $('#paymentRequestModal').data('taskData');

  //     // Validate form
  //     const requestedAmount = parseFloat($('#requestedAmount').val());
  //     let bankName = $('#bankName').val().trim();
  //     const customBankName = $('#customBankName').val().trim();
  //     const accountNumber = $('#accountNumber').val().trim();
  //     const ibanNumber = $('#ibanNumber').val().trim();
  //     const paymentRecipient = $('#paymentRecipient').val();

  //     // Use custom bank name if "other" is selected
  //     if (bankName === 'other') {
  //       bankName = customBankName;
  //     }

  //     // Clear previous errors
  //     $('.text-error').text('');

  //     let hasErrors = false;

  //     if (!requestedAmount || requestedAmount <= 0) {
  //       $('.requested_amount-error').text('المبلغ المطلوب مطلوب ويجب أن يكون أكبر من صفر');
  //       hasErrors = true;
  //     }

  //     if (requestedAmount > taskData.driver_amount) {
  //       $('.requested_amount-error').text(
  //         `المبلغ المطلوب لا يمكن أن يكون أكبر من المبلغ المستحق للسائق (${taskData.driver_amount.toFixed(2)} ريال)`
  //       );
  //       hasErrors = true;
  //     }

  //     if (!bankName || bankName.length < 2) {
  //       if ($('#bankName').val() === 'other') {
  //         $('.bank_name-error').text('يرجى إدخال اسم البنك في الحقل المخصص');
  //       } else {
  //         $('.bank_name-error').text('يرجى اختيار البنك');
  //       }
  //       hasErrors = true;
  //     }

  //     if (!accountNumber || accountNumber.length < 8) {
  //       $('.account_number-error').text('رقم الحساب مطلوب ويجب أن يكون على الأقل 8 أرقام');
  //       hasErrors = true;
  //     }

  //     if (!ibanNumber || ibanNumber.replace(/\s/g, '').length < 15) {
  //       $('.iban_number-error').text('رقم الآيبان مطلوب ويجب أن يكون صحيحاً (على الأقل 15 رقم)');
  //       hasErrors = true;
  //     }

  //     if (!paymentRecipient) {
  //       $('.payment_recipient-error').text('يجب تحديد المستفيد من السداد');
  //       hasErrors = true;
  //     }

  //     // Validate IBAN format (basic validation)
  //     if (ibanNumber && !ibanNumber.replace(/\s/g, '').match(/^SA\d{22}$/)) {
  //       $('.iban_number-error').text('تنسيق رقم الآيبان غير صحيح (يجب أن يبدأ بـ SA ويتبعه 22 رقم)');
  //       hasErrors = true;
  //     }

  //     if (hasErrors) {
  //       return;
  //     }

  //     // Generate payment request document
  //     generatePaymentRequestDocument({
  //       taskId: taskData.id,
  //       requestedAmount: requestedAmount,
  //       bankName: bankName,
  //       accountNumber: accountNumber,
  //       ibanNumber: ibanNumber,
  //       paymentRecipient: paymentRecipient,
  //       taskData: taskData
  //     });
  //   });

  //   // Function to generate payment request document
  //   function generatePaymentRequestDocument(data) {
  //     const today = new Date();
  //     const formattedDate = today.toLocaleDateString('ar-SA');
  //     const remainingAmount = data.taskData.driver_amount - data.requestedAmount;
  //     const recipientName =
  //       data.paymentRecipient === 'driver' ? data.taskData.driver_name : data.taskData.team_leader_name;
  //     const recipientPhone =
  //       data.paymentRecipient === 'driver' ? data.taskData.driver_phone : data.taskData.team_leader_phone;

  //     // Generate reference number: TaskID + Date (YYYYMMDD) + Random 3 digits
  //     const dateString =
  //       today.getFullYear().toString() +
  //       (today.getMonth() + 1).toString().padStart(2, '0') +
  //       today.getDate().toString().padStart(2, '0');
  //     const randomNumber = Math.floor(Math.random() * 900) + 100; // 3-digit random number
  //     const referenceNumber = `${data.taskId}${dateString}${randomNumber}`;

  //     // Convert number to Arabic words
  //     // const requestedAmountInWords = numberToArabicWords(data.requestedAmount);
  //     let amount = data.requestedAmount; // المبلغ من قاعدة البيانات أو الـ API
  //     let requestedAmountInWords = writtenNumber(amount, { lang: 'ar' }) + ' ريال سعودي';

  //     console.log(data);
  //     const printContent = `
  // <!DOCTYPE html>
  // <html dir="rtl" lang="ar">
  // <head>
  //   <meta charset="UTF-8">
  //   <title>طلب سداد - ${referenceNumber}</title>
  //   <style>
  //     body {
  //       font-family: 'Tajawal', Arial, sans-serif;
  //       margin: 0;
  //       padding: 20mm;
  //       font-size: 14px;
  //       color: #000;
  //       background: #fff;
  //     }

  //     .container {
  //       max-width: 210mm;
  //       margin: auto;
  //     }

  //     h1, h2, h3 {
  //       margin: 0 0 10px 0;
  //       font-weight: bold;
  //     }

  //     .title {
  //       text-align: center;
  //       margin-bottom: 20px;
  //     }

  //     .emp-name{
  //       font-size: 16px;
  //     }

  //     table {
  //       width: 100%;
  //       margin-bottom: 15px;
  //     }

  //     td {
  //       border: 1px solid #000;
  //       padding: 8px;
  //       vertical-align: top;
  //     }

  //     .label {
  //       width: 30%;
  //       font-weight: bold;
  //       background: #f7f7f7;
  //     }

  //     .amount-box {

  //       padding: 15px;
  //       margin: 20px 0;
  //       font-weight: bold;
  //       font-size: 16px;
  //     }

  //     .signatures td {
  //       height: 80px;
  //       text-align: center;
  //     }

  //     .amount-details{
  //       font-size: 16px;
  //     }
  //       .amount-details span{
  //         border:1px solid #000;
  //         padding: 5px 10px;
  //         margin: 5px;
  //         border-radius: 5px;
  //       }
  //     .footer {
  //       margin-top: 25px;
  //       text-align: center;
  //       font-size: 12px;
  //       color: #555;
  //     }

  //     @media print {
  //       body { margin: 0; padding: 15mm; font-size: 12px; }
  //       .container { width: auto; }
  //     }
  //   </style>
  // </head>
  // <body>
  //   <div class="container">

  //     <!-- Header -->
  //     <div class="title">
  //       <h1>Safedests</h1>
  //       <h2>طلب سداد مالي</h2>
  //       <p>رقم الطلب: ${referenceNumber}</p>
  //       <p>التاريخ: ${formattedDate}</p>
  //     </div>

  //     <!-- Employee -->

  //     <p class="emp-name">
  //         اسم الموظف طالب السداد : <strong> ${$('meta[name="user-name"]').attr('content') || 'المستخدم الحالي'}</strong>
  //     </p>

  //     <h3>بيانات السداد</h3>
  //     <!-- Amount -->
  //     <div class="amount-box">
  //       مبلغ السداد:

  //       (${requestedAmountInWords})
  //     </div>
  //     <div>
  //       <p class="amount-details">
  //       السداد:
  //       دفعة <span>${data.requestedAmount.toFixed(2)} ريال </span>
  //       باقي حساب <span> ${remainingAmount.toFixed(2)} ريال </span>
  //       إجمالي الحساب <span>${data.taskData.driver_amount.toFixed(2)} ريال </span>
  //       </p>
  //     </div>

  //     <!-- Bank Info -->
  //     <h3>بيانات البنك</h3>
  //     <table>
  //       <tr><td class="label">اسم البنك</td><td>${data.bankName}</td></tr>
  //       <tr><td class="label">رقم الحساب</td><td>${data.accountNumber}</td></tr>
  //       <tr><td class="label">رقم الآيبان</td><td>${data.ibanNumber}</td></tr>
  //       <tr><td class="label">اسم المورد</td><td>${recipientName || 'غير محدد'}  ${recipientPhone || ''}</td></tr>
  //     </table>

  //     <!-- Trip Info -->
  //     <h3>بيانات الرحلة</h3>
  //     <table>
  //       <tr><td class="label">رقم المهمة</td><td>#${data.taskId}</td></tr>
  //       <tr><td class="label">صاحب الرحلة</td><td>${data.taskData.owner_name}</td></tr>
  //       <tr><td class="label">الوجهة</td><td>من ${data.taskData.pickup_address} إلى ${data.taskData.delivery_address}</td></tr>
  //     </table>

  //     <!-- Signatures -->
  //     <h3>التوقيع</h3>

  //     <!-- Footer -->
  //     <div class="footer">
  //       <p>تم إنشاء المستند إلكترونياً بتاريخ ${new Date().toLocaleDateString('ar-SA')}</p>
  //     </div>

  //   </div>
  // </body>
  // </html>
  // `;

  //     // Open print window
  //     const printWindow = window.open('', '_blank');
  //     printWindow.document.write(printContent);
  //     printWindow.document.close();
  //     printWindow.focus();

  //     // Add event listener for print dialog
  //     printWindow.addEventListener('beforeprint', function () {
  //       console.log('Print dialog opened');
  //     });

  //     printWindow.addEventListener('afterprint', function () {
  //       console.log('Print dialog closed');
  //       printWindow.close();
  //     });

  //     // Handle print cancellation
  //     printWindow.onbeforeunload = function () {
  //       return null;
  //     };

  //     // Trigger print
  //     printWindow.print();

  //     // Fallback: close window if user cancels print (for some browsers)
  //     setTimeout(function () {
  //       if (!printWindow.closed) {
  //         printWindow.addEventListener('focus', function () {
  //           setTimeout(function () {
  //             if (!printWindow.closed) {
  //               printWindow.close();
  //             }
  //           }, 100);
  //         });
  //       }
  //     }, 1000);

  //     // Close modal after printing
  //     setTimeout(() => {
  //       $('#paymentRequestModal').modal('hide');
  //       $('#paymentRequestForm')[0].reset();
  //     }, 1000);
  //   }

  $(document).on('click', '.fix-connection-task', function () {
    const taskId = $(this).data('id');
    showAlert('warning', 'fixing connection Started ...', 5000, true);
    $.get(`${baseUrl}admin/tasks/fix-connection/${taskId}`, function (data) {
      if (data.status === 1) {
        showAlert('success', data.message, 5000, true);
        dt_data.draw();
      } else {
        showAlert('danger', data.message, 5000, true);
      }
    });
  });

  // 🗑️ معالج حذف المهمة باستخدام SweetAlert2
  $(document).on('click', '.delete-task', function () {
    const taskId = $(this).data('id');
    const taskStatus = $(this).data('status');
    const paymentStatus = $(this).data('payment');

    // استخدام SweetAlert2 للتأكيد
    Swal.fire({
      title: `Delete Task #${taskId}?`,
      html: `
        <div class="text-start">
          <p><strong>Task Details:</strong></p>
          <ul class="list-unstyled">
            <li><i class="ti ti-id me-2"></i><strong>Task ID:</strong> #${taskId}</li>
            <li><i class="ti ti-activity me-2"></i><strong>Status:</strong> <span class="badge bg-primary">${taskStatus}</span></li>
            <li><i class="ti ti-credit-card me-2"></i><strong>Payment:</strong> <span class="badge bg-info">${paymentStatus}</span></li>
          </ul>
          <div class="alert alert-warning">
            <i class="ti ti-alert-triangle me-2"></i>
            <strong>Warning:</strong> This action cannot be undone and will remove:
            <ul class="mt-2 mb-0">
              <li>All task data and history</li>
              <li>Related files and documents</li>
              <li>Task points and images</li>
              <li>Associated ads and offers</li>
            </ul>
          </div>
        </div>
      `,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: '<i class="ti ti-trash me-1"></i>Yes, delete it!',
      cancelButtonText: '<i class="ti ti-x me-1"></i>Cancel',
      customClass: {
        confirmButton: 'btn btn-danger me-3 waves-effect waves-light',
        cancelButton: 'btn btn-label-secondary waves-effect waves-light'
      },
      buttonsStyling: false,
      allowOutsideClick: false,
      allowEscapeKey: false
    }).then(result => {
      if (result.isConfirmed) {
        // إظهار loading مع SweetAlert2
        Swal.fire({
          title: 'Deleting Task...',
          html: `
            <div class="text-center">
              <div class="spinner-border text-danger mb-3" role="status">
                <span class="visually-hidden">Loading...</span>
              </div>
              <p>Please wait while we delete Task #${taskId} and all related data...</p>
            </div>
          `,
          allowOutsideClick: false,
          allowEscapeKey: false,
          showConfirmButton: false,
          showCancelButton: false,
          showCloseButton: false,
          didOpen: () => {
            Swal.showLoading();
          }
        });

        // إرسال طلب الحذف
        $.ajax({
          url: baseUrl + 'admin/tasks/delete',
          method: 'DELETE',
          data: {
            id: taskId,
            _token: $('meta[name="csrf-token"]').attr('content')
          },
          success: function (response) {
            if (response.status === 1) {
              // نجح الحذف
              Swal.fire({
                title: 'Deleted!',
                html: `
                  <div class="text-center">
                    <i class="ti ti-check-circle text-success" style="font-size: 3rem;"></i>
                    <p class="mt-3">Task #${taskId} has been successfully deleted.</p>
                    <p class="text-muted">All related data and files have been removed.</p>
                  </div>
                `,
                icon: 'success',
                confirmButtonText: 'OK',
                customClass: {
                  confirmButton: 'btn btn-success waves-effect waves-light'
                },
                buttonsStyling: false
              });

              // إعادة تحميل الجدول
              dt_data.draw();
            } else {
              // فشل الحذف
              Swal.fire({
                title: 'Deletion Failed!',
                html: `
                  <div class="text-center">
                    <i class="ti ti-x-circle text-danger" style="font-size: 3rem;"></i>
                    <p class="mt-3"><strong>Error:</strong> ${response.error}</p>
                    <p class="text-muted">Task #${taskId} could not be deleted.</p>
                  </div>
                `,
                icon: 'error',
                confirmButtonText: 'OK',
                customClass: {
                  confirmButton: 'btn btn-danger waves-effect waves-light'
                },
                buttonsStyling: false
              });
            }
          },
          error: function (xhr, status, error) {
            let errorMessage = 'Error deleting task';
            if (xhr.responseJSON && xhr.responseJSON.error) {
              errorMessage = xhr.responseJSON.error;
            }

            // خطأ في الشبكة أو الخادم
            Swal.fire({
              title: 'Connection Error!',
              html: `
                <div class="text-center">
                  <i class="ti ti-wifi-off text-warning" style="font-size: 3rem;"></i>
                  <p class="mt-3"><strong>Network Error:</strong> ${errorMessage}</p>
                  <p class="text-muted">Please check your connection and try again.</p>
                </div>
              `,
              icon: 'error',
              confirmButtonText: 'OK',
              customClass: {
                confirmButton: 'btn btn-warning waves-effect waves-light'
              },
              buttonsStyling: false
            });
          }
        });
      }
    });
  });

  $(document).on('click', '.share-order-whatsapp', function () {
    const orderId = $(this).data('order-id');
    const taskId = $(this).data('task-id');

    // إظهار لوادر
    Swal.fire({
      title: 'تحضير بيانات الطلب...',
      allowOutsideClick: false,
      didOpen: () => {
        Swal.showLoading();
      }
    });

    fetch(`${baseUrl}admin/tasks/order-share-data/${orderId}`, {
      headers: {
        Accept: 'application/json'
      }
    })
      .then(response => response.json())
      .then(data => {
        Swal.close();
        if (data.status === 1) {
          const tasks = data.tasks;
          const orderNumber = data.order_id;
          const totalPrice = data.total_price;

          let message = `طلب جديد 🚚\n------------------\nرقم الطلب: #${orderNumber}\n\n`;

          tasks.forEach(group => {
            message += `عدد (${group.count}) مهام - ${group.vehicle_info.truck_name} - ${group.vehicle_info.size}\n`;
            message += `بسعر مفرد: ${group.price} - الإجمالي: ${group.group_total}\n`;
            message += `من: ${group.pickup}\n`;
            message += `إلى: ${group.delivery}\n`;
            if (group.ids && group.ids.length > 0) {
              message += `(أرقام المهام: #${group.ids.join(', #')})\n`;
            }
            message += `------------------\n`;
          });

          message += `\nإجمالي قيمة الطلب: ${totalPrice} ريال\n`;
          message += `\n${baseUrl}share/task/${btoa('TASK-' + taskId)}`;

          const whatsappUrl = `https://wa.me/?text=${encodeURIComponent(message)}`;
          window.open(whatsappUrl, '_blank');
        } else {
          showAlert('danger', data.message || 'حدث خطأ في جلب بيانات الطلب');
        }
      })
      .catch(err => {
        Swal.close();
        console.error(err);
        showAlert('danger', 'خطأ في الاتصال بالخادم');
      });
  });

  // Handle select all checkbox
  $(document).on('change', '#selectAll', function () {
    $('.dt-checkboxes').prop('checked', $(this).prop('checked'));
    toggleBulkShareButton();
  });

  // Handle individual checkbox change
  $(document).on('change', '.dt-checkboxes', function () {
    if (!$(this).prop('checked')) {
      $('#selectAll').prop('checked', false);
    } else {
      if ($('.dt-checkboxes:checked').length === $('.dt-checkboxes').length && $('.dt-checkboxes').length > 0) {
        $('#selectAll').prop('checked', true);
      }
    }
    toggleBulkShareButton();
  });

  function toggleBulkShareButton() {
    const checkedCount = $('.dt-checkboxes:checked').length;
    if (checkedCount === 1) {
      $('#broadcastTaskWhatsapp').fadeIn();
      $('#shareSelectedWhatsapp').fadeIn();
    } else if (checkedCount > 1) {
      $('#broadcastTaskWhatsapp').fadeOut();
      $('#shareSelectedWhatsapp').fadeIn();
    } else {
      $('#broadcastTaskWhatsapp').fadeOut();
      $('#shareSelectedWhatsapp').fadeOut();
    }
  }

  // Handle WhatsApp Broadcast to Eligible Drivers
  let currentBroadcastTaskId = null;

  $(document).on('click', '#broadcastTaskWhatsapp', function () {
    const checked = $('.dt-checkboxes:checked');
    if (checked.length !== 1) {
      showAlert('warning', 'يرجى تحديد مهمة واحدة فقط لإرسال الإشعار إلى سائقيها.');
      return;
    }

    currentBroadcastTaskId = checked.val();

    // Reset modal state (ALWAYS start with 0 drivers selected!)
    $('#bt_modal_task_number').text('#' + currentBroadcastTaskId);
    $('#bt_modal_loader').show();
    $('#bt_modal_content').hide();
    $('#bt_driver_search').val('');
    $('#bt_custom_phone').val('');
    $('#bt_filter_online_only').prop('checked', false);
    $('#bt_filter_team').html('<option value="">جميع الفرق</option>');
    $('#bt_select_all').prop('checked', false).prop('indeterminate', false);
    $('#bt_clear_selection').addClass('d-none');
    $('#btnConfirmBroadcastTaskWhatsapp').prop('disabled', true);
    $('#bt_empty_state').hide();
    $('#bt_drivers_table').show();

    const modalEl = document.getElementById('broadcastTaskDriversModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();

    fetch(`${baseUrl}admin/tasks/${currentBroadcastTaskId}/eligible-drivers-whatsapp`, {
      method: 'GET',
      headers: {
        Accept: 'application/json',
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
      }
    })
      .then(response => response.json())
      .then(data => {
        $('#bt_modal_loader').hide();

        if (data.status !== 1) {
          showAlert('danger', data.message || 'حدث خطأ أثناء جلب بيانات السائقين المؤهلين.');
          modal.hide();
          return;
        }

        // Fill task info
        const taskNum = data.task && data.task.customer_task_number ? `C#${data.task.customer_task_number} (#${data.task.id})` : (data.task && data.task.task_number ? data.task.task_number : `#${(data.task && data.task.id) || ''}`);
        $('#bt_modal_task_number').text(taskNum);
        $('#bt_task_vehicle').text((data.task && (data.task.vehicle_label || data.task.vehicle_info)) || '-');
        $('#bt_task_from').text((data.task && data.task.from) || '-');
        $('#bt_task_to').text((data.task && data.task.to) || '-');

        // Message preview variables (defensive fallback)
        const v1 = (data.template && data.template.preview && data.template.preview.var1) || (data.template && data.template.var_1) || (data.task && (data.task.vehicle_label || data.task.vehicle_info)) || '-';
        const v2 = (data.template && data.template.preview && data.template.preview.var2) || (data.template && data.template.var_2) || (data.task && data.task.from) || '-';
        const v3 = (data.template && data.template.preview && data.template.preview.var3) || (data.template && data.template.var_3) || (data.task && data.task.to) || '-';
        $('#bt_preview_var1').text(v1);
        $('#bt_preview_var2').text(v2);
        $('#bt_preview_var3').text(v3);

        // Check if template is configured
        if (!data.template || !data.template.is_configured) {
          $('#bt_template_warning').attr('style', 'display: flex !important;');
        } else {
          $('#bt_template_warning').attr('style', 'display: none !important;');
        }

        renderBroadcastDrivers(data.drivers || []);
        $('#bt_modal_content').fadeIn(150, function () {
          updateBroadcastCounters();
        });
      })
      .catch(err => {
        $('#bt_modal_loader').hide();
        console.error(err);
        showAlert('danger', 'خطأ في الاتصال بالخادم أثناء جلب السائقين.');
      });
  });

  const BT_MAX_BATCH_LIMIT = 100;

  function renderBroadcastDrivers(drivers) {
    const tbody = $('#bt_drivers_tbody');
    tbody.empty();

    // Populate unique teams filter
    const teamSelect = $('#bt_filter_team');
    teamSelect.html('<option value="">جميع الفرق</option>');
    const uniqueTeams = new Set();

    if (!drivers || drivers.length === 0) {
      $('#bt_drivers_table').hide();
      $('#bt_empty_state').show();
      $('#bt_selected_count').text('0');
      $('#bt_total_count').text('0');
      $('#bt_btn_count').text('0');
      $('#bt_select_all').prop('checked', false).prop('indeterminate', false);
      $('#bt_clear_selection').addClass('d-none');
      $('#btnConfirmBroadcastTaskWhatsapp').prop('disabled', true);
      return;
    }

    $('#bt_empty_state').hide();
    $('#bt_drivers_table').show();

    drivers.forEach(driver => {
      if (driver.team) {
        uniqueTeams.add(driver.team);
      }

      const avatarSrc = driver.image || driver.avatar;
      const avatarHtml = avatarSrc
        ? `<img src="${avatarSrc}" class="rounded-circle me-2" width="28" height="28" alt="${driver.name}">`
        : `<span class="avatar-initial rounded-circle bg-label-success me-2 p-1 small" style="width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;"><i class="ti ti-user small"></i></span>`;

      const onlineBadge = driver.online
        ? '<span class="badge bg-label-success ms-1" style="font-size:0.68rem;">متصل</span>'
        : '';

      const statusBadge = driver.status === 'active'
        ? '<span class="badge bg-label-success">نشط</span>'
        : (driver.status === 'verified' ? '<span class="badge bg-label-primary">معتمد</span>' : `<span class="badge bg-label-secondary">${driver.status}</span>`);

      const rowHtml = `
        <tr class="bt-driver-row"
            data-driver-name="${(driver.name || '').toLowerCase()}"
            data-driver-phone="${driver.phone || ''}"
            data-driver-vehicle="${(driver.vehicle_name || '').toLowerCase()}"
            data-driver-team="${(driver.team || '').toLowerCase()}"
            data-driver-online="${driver.online ? '1' : '0'}">
          <td class="text-center">
            <input type="checkbox" class="form-check-input bt-driver-check" value="${driver.id}">
          </td>
          <td>
            <div class="d-flex align-items-center">
              ${avatarHtml}
              <div>
                <span class="fw-bold d-block text-dark">${driver.name || '-'} ${onlineBadge}</span>
                <small class="text-muted">ID: #${driver.id}</small>
              </div>
            </div>
          </td>
          <td>
            <span class="badge bg-label-secondary text-dark border text-wrap text-start d-inline-block py-1 px-2" style="font-size: 0.82rem; max-width: 260px; line-height: 1.35;">
              <i class="ti ti-truck me-1 text-primary"></i>${driver.vehicle_name || '-'}
            </span>
          </td>
          <td dir="ltr" class="text-end">
            <span class="badge bg-label-secondary font-monospace">
              <i class="ti ti-phone me-1 small"></i>${driver.full_phone || driver.whatsapp_formatted || driver.whatsapp || driver.phone || '-'}
            </span>
          </td>
          <td>
            <span class="badge bg-label-info">${driver.team || '-'}</span>
          </td>
          <td class="text-center">
            ${statusBadge}
          </td>
        </tr>
      `;
      tbody.append(rowHtml);
    });

    Array.from(uniqueTeams).sort().forEach(teamName => {
      teamSelect.append(`<option value="${teamName.toLowerCase()}">${teamName}</option>`);
    });

    updateBroadcastCounters();
  }

  function applyBroadcastDriverFilters() {
    const term = ($('#bt_driver_search').val() || '').trim().toLowerCase();
    const onlineOnly = $('#bt_filter_online_only').is(':checked');
    const selectedTeam = ($('#bt_filter_team').val() || '').toLowerCase();

    $('.bt-driver-row').each(function () {
      const row = $(this);
      const name = String(row.data('driver-name') || '');
      const phone = String(row.data('driver-phone') || '');
      const vehicle = String(row.data('driver-vehicle') || '');
      const team = String(row.data('driver-team') || '');
      const isOnline = String(row.attr('data-driver-online')) === '1';

      const matchesSearch = !term || name.includes(term) || phone.includes(term) || vehicle.includes(term);
      const matchesOnline = !onlineOnly || isOnline;
      const matchesTeam = !selectedTeam || team === selectedTeam;

      if (matchesSearch && matchesOnline && matchesTeam) {
        row.removeClass('d-none');
      } else {
        row.addClass('d-none');
      }
    });

    updateBroadcastCounters();
  }

  function updateBroadcastCounters() {
    // Use class-based filtering (.not('.d-none')) so counters are 100% accurate even before modal fadeIn completes
    const allRows = $('.bt-driver-row');
    const visibleRows = allRows.not('.d-none');
    const totalAll = allRows.length;
    const totalVisible = visibleRows.length;
    const totalSelected = allRows.find('.bt-driver-check:checked').length;
    const selectedVisible = visibleRows.find('.bt-driver-check:checked').length;
    const customPhone = ($('#bt_custom_phone').val() || '').trim();
    const hasCustomPhone = customPhone.length >= 8;

    $('#bt_selected_count').text(totalSelected);
    $('#bt_total_count').text(totalVisible < totalAll ? `${totalVisible} / ${totalAll}` : totalAll);

    if (totalSelected > 0) {
      $('#bt_clear_selection').removeClass('d-none');
    } else {
      $('#bt_clear_selection').addClass('d-none');
    }

    if (totalSelected > 0 && hasCustomPhone) {
      $('#bt_btn_count').text(`${totalSelected} + رقم خاص`);
      $('#btnConfirmBroadcastTaskWhatsapp').prop('disabled', false);
    } else if (totalSelected > 0) {
      $('#bt_btn_count').text(totalSelected);
      $('#btnConfirmBroadcastTaskWhatsapp').prop('disabled', false);
    } else if (hasCustomPhone) {
      $('#bt_btn_count').text('رقم خاص');
      $('#btnConfirmBroadcastTaskWhatsapp').prop('disabled', false);
    } else {
      $('#bt_btn_count').text('0');
      $('#btnConfirmBroadcastTaskWhatsapp').prop('disabled', true);
    }

    if (totalVisible === 0) {
      $('#bt_select_all').prop('checked', false).prop('indeterminate', false);
    } else if (selectedVisible === totalVisible) {
      $('#bt_select_all').prop('checked', true).prop('indeterminate', false);
    } else if (selectedVisible === 0) {
      $('#bt_select_all').prop('checked', false).prop('indeterminate', false);
    } else {
      $('#bt_select_all').prop('checked', false).prop('indeterminate', true);
    }
  }

  // Handle custom phone input change
  $(document).on('input', '#bt_custom_phone', function () {
    updateBroadcastCounters();
  });

  // Filter drivers by search, online toggle, or team dropdown
  $(document).on('input', '#bt_driver_search', applyBroadcastDriverFilters);
  $(document).on('change', '#bt_filter_online_only, #bt_filter_team', applyBroadcastDriverFilters);

  // Select all visible drivers toggle (capped safely to BT_MAX_BATCH_LIMIT)
  $(document).on('change', '#bt_select_all', function () {
    const isChecked = $(this).is(':checked');
    const visibleChecks = $('.bt-driver-row').not('.d-none').find('.bt-driver-check');

    if (isChecked) {
      const alreadyCheckedHidden = $('.bt-driver-row.d-none .bt-driver-check:checked').length;
      const availableSlots = Math.max(0, BT_MAX_BATCH_LIMIT - alreadyCheckedHidden);

      if (visibleChecks.length > availableSlots) {
        visibleChecks.prop('checked', false);
        visibleChecks.slice(0, availableSlots).prop('checked', true);
        showAlert('warning', `الحد الأقصى للإرسال في الدفعة الواحدة هو (${BT_MAX_BATCH_LIMIT}) سائق. تم تحديد أول ${availableSlots} سائق ظاهر فقط.`);
      } else {
        visibleChecks.prop('checked', true);
      }
    } else {
      visibleChecks.prop('checked', false);
    }

    updateBroadcastCounters();
  });

  // Clear ALL selected drivers across the entire table (visible and hidden)
  $(document).on('click', '#bt_clear_selection', function () {
    $('.bt-driver-check').prop('checked', false);
    $('#bt_select_all').prop('checked', false).prop('indeterminate', false);
    updateBroadcastCounters();
  });

  // Individual driver checkbox (enforce max cap)
  $(document).on('change', '.bt-driver-check', function () {
    if ($(this).is(':checked')) {
      const totalSelected = $('.bt-driver-check:checked').length;
      if (totalSelected > BT_MAX_BATCH_LIMIT) {
        $(this).prop('checked', false);
        showAlert('warning', `لا يمكن تحديد أكثر من (${BT_MAX_BATCH_LIMIT}) سائق في الدفعة الواحدة.`);
        return;
      }
    }
    updateBroadcastCounters();
  });

  // Send WhatsApp Broadcast
  $(document).on('click', '#btnConfirmBroadcastTaskWhatsapp', function () {
    // Collect ALL checked drivers matching the exact badge count shown to the user
    const selectedDriverIds = [];
    $('.bt-driver-check:checked').each(function () {
      selectedDriverIds.push($(this).val());
    });
    const customPhone = ($('#bt_custom_phone').val() || '').trim();

    if (selectedDriverIds.length === 0 && !customPhone) {
      showAlert('warning', 'يرجى تحديد سائق واحد على الأقل أو إدخال رقم هاتف خاص لإرسال الإشعار إليه.');
      return;
    }

    if (selectedDriverIds.length > BT_MAX_BATCH_LIMIT) {
      showAlert('danger', `العدد المحدد (${selectedDriverIds.length}) يتجاوز الحد الأقصى المسموح به (${BT_MAX_BATCH_LIMIT} سائق في المرة الواحدة). يرجى تقليص العدد.`);
      return;
    }

    if (!currentBroadcastTaskId) {
      showAlert('danger', 'لم يتم العثور على معرّف المهمة.');
      return;
    }

    let confirmMsg = '';
    if (selectedDriverIds.length > 0 && customPhone) {
      confirmMsg = `هل أنت متأكد من رغبتك في إرسال إشعار المهمة عبر واتساب إلى (${selectedDriverIds.length}) سائق محدد بالإضافة إلى الرقم الخاص (${customPhone})؟`;
    } else if (selectedDriverIds.length > 0) {
      confirmMsg = `هل أنت متأكد من رغبتك في إرسال إشعار المهمة عبر واتساب إلى (${selectedDriverIds.length}) سائق محدد؟`;
    } else {
      confirmMsg = `هل أنت متأكد من رغبتك في إرسال إشعار المهمة عبر واتساب إلى الرقم الخاص (${customPhone}) فقط؟`;
    }

    const isLargeBatch = selectedDriverIds.length > 20;

    Swal.fire({
      title: isLargeBatch ? `⚠️ تنبيه: إرسال لـ ${selectedDriverIds.length} سائق!` : 'تأكيد الإرسال',
      text: confirmMsg,
      icon: isLargeBatch ? 'warning' : 'question',
      showCancelButton: true,
      confirmButtonColor: isLargeBatch ? '#d33' : '#198754',
      cancelButtonColor: '#8592a3',
      confirmButtonText: 'نعم، إرسال الآن',
      cancelButtonText: 'إلغاء'
    }).then(result => {
      if (result.isConfirmed) {
        Swal.fire({
          title: 'جاري إرسال الإشعارات...',
          html: 'يرجى الانتظار، جاري إرسال قوالب واتساب للمستلمين المحددين.',
          allowOutsideClick: false,
          didOpen: () => {
            Swal.showLoading();
          }
        });

        fetch(`${baseUrl}admin/tasks/${currentBroadcastTaskId}/broadcast-whatsapp`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            Accept: 'application/json'
          },
          body: JSON.stringify({
            driver_ids: selectedDriverIds,
            custom_phone: customPhone
          })
        })
          .then(res => res.json())
          .then(data => {
            Swal.close();
            if (data.status === 1) {
              const modalEl = document.getElementById('broadcastTaskDriversModal');
              const modal = bootstrap.Modal.getInstance(modalEl);
              if (modal) modal.hide();

              Swal.fire({
                title: 'تم الإرسال بنجاح!',
                text: data.message,
                icon: 'success',
                confirmButtonText: 'حسناً',
                confirmButtonColor: '#198754'
              });
            } else {
              Swal.fire({
                title: 'تنبيه',
                text: data.message || 'فشل في إرسال الإشعارات',
                icon: 'error',
                confirmButtonText: 'حسناً',
                confirmButtonColor: '#d33'
              });
            }
          })
          .catch(err => {
            Swal.close();
            console.error(err);
            Swal.fire({
              title: 'خطأ',
              text: 'حدث خطأ أثناء الاتصال بالخادم.',
              icon: 'error',
              confirmButtonText: 'حسناً'
            });
          });
      }
    });
  });

  // ===================================================================
  // Driver Clearance / Permit documents (ملف الفسح / ملف التصريح)
  // ===================================================================
  let ddTaskId = null;
  let ddType = null;
  let ddRecipients = [];

  function ddEsc(str) {
    return $('<div>').text(str == null ? '' : String(str)).html();
  }

  function ddUpdateSendButton() {
    const selected = $('.dd-recipient-check:checked').length;
    let valid = 0;
    $('.dd-recipient-check:checked').each(function () {
      const card = $(this).closest('.dd-recipient-card');
      const emailChannelOn = card.find('.dd-channel-email:checked').length > 0;
      const chosenEmails = card.find('.dd-specific-email:checked').length > 0;
      if (emailChannelOn && chosenEmails) valid++;
    });
    $('#dd_selected_count').text(selected);
    $('#btnSendDriverDocument').prop('disabled', selected === 0 || valid !== selected);
  }

  $(document).on('click', '.btn-driver-doc', function () {
    ddTaskId = $(this).data('task-id');
    ddType = $(this).data('type');
    const driverName = $(this).data('driver-name');
    const typeLabel = ddType === 'clearance' ? 'ملف الفسح' : 'ملف التصريح';

    $('#dd_modal_title').text(`إرسال ${typeLabel}`);
    $('#dd_modal_subtitle').text(`السائق: ${driverName} — المهمة #${ddTaskId}`);
    $('#dd_loader').show();
    $('#dd_content').hide();
    $('#dd_recipients_list').empty();
    $('#dd_images_info').empty();
    $('#dd_history_box').addClass('d-none');
    $('#dd_history_list').empty();
    $('#dd_selected_count').text('0');
    $('#btnSendDriverDocument').prop('disabled', true);

    $('#driverDocumentModal').modal('show');

    fetch(`${baseUrl}admin/tasks/${ddTaskId}/driver-document/recipients?type=${ddType}`, {
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
    })
      .then(r => r.json().then(j => ({ ok: r.ok, j })))
      .then(({ ok, j }) => {
        $('#dd_loader').hide();
        if (!ok || j.status !== 1) {
          showAlert('danger', j.message || 'تعذر جلب قائمة الأشخاص.');
          $('#driverDocumentModal').modal('hide');
          return;
        }
        ddRecipients = j.recipients || [];

        const pdfBadge = (j.pdfs_count && j.pdfs_count > 0)
          ? ` <span class="badge bg-label-info ms-1"><i class="ti ti-file-type-pdf me-1"></i>${j.pdfs_count} ملف PDF مدمج</span>`
          : '';
        $('#dd_images_info').html(
          (j.images_count > 0
            ? `<span class="badge bg-label-success"><i class="ti ti-photo me-1"></i>سيتضمن الملف ${j.images_count} صورة من بيانات السائق (كل صورة في صفحة)</span>`
            : `<span class="badge bg-label-warning"><i class="ti ti-alert-triangle me-1"></i>لا توجد صور في البيانات الإضافية للسائق</span>`)
          + pdfBadge
        );

        const history = j.history || [];
        if (history.length > 0) {
          const histHtml = history.map(h => {
            const stBadge = h.status === 'sent'
              ? '<span class="badge bg-label-success py-0">تم</span>'
              : '<span class="badge bg-label-danger py-0">فشل</span>';
            const emailsStr = (h.emails || []).length ? ` <span dir="ltr">(${h.emails.map(ddEsc).join(', ')})</span>` : '';
            return `<div class="mb-1">${stBadge} إلى <strong>${ddEsc(h.recipient)}</strong>${emailsStr} — <span class="text-muted">${ddEsc(h.date)} (${ddEsc(h.sender)})</span></div>`;
          }).join('');
          $('#dd_history_list').html(histHtml);
          $('#dd_history_box').removeClass('d-none');
        }

        if (!ddRecipients.length) {
          $('#dd_recipients_list').html(
            `<div class="alert alert-warning mb-0">لا يوجد أشخاص مفعّلون لاستلام ${ddEsc(j.type_label)}. أضفهم من الإعدادات ← مستلمو الفسح والتصاريح.</div>`
          );
        } else {
          ddRecipients.forEach(r => {
            const emails = r.emails || [];
            const hasEmail = emails.length > 0;
            const waNumbers = r.whatsapp_numbers || [];
            const emailChoicesHtml = hasEmail
              ? emails.map((em, idx) => `
                  <div class="form-check form-check-inline mb-1">
                    <input class="form-check-input dd-specific-email" type="checkbox" id="dd_em_${r.id}_${idx}" value="${ddEsc(em)}" checked>
                    <label class="form-check-label small" dir="ltr" for="dd_em_${r.id}_${idx}">${ddEsc(em)}</label>
                  </div>`).join('')
              : '<small class="text-muted">(لا يوجد بريد مسجل)</small>';

            const waListHtml = waNumbers.length
              ? `<small class="text-muted d-block ps-4" dir="ltr">${waNumbers.map(ddEsc).join(', ')}</small>`
              : '';

            $('#dd_recipients_list').append(`
              <div class="card border mb-2 dd-recipient-card" data-id="${r.id}">
                <div class="card-body p-3">
                  <div class="form-check">
                    <input class="form-check-input dd-recipient-check" type="checkbox" id="dd_r_${r.id}" value="${r.id}">
                    <label class="form-check-label fw-bold" for="dd_r_${r.id}">${ddEsc(r.name)}
                      ${r.title ? `<small class="text-muted fw-normal">— ${ddEsc(r.title)}</small>` : ''}
                    </label>
                  </div>
                  <div class="dd-channels mt-2 ps-4 d-none">
                    <div class="mb-2">
                      <div class="form-check mb-1">
                        <input class="form-check-input dd-channel-email" type="checkbox" id="dd_e_${r.id}" ${hasEmail ? 'checked' : 'disabled'}>
                        <label class="form-check-label fw-semibold" for="dd_e_${r.id}"><i class="ti ti-mail me-1 text-primary"></i>البريد الإلكتروني</label>
                      </div>
                      <div class="ps-4 dd-email-choices">${emailChoicesHtml}</div>
                    </div>
                    <div class="mt-2" title="يتطلب تفعيل رسالة قالب واتساب أولاً">
                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" disabled>
                        <label class="form-check-label text-muted"><i class="ti ti-brand-whatsapp me-1"></i>واتساب
                          <span class="badge bg-label-secondary">قريباً (يتطلب قالب)</span>
                        </label>
                      </div>
                      ${waListHtml}
                    </div>
                  </div>
                </div>
              </div>`);
          });
        }
        $('#dd_content').fadeIn(120);
        ddUpdateSendButton();
      })
      .catch(err => {
        console.error(err);
        $('#dd_loader').hide();
        showAlert('danger', 'خطأ في الاتصال بالخادم.');
      });
  });

  $(document).on('change', '.dd-recipient-check', function () {
    $(this).closest('.dd-recipient-card').find('.dd-channels').toggleClass('d-none', !this.checked);
    ddUpdateSendButton();
  });
  $(document).on('change', '.dd-channel-email', function () {
    $(this).closest('.dd-recipient-card').find('.dd-specific-email').prop('disabled', !this.checked);
    ddUpdateSendButton();
  });
  $(document).on('change', '.dd-specific-email', ddUpdateSendButton);

  $(document).on('click', '#btnPreviewDriverDocument', function () {
    if (!ddTaskId || !ddType) return;
    window.open(`${baseUrl}admin/tasks/${ddTaskId}/driver-document/preview?type=${ddType}`, '_blank');
  });

  $(document).on('click', '#btnSendDriverDocument', function () {
    const selections = [];
    $('.dd-recipient-check:checked').each(function () {
      const card = $(this).closest('.dd-recipient-card');
      const channels = [];
      const emails = [];
      if (card.find('.dd-channel-email:checked').length) {
        channels.push('email');
        card.find('.dd-specific-email:checked').each(function () {
          emails.push($(this).val());
        });
      }
      if (channels.length && emails.length) {
        selections.push({ recipient_id: parseInt($(this).val(), 10), channels, emails });
      }
    });
    if (!selections.length) {
      showAlert('warning', 'يرجى اختيار شخص وبريد إلكتروني واحد على الأقل.');
      return;
    }
    const typeLabel = ddType === 'clearance' ? 'ملف الفسح' : 'ملف التصريح';

    Swal.fire({
      title: 'تأكيد الإرسال',
      text: `سيتم إنشاء ${typeLabel} وإرساله إلى ${selections.length} شخص عبر البريد الإلكتروني.`,
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'نعم، إرسال',
      cancelButtonText: 'إلغاء',
      confirmButtonColor: '#198754'
    }).then(result => {
      if (!result.isConfirmed) return;
      Swal.fire({ title: 'جاري إنشاء الملف وإرساله...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

      fetch(`${baseUrl}admin/tasks/${ddTaskId}/driver-document/send`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        body: JSON.stringify({ type: ddType, selections })
      })
        .then(r => r.json().then(j => ({ ok: r.ok, j })))
        .then(({ ok, j }) => {
          Swal.close();
          const failed = (j.results || []).filter(x => !x.success).map(x => x.message);
          Swal.fire({
            title: ok ? 'تمت العملية' : 'تعذر الإرسال',
            html: `${ddEsc(j.message || '')}${failed.length ? '<hr><div class="text-danger small text-start">' + failed.map(ddEsc).join('<br>') + '</div>' : ''}`,
            icon: ok ? (failed.length ? 'warning' : 'success') : 'error',
            confirmButtonText: 'حسناً'
          });
          if (ok) {
            $('#driverDocumentModal').modal('hide');
            if (typeof dt_data !== 'undefined' && dt_data) {
              dt_data.ajax.reload(null, false);
            }
          }
        })
        .catch(err => {
          Swal.close();
          console.error(err);
          Swal.fire({ title: 'خطأ', text: 'حدث خطأ أثناء الاتصال بالخادم.', icon: 'error' });
        });
    });
  });

  // =========================================================================
  // Export Open Tasks Drivers to Excel (DRIVER DETAIL + Secured Link)
  // =========================================================================
  let deeTasks = [];
  let deeTemplates = [];
  let deeSelectedIds = new Set();
  let deeSavedMapping = null;

  const deeDefaultFieldSets = {
    iqama_number: [['ld_number'], ['iqama_number'], ['id_number'], ['iqama']],
    truck_no: [['vehicle_number', 'right_letter', 'middle_letter', 'left_letter'], ['truck_no'], ['plate_number']],
    license_expiry: [['license_id'], ['license_expiry'], ['license_date']],
    owner_id: [['car_owner'], ['owner_id'], ['owner']],
    sequence_no: [['driver_issue'], ['sequence_no'], ['sequnce_no'], ['truck_id']],
    nationality: [['nationality'], ['country']]
  };

  function deeEsc(str) {
    return $('<div>').text(str == null ? '' : String(str)).html();
  }

  function deePopulateFieldMappings(templateId) {
    const tpl = deeTemplates.find(t => String(t.id) === String(templateId));
    const fields = tpl ? tpl.fields : [];

    $('.dee-map-select').each(function () {
      const $sel = $(this);
      const mapKey = $sel.data('key');

      if ($sel.hasClass('select2-hidden-accessible')) {
        $sel.select2('destroy');
      }

      let html = '';
      fields.forEach(f => {
        html += `<option value="${deeEsc(f.name)}">${deeEsc(f.label || f.name)} (${deeEsc(f.name)})</option>`;
      });
      $sel.html(html);

      // Determine selected fields (saved array/string first, else smart multi-field guess)
      let chosen = [];
      if (deeSavedMapping && deeSavedMapping.mapping && deeSavedMapping.mapping[mapKey] !== undefined) {
        const rawSaved = deeSavedMapping.mapping[mapKey];
        const savedArr = Array.isArray(rawSaved) ? rawSaved : (rawSaved ? [rawSaved] : []);
        chosen = savedArr.filter(name => fields.some(f => f.name === name));
      }
      if (!chosen.length && deeDefaultFieldSets[mapKey]) {
        for (const candidateSet of deeDefaultFieldSets[mapKey]) {
          const matched = candidateSet.filter(name => fields.some(f => f.name === name));
          if (matched.length) {
            chosen = matched;
            break;
          }
        }
      }

      $sel.val(chosen);
      $sel.select2({
        dropdownParent: $('#driverExcelExportModal'),
        width: '100%',
        placeholder: '-- غير محدد (فارغ) --',
        allowClear: true,
        closeOnSelect: false
      });
    });
  }

  function deeGetFilteredTasks() {
    const q = ($('#dee_search_input').val() || '').trim().toLowerCase();
    const driverFilter = $('#dee_driver_filter').val();

    return deeTasks.filter(t => {
      if (driverFilter === 'with_driver' && !t.has_driver) return false;
      if (!q) return true;
      const hay = `${t.id} ${t.status} ${t.customer_name} ${t.driver_name || ''} ${t.driver_phone || ''} ${t.vehicle_name}`.toLowerCase();
      return hay.includes(q);
    });
  }

  function deeUpdateSelectedCount() {
    const cnt = deeSelectedIds.size;
    $('#dee_selected_count, #dee_btn_count').text(cnt);
    $('#btnConfirmDriverExcelExport').prop('disabled', cnt === 0);
  }

  function deeRenderTasksTable() {
    const rows = deeGetFilteredTasks();
    if (!rows.length) {
      $('#dee_tasks_tbody').html('<tr><td colspan="7" class="text-center py-4 text-muted">لا توجد مهام مطابقة للبحث.</td></tr>');
      $('#dee_master_checkbox').prop('checked', false);
      return;
    }

    let html = '';
    let selectableVisible = 0;
    let checkedVisible = 0;

    rows.forEach(t => {
      const checked = t.has_driver && deeSelectedIds.has(t.id);
      if (t.has_driver) {
        selectableVisible++;
        if (checked) checkedVisible++;
      }
      const driverCell = t.has_driver
        ? `<span class="fw-semibold text-dark">${deeEsc(t.driver_name)}</span>`
        : `<span class="badge bg-label-warning">بدون سائق</span>`;

      html += `
        <tr class="${t.has_driver ? '' : 'table-light text-muted'}">
          <td class="text-center">
            <input type="checkbox" class="form-check-input dee-task-checkbox" value="${t.id}"
              ${checked ? 'checked' : ''} ${t.has_driver ? '' : 'disabled'}>
          </td>
          <td class="fw-bold">#${t.id}</td>
          <td><span class="badge bg-label-info">${deeEsc(t.status)}</span></td>
          <td>${deeEsc(t.customer_name)}</td>
          <td>${driverCell}</td>
          <td dir="ltr">${deeEsc(t.driver_phone || '—')}</td>
          <td class="small">${deeEsc(t.vehicle_name)}</td>
        </tr>
      `;
    });

    $('#dee_tasks_tbody').html(html);
    $('#dee_master_checkbox').prop('checked', selectableVisible > 0 && selectableVisible === checkedVisible);
  }

  $(document).on('click', '#btnOpenDriverExcelModal', function () {
    deeSelectedIds.clear();
    deeUpdateSelectedCount();
    $('#dee_search_input').val('');
    $('#dee_tasks_tbody').html('<tr><td colspan="7" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div>جاري تحميل المهام غير المغلقة...</td></tr>');
    $('#driverExcelExportModal').modal('show');

    fetch(`${baseUrl}admin/tasks/open-driver-export/list`, {
      headers: { Accept: 'application/json' }
    })
      .then(r => r.json())
      .then(j => {
        deeTasks = j.tasks || [];
        deeTemplates = j.templates || [];
        let localSaved = null;
        try {
          localSaved = JSON.parse(localStorage.getItem('driver_excel_export_mapping_v2') || 'null');
        } catch (_) {}
        deeSavedMapping = localSaved || j.saved_mapping || null;

        let tplHtml = '';
        deeTemplates.forEach(tpl => {
          tplHtml += `<option value="${tpl.id}">${deeEsc(tpl.name)}</option>`;
        });
        $('#dee_template_id').html(tplHtml);

        const preferredTplId = (deeSavedMapping && deeSavedMapping.template_id) || j.default_template_id || (deeTemplates[0]?.id || '');
        if (preferredTplId) $('#dee_template_id').val(String(preferredTplId));
        if (deeSavedMapping && deeSavedMapping.doc_type) $('#dee_doc_type').val(deeSavedMapping.doc_type);
        if (deeSavedMapping && deeSavedMapping.link_ttl_days !== undefined) $('#dee_link_ttl').val(String(deeSavedMapping.link_ttl_days));

        deePopulateFieldMappings($('#dee_template_id').val());
        deeRenderTasksTable();
      })
      .catch(err => {
        console.error(err);
        $('#dee_tasks_tbody').html('<tr><td colspan="7" class="text-center py-4 text-danger">تعذر تحميل المهام، حاول مرة أخرى.</td></tr>');
      });
  });

  $(document).on('change', '#dee_template_id', function () {
    deePopulateFieldMappings($(this).val());
  });

  $(document).on('input', '#dee_search_input', deeRenderTasksTable);
  $(document).on('change', '#dee_driver_filter', deeRenderTasksTable);

  $(document).on('change', '.dee-task-checkbox', function () {
    const id = parseInt($(this).val(), 10);
    if ($(this).is(':checked')) deeSelectedIds.add(id);
    else deeSelectedIds.delete(id);
    deeUpdateSelectedCount();
    deeRenderTasksTable();
  });

  $(document).on('change', '#dee_master_checkbox', function () {
    const check = $(this).is(':checked');
    deeGetFilteredTasks().forEach(t => {
      if (!t.has_driver) return;
      if (check) deeSelectedIds.add(t.id);
      else deeSelectedIds.delete(t.id);
    });
    deeUpdateSelectedCount();
    deeRenderTasksTable();
  });

  $(document).on('click', '#dee_select_all_btn', function () {
    deeGetFilteredTasks().forEach(t => {
      if (t.has_driver) deeSelectedIds.add(t.id);
    });
    deeUpdateSelectedCount();
    deeRenderTasksTable();
  });

  $(document).on('click', '#dee_deselect_all_btn', function () {
    deeSelectedIds.clear();
    deeUpdateSelectedCount();
    deeRenderTasksTable();
  });

  $(document).on('click', '#btnConfirmDriverExcelExport', function () {
    const taskIds = Array.from(deeSelectedIds);
    if (!taskIds.length) return;

    const mapping = {};
    $('.dee-map-select').each(function () {
      const val = $(this).val();
      mapping[$(this).data('key')] = Array.isArray(val) ? val : (val ? [val] : []);
    });

    const payload = {
      task_ids: taskIds,
      template_id: $('#dee_template_id').val(),
      doc_type: $('#dee_doc_type').val(),
      link_ttl_days: parseInt($('#dee_link_ttl').val(), 10),
      mapping
    };

    try {
      localStorage.setItem('driver_excel_export_mapping_v2', JSON.stringify({
        template_id: payload.template_id,
        doc_type: payload.doc_type,
        link_ttl_days: payload.link_ttl_days,
        mapping: payload.mapping
      }));
    } catch (_) {}

    const $btn = $(this);
    const origHtml = $btn.html();
    $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> جاري التصدير...');

    fetch(`${baseUrl}admin/tasks/open-driver-export/excel`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
      },
      body: JSON.stringify(payload)
    })
      .then(async res => {
        if (!res.ok) {
          let errMsg = 'تعذر استخراج ملف Excel.';
          try {
            const j = await res.json();
            if (j.message) errMsg = j.message;
          } catch (_) {}
          throw new Error(errMsg);
        }
        const disp = res.headers.get('Content-Disposition') || '';
        const match = disp.match(/filename="?([^"]+)"?/i);
        const filename = match ? match[1] : 'DRIVER_DETAIL_EXPORT.xlsx';
        const blob = await res.blob();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        window.URL.revokeObjectURL(url);
        $('#driverExcelExportModal').modal('hide');
      })
      .catch(err => {
        Swal.fire({ title: 'تعذر التصدير', text: err.message, icon: 'error' });
      })
      .finally(() => {
        $btn.prop('disabled', deeSelectedIds.size === 0).html(origHtml);
      });
  });

  // Bulk share handler
  $(document).on('click', '#shareSelectedWhatsapp', function () {
    const selectedIds = [];
    $('.dt-checkboxes:checked').each(function () {
      selectedIds.push($(this).val());
    });

    Swal.fire({
      title: 'تحضير البيانات المحددة...',
      allowOutsideClick: false,
      didOpen: () => {
        Swal.showLoading();
      }
    });

    fetch(`${baseUrl}admin/tasks/bulk-share-data`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
        Accept: 'application/json'
      },
      body: JSON.stringify({ ids: selectedIds })
    })
      .then(response => response.json())
      .then(data => {
        Swal.close();
        if (data.status === 1) {
          const tasks = data.tasks;
          const totalPrice = data.total_price;

          let message = `🚚 تفاصيل المهام المحددة\n------------------\n\n`;

          tasks.forEach(group => {
            message += `عدد (${group.count}) مهام - ${group.vehicle_info.truck_name} - ${group.vehicle_info.size}\n`;
            message += `بسعر مفرد: ${group.price} - الإجمالي: ${group.group_total}\n`;
            message += `من: ${group.pickup}\n`;
            message += `إلى: ${group.delivery}\n`;
            if (group.ids && group.ids.length > 0) {
              message += `(أرقام المهام: #${group.ids.join(', #')})\n`;
            }
            message += `------------------\n`;
          });

          message += `\nإجمالي القيمة: ${totalPrice} ريال\n`;
          message += `\n${baseUrl}share/task/${btoa('TASK-' + selectedIds[0])}`;

          const whatsappUrl = `https://wa.me/?text=${encodeURIComponent(message)}`;
          window.open(whatsappUrl, '_blank');
        } else {
          showAlert('danger', data.message || 'حدث خطأ في جلب البيانات');
        }
      })
      .catch(err => {
        Swal.close();
        console.error(err);
        showAlert('danger', 'خطأ في الاتصال بالخادم');
      });
  });
});
