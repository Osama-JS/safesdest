<div class="modal fade" id="submitModal" tabindex="-1" aria-modal="true" role="dialog">
    <div class="modal-dialog modal-fullscreen" role="document">

        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="modelTitle"><?php echo e(__('Add New Tasks')); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <form class="form_submit pt-0 " id="task-form" method="POST" action="<?php echo e(route('tasks.create')); ?>"
                    enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    <div class="row">
                        <div class="col-md-5">
                            <input type="hidden" name="id" id="task-id">
                            <input type="hidden" name="is_force_update" id="is-force-update" value="0">

                            <div id="force-update-notice" class="alert alert-warning py-2 mb-3" style="display: none;">
                                <div class="d-flex align-items-center">
                                    <i class="ti ti-shield-lock fs-4 me-2"></i>
                                    <div>
                                        <strong><?php echo e(__('وضع التعديل الإجباري للمهمة')); ?></strong>: <?php echo e(__('نوع وحجم المركبة مقفل للحفاظ على سلامة التكليف، ويمكنك تعديل باقي بيانات المهمة.')); ?>

                                    </div>
                                </div>
                            </div>

                            <ul class="nav nav-tabs" id="taskTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="tab-step1" data-bs-toggle="tab"
                                        data-bs-target="#step1" type="button" role="tab"><?php echo e(__('Step 1')); ?></button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link disabled" id="tab-step2" data-bs-toggle="tab"
                                        data-bs-target="#step2" type="button" role="tab"><?php echo e(__('Step 2')); ?></button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link disabled" id="tab-step3" data-bs-toggle="tab"
                                        data-bs-target="#step3" type="button" role="tab"><?php echo e(__('Step 3')); ?></button>
                                </li>
                            </ul>

                            <div class="tab-content mt-3">
                                <!-- Step 1 -->
                                <div class="tab-pane fade show active" id="step1" role="tabpanel">

                                    <!-- regular owner type -->
                                    <div id="regular-owner-wrapper">
                                        <label for="task-owner" class="form-label">* <?php echo e(__('owner type')); ?></label>
                                        <select name="owner" id="task-owner" class="form-select">
                                            <option value="admin"><?php echo e(__('Administrator')); ?></option>
                                            <option value="customer"><?php echo e(__('Customer')); ?></option>
                                        </select>
                                        <span class="owner-error text-danger text-error"></span>

                                        <!-- Customer Dropdown (Hidden initially) -->
                                        <div id="customers-wrapper" class="mt-2" style="display: none;">
                                            <label for="task-customer" class="form-label">*
                                                <?php echo e(__('Select Customer')); ?></label>
                                            <select name="customer" id="task-customer" class="form-select select2">
                                                <option value=""><?php echo e(__('Select Customer')); ?></option>
                                                <?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <option value="<?php echo e($val->id); ?>"
                                                        data-notes="<?php echo e($val->general_task_notes ?? ''); ?>">
                                                        <?php echo e($val->name); ?>

                                                    </option>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </select>
                                            <span class="customer-error text-danger text-error"></span>
                                        </div>
                                    </div>





                                    <!-- Vehicle Selection -->
                                    <div class="mb-3">
                                        <div class="divider text-start">
                                            <div class="divider-text"><strong><?php echo e(__('Vehicle Selection')); ?></strong>
                                            </div>
                                        </div>

                                        <div id="vehicle-selection-container">
                                            <!-- سيتم توليد السطور ديناميكيًا هنا -->
                                        </div>

                                        
                                    </div>

                                    <div class="mb-3">
                                        <div class="divider text-start">
                                            <div class="divider-text"><strong><?php echo e(__('Task Information')); ?></strong>
                                            </div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="created_at"><?php echo e(__('Created At')); ?></label>
                                                    <input type="datetime-local" name="created_at" id="task_created_at"
                                                        class="form-control" required
                                                        value="<?php echo e(now()->format('Y-m-d\TH:i')); ?>" />
                                                    <span class="created_at-error text-danger text-error"></span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label for="select-template"><?php echo e(__('Select Template')); ?></label>
                                            <select name="template" id="select-template" class="form-select w-auto">
                                                <option value=""><?php echo e(__('-- Select Template')); ?></option>
                                                <?php $__currentLoopData = $templates; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <option value="<?php echo e($key->id); ?>"><?php echo e($key->name); ?></option>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </select>
                                            <span class="template-error text-danger text-error"></span>

                                        </div>
                                        <div id="additional-form" class="row mt-4">

                                        </div>
                                    </div>


                                    <button type="button" id="go-to-step2" class="btn btn-primary mt-3"><?php echo e(__('Next')); ?>

                                        <i class="ti ti-arrow-right"></i></button>

                                </div>

                                <!-- Step 2 -->
                                <div class="tab-pane fade" id="step2" role="tabpanel">
                                    <!-- Pricing Method Selection -->
                                    <div class="mb-3">
                                        <div class="divider text-start">
                                            <div class="divider-text"><strong><?php echo e(__('Pricing')); ?></strong></div>
                                        </div>

                                        <select id="pricing-method-select" name="pricing_method" class="form-select">
                                            <!-- سيتم تعبئته عبر الجافاسكربت -->
                                        </select>

                                        <span class="pricing_method-error text-danger text-error"></span>
                                    </div>
                                    <div class="mb-3">
                                        <div class="divider text-start">
                                            <div class="divider-text">
                                                <strong><?php echo e(__('(Pickup / Delivery) Point')); ?></strong></div>
                                        </div>
                                        <div id="accordionCustomIcon" class="accordion mt-4 accordion-custom-button">
                                            <div class="accordion-item">
                                                <h4 class="accordion-header text-body d-flex justify-content-between"
                                                    id="accordionCustomIconOne">
                                                    <button type="button" class="accordion-button collapsed"
                                                        data-bs-toggle="collapse"
                                                        data-bs-target="#accordionCustomIcon-1"
                                                        aria-controls="accordionCustomIcon-1">
                                                        <i class="ri-bar-chart-2-line me-2 ri-20px"></i>
                                                        <h5> <?php echo e(__('Pickup Point')); ?></h5>
                                                    </button>
                                                </h4>



                                                <div id="accordionCustomIcon-1" class="accordion-collapse collapse show"
                                                    data-bs-parent="#accordionCustomIcon">
                                                    <div class="accordion-body">

                                                        <!-- Pickup Point -->
                                                        <div class="mb-3">

                                                            <!-- Name & Phone -->
                                                            <div class="mb-3">
                                                                <div class="row">
                                                                    <div class="col-md-6">
                                                                        <label for="pickup-contact-name">*
                                                                            <?php echo e(__('Name')); ?></label>
                                                                        <input type="text" id="pickup-contact-name"
                                                                            name="pickup_name" class="form-control"
                                                                            placeholder="<?php echo e(__('Enter pickup address')); ?>"
                                                                            required />
                                                                        <span
                                                                            class="pickup_name-error text-danger text-error"></span>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label for="pickup-contact-phone">*
                                                                            <?php echo e(__('Phone')); ?></label>
                                                                        <input type="number" id="pickup-contact-phone"
                                                                            name="pickup_phone" class="form-control"
                                                                            placeholder="<?php echo e(__('Enter pickup address')); ?>"
                                                                            required />
                                                                        <span
                                                                            class="pickup_phone-error text-danger text-error"></span>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <!-- Email & Pickup Before -->
                                                            <div class="mb-3">
                                                                <div class="row">
                                                                    <div class="col-md-6">
                                                                        <label for="pickup-contact-email">*
                                                                            <?php echo e(__('Email')); ?></label>
                                                                        <input type="email" id="pickup-contact-email"
                                                                            name="pickup_email" class="form-control"
                                                                            placeholder="<?php echo e(__('Email')); ?>" required />
                                                                        <span
                                                                            class="pickup_email-error text-danger text-error"></span>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label for="pickup-before">*
                                                                            <?php echo e(__('Pickup before')); ?></label>
                                                                        <input type="datetime-local" id="pickup-before"
                                                                            name="pickup_before" class="form-control"
                                                                            required
                                                                            value="<?php echo e(now()->format('Y-m-d\TH:i')); ?>" />
                                                                        <span
                                                                            class="pickup_before-error text-danger text-error"></span>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <!-- Address -->
                                                            <div class="mb-3">
                                                                <label for="pickup-address">*
                                                                    <?php echo e(__('Address')); ?></label>
                                                                <input type="text" id="pickup-address"
                                                                    name="pickup_address" class="form-control"
                                                                    placeholder="<?php echo e(__('Enter pickup address')); ?>" />
                                                                <span
                                                                    class="pickup_address-error text-danger text-error"></span>
                                                            </div>

                                                            <!-- Location Geocoder + Map -->
                                                            <div class="mb-3" id="pickup-map-section">


                                                                <label for="pickup-location">*
                                                                    <?php echo e(__('Location')); ?></label>
                                                                <div class="input-group mb-2">
                                                                    <div class="form-control p-0" id="pickup-geocoder">
                                                                    </div>
                                                                    <button type="button" title="<?php echo e(__('Parse link')); ?>"
                                                                        id="pickup-toggle-link-input"
                                                                        class="input-group-text bg-white">
                                                                        <i class="fas fa-link text-secondary"></i>
                                                                    </button>
                                                                    <button type="button"
                                                                        title="<?php echo e(__('Manual entry')); ?>"
                                                                        id="pickup-manual-btn"
                                                                        class="input-group-text bg-white">
                                                                        <i class="fas fa-globe text-secondary"></i>
                                                                    </button>
                                                                    <button type="button"
                                                                        title="<?php echo e(__('My current location')); ?>"
                                                                        id="pickup-getCurrentLocation"
                                                                        class="input-group-text bg-white">
                                                                        <i
                                                                            class="fas fa-location-crosshairs text-secondary"></i>
                                                                    </button>
                                                                </div>
                                                                <div id="pickup-link-input-wrapper" class="mt-2"
                                                                    style="display: none;">
                                                                    <div class="input-group">
                                                                        <input type="text" id="pickup-map-link"
                                                                            class="form-control"
                                                                            placeholder="<?php echo e(__('Paste map link here')); ?>" />
                                                                        <button type="button" id="pickup-parse-link"
                                                                            class="btn btn-secondary">
                                                                            <?php echo e(__('Parse Link')); ?>

                                                                        </button>
                                                                    </div>
                                                                </div>


                                                                <!-- Map Container -->
                                                                <div id="pickup-map-container"
                                                                    class="position-relative rounded overflow-hidden border"
                                                                    style="height: 200px; display: none;">
                                                                    <div
                                                                        class="row mb-2 position-absolute top-0 start-0 m-2 z-3">
                                                                        <div class="col">
                                                                            <input type="number" name="pickup_latitude"
                                                                                step="any" id="pickup-latitude"
                                                                                class="form-control"
                                                                                placeholder="(<?php echo e(__('Latitude')); ?>)">
                                                                        </div>
                                                                        <div class="col">
                                                                            <input type="number" name="pickup_longitude"
                                                                                step="any" id="pickup-longitude"
                                                                                class="form-control"
                                                                                placeholder="(<?php echo e(__('Longitude')); ?>)">
                                                                        </div>
                                                                    </div>
                                                                    <button id="pickup-confirm-location" type="button"
                                                                        class="btn btn-primary btn-sm position-absolute top-0 end-0 m-2 z-3"
                                                                        style="display: none;">
                                                                        <?php echo e(__('confirm location')); ?>

                                                                    </button>
                                                                    <div id="pickup-map" class="w-100 h-100"
                                                                        style="display: none;"></div>
                                                                </div>

                                                                <span
                                                                    class="pickup_latitude-error text-danger text-error"></span>
                                                                <span
                                                                    class="pickup_longitude-error text-danger text-error"></span>
                                                                <!-- Hidden Final Address -->

                                                            </div>

                                                            <!-- Note -->
                                                            <div class="mb-3">
                                                                <label for="pickup-note"><?php echo e(__('Note')); ?></label>
                                                                <input type="text" id="pickup-note" name="pickup_note"
                                                                    class="form-control"
                                                                    placeholder="<?php echo e(__('Note')); ?>" />
                                                                <span
                                                                    class="pickup_note-error text-danger text-error"></span>
                                                            </div>

                                                            <div class="mb-6">
                                                                <label
                                                                    for="pickup-image"><?php echo e(__('Image for pickup address')); ?></label>

                                                                <div class="form-group mt-2">
                                                                    <img src="<?php echo e(url(asset('assets/img/placeholder.jpg'))); ?>"
                                                                        data-image="<?php echo e(url(asset('assets/img/placeholder.jpg'))); ?>"
                                                                        alt="" id="image" style="width: 120px;    height: 100px;
                                                                object-fit: cover;"
                                                                        class="rounded preview-pickup-image image-input">

                                                                    <input type="file"
                                                                        class="form-control file-pickup-image"
                                                                        id="pickup-image" name="pickup_image"
                                                                        style="display: none" />
                                                                    <span
                                                                        class="pickup_image-error text-danger text-error"></span>

                                                                </div>

                                                            </div>

                                                        </div>

                                                    </div>
                                                </div>

                                                <h4 class="accordion-header text-body d-flex justify-content-between"
                                                    id="accordionCustomIconOne">
                                                    <button type="button" class="accordion-button collapsed"
                                                        data-bs-toggle="collapse"
                                                        data-bs-target="#accordionCustomIcon-2"
                                                        aria-controls="accordionCustomIcon-2">
                                                        <i class="ri-bar-chart-2-line me-2 ri-20px"></i>
                                                        <h5> <?php echo e(__('Delivery Point')); ?></h5>
                                                    </button>
                                                </h4>

                                                <div id="accordionCustomIcon-2" class="accordion-collapse collapse"
                                                    data-bs-parent="#accordionCustomIcon">
                                                    <div class="accordion-body">

                                                        <div class="mb-3">


                                                            <!-- Name & Phone -->
                                                            <div class="mb-3">
                                                                <div class="row">
                                                                    <div class="col-md-6">
                                                                        <label for="delivery-contact-name">*
                                                                            <?php echo e(__('Name')); ?></label>
                                                                        <input type="text" id="delivery-contact-name"
                                                                            name="delivery_name" class="form-control"
                                                                            placeholder="<?php echo e(__('Enter delivery name')); ?>"
                                                                            required />
                                                                        <span
                                                                            class="delivery_name-error text-danger text-error"></span>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label for="delivery-contact-phone">*
                                                                            <?php echo e(__('Phone')); ?></label>
                                                                        <input type="number" id="delivery-contact-phone"
                                                                            name="delivery_phone" class="form-control"
                                                                            placeholder="<?php echo e(__('Enter delivery phone')); ?>"
                                                                            required />
                                                                        <span
                                                                            class="delivery_phone-error text-danger text-error"></span>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <!-- Email & Delivery Before -->
                                                            <div class="mb-3">
                                                                <div class="row">
                                                                    <div class="col-md-6">
                                                                        <label for="delivery-email">*
                                                                            <?php echo e(__('Email')); ?></label>
                                                                        <input type="email" id="delivery-contact-email"
                                                                            name="delivery_email" class="form-control"
                                                                            placeholder="<?php echo e(__('Email')); ?>" required />
                                                                        <span
                                                                            class="delivery_email-error text-danger text-error"></span>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label for="delivery-before">*
                                                                            <?php echo e(__('Delivery before')); ?></label>
                                                                        <input type="datetime-local"
                                                                            id="delivery-before" name="delivery_before"
                                                                            class="form-control" required
                                                                            value="<?php echo e(now()->format('Y-m-d\TH:i')); ?>" />
                                                                        <span
                                                                            class="delivery_before-error text-danger text-error"></span>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <!-- Address -->
                                                            <div class="mb-3">
                                                                <label for="delivery-address">*
                                                                    <?php echo e(__('Address')); ?></label>
                                                                <input type="text" id="delivery-address"
                                                                    name="delivery_address" class="form-control"
                                                                    placeholder="<?php echo e(__('Enter delivery address')); ?>"
                                                                    required />
                                                                <span
                                                                    class="delivery_address-error text-danger text-error"></span>
                                                            </div>

                                                            <!-- Location Geocoder + Map -->
                                                            <div class="mb-3" id="delivery-map-section">
                                                                <label for="delivery-location">*
                                                                    <?php echo e(__('Location')); ?></label>
                                                                <div class="input-group mb-2">
                                                                    <div class="form-control p-0"
                                                                        id="delivery-geocoder">
                                                                    </div>
                                                                    <button type="button" title="<?php echo e(__('Parse link')); ?>"
                                                                        id="delivery-toggle-link-input"
                                                                        class="input-group-text bg-white">
                                                                        <i class="fas fa-link text-secondary"></i>
                                                                    </button>
                                                                    <button type="button"
                                                                        title="<?php echo e(__('Manual entry')); ?>"
                                                                        id="delivery-manual-btn"
                                                                        class="input-group-text bg-white">
                                                                        <i class="fas fa-globe text-secondary"></i>
                                                                    </button>
                                                                    <button type="button"
                                                                        title="<?php echo e(__('My current location')); ?>"
                                                                        id="delivery-getCurrentLocation"
                                                                        class="input-group-text bg-white">
                                                                        <i
                                                                            class="fas fa-location-crosshairs text-secondary"></i>
                                                                    </button>
                                                                </div>
                                                                <div id="delivery-link-input-wrapper" class="mt-2"
                                                                    style="display: none;">
                                                                    <div class="input-group">
                                                                        <input type="text" id="delivery-map-link"
                                                                            class="form-control"
                                                                            placeholder="<?php echo e(__('Paste map link here')); ?>" />
                                                                        <button type="button" id="delivery-parse-link"
                                                                            class="btn btn-secondary">
                                                                            <?php echo e(__('Parse Link')); ?>

                                                                        </button>
                                                                    </div>
                                                                </div>

                                                                <!-- Map Container -->
                                                                <div id="delivery-map-container"
                                                                    class="position-relative rounded overflow-hidden border"
                                                                    style="height: 200px; display: none;">
                                                                    <div
                                                                        class="row mb-2 position-absolute top-0 start-0 m-2 z-3">
                                                                        <div class="col">
                                                                            <input type="number"
                                                                                name="delivery_latitude" step="any"
                                                                                id="delivery-latitude"
                                                                                class="form-control"
                                                                                placeholder="(<?php echo e(__('Latitude')); ?>)">
                                                                        </div>
                                                                        <div class="col">
                                                                            <input type="number"
                                                                                name="delivery_longitude" step="any"
                                                                                id="delivery-longitude"
                                                                                class="form-control"
                                                                                placeholder="(<?php echo e(__('Longitude')); ?>)">
                                                                        </div>
                                                                    </div>
                                                                    <button id="delivery-confirm-location" type="button"
                                                                        class="btn btn-primary btn-sm position-absolute top-0 end-0 m-2 z-3"
                                                                        style="display: none;">
                                                                        <?php echo e(__('confirm location')); ?>

                                                                    </button>
                                                                    <div id="delivery-map" class="w-100 h-100"
                                                                        style="display: none;"></div>
                                                                </div>

                                                                <span
                                                                    class="delivery_latitude-error text-danger text-error"></span>
                                                                <span
                                                                    class="delivery_longitude-error text-danger text-error"></span>
                                                                <!-- Hidden Final Address -->

                                                            </div>

                                                            <!-- Note -->
                                                            <div class="mb-3">
                                                                <label for="delivery-note"><?php echo e(__('Note')); ?></label>
                                                                <input type="file" name="delivery_note[]"
                                                                    class="form-control" id="delivery_note" multiple
                                                                    placeholder="<?php echo e(__('Note')); ?>" />
                                                                <span
                                                                    class="delivery_note-error text-danger text-error"></span>
                                                            </div>

                                                            <div class="mb-6">
                                                                <label
                                                                    for="delivery-image"><?php echo e(__('Image for pickup address')); ?></label>

                                                                <div class="form-group mt-2">
                                                                    <img src="<?php echo e(url(asset('assets/img/placeholder.jpg'))); ?>"
                                                                        data-image="<?php echo e(url(asset('assets/img/placeholder.jpg'))); ?>"
                                                                        alt="" id="image" style="width: 120px;    height: 100px;
                                                                object-fit: cover;"
                                                                        class="rounded preview-deliver-image image-input">

                                                                    <input type="file"
                                                                        class="form-control file-deliver-image"
                                                                        id="delivery-image" name="delivery-image"
                                                                        style="display: none" />
                                                                    <span
                                                                        class="image-error text-danger text-error"></span>

                                                                </div>

                                                            </div>
                                                        </div>

                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mb-3">

                                            <button type="button" id="back-to-step1" class="btn btn-light mt-3"><i
                                                    class="ti ti-arrow-left"></i><?php echo e(__('Back')); ?>

                                            </button>
                                            <button type="button" id="go-to-step3"
                                                class="btn btn-primary mt-3 mx-2"><?php echo e(__('Next')); ?>

                                                <i class="ti ti-arrow-right"></i></button>
                                        </div>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="step3" role="tabpanel">
                                    <div class="mb-3">
                                        <div id="taskFinalDetails">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for=""><?php echo e(__('Do you have any Conditions')); ?>?</label>
                                        <textarea name="conditions" id="conditions" class="form-control" rows="3"
                                            placeholder="<?php echo e(__('Write your Conditions')); ?>"></textarea>
                                        <span class="conditions-error text-danger text-error"></span>
                                    </div>
                                    <div id="assign-section" style="display: none">
                                        <div class="mb-3">
                                            <div class="form-group border p-3 rounded ">
                                                
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <div class="form-group">
                                                <label for=""><?php echo e(__('Assign Driver')); ?></label>
                                                <div class="row">
                                                    <div class="com-md-6">
                                                        <input type="checkbox" id="driver-manual"
                                                            name="driver_assign_type" value="manual"
                                                            class="form-checkbox">
                                                        <label for="driver-manual"><?php echo e(__('Assign Manually')); ?></label>
                                                        <div>
                                                            <select id="task-driver-select" name="task_driver"
                                                                class="form-select select2">
                                                                <!-- سيتم تعبئته باسائقين من ال js -->
                                                            </select>
                                                        </div>
                                                    </div>

                                                </div>
                                                <span class="owner-error text-danger text-error"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" id="back-to-step2" class="btn btn-light mt-3"><i
                                            class="ti ti-arrow-left"></i><?php echo e(__('Back')); ?>

                                    </button>
                                    <button type="submit" id="go-to-step2"
                                        class="btn btn-primary mt-3 mx-2"><?php echo e(__('Submit')); ?></button>

                                </div>
                            </div>


                        </div>

                        <!-- Right Column (Empty) -->
                        <div class="col-md-7">
                            <div class="w-full" style="position: sticky; top:0 ">
                                <div id="preview-map" class="w-100" style="height: 80vh">
                                </div>
                                <p id="distance-info"
                                    class="mt-2 text-primary fw-bold position-absolute top-0 end-0 m-2 z-3"></p>
                            </div>

                        </div>

                    </div>
                </form>

            </div>

            <div class="modal-footer pt-3">
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal"><?php echo e(__('Close')); ?></button>
            </div>

        </div>

    </div>
</div>


<div class="modal fade " id="assignModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog " role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="assignTitle"><?php echo e(__('Assign Task')); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form class="add-new-user pt-0 form_submit" method="POST" action="<?php echo e(route('tasks.assign')); ?>">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <div class="col-xl-12">
                        <div class="nav-align-top">
                            <div class="tab-content">
                                <div class="tab-pane fade show active">
                                    <input type="hidden" name="id" id="task-assign-id">
                                    <span class="id-error text-danger text-error"></span>
                                    <div class="mb-4">
                                        <label class="form-label" for="team-name">* <?php echo e(__('Driver')); ?></label>
                                        <select name="driver" id="task-driver" class="task-driver form-select"></select>
                                        <span class="name-error text-danger text-error"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary"
                        data-bs-dismiss="modal"><?php echo e(__('Close')); ?></button>
                    <button type="submit" class="btn btn-primary me-3 data-submit"><?php echo e(__('Submit')); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade " id="adModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog " role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="adTitle"><?php echo e(__('Edit Task Ad')); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form class="add-new-user pt-0 form_submit" method="POST" action="<?php echo e(route('ads.update')); ?>">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <input type="hidden" name="id" id="ad-id">
                    <div class="alert alert-info mb-3 d-flex flex-column" role="alert" style="max-width: 600px;">
                        <div class="form-check mb-2">
                            <input type="checkbox" name="included" id="ad-included-price" class="form-check-input"
                                value="1">
                            <label class="form-check-label fw-bold"
                                for="not-price"><?php echo e(__('Including VAT and service charge')); ?></label>
                        </div>

                        <p class="small text-muted">
                            <?php echo e(__('If you do not select this option, both the VAT and the service commission will be calculated on top of the amount you display.')); ?>

                        </p>
                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('view_task_commissions')): ?>
                            <p class="small text-muted" id="ad-commission-info">

                            </p>
                        <?php endif; ?>
                        <span class="included-error text-danger mt-2"></span>
                    </div>
                    <div class="mb-3 row">
                        <div class="col-md-6">
                            <label for="min-price">* <?php echo e(__('Min Price')); ?></label>
                            <input type="number" name="min_price" id="ad-min-price" class="form-control" step="any">
                            <span class="min_price-error text-danger text-error"></span>
                        </div>
                        <div class="col-md-6">
                            <label for="max-price">* <?php echo e(__('Max Price')); ?></label>
                            <input type="number" name="max_price" id="ad-max-price" class="form-control" step="any">
                            <span class="max_price-error text-danger text-error"></span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="not-price"><?php echo e(__('Note')); ?></label>
                        <textarea name="note_price" id="ad-not-price" class="form-control"></textarea>
                        <span class="note_price-error text-danger text-error"></span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary"
                        data-bs-dismiss="modal"><?php echo e(__('Close')); ?></button>
                    <button type="submit" class="btn btn-primary me-3 data-submit"><?php echo e(__('Submit')); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade " id="pricingModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog " role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="pricingTitle"><?php echo e(__('Edit Task Pricing')); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form class="add-new-user pt-0 form_submit" method="POST" action="<?php echo e(route('tasks.pricing.update')); ?>">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <input type="hidden" name="id" id="pricing-id">
                    <div class="row mb-3">

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for=""><?php echo e(__('Set the total price Manual')); ?></label>
                                <input type="number" id="pricing-total-price" step="any" name="price"
                                    class="form-control">
                                <span class="owner-error text-danger text-error"></span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for=""><?php echo e(__('Set driver price Manual')); ?></label>
                                <input type="number" id="pricing-driver-price" step="any" min="0.00" name="driver_price"
                                    class="form-control" placeholder="0.00">
                                <span class="owner-error text-danger text-error"></span>
                            </div>
                        </div>
                    </div>


                    <div class="form-group">
                        <label><?php echo e(__('Add the details of the Price')); ?></label>
                        <br>
                        <button type="button" class="btn btn-light btn-sm mb-2" id="pricing-add-pricing-details">
                            <?php echo e(__('Add Details')); ?>

                        </button>
                        <div id="pricing-pricing-details-container"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary"
                        data-bs-dismiss="modal"><?php echo e(__('Close')); ?></button>
                    <button type="submit" class="btn btn-primary me-3 data-submit"><?php echo e(__('Submit')); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="taskTypeModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content shadow-lg">
            <div class="modal-header border-0">
                <h5 class="modal-title mx-auto"><?php echo e(__('Choose Task Type')); ?></h5>
                <button type="button" class="btn-close position-absolute end-0 me-3 mt-2" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body text-center d-flex flex-column gap-3 py-4">


                <!-- زر مهمة داخلية -->
                <button
                    class="task_type_template btn btn-outline-primary d-flex align-items-center justify-content-center gap-2 px-4 py-2 rounded-pill"
                    data-template="<?php echo e($task_template?->value); ?>">
                    <i class="fas fa-tasks"></i>
                    <span><?php echo e(__('Create Internal Task')); ?></span>
                </button>

                <?php if(($task_to_template->value ?? null) !== null): ?>
                    <!-- زر تصدير عبر الميناء -->
                    <button
                        class="task_type_template btn btn-outline-success d-flex align-items-center justify-content-center gap-2 px-4 py-2 rounded-pill"
                        data-template="<?php echo e($task_to_template?->value); ?>">
                        <i class="fas fa-ship"></i>
                        <span><?php echo e(__('Create Port Export Task')); ?></span>
                    </button>
                <?php endif; ?>



                <?php if(($task_from_template->value ?? null) !== null): ?>
                    <!-- زر استيراد من الميناء -->
                    <button
                        class="task_type_template btn btn-outline-warning d-flex align-items-center justify-content-center gap-2 px-4 py-2 rounded-pill text-dark"
                        data-template="<?php echo e($task_from_template?->value); ?>">
                        <i class="fas fa-dolly-flatbed"></i>
                        <span><?php echo e(__('Create Port Import Task')); ?></span>
                    </button>
                <?php endif; ?>

                <!-- زر مهمة شركة B2B -->
                <button id="btn-create-company-task"
                    class="btn btn-outline-info d-flex align-items-center justify-content-center gap-2 px-4 py-2 rounded-pill"
                    data-bs-toggle="modal" data-bs-target="#b2bTaskModal" data-bs-dismiss="modal">
                    <i class="fas fa-building"></i>
                    <span><?php echo e(__('Create Company Task (B2B)')); ?></span>
                </button>


            </div>
        </div>
    </div>
</div>

<div class="modal fade " id="addNoteModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog " role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addNoteTitle"><?php echo e(__('Edit Task Pricing')); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?php echo e(route('tasks.note')); ?>" method="POST" class="card shadow-sm p-4 border-0 form_submit"
                enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="task" id="task_note_id">
                <span class="task-error text-danger text-error"></span>

                <div class="mb-3">
                    <label for="description" class="form-label"><?php echo e(__('Add Note')); ?></label>
                    <textarea name="description" id="description" class="form-control" rows="3"
                        placeholder="<?php echo e(__('Type the note here')); ?>..."></textarea>
                    <span class="description-error text-danger text-error"></span>
                </div>

                <div class="mb-3">
                    <label for="file" class="form-label"><?php echo e(__('Upload File')); ?>

                        (<?php echo e(__('optional')); ?>)
                    </label>
                    <input type="file" name="file" id="file" class="form-control">
                    <span class="file-error text-danger text-error"></span>
                </div>

                <button type="submit" class="btn btn-primary"><?php echo e(__('Submit')); ?></button>
            </form>
        </div>
    </div>
</div>

<div class="modal fade " id="brokerModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="brokerTitle"><?php echo e(__('Connect Broker')); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?php echo e(route('admin.tasks.broker.update')); ?>" method="POST" id="brokerForm"
                class="form_submit card shadow-sm p-4 border-0" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="id" id="broker-task-id">
                <span class="task-error text-danger text-error"></span>

                <div id="task-brokers-container"></div>
                <button type="button" class="btn btn-sm btn-outline-primary mb-3" id="add-task-broker-row">
                    <i class="ti ti-plus me-1"></i> <?php echo e(__('Add Broker')); ?>

                </button>

                <?php if(!isset($hasTaskBrokerTemplate)): ?>
                <script type="text/template" id="task-broker-row-template">
                    <div class="row broker-row mb-3 align-items-end" data-index="{index}">
                        <div class="col-md-5">
                            <label class="form-label"><?php echo e(__('Truck Broker')); ?></label>
                            <select name="brokers[{index}][broker_id]" class="form-select broker-select" required>
                                <option value=""><?php echo e(__('Select Broker')); ?></option>
                                <?php if(isset($brokers)): ?>
                                    <?php $__currentLoopData = $brokers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $broker): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($broker->id); ?>"><?php echo e($broker->name); ?> (<?php echo e($broker->id); ?>)</option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label"><?php echo e(__('Commission Type')); ?></label>
                            <select name="brokers[{index}][commission_type]" class="form-select" required>
                                <option value="percentage"><?php echo e(__('Percentage (%)')); ?></option>
                                <option value="fixed"><?php echo e(__('Fixed Amount')); ?></option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label"><?php echo e(__('Value')); ?></label>
                            <input type="number" name="brokers[{index}][commission_value]" class="form-control" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-1">
                            <button type="button" class="btn btn-sm btn-icon btn-danger remove-task-broker-row"><i class="ti ti-trash"></i></button>
                        </div>
                    </div>
                </script>
                <?php endif; ?>

                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary"
                        data-bs-dismiss="modal"><?php echo e(__('Close')); ?></button>
                    <button type="submit" class="btn btn-primary"><?php echo e(__('Save changes')); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Duplicate Modal -->
<div class="modal fade" id="duplicateModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="duplicateModalTitle"><?php echo e(__('Duplicate Task')); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php echo e(__('Close')); ?>"></button>
            </div>
            <form class="form_submit" method="POST" action="<?php echo e(route('tasks.duplicate')); ?>">
                <div class="modal-body">
                    <input type="hidden" name="id" id="duplicate-task-id">
                    
                    <div id="duplicate-brokers-container">
                        <!-- Brokers list will be injected here via JS -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal"><?php echo e(__('Cancel')); ?></button>
                    <button type="submit" class="btn btn-primary"><?php echo e(__('Duplicate')); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script type="text/template" id="task-broker-row-template">
    <div class="row broker-row mb-3 align-items-end" data-index="{index}">
        <div class="col-md-5">
            <label class="form-label"><?php echo e(__('Truck Broker')); ?></label>
            <select name="brokers[{index}][broker_id]" class="form-select broker-select" required>
                <option value=""><?php echo e(__('Select Broker')); ?></option>
                <?php $__currentLoopData = $brokers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $broker): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($broker->id); ?>"><?php echo e($broker->name); ?> (<?php echo e($broker->id); ?>)</option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label"><?php echo e(__('Commission Type')); ?></label>
            <select name="brokers[{index}][commission_type]" class="form-select" required>
                <option value="percentage"><?php echo e(__('Percentage (%)')); ?></option>
                <option value="fixed"><?php echo e(__('Fixed Amount')); ?></option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label"><?php echo e(__('Value')); ?></label>
            <input type="number" name="brokers[{index}][commission_value]" class="form-control" step="0.01" min="0" required>
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-sm btn-icon btn-danger remove-task-broker-row"><i class="ti ti-trash"></i></button>
        </div>
    </div>
</script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Initialize Select2 on the customer select inside the Add/Edit Task modal
        // using dropdownParent to ensure the search dropdown doesn't fall behind the modal backdrop
        $('#submitModal').on('shown.bs.modal', function () {
            $('#task-customer').select2({
                dropdownParent: $('#submitModal'),
                width: '100%',
                placeholder: "<?php echo e(__('Select Customer')); ?>",
                allowClear: true
            });
        });
    });
</script><?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/admin/tasks/from-modal.blade.php ENDPATH**/ ?>