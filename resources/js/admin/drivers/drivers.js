/**
 * Page User List
 */

'use strict';
import { deleteRecord, showAlert, generateFields, showFormModal } from '../../ajax';
import { initDriverDocumentStudio } from './document-studio';

// Datatable (jquery)
$(function () {
  initDriverDocumentStudio();
  var dt_data_table = $('.datatables-users'),
    userView = baseUrl + 'admin/drivers/account/';
  console.log(templateId);

  // Initialize Team Select2
  var $teamSelect = $('#driver-team');
  if ($teamSelect.length) {
    $teamSelect.wrap('<div class="position-relative"></div>').select2({
      dropdownParent: $teamSelect.parent(),
      width: '100%'
    });
  }

  // WhatsApp functionality
  function toggleWhatsAppFields() {
    const isPhoneWhatsApp = $('#phone-is-whatsapp').is(':checked');
    const whatsappFields = $('#whatsapp-fields');

    if (isPhoneWhatsApp) {
      whatsappFields.hide();
      // Clear WhatsApp fields when phone is WhatsApp
      $('#whatsapp-country-code').val('');
      $('#whatsapp-number').val('');
    } else {
      whatsappFields.show();
    }
  }

  // Initialize WhatsApp fields visibility
  toggleWhatsAppFields();

  // Handle WhatsApp toggle
  $('#phone-is-whatsapp').on('change', function () {
    toggleWhatsAppFields();
  });

  // Handle bank selection change
  $(document).on('change', '#driver-bank-name', function () {
    const bankName = $(this).val();
    const bicField = $('#driver-bic-code');

    if (bankName === 'other') {
      $('#driver-custom-bank-field').slideDown(200);
      bicField.val('').prop('readonly', false);
    } else {
      $('#driver-custom-bank-field').slideUp(200);
      $('#driver-custom-bank-name').val('');

      // Auto-fill BIC Code from data-code attribute
      const selectedOption = $(this).find('option:selected');
      const bicCode = selectedOption.data('code');

      if (bicCode) {
        bicField.val(bicCode).prop('readonly', true);
      } else {
        bicField.val('').prop('readonly', false);
      }
    }
  });

  // Format account number (numbers only)
  $(document).on('input', '#driver-account-number', function () {
    this.value = this.value.replace(/[^0-9]/g, '');
  });

  // Format IBAN number
  $(document).on('input', '#driver-iban-number', function () {
    let value = this.value.replace(/[^0-9SA]/g, '').toUpperCase();

    // Ensure it starts with SA
    if (value && !value.startsWith('SA')) {
      if (value.startsWith('S')) {
        value = 'SA' + value.substring(1);
      } else {
        value = 'SA' + value;
      }
    }

    // Limit to SA + 22 digits
    if (value.length > 24) {
      value = value.substring(0, 24);
    }

    // Format with spaces for readability
    if (value.length > 2) {
      value =
        value.substring(0, 2) +
        value
          .substring(2)
          .replace(/(.{4})/g, '$1 ')
          .trim();
    }

    this.value = value;
  });

  if (templateId != null) {
    $('#select-template').val(templateId).trigger('change');
  }

  // ajax setup
  $.ajaxSetup({
    headers: {
      'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
  });

  // Users datatable
  if (dt_data_table.length) {
    var dt_data = dt_data_table.DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'admin/drivers/data',
        data: function (d) {
          d.status = $('#statusFilter').val();
          d.search = $('#searchFilter').val();
        },
        dataSrc: function (json) {
          $('#total').text(json.summary.total);
          $('#total-active').text(json.summary.total_active);
          $('#total-active + p').text(`(${((json.summary.total_active / json.summary.total) * 100).toFixed(1)})%`);
          $('#total-verified').text(json.summary.total_verified);
          $('#total-verified + p').text(`(${((json.summary.total_verified / json.summary.total) * 100).toFixed(1)})%`);
          $('#total-pending').text(json.summary.total_pending);
          $('#total-pending + p').text(`(${((json.summary.total_pending / json.summary.total) * 100).toFixed(1)})%`);
          $('#total-blocked').text(json.summary.total_blocked);
          $('#total-blocked + p').text(`(${((json.summary.total_blocked / json.summary.total) * 100).toFixed(1)})%`);
          return json.data;
        }
      },
      columns: [
        // columns according to JSON
        { data: '' },
        { data: 'fake_id' },
        { data: 'driver_code' },
        { data: 'name' },
        { data: 'username' },
        { data: 'email' },
        { data: 'phone' },
        { data: 'whatsapp' },
        { data: 'team' },
        { data: 'role' },
        { data: 'tags' },
        { data: 'status' },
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
          responsivePriority: 4,
          render: function (data, type, full, meta) {
            return `<span>${full.fake_id}</span>`;
          }
        },
        {
          targets: 2,
          render: function (data, type, full, meta) {
            return `<span class="badge bg-label-primary">${full.driver_code || 'N/A'}</span>`;
          }
        },
        {
          targets: 3,
          responsivePriority: 2,
          render: function (data, type, full, meta) {
            var $name = full.name;
            if (full.image === null) {
              var initials = $name.match(/\b\w/g) || [];
              initials = (initials.shift() || '') + (initials.pop() || '');
              var colors = ['success', 'danger', 'warning', 'info', 'dark', 'primary'];
              var color = colors[Math.floor(Math.random() * colors.length)];
              var img = `<div class="avatar  bg-label-${color} rounded-circle">
                      <span class="avatar-initial">${initials.toUpperCase()}</span>
                    </div>`;
            } else {
              var img = `<div class="avatar  bg-label-${color} rounded-circle">
                <img src="${full.image}"  class="rounded-circle  object-cover"/>
            </div>`;
            }

            var guestBadge = full.is_guest
              ? '<span class="badge bg-label-warning ms-2" style="font-size: 0.7rem;">سائق زائر</span>'
              : '';
            return `
              <div class="d-flex align-items-center">
                <div class="avatar-wrapper me-3">
                  ${img}
                </div>
                <div class="d-flex flex-column">
                  <span class="fw-medium">${$name} ${guestBadge}</span>
                </div>
              </div>`;
          }
        },
        {
          targets: 4,
          render: function (data, type, full, meta) {
            return `<span>${full.username}</span>`;
          }
        },
        {
          targets: 5,
          render: function (data, type, full, meta) {
            return `<span>${full.email}</span>`;
          }
        },
        {
          targets: 6,
          render: function (data, type, full, meta) {
            return `<span>${full.phone}</span>`;
          }
        },
        {
          targets: 7,
          render: function (data, type, full, meta) {
            if (full.whatsapp && full.whatsapp !== 'Not provided') {
              const cleanNumber = full.whatsapp.replace(/[+\s-]/g, '');
              return `
                <a href="https://wa.me/${cleanNumber}" target="_blank" class="text-success text-decoration-none">
                  <i class="ti ti-brand-whatsapp me-1"></i>${full.whatsapp}
                  <i class="ti ti-external-link ms-1" style="font-size: 0.8rem;"></i>
                </a>
              `;
            } else {
              return `<span class="text-muted"><i class="ti ti-minus me-1"></i>Not provided</span>`;
            }
          }
        },
        {
          targets: 8,
          render: function (data, type, full, meta) {
            return `<span class="badge bg-label-info">${full.team || 'No Team'}</span>`;
          }
        },
        {
          targets: 9,
          render: function (data, type, full, meta) {
            return `<span>${full.role}</span>`;
          }
        },
        {
          targets: 10,
          render: function (data, type, full, meta) {
            return `<span>${full.tags || ''}</span>`;
          }
        },
        {
          targets: 11,
          className: 'text-center',
          render: function (data, type, full, meta) {
            let icon = '';
            let status = full.status;

            switch (status) {
              case 'active':
                icon = '<i class="ti ti-shield-check text-success fs-5 ms-2"></i>';
                break;
              case 'blocked':
                icon = '<i class="ti ti-shield-x text-danger fs-5 ms-2"></i>';
                break;
              case 'verified':
                icon = '<i class="ti ti-hourglass text-secondary fs-5 ms-2"></i>';
              case 'pending':
                icon = '<i class="ti ti-user-search text-warning fs-5 ms-2"></i>';
                break;
            }

            return `<span class="bg-label-${status}">${status}</span> ${icon}`;
          }
        },
        {
          targets: 12,
          render: function (data, type, full, meta) {
            return full.created_at;
          }
        },
        {
          targets: 13,
          title: 'Actions',
          searchable: false,
          orderable: false,
          responsivePriority: 3,
          render: function (data, type, full, meta) {
            return `
              <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-icon btn-primary send-notification-btn"
                        data-id="${full.id}"
                        data-name="${full.name}"
                        title="إرسال إشعار">
                  <i class="ti ti-bell"></i>
                </button>
                <button class="btn btn-sm btn-icon edit-record " data-id="${full.id}" data-bs-toggle="modal" data-bs-target="#submitModal">
                  <i class="ti ti-edit"></i>
                </button>
                <button class="btn btn-sm btn-icon delete-record " data-id="${full.id}"  data-name="${full.name}">
                  <i class="ti ti-trash"></i>
                </button>
                <div class="dropdown">
                  <button class="btn btn-sm btn-icon  dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                    <i class="ti ti-dots-vertical"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li><a href="${userView}${full.id}/${full.name}" class="dropdown-item">View</a></li>
                    <li><a href="javascript:;" class="dropdown-item status-record" data-id="${full.id}" data-name="${full.name}" data-status="${full.status}">Change Status</a></li>
                    <li> <a href="${baseUrl + 'admin/wallets/transaction/show/' + full.wallet + '/' + full.name}" class="dropdown-item" data-id="${full.wallet}"  data-name="${full.name}">
                            View Wallet

                        </a>
                    </li>
                    <li><a href="javascript:;" class="dropdown-item wallet-record" data-id="${full.id}" data-name="${full.name}" >${__('Create Wallet')}</a></li>
                    <li><a href="javascript:;" class="dropdown-item signature-record" data-id="${full.id}" data-name="${full.name}"><i class="ti ti-signature me-2"></i>${__('Manage Signature')}</a></li>
                    <li><a href="javascript:;" class="dropdown-item driver-doc-download-record" data-id="${full.id}" data-name="${full.name}"><i class="ti ti-file-certificate me-2"></i>تحميل ملف الفسح أو التصريح</a></li>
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
      lengthMenu: [10, 25, 50, 100], //for length of menu
      language: {
        sLengthMenu: '_MENU_',
        search: '',
        searchPlaceholder: 'Search...',
        info: 'Displaying _START_ to _END_ of _TOTAL_ entries',
        paginate: {
          next: '<i class="ti ti-chevron-right"></i>',
          previous: '<i class="ti ti-chevron-left"></i>'
        }
      },
      buttons: [
        `<label class='me-2'>
        <select id='statusFilter' class='form-select d-inline-block w-auto ms-2 mt-5'>
          <option value="">All Status</option>
          <option value="active">Active</option>
          <option value="pending">Pending</option>
          <option value="verified">Unverified</option>
          <option value="blocked">Blocked</option>
        </select>
      </label>`,
        ` <label class="me-2">
            <input id="searchFilter" class="form-control d-inline-block w-auto ms-2 mt-5" placeholder="Search driver" />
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
              return col.title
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

  $('.dataTables_filter').hide();

  document.addEventListener('formSubmitted', function (event) {
    $('.form_submit').trigger('reset');
    $('.preview-image').attr('src', baseUrl + 'assets/img/person.png');
    $('#additional-form').html('');
    $('#select-template').val('');
    setTimeout(() => {
      $('#submitModal').modal('hide');
    }, 1500);
    if (dt_data) {
      dt_data.draw();
    }
  });

  $('#submitModal').on('hide.bs.modal', function () {
    if (document.activeElement && $(this).has(document.activeElement).length) {
      document.activeElement.blur();
    }
  });

  document.addEventListener('deletedSuccess', function (event) {
    if (dt_data) {
      dt_data.draw();
    }
  });

  $(document).on('click', '.edit-record', async function () {
    var data_id = $(this).data('id'),
      dtrModal = $('.dtr-bs-modal.show');
    console.log(data_id);

    if (dtrModal.length) {
      dtrModal.modal('hide');
    }

    $.get(`${baseUrl}admin/drivers/edit/${data_id}`, async function (data) {
      $('.form_submit').trigger('reset');
      $('.text-error').html('');
      console.log(data);

      $('#driver_id').val(data.id);
      $('#driver-fullname').val(data.name);
      $('#driver-username').val(data.username);
      $('#driver-email').val(data.email);
      $('#driver-phone').val(data.phone);
      $('#phone-code').val(data.phone_code);
      $('#driver-role').val(data.role_id);
      $('#driver-can-edit-profile').val(data.can_edit_profile ? '1' : '0');
      $('#driver-team').val(data.team_id).trigger('change');
      $('#driver-address').val(data.address);
      $('#driver-commission-type').val(data.commission_type);
      $('#driver-commission').val(data.commission);

      // Load Multiple Brokers
      $('#driver-brokers-container').empty();
      driverBrokerIndex = 0;
      if (data.brokers && data.brokers.length > 0) {
        data.brokers.forEach(broker => {
          let $row = $(createDriverBrokerRow(driverBrokerIndex));
          $row.find('[name="brokers['+driverBrokerIndex+'][broker_id]"]').val(broker.pivot.broker_id);
          $row.find('[name="brokers['+driverBrokerIndex+'][commission_type]"]').val(broker.pivot.commission_type);
          $row.find('[name="brokers['+driverBrokerIndex+'][commission_value]"]').val(broker.pivot.commission_value);
          if (broker.pivot.commission_start_date) {
            $row.find('[name="brokers['+driverBrokerIndex+'][commission_start_date]"]').val(broker.pivot.commission_start_date.split('T')[0]);
          }
          $('#driver-brokers-container').append($row);
          const $select = $row.find('.broker-select');
          $select.wrap('<div class="position-relative"></div>').select2({
            dropdownParent: $select.parent(),
            width: '100%'
          });
          driverBrokerIndex++;
        });
      }

      // Load WhatsApp data
      $('#phone-is-whatsapp').prop('checked', data.phone_is_whatsapp == 1 || data.phone_is_whatsapp === true);
      $('#whatsapp-country-code').val(data.whatsapp_country_code || '');
      $('#whatsapp-number').val(data.whatsapp_number || '');

      // Update WhatsApp fields visibility
      toggleWhatsAppFields();

      // Load bank details
      if (data.bank_name) {
        let bankFound = false;
        $('#driver-bank-name option').each(function () {
          if ($(this).val() === data.bank_name && $(this).val() !== 'other') {
            bankFound = true;
          }
        });

        if (bankFound) {
          $('#driver-bank-name').val(data.bank_name);
          $('#driver-custom-bank-field').hide();
          $('#driver-custom-bank-name').val('');
        } else {
          $('#driver-bank-name').val('other');
          $('#driver-custom-bank-field').show();
          $('#driver-custom-bank-name').val(data.bank_name);
        }
      } else {
        $('#driver-bank-name').val('');
        $('#driver-custom-bank-field').hide();
        $('#driver-custom-bank-name').val('');
      }

      $('#driver-account-number').val(data.account_number || '');
      $('#driver-iban-number').val(data.iban_number || '');
      $('#driver-bic-code').val(data.bic_code || '');
      $('#driver-beneficiary-name').val(data.beneficiary_name || '');
      $('#driver-bank-address1').val(data.bank_address1 || '');
      $('#driver-bank-address2').val(data.bank_address2 || '');
      $('#driver-bank-city').val(data.bank_city || '');
      $('#driver-bank-country').val(data.bank_country || 'SA');

      $('.vehicle-select').val(data.vehicle).trigger('change');

      await delay(1000);
      $('.vehicle-type-select').val(data.vehicle_type).trigger('change');

      await delay(1000);
      $('.vehicle-size-select').val(data.vehicle_size_id).trigger('change');

      if (data.img !== null) {
        $('.preview-image').attr('src', data.img);
      }

      $('#additional-form').html('');
      $('#select-template').val(data.form_template_id);

      if (data.form_template_id === null) {
        $('#select-template').val(templateId).trigger('change');
      }

      generateFields(data.fields, data.additional_data);

      $('#modelTitle').html(`Edit User: <span class="bg-info text-white px-2 rounded">${data.name}</span>`);
    });
  });

  // وظيفة تأخير باستخدام Promise
  function delay(ms) {
    return new Promise(resolve => setTimeout(resolve, ms));
  }

  $(document).on('click', '.delete-record', function () {
    let url = baseUrl + 'admin/drivers/delete/' + $(this).data('id');
    deleteRecord($(this).data('name'), url);
  });

  $(document).on('click', '.status-record', function () {
    const id = $(this).data('id');
    const name = $(this).data('name');
    const status = $(this).data('status');

    const fields = `
      <input type="hidden" name="id" value="${id}">
      <select class="form-select" name="status">
        <option value="active" ${status === 'active' ? 'selected' : ''}>Active</option>
        <option value="verified" ${status === 'verified' ? 'selected' : ''}>Unverified</option>
        <option value="pending" ${status === 'pending' ? 'selected' : ''}>Pending</option>
        <option value="blocked" ${status === 'blocked' ? 'selected' : ''}>Blocked</option>
      </select>
    `;

    showFormModal({
      title: `Change Driver: ${name} Status`,
      icon: 'info',
      fields: fields,
      url: `${baseUrl}admin/drivers/status`,
      method: 'POST',
      dataTable: dt_data
    });
  });

  $(document).on('click', '.wallet-record', function () {
    const id = $(this).data('id');
    const name = $(this).data('name');
    const fields = `
      <input type="hidden" name="id" value="${id}">
    `;

    showFormModal({
      title: `Create Wallet For Customer: <h4> <span class="bg-info p-0 px-2 rounded text-white"> ${name} </span> </h4>`,
      icon: 'info',
      fields: fields,
      url: `${baseUrl}admin/drivers/wallet/create`,
      method: 'POST',
      dataTable: dt_data // إعادة تحميل الجدول إذا موجود
    });
  });

  // Handle send notification button click
  $(document).on('click', '.send-notification-btn', function () {
    const driverId = $(this).data('id');
    const driverName = $(this).data('name');

    console.log('Notification button clicked for driver:', driverId, driverName);

    // Call the global function
    window.openNotificationModal(driverId, 'driver', driverName);
  });

  $('#submitModal').on('hidden.bs.modal', function () {
    $('.form_submit').trigger('reset');
    $('.preview-image').attr('src', baseUrl + 'assets/img/person.png');

    $('.text-error').html('');
    $('#driver_id').val('');
    $('#modelTitle').html('Add New Driver');
    $('#additional-form').html('');
    $('#select-template').val(templateId).trigger('change');
    
    if ($('#driver-team').length) {
      $('#driver-team').val('').trigger('change');
    }

    // Reset WhatsApp fields
    $('#phone-is-whatsapp').prop('checked', false);
    $('#whatsapp-country-code').val('');
    $('#whatsapp-number').val('');
    toggleWhatsAppFields();

    // Reset bank details
    $('#driver-bank-name').val('');
    $('#driver-custom-bank-name').val('');
    $('#driver-custom-bank-field').hide();
    $('#driver-account-number').val('');
    $('#driver-iban-number').val('');
    $('#driver-bic-code').val('').prop('readonly', false);
    $('#driver-beneficiary-name').val('');
    $('#driver-bank-address1').val('');
    $('#driver-bank-address2').val('');
    $('#driver-bank-city').val('');
    $('#driver-bank-country').val('SA');

    // Reset Broker fields
    $('#driver-brokers-container').empty();
    driverBrokerIndex = 0;
  });

  $(document).on('click', '.signature-record', function () {
    const id = $(this).data('id');
    const name = $(this).data('name');
    if (window.signatureModalManager) {
      window.signatureModalManager.open('driver', id);
    }
  });

  $(document).on('click', '.driver-doc-download-record', function () {
    const id = $(this).data('id');
    const name = $(this).data('name') || '';

    Swal.fire({
      title: 'تحميل ملف السائق',
      html: `<div class="text-muted small mb-2">السائق: <strong>${$('<div>').text(name).html()}</strong></div><div class="small">اختر نوع الملف المطلوب تحميله (بيانات ومرفقات السائق فقط):</div>`,
      icon: 'question',
      showCancelButton: true,
      showDenyButton: true,
      confirmButtonText: '<i class="ti ti-file-certificate me-1"></i> تحميل ملف الفسح',
      denyButtonText: '<i class="ti ti-file-check me-1"></i> تحميل ملف التصريح',
      cancelButtonText: 'إلغاء',
      confirmButtonColor: '#696cff',
      denyButtonColor: '#198754'
    }).then(result => {
      if (result.isConfirmed) {
        window.open(`${baseUrl}admin/drivers/${id}/document-download?type=clearance`, '_blank');
      } else if (result.isDenied) {
        window.open(`${baseUrl}admin/drivers/${id}/document-download?type=permit`, '_blank');
      }
    });
  });

  window.refreshDataTable = function () {
    if (dt_data) {
      dt_data.draw();
    }
  };

  // =========================================================================
  // Export Drivers Directly to Excel (DRIVER DETAIL + Secured Link)
  // =========================================================================
  let dxeCurrentPageDrivers = [];
  let dxeTemplates = [];
  let dxeSelectedIds = new Set();
  let dxeSavedMapping = null;
  let dxeCurrentPage = 1;
  let dxeSearchTimer = null;

  const dxeDefaultFieldSets = {
    iqama_number: [['ld_number'], ['iqama_number'], ['id_number'], ['iqama']],
    truck_no: [['vehicle_number', 'right_letter', 'middle_letter', 'left_letter'], ['truck_no'], ['plate_number']],
    license_expiry: [['license_id'], ['license_expiry'], ['license_date']],
    owner_id: [['car_owner'], ['owner_id'], ['owner']],
    sequence_no: [['driver_issue'], ['sequence_no'], ['sequnce_no'], ['truck_id']],
    nationality: [['nationality'], ['country']]
  };

  function dxeEsc(str) {
    return $('<div>').text(str == null ? '' : String(str)).html();
  }

  function dxePopulateFieldMappings(templateId) {
    const tpl = dxeTemplates.find(t => String(t.id) === String(templateId));
    const fields = tpl ? tpl.fields : [];

    $('.dxe-map-select').each(function () {
      const $sel = $(this);
      const mapKey = $sel.data('key');

      if ($sel.hasClass('select2-hidden-accessible')) {
        $sel.select2('destroy');
      }

      let html = '';
      fields.forEach(f => {
        html += `<option value="${dxeEsc(f.name)}">${dxeEsc(f.label || f.name)} (${dxeEsc(f.name)})</option>`;
      });
      $sel.html(html);

      let chosen = [];
      if (dxeSavedMapping && dxeSavedMapping.mapping && dxeSavedMapping.mapping[mapKey] !== undefined) {
        const rawSaved = dxeSavedMapping.mapping[mapKey];
        const savedArr = Array.isArray(rawSaved) ? rawSaved : (rawSaved ? [rawSaved] : []);
        chosen = savedArr.filter(name => fields.some(f => f.name === name));
      }
      if (!chosen.length && dxeDefaultFieldSets[mapKey]) {
        for (const candidateSet of dxeDefaultFieldSets[mapKey]) {
          const matched = candidateSet.filter(name => fields.some(f => f.name === name));
          if (matched.length) {
            chosen = matched;
            break;
          }
        }
      }

      $sel.val(chosen);
      $sel.select2({
        dropdownParent: $('#driversExcelExportModal'),
        width: '100%',
        placeholder: '-- غير محدد (فارغ) --',
        allowClear: true,
        closeOnSelect: false
      });
    });
  }

  function dxeUpdateSelectedCount() {
    const cnt = dxeSelectedIds.size;
    $('#dxe_selected_count, #dxe_btn_count').text(cnt);
    $('#btnConfirmDriversExcelExport').prop('disabled', cnt === 0);
  }

  function dxeRenderDriversTable() {
    const rows = dxeCurrentPageDrivers;
    if (!rows.length) {
      $('#dxe_drivers_tbody').html('<tr><td colspan="7" class="text-center py-4 text-muted">لا يوجد سائقون مطابقون للبحث.</td></tr>');
      $('#dxe_master_checkbox').prop('checked', false);
      return;
    }

    let html = '';
    let checkedVisible = 0;

    rows.forEach(d => {
      const checked = dxeSelectedIds.has(d.id);
      if (checked) checkedVisible++;
      const statusBadge = d.status === 'active'
        ? '<span class="badge bg-label-success">نشط</span>'
        : `<span class="badge bg-label-secondary">${dxeEsc(d.status)}</span>`;

      html += `
        <tr>
          <td class="text-center">
            <input type="checkbox" class="form-check-input dxe-driver-checkbox" value="${d.id}" ${checked ? 'checked' : ''}>
          </td>
          <td class="fw-bold">${dxeEsc(d.driver_code)}</td>
          <td class="fw-semibold text-dark">${dxeEsc(d.name)}</td>
          <td dir="ltr">${dxeEsc(d.phone || '—')}</td>
          <td>${dxeEsc(d.team_name)}</td>
          <td class="small">${dxeEsc(d.vehicle_name)}</td>
          <td>${statusBadge}</td>
        </tr>
      `;
    });

    $('#dxe_drivers_tbody').html(html);
    $('#dxe_master_checkbox').prop('checked', rows.length > 0 && rows.length === checkedVisible);
  }

  function dxeRenderPagination(pg) {
    if (!pg) return;
    $('#dxe_pagination_info').text(`عرض ${pg.from} إلى ${pg.to} من أصل ${pg.total} سائق`);

    const cur = pg.current_page;
    const last = pg.last_page;
    if (last <= 1) {
      $('#dxe_pagination').html('');
      return;
    }

    let html = `
      <li class="page-item ${cur <= 1 ? 'disabled' : ''}">
        <a class="page-link dxe-page-link" href="javascript:;" data-page="${cur - 1}">السابق</a>
      </li>
    `;

    const start = Math.max(1, cur - 2);
    const end = Math.min(last, cur + 2);
    if (start > 1) {
      html += `<li class="page-item"><a class="page-link dxe-page-link" href="javascript:;" data-page="1">1</a></li>`;
      if (start > 2) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
    }
    for (let p = start; p <= end; p++) {
      html += `<li class="page-item ${p === cur ? 'active' : ''}"><a class="page-link dxe-page-link" href="javascript:;" data-page="${p}">${p}</a></li>`;
    }
    if (end < last) {
      if (end < last - 1) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
      html += `<li class="page-item"><a class="page-link dxe-page-link" href="javascript:;" data-page="${last}">${last}</a></li>`;
    }

    html += `
      <li class="page-item ${cur >= last ? 'disabled' : ''}">
        <a class="page-link dxe-page-link" href="javascript:;" data-page="${cur + 1}">التالي</a>
      </li>
    `;
    $('#dxe_pagination').html(html);
  }

  function dxeLoadDriversPage(page = 1, includeTemplates = false) {
    dxeCurrentPage = page;
    const params = new URLSearchParams({
      page: String(page),
      per_page: $('#dxe_per_page').val() || '25',
      search: ($('#dxe_search_input').val() || '').trim(),
      status: $('#dxe_status_filter').val() || 'all',
      include_templates: includeTemplates ? '1' : '0'
    });

    $('#dxe_drivers_tbody').html('<tr><td colspan="7" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div>جاري تحميل السائقين...</td></tr>');

    fetch(`${baseUrl}admin/drivers/excel-export/list?${params.toString()}`, {
      headers: { Accept: 'application/json' }
    })
      .then(r => r.json())
      .then(j => {
        dxeCurrentPageDrivers = j.drivers || [];
        if (includeTemplates && j.templates) {
          dxeTemplates = j.templates || [];
          try {
            dxeSavedMapping = JSON.parse(localStorage.getItem('driver_excel_export_mapping_v2') || 'null');
          } catch (_) {
            dxeSavedMapping = null;
          }

          let tplHtml = '';
          dxeTemplates.forEach(tpl => {
            tplHtml += `<option value="${tpl.id}">${dxeEsc(tpl.name)}</option>`;
          });
          $('#dxe_template_id').html(tplHtml);

          const preferredTplId = (dxeSavedMapping && dxeSavedMapping.template_id) || j.default_template_id || (dxeTemplates[0]?.id || '');
          if (preferredTplId) $('#dxe_template_id').val(String(preferredTplId));
          if (dxeSavedMapping && dxeSavedMapping.doc_type) $('#dxe_doc_type').val(dxeSavedMapping.doc_type);
          if (dxeSavedMapping && dxeSavedMapping.link_ttl_days !== undefined) $('#dxe_link_ttl').val(String(dxeSavedMapping.link_ttl_days));

          dxePopulateFieldMappings($('#dxe_template_id').val());
        }

        dxeRenderDriversTable();
        dxeRenderPagination(j.pagination);
      })
      .catch(err => {
        console.error(err);
        $('#dxe_drivers_tbody').html('<tr><td colspan="7" class="text-center py-4 text-danger">تعذر تحميل السائقين، حاول مرة أخرى.</td></tr>');
      });
  }

  $(document).on('click', '#btnOpenDriversExcelModal', function () {
    dxeSelectedIds.clear();
    dxeUpdateSelectedCount();
    $('#dxe_search_input').val('');
    $('#driversExcelExportModal').modal('show');
    dxeLoadDriversPage(1, true);
  });

  $(document).on('change', '#dxe_template_id', function () {
    dxePopulateFieldMappings($(this).val());
  });

  $(document).on('input', '#dxe_search_input', function () {
    clearTimeout(dxeSearchTimer);
    dxeSearchTimer = setTimeout(() => dxeLoadDriversPage(1, false), 300);
  });

  $(document).on('change', '#dxe_status_filter, #dxe_per_page', function () {
    dxeLoadDriversPage(1, false);
  });

  $(document).on('click', '.dxe-page-link', function () {
    const page = parseInt($(this).data('page'), 10);
    if (!Number.isNaN(page) && page >= 1) {
      dxeLoadDriversPage(page, false);
    }
  });

  $(document).on('change', '.dxe-driver-checkbox', function () {
    const id = parseInt($(this).val(), 10);
    if ($(this).is(':checked')) dxeSelectedIds.add(id);
    else dxeSelectedIds.delete(id);
    dxeUpdateSelectedCount();
    dxeRenderDriversTable();
  });

  $(document).on('change', '#dxe_master_checkbox', function () {
    const check = $(this).is(':checked');
    dxeCurrentPageDrivers.forEach(d => {
      if (check) dxeSelectedIds.add(d.id);
      else dxeSelectedIds.delete(d.id);
    });
    dxeUpdateSelectedCount();
    dxeRenderDriversTable();
  });

  $(document).on('click', '#dxe_select_page_btn', function () {
    dxeCurrentPageDrivers.forEach(d => dxeSelectedIds.add(d.id));
    dxeUpdateSelectedCount();
    dxeRenderDriversTable();
  });

  $(document).on('click', '#dxe_select_all_btn', function () {
    const params = new URLSearchParams({
      search: ($('#dxe_search_input').val() || '').trim(),
      status: $('#dxe_status_filter').val() || 'all',
      ids_only: '1'
    });
    const $btn = $(this);
    $btn.prop('disabled', true);
    fetch(`${baseUrl}admin/drivers/excel-export/list?${params.toString()}`, {
      headers: { Accept: 'application/json' }
    })
      .then(r => r.json())
      .then(j => {
        (j.ids || []).forEach(id => dxeSelectedIds.add(parseInt(id, 10)));
        dxeUpdateSelectedCount();
        dxeRenderDriversTable();
      })
      .finally(() => $btn.prop('disabled', false));
  });

  $(document).on('click', '#dxe_deselect_all_btn', function () {
    dxeSelectedIds.clear();
    dxeUpdateSelectedCount();
    dxeRenderDriversTable();
  });

  $(document).on('click', '#btnConfirmDriversExcelExport', function () {
    const driverIds = Array.from(dxeSelectedIds);
    if (!driverIds.length) return;

    const mapping = {};
    $('.dxe-map-select').each(function () {
      const val = $(this).val();
      mapping[$(this).data('key')] = Array.isArray(val) ? val : (val ? [val] : []);
    });

    const payload = {
      driver_ids: driverIds,
      template_id: $('#dxe_template_id').val(),
      doc_type: $('#dxe_doc_type').val(),
      link_ttl_days: parseInt($('#dxe_link_ttl').val(), 10),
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

    fetch(`${baseUrl}admin/drivers/excel-export/download`, {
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
        $('#driversExcelExportModal').modal('hide');
      })
      .catch(err => {
        Swal.fire({ title: 'تعذر التصدير', text: err.message, icon: 'error' });
      })
      .finally(() => {
        $btn.prop('disabled', dxeSelectedIds.size === 0).html(origHtml);
      });
  });
});
/* ================  Select Vehicles Code   =============== */
let vehicleIndex = 0;
let driverBrokerIndex = 0;
const selectedTypes = new Set();

function createDriverBrokerRow(index) {
  return $('#driver-broker-row-template').html().replaceAll('{index}', index);
}

$(document).on('click', '#add-driver-broker-row', function() {
  const $newRow = $(createDriverBrokerRow(driverBrokerIndex++));
  $('#driver-brokers-container').append($newRow);
  const $select = $newRow.find('.broker-select');
  $select.wrap('<div class="position-relative"></div>').select2({
    dropdownParent: $select.parent(),
    width: '100%'
  });
});

$(document).on('click', '.remove-broker-row', function() {
  $(this).closest('.broker-row').remove();
});

function createVehicleRow(index) {
  return $('#vehicle-row-template').html().replaceAll('{index}', index);
}

function updateVehicleRowEvents($row) {
  const $vehicleSelect = $row.find('.vehicle-select');
  const $typeSelect = $row.find('.vehicle-type-select');
  const $sizeSelect = $row.find('.vehicle-size-select');

  $vehicleSelect.on('change', function () {
    const vehicleId = $(this).val();
    $typeSelect.prop('disabled', true).empty().append('<option>Loading...</option>');
    $sizeSelect.prop('disabled', true).empty().append('<option>Select a vehicle size</option>');

    if (vehicleId) {
      $.get(`${baseUrl}chosen/vehicles/types/${vehicleId}`, function (types) {
        $typeSelect.empty().append('<option value="">Select a vehicle type</option>');
        types.forEach(type => {
          $typeSelect.append(`<option value="${type.id}">${type.name}</option>`);
        });
        $typeSelect.prop('disabled', false);
      });
    }
  });

  $typeSelect.on('change', function () {
    const typeId = $(this).val();
    $sizeSelect.prop('disabled', true).empty().append('<option>Loading...</option>');

    if (typeId) {
      selectedTypes.add(typeId);
      $.get(`${baseUrl}chosen/vehicles/sizes/${typeId}`, function (sizes) {
        $sizeSelect.empty().append('<option value="">Select a vehicle size</option>');
        sizes.forEach(size => {
          $sizeSelect.append(`<option value="${size.id}">${size.name}</option>`);
        });
        $sizeSelect.prop('disabled', false);
      });
    }
  });
}

const $newRow = $(createVehicleRow(vehicleIndex++));
$('#vehicle-selection-container').append($newRow);
updateVehicleRowEvents($newRow);
