<?php $__env->startSection('title', __('Drivers')); ?>

<!-- Vendor Styles -->
<?php $__env->startSection('vendor-style'); ?>

    <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss', 'resources/assets/vendor/libs/select2/select2.scss', 'resources/assets/vendor/libs/@form-validation/form-validation.scss', 'resources/assets/vendor/libs/animate-css/animate.scss', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss']); ?>

    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css']); ?>
<?php $__env->stopSection(); ?>

<!-- Vendor Scripts -->
<?php $__env->startSection('vendor-script'); ?>

    <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/moment/moment.js', 'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js', 'resources/assets/vendor/libs/select2/select2.js', 'resources/assets/vendor/libs/@form-validation/popular.js', 'resources/assets/vendor/libs/@form-validation/bootstrap5.js', 'resources/assets/vendor/libs/@form-validation/auto-focus.js', 'resources/assets/vendor/libs/cleavejs/cleave.js', 'resources/assets/vendor/libs/cleavejs/cleave-phone.js', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.js', 'resources/assets/vendor/libs/block-ui/block-ui.js']); ?>

    <script>
        const templateId = <?php echo e($driver_template?->value ?? 0); ?>

    </script>
    <script type="text/template" id="vehicle-row-template">
          <div class="row vehicle-row mb-3" data-index="{index}">
            <div class="col-md-4">
              <label class="form-label">* <?php echo e(__('Vehicle')); ?></label>
              <select class="form-select vehicle-select" name="vehicles[{index}][vehicle]">
                <option value=""><?php echo e(__('Select a vehicle')); ?></option>
                <?php $__currentLoopData = $vehicles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $vehicle): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <option value="<?php echo e($vehicle->id); ?>"><?php echo e($vehicle->name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>

            </div>
            <div class="col-md-4">
              <label class="form-label">* <?php echo e(__('Vehicle Type')); ?></label>
              <select class="form-select vehicle-type-select" name="vehicles[{index}][vehicle_type]" disabled>
                <option value=""><?php echo e(__('Select a vehicle type')); ?></option>
              </select>

            </div>
            <div class="col-md-4">
              <label class="form-label">* <?php echo e(__('Vehicle Size')); ?></label>
              <select class="form-select vehicle-size-select" name="vehicle" disabled>
                <option value=""><?php echo e(__('Select a vehicle size')); ?></option>
              </select>
              <span class="vehicle-error text-danger text-error"></span>

            </div>


          </div>
        </script>
        <script type="text/template" id="driver-broker-row-template">
          <div class="row broker-row mb-3 align-items-end" data-index="{index}">
            <div class="col-md-3">
              <label class="form-label"><?php echo e(__('Broker')); ?></label>
              <select class="form-select select2 broker-select" name="brokers[{index}][broker_id]" required>
                <option value=""><?php echo e(__('Select a broker')); ?></option>
                <?php $__currentLoopData = $brokers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $broker): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <option value="<?php echo e($broker->id); ?>"><?php echo e($broker->name); ?> (<?php echo e($broker->username); ?>)</option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label"><?php echo e(__('Commission Type')); ?></label>
              <select class="form-select" name="brokers[{index}][commission_type]" required>
                <option value="percentage"><?php echo e(__('Percentage')); ?></option>
                <option value="fixed"><?php echo e(__('Fixed')); ?></option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label"><?php echo e(__('Commission Value')); ?></label>
              <input type="number" class="form-control" name="brokers[{index}][commission_value]" step="0.01" min="0" required>
            </div>
            <div class="col-md-2">
              <label class="form-label"><?php echo e(__('Start Date')); ?></label>
              <input type="date" class="form-control" name="brokers[{index}][commission_start_date]">
            </div>
            <div class="col-md-1">
              <button type="button" class="btn btn-sm btn-icon btn-danger remove-broker-row"><i class="ti ti-trash"></i></button>
            </div>
          </div>
        </script>
<?php $__env->stopSection(); ?>


<!-- Page Scripts -->
<?php $__env->startSection('page-script'); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/js/admin/drivers/drivers.js']); ?>

    <?php echo app('Illuminate\Foundation\Vite')(['resources/js/ajax.js']); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/js/spical.js']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>

    <div class="row g-6 mb-6">
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading"><?php echo e(__('Drivers')); ?></span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2" id="total"></h4>

                            </div>

                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="ti ti-user ti-26px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-2">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading"><?php echo e(__('Active Drivers')); ?></span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2" id="total-active"></h4>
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

        <div class="col-sm-6 col-xl-2">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading"><?php echo e(__('Pending Drivers')); ?></span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2" id="total-pending"></h4>
                            </div>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-warning">
                                <i class="ti ti-user-search ti-26px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-2">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading"><?php echo e(__('Blocked Drivers')); ?></span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2" id="total-blocked"></h4>
                            </div>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-danger">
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
                            <span class="text-heading"><?php echo e(__('Unverified Drivers')); ?></span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2" id="total-verified"></h4>
                            </div>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-secondary">
                                <i class="ti ti-hourglass ti-26px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Users List Table -->
    <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="card-title mb-0">
                <i class="tf-icons ti ti-steering-wheel me-2 fs-3 text-white bg-primary rounded p-1"></i>
                <?php echo e(__('Drivers')); ?>

            </h5>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('view_drivers')): ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('export_drivers_excel')): ?>
                <button type="button" class="btn btn-outline-primary shadow-sm" id="btnOpenDriversExcelModal">
                    <i class="ti ti-file-spreadsheet me-1"></i> <?php echo e(__('استخراج بيانات السائقين (Excel)')); ?>

                </button>
                <?php endif; ?>
                <?php endif; ?>
                <button class="add-new btn btn-primary waves-effect waves-light" data-bs-toggle="modal"
                    data-bs-target="#submitModal">
                    <i class="ti ti-plus me-0 me-sm-1 ti-xs"></i>
                    <span class="d-none d-sm-inline-block"> <?php echo e(__('Add New Driver')); ?></span>
                </button>
            </div>
        </div>
        <div class="card-datatable table-responsive">
            <table class="datatables-users table">
                <thead class="border-top">
                    <tr>
                        <th></th>
                        <th>#</th>
                        <th><?php echo e(__('Driver Code')); ?></th>
                        <th><?php echo e(__('name')); ?></th>
                        <th><?php echo e(__('username')); ?></th>
                        <th><?php echo e(__('email')); ?></th>
                        <th><?php echo e(__('phone')); ?></th>
                        <th><i class="ti ti-brand-whatsapp text-success me-1"></i><?php echo e(__('WhatsApp')); ?></th>
                        <th><?php echo e(__('team')); ?></th>
                        <th><?php echo e(__('role')); ?></th>
                        <th><?php echo e(__('tags')); ?></th>
                        <th><?php echo e(__('status')); ?></th>
                        <th><?php echo e(__('created at')); ?></th>

                        <th><?php echo e(__('actions')); ?></th>
                    </tr>
                </thead>
            </table>
        </div>

    </div>

    <div class="modal fade " id="submitModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content bg-white">
                <div class="modal-header bg-white border-bottom">
                    <h5 class="modal-title" id="modelTitle"><?php echo e(__('Add new Driver')); ?></h5>
                    <button type="button" class="btn-close bg-white" data-bs-dismiss="modal" aria-label="<?php echo e(__('Close')); ?>"></button>
                </div>
                <form class="add-new-user pt-0 form_submit" method="POST" action="<?php echo e(route('drivers.create')); ?>">
                    <div class="modal-body bg-white">
                        <div class="nav-align-top mb-4">
                            <ul class="nav nav-tabs" role="tablist">
                                <li class="nav-item">
                                    <button type="button" class="nav-link active" role="tab" data-bs-toggle="tab"
                                        data-bs-target="#navs-justified-home" aria-controls="navs-justified-home"
                                        aria-selected="true">
                                        <span class="d-none d-sm-block">
                                            <i class="tf-icons ti ti-grid-dots ti-sm me-1_5"></i> <?php echo e(__('Main')); ?>

                                        </span>
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button type="button" class="nav-link" role="tab" data-bs-toggle="tab"
                                        data-bs-target="#navs-justified-profile" aria-controls="navs-justified-profile"
                                        aria-selected="false">
                                        <span class="d-none d-sm-block">
                                            <i class="tf-icons ti ti-file-plus ti-sm me-1_5"></i> <?php echo e(__('Additional')); ?>

                                        </span>
                                    </button>
                                </li>
                            </ul>
                            <div class="tab-content">
                                    <div class="tab-pane fade show active" id="navs-justified-home" role="tabpanel">
                                        <input type="hidden" name="id" id="driver_id">
                                        <div class="row">
                                            <div class="col-md-3">
                                                <div class="mb-6">
                                                    <img src="<?php echo e(url(asset('assets/img/person.png'))); ?>"
                                                        data-image="<?php echo e(url(asset('assets/img/person.png'))); ?>" alt=""
                                                        id="image" style="width: 100%;    height: 222px;
                                                            object-fit: cover;" class="rounded preview-image image-input">

                                                    <input type="file" class="form-control file-input-image"
                                                        id="driver-image" name="image" style="display: none" />
                                                    <span class="image-error text-danger text-error"></span>

                                                </div>
                                            </div>
                                            <div class="col-md-9">

                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="mb-6">
                                                            <label class="form-label" for="driver-fullname">*
                                                                <?php echo e(__('Full Name')); ?></label>
                                                            <input type="text" class="form-control" id="driver-fullname"
                                                                placeholder="<?php echo e(__('Full Name')); ?>" name="name"
                                                                aria-label="<?php echo e(__('Full Name')); ?>" />
                                                            <span class="name-error text-danger text-error"></span>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-6">
                                                            <label class="form-label" for="driver-username">*
                                                                <?php echo e(__('Username')); ?></label>
                                                            <input type="text" class="form-control" id="driver-username"
                                                                placeholder="<?php echo e(__('Username')); ?>" name="username"
                                                                aria-label="<?php echo e(__('Username')); ?>" />
                                                            <span class="username-error text-danger text-error"></span>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-6">
                                                            <label class="form-label" for="driver-email">*
                                                                <?php echo e(__('Email')); ?></label>
                                                            <input type="text" id="driver-email" class="form-control"
                                                                placeholder="<?php echo e(__('example@example.com')); ?>"
                                                                aria-label="<?php echo e(__('example@example.com')); ?>" name="email" />
                                                            <span class="email-error text-danger text-error"></span>

                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-4">
                                                            <label class="form-label" for="phone-code">*
                                                                <?php echo e(__('Phone')); ?></label>
                                                            <div class="input-group">
                                                                <select id="phone-code" name="phone_code"
                                                                    class="form-select" required style="max-width: 120px;">
                                                                    <option value="+966">🇸🇦 +966</option>
                                                                    <option value="+971">🇦🇪 +971</option>
                                                                    <option value="+20">🇪🇬 +20</option>
                                                                    <option value="+1">🇺🇸 +1</option>
                                                                </select>
                                                                <input type="tel" id="driver-phone" class="form-control"
                                                                    placeholder="<?php echo e(__('Enter phone number')); ?>"
                                                                    name="phone" />
                                                            </div>
                                                            <span class="phone-error text-danger text-error"></span>
                                                            <span class="phone_code-error text-danger text-error"></span>
                                                        </div>
                                                    </div>

                                                    <!-- WhatsApp Section -->
                                                    <div class="col-md-12">
                                                        <div class="mb-4">
                                                            <div class="form-check form-switch">
                                                                <input class="form-check-input" type="checkbox"
                                                                    name="phone_is_whatsapp" id="phone-is-whatsapp"
                                                                    value="1">
                                                                <label class="form-check-label" for="phone-is-whatsapp">
                                                                    <i class="ti ti-brand-whatsapp me-1 text-success"></i>
                                                                    <?php echo e(__('Phone number is WhatsApp number')); ?>

                                                                </label>
                                                            </div>
                                                            <small class="form-text text-muted">
                                                                <i class="ti ti-info-circle me-1"></i>
                                                                <?php echo e(__('Check this if the phone number above is also the WhatsApp number')); ?>

                                                            </small>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-12" id="whatsapp-fields">
                                                        <div class="mb-4">
                                                            <label class="form-label" for="whatsapp-number">
                                                                <i class="ti ti-brand-whatsapp me-1 text-success"></i>
                                                                <?php echo e(__('WhatsApp Number')); ?>

                                                            </label>
                                                            <div class="input-group">
                                                                <select id="whatsapp-country-code"
                                                                    name="whatsapp_country_code" class="form-select"
                                                                    style="max-width: 120px;">
                                                                    <option value=""><?php echo e(__('Code')); ?></option>
                                                                    <option value="+966">🇸🇦 +966</option>
                                                                    <option value="+971">🇦🇪 +971</option>
                                                                    <option value="+20">🇪🇬 +20</option>
                                                                    <option value="+1">🇺🇸 +1</option>
                                                                </select>
                                                                <input type="tel" id="whatsapp-number" class="form-control"
                                                                    placeholder="<?php echo e(__('Enter WhatsApp number')); ?>"
                                                                    name="whatsapp_number" />
                                                            </div>
                                                            <span
                                                                class="whatsapp_number-error text-danger text-error"></span>
                                                            <span
                                                                class="whatsapp_country_code-error text-danger text-error"></span>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-6">
                                                            <label class="form-label" for="driver-password">*
                                                                <?php echo e(__('Password')); ?></label>
                                                            <input type="password" id="driver-password" class="form-control"
                                                                name="password" />
                                                            <span class="password-error text-danger text-error"></span>

                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-6">
                                                            <label class="form-label" for="driver-re-password">*
                                                                <?php echo e(__('Confirm Password')); ?></label>
                                                            <input type="password" id="driver-re-password"
                                                                class="form-control" name="confirm-password" />
                                                            <span
                                                                class="confirm-password-error text-danger text-error"></span>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-6">
                                                            <label class="form-label" for="driver-team">*
                                                                <?php echo e(__('Team')); ?></label>
                                                            <select id="driver-team" class="form-select" name="team">
                                                                <option value="">-- <?php echo e(__('Select Team')); ?></option>
                                                                <?php $__currentLoopData = $teams; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                                    <option value="<?php echo e($key->id); ?>">
                                                                        <?php echo e($key->name); ?>

                                                                    </option>
                                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                            </select>
                                                            <span class="team-error text-danger text-error"></span>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-6">
                                                            <label class="form-label" for="driver-role">*
                                                                <?php echo e(__('Driver Role')); ?></label>
                                                            <select id="driver-role" class="form-select" name="role">
                                                                <option value="">-- <?php echo e(__('Select Role')); ?></option>
                                                                <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                                    <option value="<?php echo e($key->id); ?>">
                                                                        <?php echo e($key->name); ?>

                                                                    </option>
                                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                            </select>
                                                            <span class="role-error text-danger text-error"></span>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-6">
                                                            <label class="form-label" for="driver-can-edit-profile">
                                                                <?php echo e(__('Can Edit Profile')); ?></label>
                                                            <select id="driver-can-edit-profile" class="form-select" name="can_edit_profile">
                                                                <option value="1"><?php echo e(__('Yes')); ?></option>
                                                                <option value="0"><?php echo e(__('No')); ?></option>
                                                            </select>
                                                            <span class="can-edit-profile-error text-danger text-error"></span>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-4">
                                                            <label class="form-label" for="driver-address">*
                                                                <?php echo e(__('Home Address')); ?></label>
                                                            <input type="text" name="address" class="form-control"
                                                                id="driver-address"
                                                                placeholder="<?php echo e(__('enter home address')); ?>" />
                                                            <span class="address-error text-danger text-error"></span>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-4">
                                                            <label class="form-label" for="driver-commission-type">
                                                                <?php echo e(__('Commission')); ?></label>
                                                            <div class="input-group">
                                                                <select name="commission_type" id="driver-commission-type"
                                                                    class="form-select">
                                                                    <option value="">
                                                                        <?php echo e(__('Select Commission Type')); ?>

                                                                    </option>
                                                                    <option value="rate"><?php echo e(__('Rate')); ?></option>
                                                                    <option value="fixed"><?php echo e(__('Fixed Amount')); ?>

                                                                    </option>
                                                                    <option value="subscription">
                                                                        <?php echo e(__('Subscription Monthly')); ?>

                                                                    </option>
                                                                </select>
                                                                <input type="number" name="commission" class="form-control"
                                                                    step="1" id="driver-commission"
                                                                    placeholder="<?php echo e(__('Commission Amount')); ?>" />
                                                            </div>
                                                            <span
                                                                class="commission_type-error text-danger text-error"></span>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-12">
                                                        <div class="divider text-start">
                                                            <div class="divider-text">
                                                                <strong><i
                                                                        class="ti ti-truck me-2"></i><?php echo e(__('Truck Broker Details')); ?></strong>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-12"><div id="driver-brokers-container"></div><button type="button" class="btn btn-sm btn-outline-primary mt-2" id="add-driver-broker-row"><i class="ti ti-plus me-1"></i> <?php echo e(__("Add Broker")); ?></button></div>

                                                    <!-- Bank Details Section -->
                                                    <div class="col-md-12">
                                                        <div class="divider text-start">
                                                            <div class="divider-text">
                                                                <strong><i
                                                                        class="ti ti-building-bank me-2"></i><?php echo e(__('Bank Details')); ?></strong>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-4">
                                                        <div class="mb-4">
                                                            <label class="form-label"
                                                                for="driver-bank-name"><?php echo e(__('Bank Name')); ?></label>
                                                            <select name="bank_name" id="driver-bank-name"
                                                                class="form-select">
                                                                <option value=""><?php echo e(__('Select Bank')); ?></option>
                                                                <?php $__currentLoopData = $banks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $bank): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                                    <option value="<?php echo e($bank->name); ?>"
                                                                        data-code="<?php echo e($bank->code); ?>"><?php echo e($bank->name); ?></option>
                                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                                <option value="other"><?php echo e(__('Other Bank (Specify below)')); ?></option>
                                                            </select>
                                                            <span class="bank_name-error text-danger text-error"></span>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-4" id="driver-custom-bank-field"
                                                        style="display: none;">
                                                        <div class="mb-4">
                                                            <label class="form-label"
                                                                for="driver-custom-bank-name"><?php echo e(__('Custom Bank Name')); ?></label>
                                                            <input type="text" name="custom_bank_name"
                                                                id="driver-custom-bank-name" class="form-control"
                                                                placeholder="<?php echo e(__('Enter bank name')); ?>">
                                                            <span
                                                                class="custom_bank_name-error text-danger text-error"></span>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-4">
                                                        <div class="mb-4">
                                                            <label class="form-label"
                                                                for="driver-account-number"><?php echo e(__('Account Number')); ?></label>
                                                            <input type="text" name="account_number"
                                                                id="driver-account-number" class="form-control"
                                                                placeholder="1234567890" pattern="[0-9]{8,30}" minlength="8"
                                                                maxlength="30">
                                                            <div class="form-text">
                                                                <small
                                                                    class="text-muted"><?php echo e(__('Numbers only, 8-30 digits')); ?></small>
                                                            </div>
                                                            <span
                                                                class="account_number-error text-danger text-error"></span>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-4">
                                                        <div class="mb-4">
                                                            <label class="form-label"
                                                                for="driver-iban-number"><?php echo e(__('IBAN Number')); ?></label>
                                                            <input type="text" name="iban_number" id="driver-iban-number"
                                                                class="form-control"
                                                                placeholder="SA12 3456 7890 1234 5678 90" maxlength="29"
                                                                pattern="SA(?:[0-9]{2}\s?){11}">
                                                            <div class="form-text">
                                                                <small
                                                                    class="text-muted"><?php echo e(__('Format: SA + 22 digits')); ?></small>
                                                            </div>
                                                            <span class="iban_number-error text-danger text-error"></span>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-4">
                                                        <div class="mb-4">
                                                            <label class="form-label"
                                                                for="driver-bic-code"><?php echo e(__('BIC Code (Bank Identifier)')); ?></label>
                                                            <input type="text" name="bic_code" id="driver-bic-code"
                                                                class="form-control" placeholder="RJHISARI" maxlength="20">
                                                            <div class="form-text">
                                                                <small
                                                                    class="text-muted"><?php echo e(__('e.g., RJHISARI for Al-Rajhi')); ?></small>
                                                            </div>
                                                            <span class="bic_code-error text-danger text-error"></span>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-8">
                                                        <div class="mb-4">
                                                            <label class="form-label"
                                                                for="driver-beneficiary-name"><?php echo e(__('Beneficiary Name (Official)')); ?></label>
                                                            <input type="text" name="beneficiary_name"
                                                                id="driver-beneficiary-name" class="form-control"
                                                                placeholder="<?php echo e(__('Full name as per bank records')); ?>">
                                                            <span
                                                                class="beneficiary_name-error text-danger text-error"></span>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <div class="mb-4">
                                                            <label class="form-label"
                                                                for="driver-bank-address1"><?php echo e(__('Bank Address 1')); ?></label>
                                                            <input type="text" name="bank_address1"
                                                                id="driver-bank-address1" class="form-control"
                                                                placeholder="<?php echo e(__('Street address')); ?>">
                                                            <span class="bank_address1-error text-danger text-error"></span>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <div class="mb-4">
                                                            <label class="form-label"
                                                                for="driver-bank-address2"><?php echo e(__('Bank Address 2')); ?></label>
                                                            <input type="text" name="bank_address2"
                                                                id="driver-bank-address2" class="form-control"
                                                                placeholder="<?php echo e(__('Additional details')); ?>">
                                                            <span class="bank_address2-error text-danger text-error"></span>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <div class="mb-4">
                                                            <label class="form-label"
                                                                for="driver-bank-city"><?php echo e(__('Bank City')); ?></label>
                                                            <input type="text" name="bank_city" id="driver-bank-city"
                                                                class="form-control" placeholder="<?php echo e(__('City')); ?>">
                                                            <span class="bank_city-error text-danger text-error"></span>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <div class="mb-4">
                                                            <label class="form-label"
                                                                for="driver-bank-country"><?php echo e(__('Bank Country')); ?></label>
                                                            <select name="bank_country" id="driver-bank-country"
                                                                class="form-select">
                                                                <option value="SA" selected><?php echo e(__('Saudi Arabia')); ?> (SA)</option>
                                                                <option value="AE"><?php echo e(__('United Arab Emirates')); ?> (AE)</option>
                                                                <option value="EG"><?php echo e(__('Egypt')); ?> (EG)</option>
                                                            </select>
                                                            <span class="bank_country-error text-danger text-error"></span>
                                                        </div>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>



                                        <div class="mb-3">
                                            <div class="divider text-start">
                                                <div class="divider-text"><strong><?php echo e(__('Vehicle Selection')); ?></strong>
                                                </div>
                                            </div>

                                            <div id="vehicle-selection-container">
                                                <!-- سيتم توليد السطور ديناميكيًا هنا -->
                                            </div>
                                        </div>


                                    </div>
                                    <div class="tab-pane fade" id="navs-justified-profile" role="tabpanel">
                                        <div class="form-group">
                                            <label for="select-template"><?php echo e(__('Select Template')); ?></label>
                                            <select name="template" id="select-template" class="form-select w-auto">
                                                <option value=""><?php echo e(__('-- Select Template')); ?></option>
                                                <?php $__currentLoopData = $templates; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <option value="<?php echo e($key->id); ?>" <?php echo e($driver_template?->value == $key->id ? 'selected' : ''); ?>>
                                                        <?php echo e($key->name); ?>

                                                    </option>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </select>
                                        </div>
                                        <div id="additional-form" class="row mt-4">

                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <div class="modal-footer bg-white border-top">
                        <button type="button" class="btn btn-outline-secondary bg-white"
                            data-bs-dismiss="modal"><?php echo e(__('Close')); ?></button>
                        <button type="submit" class="btn btn-primary me-3 data-submit"><?php echo e(__('Submit')); ?></button>

                    </div>
                </form>

            </div>
        </div>
    </div>

    
    <?php echo $__env->make('admin.partials.notification-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    
    <?php echo $__env->make('admin.partials.signature-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    
    <div class="modal fade" id="driversExcelExportModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content bg-white border-0 shadow-lg">
                <div class="modal-header bg-white border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="ti ti-file-spreadsheet fs-2 text-primary"></i>
                        <div>
                            <h5 class="modal-title mb-0 fw-bold">استخراج بيانات السائقين (Excel)</h5>
                            <small class="text-muted">اختر السائقين مباشرة (بدون ارتباط بمهام) مع عمود رابط ملف الفسح أو التصريح المؤمّن</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close bg-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body bg-white p-4">
                    <div class="card border bg-white mb-3 shadow-none">
                        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="fw-bold text-dark"><i class="ti ti-adjustments me-1 text-primary"></i>إعدادات القالب وربط بيانات السائق الإضافية</span>
                            <button type="button" class="btn btn-sm btn-outline-secondary bg-white" data-bs-toggle="collapse" data-bs-target="#dxeMappingCollapse" aria-expanded="true">
                                <i class="ti ti-chevron-down me-1"></i>إظهار / إخفاء ربط الحقول
                            </button>
                        </div>
                        <div class="card-body bg-white p-3">
                            <div class="row g-3 mb-2">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">قالب بيانات السائق (Template)</label>
                                    <select id="dxe_template_id" class="form-select form-select-sm"></select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">نوع الملف في عمود الرابط المؤمّن</label>
                                    <select id="dxe_doc_type" class="form-select form-select-sm">
                                        <option value="clearance">ملف الفسح (Clearance Link)</option>
                                        <option value="permit">ملف التصريح (Permit Link)</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">صلاحية الرابط المؤمّن</label>
                                    <select id="dxe_link_ttl" class="form-select form-select-sm">
                                        <option value="7">7 أيام</option>
                                        <option value="30" selected>30 يوماً (موصى به)</option>
                                        <option value="90">90 يوماً</option>
                                        <option value="0">دائم بتوقيع آمن</option>
                                    </select>
                                </div>
                            </div>

                            <div class="collapse show" id="dxeMappingCollapse">
                                <hr class="my-2">
                                <div class="text-muted small mb-2"><i class="ti ti-info-circle me-1"></i>يمكنك اختيار أكثر من حقل لدمج قيمها معاً في نفس العمود.</div>
                                <div class="row g-2">
                                    <div class="col-md-4 col-sm-6">
                                        <label class="form-label small mb-1">عمود <code>Iqama Number</code></label>
                                        <select class="form-select form-select-sm dxe-map-select" data-key="iqama_number" multiple="multiple"></select>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <label class="form-label small mb-1">عمود <code>Truck No</code></label>
                                        <select class="form-select form-select-sm dxe-map-select" data-key="truck_no" multiple="multiple"></select>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <label class="form-label small mb-1">عمود <code>License Expiry</code></label>
                                        <select class="form-select form-select-sm dxe-map-select" data-key="license_expiry" multiple="multiple"></select>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <label class="form-label small mb-1">عمود <code>Owner I'D</code></label>
                                        <select class="form-select form-select-sm dxe-map-select" data-key="owner_id" multiple="multiple"></select>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <label class="form-label small mb-1">عمود <code>Sequnce No</code></label>
                                        <select class="form-select form-select-sm dxe-map-select" data-key="sequence_no" multiple="multiple"></select>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <label class="form-label small mb-1">عمود <code>Nationality</code></label>
                                        <select class="form-select form-select-sm dxe-map-select" data-key="nationality" multiple="multiple"></select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 520px;">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="ti ti-search"></i></span>
                                <input type="text" id="dxe_search_input" class="form-control" placeholder="ابحث باسم السائق، الرمز، الهاتف، الفريق...">
                            </div>
                            <select id="dxe_status_filter" class="form-select form-select-sm" style="max-width: 175px;">
                                <option value="active">النشطين فقط</option>
                                <option value="all" selected>جميع السائقين</option>
                            </select>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge bg-label-primary">المحدد: <span id="dxe_selected_count">0</span></span>
                            <button type="button" class="btn btn-sm btn-outline-primary bg-white" id="dxe_select_page_btn">تحديد الصفحة</button>
                            <button type="button" class="btn btn-sm btn-outline-primary bg-white" id="dxe_select_all_btn">تحديد الكل</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary bg-white" id="dxe_deselect_all_btn">إلغاء التحديد</button>
                        </div>
                    </div>

                    <div class="border rounded bg-white" style="max-height: 330px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0 bg-white">
                            <thead class="bg-white sticky-top border-bottom">
                                <tr>
                                    <th style="width: 42px;" class="text-center">
                                        <input type="checkbox" class="form-check-input" id="dxe_master_checkbox">
                                    </th>
                                    <th style="width: 90px;">الرمز</th>
                                    <th>اسم السائق</th>
                                    <th>الهاتف</th>
                                    <th>الفريق</th>
                                    <th>المركبة</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody id="dxe_drivers_tbody">
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">جاري تحميل السائقين...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
                        <div class="d-flex align-items-center gap-2 small text-muted">
                            <span id="dxe_pagination_info">عرض 0 إلى 0 من 0</span>
                            <select id="dxe_per_page" class="form-select form-select-sm" style="width: auto;">
                                <option value="15">15</option>
                                <option value="25" selected>25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                        </div>
                        <nav aria-label="Drivers pagination">
                            <ul class="pagination pagination-sm mb-0" id="dxe_pagination"></ul>
                        </nav>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top py-3">
                    <button type="button" class="btn btn-outline-secondary bg-white" data-bs-dismiss="modal">إغلاق</button>
                    <button type="button" class="btn btn-primary" id="btnConfirmDriversExcelExport" disabled>
                        <i class="ti ti-file-spreadsheet me-1"></i> استخراج إلى Excel (<span id="dxe_btn_count">0</span>)
                    </button>
                </div>
            </div>
        </div>
    </div>

    
    <div class="modal fade" id="driverDocumentStudioModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" style="z-index: 1090;">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-white border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="ti ti-crop fs-2 text-primary"></i>
                        <div>
                            <h5 class="modal-title mb-0 fw-bold">استوديو معالجة واقتصاص الوثائق (WebP)</h5>
                            <small class="text-muted" id="studio-field-title">قص وتدوير الوثيقة وحفظها بصيغة WebP خفيفة وعالية الوضوح</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close bg-white" data-bs-dismiss="modal" aria-label="Close" id="studio-btn-close-x"></button>
                </div>

                <div class="modal-body p-3">
                    
                    <div id="studio-pdf-bar" class="border rounded p-2 mb-3 bg-white d-none">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-semibold small text-dark">
                                <i class="ti ti-file-type-pdf text-danger me-1"></i>
                                صفحات ملف PDF (<span id="studio-pdf-count">0</span>) — اختر الصفحة المطلوب قصها:
                            </span>
                            <span class="badge bg-label-primary" id="studio-pdf-active-badge">صفحة 1</span>
                        </div>
                        <div id="studio-pdf-pages" class="d-flex gap-2 overflow-auto pb-1"></div>
                    </div>

                    
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 p-2 border rounded bg-white">
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary" id="studio-rotate-left" title="تدوير لليسار 90°">
                                <i class="ti ti-rotate-2"></i> -90°
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="studio-rotate-right" title="تدوير لليمين 90°">
                                <i class="ti ti-rotate-clockwise-2"></i> +90°
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="studio-flip-h" title="قلب أفقي">
                                <i class="ti ti-flip-horizontal"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="studio-flip-v" title="قلب عمودي">
                                <i class="ti ti-flip-vertical"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="studio-zoom-in" title="تكبير">
                                <i class="ti ti-zoom-in"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="studio-zoom-out" title="تصغير">
                                <i class="ti ti-zoom-out"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="studio-reset" title="إعادة ضبط">
                                <i class="ti ti-refresh"></i> إعادة ضبط
                            </button>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="btn-group btn-group-sm" role="group" aria-label="Aspect Ratio">
                                <button type="button" class="btn btn-outline-primary active studio-ratio-btn" data-ratio="NaN">قص حر</button>
                                <button type="button" class="btn btn-outline-primary studio-ratio-btn" data-ratio="1.586">بطاقة / هوية</button>
                                <button type="button" class="btn btn-outline-primary studio-ratio-btn" data-ratio="0.707">A4 عمودي</button>
                                <button type="button" class="btn btn-outline-primary studio-ratio-btn" data-ratio="1.414">A4 أفقي</button>
                            </div>
                            <div class="d-flex align-items-center gap-1 ms-2">
                                <label class="small text-muted mb-0" for="studio-webp-quality">الجودة:</label>
                                <select id="studio-webp-quality" class="form-select form-select-sm" style="width: auto;">
                                    <option value="0.92">عالية جداً (92%)</option>
                                    <option value="0.88" selected>ممتازة (88%)</option>
                                    <option value="0.80">متوازنة (80%)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    
                    <div class="border rounded bg-dark d-flex align-items-center justify-content-center position-relative" style="height: 460px; overflow: hidden;">
                        <div id="studio-loading" class="position-absolute top-50 start-50 translate-middle text-white text-center d-none" style="z-index: 5;">
                            <div class="spinner-border text-light mb-2"></div>
                            <div class="small">جاري تجهيز الملف...</div>
                        </div>
                        <img id="studio-crop-image" src="" alt="Preview" style="max-width: 100%; max-height: 100%; display: block;">
                    </div>
                </div>

                <div class="modal-footer bg-white border-top py-3 d-flex justify-content-between flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-secondary bg-white" id="studio-use-original">
                        <i class="ti ti-file me-1"></i> استخدام الملف الأصلي بدون قص
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary bg-white" data-bs-dismiss="modal" id="studio-cancel">إلغاء</button>
                        <button type="button" class="btn btn-primary" id="studio-apply-crop">
                            <i class="ti ti-check me-1"></i> اعتماد وحفظ بصيغة WebP
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/admin/drivers/index.blade.php ENDPATH**/ ?>