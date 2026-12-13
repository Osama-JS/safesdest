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
