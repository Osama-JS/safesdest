/**
 * Page User List
 */

'use strict';
import { deleteRecord, showAlert, generateFields, showFormModal } from '../ajax';

// Datatable (jquery)
$(function () {
  // Variable declaration for table
  var dt_data_table = $('.datatables-users'),
    userView = baseUrl + 'app/user/view/account',
    offCanvasForm = $('#submitModal');
  if (templateId != null) {
    $('#select-template').val(templateId).trigger('change');
  }
  var select2 = $('.select-teams');
  if (select2.length) {
    var $this = select2;
    $this.wrap('<div class="position-relative"></div>').select2({
      allowClear: true,
      placeholder: __('Select teams'),
      dropdownParent: $this.parent(),
      closeOnSelect: false
    });
  }

  // Bank fields functionality for users
  function toggleCustomBankFieldUser() {
    const bankSelect = $('#user-bank-name');
    const customBankField = $('#user-custom-bank-field');

    if (bankSelect.val() === 'other') {
      customBankField.show();
      $('#user-custom-bank-name').attr('required', true);
    } else {
      customBankField.hide();
      $('#user-custom-bank-name').attr('required', false).val('');
    }
  }

  // Handle bank selection change
  $(document).on('change', '#user-bank-name', function () {
    const bankName = $(this).val();
    const customBankField = $('#user-custom-bank-field');
    const bicField = $('#user-bic-code');
    const selectedOption = $(this).find('option:selected');
    const bicCode = selectedOption.data('code');

    if (bankName === 'other') {
      customBankField.show();
      $('#user-custom-bank-name').attr('required', true);
      bicField.val('').prop('readonly', false);
    } else {
      customBankField.hide();
      $('#user-custom-bank-name').attr('required', false).val('');

      // Auto-fill BIC Code and make it readonly
      if (bicCode) {
        bicField.val(bicCode).prop('readonly', true);
      } else {
        bicField.val('').prop('readonly', false);
      }
    }
  });

  // Format account number (numbers only)
  $(document).on('input', '#user-account-number', function () {
    this.value = this.value.replace(/[^0-9]/g, '');
  });

  // Format IBAN number
  $(document).on('input', '#user-iban-number', function () {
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

  var select2 = $('.select-customers');
  if (select2.length) {
    var $this = select2;
    $this.wrap('<div class="position-relative"></div>').select2({
      allowClear: true,
      placeholder: __('Select customers'),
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

  var permissions = [];
  // Users datatable
  if (dt_data_table.length) {
    var dt_data = dt_data_table.DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'admin/users/data',
        dataSrc: function (json) {
          $('#total').text(json.summary.total);
          $('#total-active').text(json.summary.total_active);
          $('#total-active + p').text(`(${((json.summary.total_active / json.summary.total) * 100).toFixed(1)})%`);
          $('#total-inactive').text(json.summary.total_inactive);
          $('#total-inactive + p').text(`(${((json.summary.total_inactive / json.summary.total) * 100).toFixed(1)})%`);
          $('#total-pending').text(json.summary.total_pending);
          $('#total-pending + p').text(`(${((json.summary.total_pending / json.summary.total) * 100).toFixed(1)})%`);

          permissions['edit'] = json.summary.edit_permission;
          permissions['delete'] = json.summary.delete_permission;
          return json.data;
        }
      },
      columns: [
        // columns according to JSON
        { data: '' },
        { data: 'id' },
        { data: 'name' },
        { data: 'email' },
        { data: 'phone' },
        { data: 'balance' },
        { data: 'role' },
        { data: 'status' },
        { data: 'reset' },
        { data: 'action' }
      ],
      rowCallback: function (row, data) {
        if (data.id === 1) {
          $(row).addClass('table-light');
        }
      },
      columnDefs: [
        {
          // For Responsive
          className: 'control',
          searchable: false,
          orderable: false,
          responsivePriority: 2,
          targets: 0,
          render: function (data, type, full, meta) {
            return '';
          }
        },
        {
          searchable: false,
          orderable: false,
          targets: 1,
          render: function (data, type, full, meta) {
            return `<span>${full.fake_id}</span>`;
          }
        },
        {
          // User full name
          targets: 2,
          responsivePriority: 4,
          render: function (data, type, full, meta) {
            var $name = full['name'];

            // For Avatar badge
            var stateNum = Math.floor(Math.random() * 6);
            var states = ['success', 'danger', 'warning', 'info', 'dark', 'primary', 'secondary'];
            var $state = states[stateNum],
              $name = full['name'],
              $initials = $name.match(/\b\w/g) || [],
              $output;
            $initials = (($initials.shift() || '') + ($initials.pop() || '')).toUpperCase();
            $output = '<span class="avatar-initial rounded-circle bg-label-' + $state + '">' + $initials + '</span>';
            // Creates full output for row
            var $row_output =
              '<div class="d-flex justify-content-start align-items-center user-name">' +
              '<div class="avatar-wrapper">' +
              '<div class="avatar avatar-sm me-4">' +
              $output +
              '</div>' +
              '</div>' +
              '<div class="d-flex flex-column">' +
              '<a href="' +
              userView +
              '" class="text-heading text-truncate"><span class="fw-medium">' +
              $name +
              '</span></a>' +
              '</div>' +
              '</div>';
            return $row_output;
          }
        },
        {
          // User email
          targets: 3,
          render: function (data, type, full, meta) {
            var $email = full['email'];

            return '<span class="user-email">' + $email + '</span>';
          }
        },
        {
          // User phone
          targets: 4,
          render: function (data, type, full, meta) {
            var $phone = full['phone'];

            return '<span class="user-phone">' + $phone + '</span>';
          }
        },
        {
          // User balance
          targets: 5,
          render: function (data, type, full, meta) {
            var balance = full['balance'];

            return '<span class="text-success">' + balance + 'SAR</span>';
          }
        },
        {
          // User phone
          targets: 6,
          searchable: false,
          orderable: false,
          render: function (data, type, full, meta) {
            var $role = full['role'];

            return '<span class="user-role alert alert-info">' + $role + '</span>';
          }
        },
        {
          // status
          targets: 7,
          searchable: false,
          orderable: false,
          className: 'text-center',
          render: function (data, type, full, meta) {
            var $status = full['status'];
            var html = '<span class="user-status">' + $status + '</span>';
            switch ($status) {
              case 'active':
                html += '<i class="ti fs-4 ti-shield-check text-success"></i>';
                break;
              case 'inactive':
                html += '<i class="ti fs-4 ti-shield-x text-danger"></i>';
                break;
              case 'pending':
                html += '<i class="ti fs-4 ti-hourglass text-warning"></i>';
                break;
            }
            return html;
          }
        },
        {
          targets: 8,
          searchable: false,
          orderable: false,

          render: function (data, type, full, meta) {
            var html = `<label class="switch switch-success">
              <input type="checkbox" class="switch-input edit_status" data-id="${full['id']}" ${full['reset_password'] == 1 ? 'checked' : ''} />
              <span class="switch-toggle-slider">
                <span class="switch-on">
                  <i class="ti ti-check"></i>
                </span>
                <span class="switch-off">
                  <i class="ti ti-x"></i>
                </span>
              </span>
            </label>`;
            return full['id'] === 1 ? '' : html;
          }
        },
        {
          // Actions
          targets: -1,
          title: __('Actions'),
          searchable: false,
          orderable: false,
          render: function (data, type, full, meta) {
            return full['id'] === 1
              ? ''
              : `<div class="d-flex align-items-center gap-50">
                  ${permissions['edit'] ? `<button class="btn btn-sm btn-icon edit-record btn-text-secondary rounded-pill waves-effect" data-id="${full['id']}" data-bs-toggle="modal" data-bs-target="#submitModal"><i class="ti ti-edit"></i></button>` : ''}
                  ${permissions['delete'] ? `<button class="btn btn-sm btn-icon delete-record btn-text-secondary rounded-pill waves-effect" data-id="${full['id']}" data-name="${full['name']}"><i class="ti ti-trash"></i></button>` : ''}
                  <button class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ti ti-dots-vertical"></i></button>
                  <div class="dropdown-menu dropdown-menu-end m-0">
                  ${full['can_view_wallet'] ? `<a href="${baseUrl}admin/users/${full['id']}/wallet" class="dropdown-item"><i class="ti ti-wallet me-2"></i>${__('View Wallet')}</a>` : ''}
                  ${full['can_edit_debt_ceiling'] && full['has_wallet'] ? `<a href="javascript:;" class="dropdown-item edit-debt-ceiling-record" data-id="${full['id']}" data-name="${full['name']}" data-debt="${full['debt_ceiling']}" data-balance="${full['balance']}"><i class="ti ti-shield-dollar me-2"></i>تعديل سقف دين المحفظة</a>` : ''}
                  <a href="javascript:;" class="dropdown-item status-record" data-id="${full['id']}" data-name="${full['name']}" data-status="${full['status']}"><i class="ti ti-switch-horizontal me-2"></i>${__('change status')}</a>
                  <a href="javascript:;" class="dropdown-item signature-record" data-id="${full['id']}" data-name="${full['name']}"><i class="ti ti-signature me-2"></i>${__('Manage Signature')}</a>
                  </div>
                  </div>`;
          }
        }
      ],
      order: [[2, 'desc']],
      dom:
        '<"row"' +
        '<"col-md-2"<"ms-n2"l>>' +
        '<"col-md-10"<"dt-action-buttons text-xl-end text-lg-start text-md-end text-start d-flex align-items-center justify-content-end flex-md-row flex-column mb-6 mb-md-0 mt-n6 mt-md-0"fB>>' +
        '>t' +
        '<"row"' +
        '<"col-sm-12 col-md-6"i>' +
        '<"col-sm-12 col-md-6"p>' +
        '>',
      lengthMenu: [7, 10, 20, 50, 70, 100], //for length of menu
      language: {
        sLengthMenu: '_MENU_',
        search: '',
        searchPlaceholder: __('Search...'),
        info: __('Displaying _START_ to _END_ of _TOTAL_ entries'),
        paginate: {
          next: '<i class="ti ti-chevron-right ti-sm"></i>',
          previous: '<i class="ti ti-chevron-left ti-sm"></i>'
        }
      },
      // Buttons
      buttons: [],
      // For responsive popup
      responsive: {
        details: {
          display: $.fn.dataTable.Responsive.display.modal({
            header: function (row) {
              var data = row.data();
              return __('Details of') + ' ' + data['name'];
            }
          }),
          type: 'column',
          renderer: function (api, rowIdx, columns) {
            var data = $.map(columns, function (col, i) {
              return col.title !== '' // ? Do not show row in modal popup if title is blank (for check box)
                ? '<tr data-dt-row="' +
                    col.rowIndex +
                    '" data-dt-column="' +
                    col.columnIndex +
                    '">' +
                    '<td>' +
                    col.title +
                    ':' +
                    '</td> ' +
                    '<td>' +
                    col.data +
                    '</td>' +
                    '</tr>'
                : '';
            }).join('');

            return data ? $('<table class="table"/><tbody />').append(data) : false;
          }
        }
      },
      initComplete: function () {
        // استهدف input الخاص بالبحث واحذف الكلاسات
        $('.dataTables_filter input').removeClass(' form-control-sm'); // عدّل حسب الكلاسات اللي تبغى تشيلها
      }
    });
    document.dispatchEvent(new CustomEvent('dtUserReady', { detail: dt_data }));
  }

  document.addEventListener('formSubmitted', function (event) {
    $('.form_submit').trigger('reset');
    $('#user-teams').val([]).trigger('change');
    $('#user-customers').val([]).trigger('change');
    $('#additional-form').html('');
    $('#select-template').val('');

    setTimeout(() => {
      $('#submitModal').modal('hide');
    }, 2000);

    if (dt_data) {
      dt_data.draw();
    }
  });

  document.addEventListener('deletedSuccess', function (event) {
    if (dt_data) {
      dt_data.draw();
    }
  });

  $(document).on('change', '.edit_status', function () {
    var Id = $(this).data('id');
    $.ajax({
      url: `${baseUrl}admin/users/reset-password/${Id}`,
      type: 'post',

      success: function (response) {
        if (response.status != 1) {
          showAlert('error', data.error, 10000, true);
        }
      },
      error: function () {
        showAlert('Error!', 'Failed Request', 'error');
      }
    });
  });

  $(document).on('click', '.edit-record', function () {
    var user_id = $(this).data('id');

    $.get(`${baseUrl}admin/users/edit/${user_id}`, function (data) {
      $('.text-error').html('');
      $('#user_id').val(data.id);
      $('#user-fullname').val(data.name);
      $('#user-email').val(data.email);
      $('#user-phone').val(data.phone);
      $('#phone-code').val(data.phone_code);
      $('#user-role').val(data.role_id);
      $('#commission-start-date').val(data.commission_start_date ? data.commission_start_date.split('T')[0] : '');
      $('#user-teams').val(data.teamsIds).trigger('change');
      $('#user-customers').val(data.customersIds).trigger('change');

      $('#additional-form').html('');
      $('#select-template').val(data.form_template_id);

      if (data.form_template_id === null) {
        $('#select-template').val(templateId).trigger('change');
      }

      generateFields(data.fields, data.additional_data);

      // Load bank details
      $('#user-bank-name').val(data.bank_name || '');
      $('#user-account-number').val(data.account_number || '');
      $('#user-iban-number').val(data.iban_number || '');
      $('#user-bic-code').val(data.bic_code || '');
      $('#user-beneficiary-name').val(data.beneficiary_name || '');
      $('#user-bank-address1').val(data.bank_address1 || '');
      $('#user-bank-address2').val(data.bank_address2 || '');
      $('#user-bank-city').val(data.bank_city || '');
      $('#user-bank-country').val(data.bank_country || 'SA');

      // Handle custom bank name
      if (data.bank_name && !$('#user-bank-name option[value="' + data.bank_name + '"]').length) {
        $('#user-bank-name').val('other');
        $('#user-custom-bank-name').val(data.bank_name);
      }
      $('#user-bank-name').trigger('change');
      if (data.bic_code) {
        $('#user-bic-code').val(data.bic_code);
      }

      $('#modelTitle').html(`${__('Edit User')}: <span class="bg-info text-white px-2 rounded">${data.name}</span>`);
    });
    var dtrModal = $('.dtr-bs-modal.show');

    if (dtrModal.length) {
      dtrModal.modal('hide');
    }
  });

  $(document).on('click', '.delete-record', function () {
    let url = baseUrl + 'admin/users/delete/' + $(this).data('id');
    deleteRecord($(this).data('name'), url);
  });

  $(document).on('click', '.status-record', function () {
    const id = $(this).data('id');
    const name = $(this).data('name');
    const status = $(this).data['status'];

    const fields = `
      <input type="hidden" name="id" value="${id}">
      <select class="form-select" name="status">
        <option value="active" ${status === 'active' ? 'selected' : ''}>${__('Active')}</option>
        <option value="inactive" ${status === 'inactive' ? 'selected' : ''}>${__('Inactive')}</option>
        <option value="pending" ${status === 'pending' ? 'selected' : ''}>${__('Pending')}</option>
      </select>
    `;

    showFormModal({
      title: __('Change User:') + ` ${name} ` + __('Status'),
      icon: 'info',
      fields: fields,
      url: `${baseUrl}admin/users/status`,
      method: 'POST',
      dataTable: dt_data // إعادة تحميل الجدول إذا موجود
    });
  });

  $('#submitModal').on('hidden.bs.modal', function () {
    $(this).find('form')[0].reset();
    $('.text-error').html('');
    $('#modelTitle').html(__('Add New User'));
    $('#additional-form').html('');
    $('#select-template').val('');
    $('#user-teams').val([]).trigger('change');
    $('#user-customers').val([]).trigger('change');
  });

  $('#generate-commissions').on('click', function () {
    Swal.fire({
      title: `Generate Old Commissions`,
      text: 'Are you sure to generate old commissions for all Beneficiaries?',
      icon: 'info',
      showCancelButton: true,
      confirmButtonText: 'Yes, Generate!',
      customClass: {
        confirmButton: 'btn btn-primary me-3 waves-effect waves-light',
        cancelButton: 'btn btn-label-secondary waves-effect waves-light'
      },
      buttonsStyling: false
    }).then(result => {
      if (result.isConfirmed) {
        // 🌀 عرض رسالة انتظار (loading)
        Swal.fire({
          title: 'Please wait...',
          text: 'Generating old commissions...',
          allowOutsideClick: false,
          allowEscapeKey: false,
          showConfirmButton: false,
          showCancelButton: false,
          footer: '',
          didOpen: () => {
            Swal.showLoading();
          }
        });

        $.ajax({
          url: `${baseUrl}admin/commissions/generate-old-commissions`,
          type: 'GET',
          success: function (response) {
            // ✅ إغلاق نافذة الانتظار
            Swal.close();

            if (response.status === 1) {
              const details = response.created_count !== undefined
                ? ` (${response.created_count} ${response.created_count === 1 ? 'commission' : 'commissions'}, ${response.total_amount || 0} SAR)`
                : '';
              showAlert('success', response.success + details, 10000, true);
              showAlert('tasks', response.count, 10000, true);
              document.dispatchEvent(new CustomEvent('deletedSuccess'));
            } else {
              showAlert('error', response.error, 10000, true);
            }
          },
          error: function () {
            // ❌ إغلاق نافذة الانتظار
            Swal.close();

            showAlert('error', 'Failed to process the request', 10000, true);
          }
        });
      }
    });
  });

  $(document).on('click', '.signature-record', function () {
    const id = $(this).data('id');
    const name = $(this).data('name');
    if (window.signatureModalManager) {
      window.signatureModalManager.open('user', id);
    }
  });

  // Edit User Wallet Debt Ceiling
  $(document).on('click', '.edit-debt-ceiling-record', function () {
    const id = $(this).data('id');
    const name = $(this).data('name') || '';
    const debt = parseFloat($(this).data('debt')) || 0;
    const balance = parseFloat($(this).data('balance')) || 0;

    $('#dc_user_id').val(id);
    $('#dc_user_name').text(name);
    $('#dc_user_balance').text(balance.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#dc_debt_ceiling').val(debt);
    $('#editDebtCeilingModal').modal('show');
  });

  $('#editDebtCeilingForm').on('submit', function (e) {
    e.preventDefault();
    const id = $('#dc_user_id').val();
    const debtCeiling = $('#dc_debt_ceiling').val();
    const $btn = $('#btnSaveDebtCeiling');
    const origHtml = $btn.html();

    $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> جاري الحفظ...');

    $.ajax({
      url: `${baseUrl}admin/users/${id}/wallet/debt-ceiling`,
      type: 'POST',
      data: {
        _token: $('meta[name="csrf-token"]').attr('content'),
        debt_ceiling: debtCeiling
      },
      success: function (res) {
        $('#editDebtCeilingModal').modal('hide');
        Swal.fire({
          icon: 'success',
          title: 'تم بنجاح!',
          text: res.success || 'تم تحديث سقف دين المحفظة بنجاح.',
          timer: 1500,
          showConfirmButton: false
        });
        if (typeof dt_data !== 'undefined' && dt_data) {
          dt_data.draw(false);
        }
      },
      error: function (xhr) {
        const msg = (xhr.responseJSON && (xhr.responseJSON.error || xhr.responseJSON.message)) || 'تعذر تحديث سقف دين المحفظة.';
        Swal.fire({
          icon: 'error',
          title: 'خطأ',
          text: msg
        });
      },
      complete: function () {
        $btn.prop('disabled', false).html(origHtml);
      }
    });
  });

  window.refreshDataTable = function () {
    if (dt_data) {
      dt_data.draw();
    }
  };
});
