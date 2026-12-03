<?php $__env->startSection('title', 'Task Details'); ?>

<?php $__env->startSection('page-style'); ?>
    <style>
        .timeline {
            list-style: none;
            padding: 0;
            position: relative;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #ccc;
        }

        .timeline-item {
            position: relative;
            padding-left: 40px;
            margin-bottom: 20px;
        }

        .timeline-point {
            position: absolute;
            left: 7px;
            top: 5px;
            width: 16px;
            height: 16px;
            background: #0d6efd;
            border-radius: 50%;
        }

        .info-card {
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .info-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        }

        .status-badge {
            font-size: 0.875rem;
            padding: 0.5rem 1rem;
            border-radius: 50px;
        }

        .delivery-note-preview {
            max-width: 200px;
            max-height: 200px;
            object-fit: cover;
            border-radius: 8px;
            transition: transform 0.3s ease;
        }

        .delivery-note-preview:hover {
            transform: scale(1.05);
        }

        .file-icon {
            font-size: 3rem;
            color: #6c757d;
        }

        .gradient-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .card-header-custom {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .stats-card {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            border: none;
            color: white;
        }

        .delivery-section {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            border: none;
            color: white;
        }
    </style>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('page-script'); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/js/admin/tasks/force-edit.js', 'resources/js/ajax.js']); ?>
    <script>
        const canForceEdit = <?php echo e(auth()->user()->can('force_update_tasks') ? 'true' : 'false'); ?>;
        const templateId = <?php echo e($task->form_template_id ?? 0); ?>;

        function openReport() {
            const reportWindow = window.open('<?php echo e(route('tasks.report', $task->id)); ?>', '_blank');
        }

        function openCustomPolicy() {
            window.open('<?php echo e(route('tasks.policy_custom', $task->id)); ?>', '_blank');
        }

        function createMtahdDealForTask(taskId) {
            Swal.fire({
                title: '<?php echo e(__("إنشاء صفقة ضمان مالي")); ?>',
                text: '<?php echo e(__("هل ترغب في إنشاء صفقة ضمان مالي في منصة متعهد وتوليد رابط سداد العميل؟")); ?>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: '<?php echo e(__("نعم، أنشئ الصفقة")); ?>',
                cancelButtonText: '<?php echo e(__("إلغاء")); ?>',
                customClass: { confirmButton: 'btn btn-primary me-2', cancelButton: 'btn btn-label-secondary' },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: '<?php echo e(__("جاري إنشاء الصفقة...")); ?>',
                        text: '<?php echo e(__("يتم الاتصال بمنصة متعهد")); ?>',
                        allowOutsideClick: false,
                        didOpen: () => { Swal.showLoading(); }
                    });
                    $.post(`<?php echo e(url('admin/mtahd-deals/create-for-task')); ?>/${taskId}`, { _token: '<?php echo e(csrf_token()); ?>' }, function(res) {
                        if (res.status) {
                            Swal.fire({
                                icon: 'success',
                                title: '<?php echo e(__("تم إنشاء الصفقة بنجاح!")); ?>',
                                html: `
                                    <p class="mb-2"><?php echo e(__("رقم الصفقة:")); ?> <b>${res.deal_number}</b></p>
                                    <div class="input-group mb-3">
                                        <input type="text" class="form-control form-control-sm" id="deal-payment-url-input" value="${res.payment_url}" readonly>
                                        <button class="btn btn-sm btn-outline-primary" type="button" onclick="navigator.clipboard.writeText('${res.payment_url}'); Swal.fire({icon: 'success', title: '<?php echo e(__('تم نسخ الرابط بنجاح')); ?>', timer: 1500, showConfirmButton: false});">
                                            <i class="ti ti-copy"></i>
                                        </button>
                                    </div>
                                `,
                                customClass: { confirmButton: 'btn btn-primary' }
                            }).then(() => location.reload());
                        } else {
                            Swal.fire({ icon: 'error', title: '<?php echo e(__("فشل إنشاء الصفقة")); ?>', text: res.error || '<?php echo e(__("حدث خطأ أثناء الاتصال بمتعهد")); ?>' });
                        }
                    }).fail(() => Swal.fire({ icon: 'error', title: '<?php echo e(__("خطأ")); ?>', text: '<?php echo e(__("فشل الاتصال بالسيرفر")); ?>' }));
                }
            });
        }

        function syncMtahdDeal(dealNumber) {
            Swal.fire({
                title: '<?php echo e(__("جاري الاستعلام...")); ?>',
                text: `<?php echo e(__("الاستعلام عن الصفقة")); ?> ${dealNumber}`,
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });
            $.post(`<?php echo e(url('admin/mtahd-deals')); ?>/${dealNumber}/check-status`, { _token: '<?php echo e(csrf_token()); ?>' }, function(res) {
                if (res.status) {
                    Swal.fire({
                        icon: 'success',
                        title: '<?php echo e(__("نتيجة الاستعلام")); ?>',
                        text: '<?php echo e(__("تمت المزامنة بنجاح")); ?>',
                        customClass: { confirmButton: 'btn btn-primary' }
                    }).then(() => location.reload());
                } else {
                    Swal.fire({ icon: 'error', title: '<?php echo e(__("فشل الاستعلام")); ?>', text: res.error || '<?php echo e(__("تعذر جلب البيانات")); ?>' });
                }
            }).fail(() => Swal.fire({ icon: 'error', title: '<?php echo e(__("خطأ")); ?>', text: '<?php echo e(__("فشل الاتصال")); ?>' }));
        }

        function releaseMtahdDeal(dealNumber) {
            Swal.fire({
                title: '<?php echo e(__("تحرير الضمان المالي")); ?>',
                text: `<?php echo e(__("هل أنت متأكد من تحرير وصرف الضمان المالي للصفقة")); ?> ${dealNumber}؟`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: '<?php echo e(__("نعم، حرر الضمان")); ?>',
                cancelButtonText: '<?php echo e(__("إلغاء")); ?>',
                customClass: { confirmButton: 'btn btn-success me-2', cancelButton: 'btn btn-label-secondary' },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({ title: '<?php echo e(__("جاري التنفيذ...")); ?>', didOpen: () => { Swal.showLoading(); } });
                    $.post(`<?php echo e(url('admin/mtahd-deals')); ?>/${dealNumber}/release`, { _token: '<?php echo e(csrf_token()); ?>', task_id: '<?php echo e($task->id); ?>' }, function(res) {
                        if (res.status) {
                            Swal.fire({ icon: 'success', title: '<?php echo e(__("نجاح")); ?>', text: res.message }).then(() => location.reload());
                        } else {
                            Swal.fire({ icon: 'error', title: '<?php echo e(__("خطأ")); ?>', text: res.error });
                        }
                    }).fail(() => Swal.fire({ icon: 'error', title: '<?php echo e(__("خطأ")); ?>', text: '<?php echo e(__("فشل الاتصال")); ?>' }));
                }
            });
        }

        function cancelMtahdDeal(dealNumber) {
            Swal.fire({
                title: '<?php echo e(__("إلغاء الصفقة واسترداد الضمان")); ?>',
                text: `<?php echo e(__("أدخل سبب إلغاء الصفقة")); ?> ${dealNumber}:`,
                input: 'textarea',
                inputPlaceholder: '<?php echo e(__("سبب الإلغاء...")); ?>',
                showCancelButton: true,
                confirmButtonText: '<?php echo e(__("تأكيد الإلغاء")); ?>',
                cancelButtonText: '<?php echo e(__("تراجع")); ?>',
                customClass: { confirmButton: 'btn btn-danger me-2', cancelButton: 'btn btn-label-secondary' },
                buttonsStyling: false,
                inputValidator: (v) => { if (!v) return '<?php echo e(__("يرجى كتابة سبب الإلغاء")); ?>'; }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({ title: '<?php echo e(__("جاري الإلغاء...")); ?>', didOpen: () => { Swal.showLoading(); } });
                    $.post(`<?php echo e(url('admin/mtahd-deals')); ?>/${dealNumber}/cancel`, { _token: '<?php echo e(csrf_token()); ?>', task_id: '<?php echo e($task->id); ?>', reason: result.value }, function(res) {
                        if (res.status) {
                            Swal.fire({ icon: 'success', title: '<?php echo e(__("نجاح")); ?>', text: res.message }).then(() => location.reload());
                        } else {
                            Swal.fire({ icon: 'error', title: '<?php echo e(__("خطأ")); ?>', text: res.error });
                        }
                    }).fail(() => Swal.fire({ icon: 'error', title: '<?php echo e(__("خطأ")); ?>', text: '<?php echo e(__("فشل الاتصال")); ?>' }));
                }
            });
        }
    </script>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('task-isactive', 'active'); ?>
<?php $__env->startSection('content'); ?>
    <div class="container my-4">
        <div class="row">
            <!-- تفاصيل المهمة -->
            <div class="col-lg-8 col-md-12">
                <div class="card mb-4 info-card">
                    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 text-dark">
                            <i class="fas fa-tasks me-2 text-primary"></i>
                            <?php echo e(__('Task Details')); ?> (New) #<?php echo e($task->id); ?>

                            <?php if($task->customer_task_number): ?>
                                <span class="badge bg-info ms-2"><?php echo e(__('Customer #')); ?><?php echo e($task->customer_task_number); ?></span>
                            <?php endif; ?>
                        </h5>

                        <div class="d-flex gap-2">
                            <a href="#" class="btn btn-sm btn-primary" onclick="openReport()">
                                <i class="fas fa-download me-1"></i>
                                <?php echo e(__('Download Report')); ?>

                            </a>

                            <?php if($task->customer && $task->customer->policy_file_name): ?>
                            <a href="#" class="btn btn-sm btn-info" onclick="openCustomPolicy()">
                                <i class="fas fa-print me-1"></i>
                                <?php echo e(__('Print Policy')); ?>

                            </a>
                            <?php endif; ?>

                            <a href="<?php echo e(route('tasks.invoice', $task->id)); ?>" class="btn btn-sm btn-success" target="_blank">
                                <i class="fas fa-file-invoice me-1"></i>
                                <?php echo e(__('Download Invoice')); ?>

                            </a>

                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('force_update_tasks')): ?>
                                <?php if(!in_array(strtolower($task->status), ['in_progress', 'cancelled', 'cancel', 'canceled', 'refund', 'refunded']) && !$task->refunded): ?>
                                    <button type="button" class="btn btn-sm btn-warning force-edit-task" data-id="<?php echo e($task->id); ?>">
                                        <i class="fas fa-edit me-1"></i>
                                        <?php echo e(__('تعديل إجباري')); ?>

                                    </button>
                                <?php endif; ?>
                            <?php endif; ?>

                            <a href="<?php echo e(route('tasks.list')); ?>" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-arrow-left me-1"></i>
                                <?php echo e(__('Back to Tasks')); ?>

                            </a>
                        </div>
                    </div>

                    <div class="card-body mt-3">
                        <p><strong><?php echo e(__('owner')); ?>:</strong>
                            <?php echo e($task->owner); ?></p>
                        <p></strong>
                            <?php echo e($task->owner == 'admin' ? $task->user->name : $task->customer->name); ?></p>
                        <p><strong><?php echo e(__('phone')); ?>:</strong>
                            <?php echo e($task->owner == 'admin' ? $task->user->phone : $task->customer->phone); ?></p>

                        <?php if($task->investor): ?>
                            <div class="alert alert-success mt-3 mb-3 p-3 d-flex align-items-center border-0 shadow-sm">
                                <i class="ti ti-piggy-bank fs-2 me-3"></i>
                                <div>
                                    <h6 class="alert-heading mb-1 fw-bold"><?php echo e(__('Funded By Investor')); ?></h6>
                                    <p class="mb-0 text-muted">
                                        <strong><?php echo e($task->investor->name); ?></strong> - <span dir="ltr"><?php echo e($task->investor->phone); ?></span>
                                    </p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if($task->conditions): ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-1"></i>
                                <?php echo e($task->conditions); ?>

                            </div>
                        <?php endif; ?>
                        <?php if($task->driver_id && $task->driver): ?>
                            <div class="card mb-4 shadow-sm">
                                <div
                                    class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0 text-dark">
                                        <i class="fas fa-user me-2 text-primary"></i> <?php echo e(__('Assigned Driver')); ?>

                                    </h6>
                                    <a href="<?php echo e(route('drivers.show', [$task->driver->id, $task->driver->name])); ?>"
                                        class="btn btn-primary btn-sm">
                                        <?php echo e(__('View Profile')); ?>

                                    </a>
                                </div>
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-md-2 text-center">
                                            <?php if($task->driver->image): ?>
                                                <img src="<?php echo e(asset('storage/' . $task->driver->image)); ?>"
                                                    alt="<?php echo e($task->driver->name); ?>"
                                                    class="img-fluid rounded-circle shadow-sm mb-2"
                                                    style="width: 80px; height: 80px; object-fit: cover;">
                                            <?php else: ?>
                                                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center"
                                                    style="width: 80px; height: 80px;">
                                                    <i class="fas fa-user fa-2x"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-10">
                                            <h5 class="mb-1"><?php echo e($task->driver->name); ?></h5>
                                            <p class="mb-1">
                                                <i class="fas fa-phone-alt me-1 text-success"></i>
                                                <a href="tel:<?php echo e($task->driver->phone); ?>"><?php echo e($task->driver->phone); ?></a>
                                            </p>
                                            <?php if($task->driver->email): ?>
                                                <p class="mb-1">
                                                    <i class="fas fa-envelope me-1 text-warning"></i>
                                                    <a
                                                        href="mailto:<?php echo e($task->driver->email); ?>"><?php echo e($task->driver->email); ?></a>
                                                </p>
                                            <?php endif; ?>
                                            <?php if($task->driver->vehicle_size): ?>
                                                <p class="mb-1">
                                                    <i class="fas fa-truck me-1 text-primary"></i>
                                                    <?php echo e($task->driver->vehicle_size->name); ?>

                                                </p>
                                            <?php endif; ?>
                                            <?php if($task->driver->team): ?>
                                                <p class="mb-0">
                                                    <i class="fas fa-users me-1 text-info"></i>
                                                    <?php echo e(__('Team')); ?>: <?php echo e($task->driver->team->name); ?>

                                                </p>
                                            <?php endif; ?>

                                            <?php if($task->driver->longitude && $task->driver->altitude): ?>
                                                <p class="mt-2 mb-0">
                                                    <i class="fas fa-map-marker-alt me-1 text-danger"></i>
                                                    <a href="https://www.google.com/maps?q=<?php echo e($task->driver->altitude); ?>,<?php echo e($task->driver->longitude); ?>"
                                                        target="_blank">
                                                        <?php echo e(__('View on Map')); ?>

                                                    </a>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-1"></i>
                                <?php echo e(__('Driver not assigned yet')); ?>

                            </div>
                        <?php endif; ?>


                        <!-- إحصائيات المهمة -->
                        <div class="row g-3 mb-4">
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('view_task_total_price')): ?>
                            <div class="col-md-3 col-sm-6">
                                <div class="card stats-card text-white h-100">
                                    <div class="card-body text-center">
                                        <i class="fas fa-dollar-sign fs-2 mb-2"></i>
                                        <h6 class="card-title"><?php echo e(__('Total Price')); ?></h6>
                                        <h4 class="mb-0">
                                            <?php echo e($task->total_price ? number_format($task->total_price, 2) : '0.00'); ?> SAR
                                        </h4>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('view_task_commissions')): ?>
                            <div class="col-md-3 col-sm-6">
                                <div class="card bg-warning text-white h-100">
                                    <div class="card-body text-center">
                                        <i class="fas fa-percentage fs-2 mb-2"></i>
                                        <h6 class="card-title"><?php echo e(__('Commission')); ?></h6>
                                        <h4 class="mb-0">
                                            <?php echo e($task->commission ? number_format($task->commission, 2) : '0.00'); ?> SAR
                                        </h4>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="col-md-3 col-sm-6">
                                <div class="card bg-info text-white h-100">
                                    <div class="card-body text-center">
                                        <i class="fas fa-info-circle fs-2 mb-2"></i>
                                        <h6 class="card-title"><?php echo e(__('Status')); ?></h6>
                                        <span class="status-badge bg-white text-info fw-bold">
                                            <?php echo e(ucfirst($task->status)); ?>

                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-3 col-sm-6">
                                <div class="card bg-<?php echo e($task->closed ? 'danger' : 'success'); ?> text-white h-100">
                                    <div class="card-body text-center">
                                        <i class="fas fa-lock<?php echo e($task->closed ? '' : '-open'); ?> fs-2 mb-2"></i>
                                        <h6 class="card-title"><?php echo e(__('Task Status')); ?></h6>
                                        <span
                                            class="status-badge bg-white text-<?php echo e($task->closed ? 'danger' : 'success'); ?> fw-bold">
                                            <?php echo e($task->closed ? __('Closed') : __('Open')); ?>

                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- نقطة الاستلام والتسليم -->
                <div class="card mb-4 info-card">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0 text-dark">
                            <i class="fas fa-route me-2 text-primary"></i>
                            <?php echo e(__('Pickup & Delivery Points')); ?>

                        </h5>
                    </div>
                    <div class="card-body mt-4">
                        <div class="row g-4">
                            <!-- Pickup -->
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100 shadow-sm bg-white">
                                    <h6 class="mb-3 text-primary d-flex align-items-center justify-content-between">
                                        <span>
                                            <i class="fas fa-map-marker-alt me-1"></i> <?php echo e(__('Pickup')); ?>

                                        </span>
                                        <?php if(optional($task->pickup)->latitude && optional($task->pickup)->longitude): ?>
                                            <a href="https://www.google.com/maps?q=<?php echo e($task->pickup->latitude); ?>,<?php echo e($task->pickup->longitude); ?>"
                                                target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-map-location-dot me-1"></i>
                                            </a>
                                        <?php endif; ?>
                                    </h6>


                                    <ul class="list-unstyled mb-3">
                                        <li><strong><?php echo e(__('Address:')); ?></strong> <?php echo e(optional($task->pickup)->address); ?></li>
                                        <li><strong><?php echo e(__('Contact Name:')); ?></strong> <?php echo e(optional($task->pickup)->contact_name); ?></li>
                                        <li><strong><?php echo e(__('Phone:')); ?></strong> <?php echo e(optional($task->pickup)->contact_phone); ?></li>
                                        <li><strong><?php echo e(__('Email:')); ?></strong> <?php echo e(optional($task->pickup)->contact_emil); ?></li>
                                        <li><strong><?php echo e(__('Note:')); ?></strong> <?php echo e(optional($task->pickup)->note); ?></li>
                                        <?php if(optional($task->pickup)->scheduled_time): ?>
                                            <li><strong><?php echo e(__('Pickup Before:')); ?></strong>
                                                <?php echo e(\Carbon\Carbon::parse($task->pickup->scheduled_time)->format('Y-m-d H:i')); ?>

                                            </li>
                                        <?php endif; ?>
                                    </ul>

                                    <?php if(optional($task->pickup)->image): ?>
                                        <div class="mt-3">
                                            <strong><?php echo e(__('Image:')); ?></strong>
                                            <div class="mt-2 border rounded overflow-hidden" style=" width: 150px;">
                                                <img src="<?php echo e(asset($task->pickup->image)); ?>" alt="Pickup Image"
                                                    class="img-fluid rounded">
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Delivery -->
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100 shadow-sm bg-white">
                                    <h6 class="mb-3 text-success d-flex align-items-center justify-content-between">
                                        <span>
                                            <i class="fas fa-truck me-1"></i> <?php echo e(__('Delivery')); ?>

                                        </span>
                                        <?php if(optional($task->delivery)->latitude && optional($task->delivery)->longitude): ?>
                                            <a href="https://www.google.com/maps?q=<?php echo e($task->delivery->latitude); ?>,<?php echo e($task->delivery->longitude); ?>"
                                                target="_blank" class="btn btn-sm btn-outline-success">
                                                <i class="fas fa-map-location-dot me-1"></i>
                                            </a>
                                        <?php endif; ?>
                                    </h6>


                                    <ul class="list-unstyled mb-3">
                                        <li><strong><?php echo e(__('Address:')); ?></strong> <?php echo e(optional($task->delivery)->address); ?></li>
                                        <li><strong><?php echo e(__('Contact Name:')); ?></strong> <?php echo e(optional($task->delivery)->contact_name); ?>

                                        </li>
                                        <li><strong><?php echo e(__('Phone:')); ?></strong> <?php echo e(optional($task->delivery)->contact_phone); ?></li>
                                        <li><strong><?php echo e(__('Email:')); ?></strong> <?php echo e(optional($task->delivery)->contact_emil); ?></li>
                                        <li><strong><?php echo e(__('Note:')); ?></strong> <?php echo e(optional($task->delivery)->note); ?></li>
                                        <?php if(optional($task->delivery)->scheduled_time): ?>
                                            <li><strong><?php echo e(__('Delivery Before:')); ?></strong>
                                                <?php echo e(\Carbon\Carbon::parse($task->delivery->scheduled_time)->format('Y-m-d H:i')); ?>

                                            </li>
                                        <?php endif; ?>
                                    </ul>

                                    <?php if(optional($task->delivery)->image_path): ?>
                                        <div class="mt-3">
                                            <strong><?php echo e(__('Image:')); ?></strong>
                                            <div class="mt-2 border rounded overflow-hidden" style="max-height: 250px;">
                                                <img src="<?php echo e(asset('storage/' . $task->delivery->image_path)); ?>"
                                                    alt="Delivery Image" class="img-fluid rounded">
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- مذكرة التوصيل -->
                <?php
                    $deliveryNotes = [];
                    if (!empty($task->delivery_notes)) {
                        $decoded = json_decode($task->delivery_notes, true);
                        $deliveryNotes = is_array($decoded) ? $decoded : [$task->delivery_notes];
                    } elseif (!empty($task->delivery_note)) {
                        $decoded = json_decode($task->delivery_note, true);
                        $deliveryNotes = is_array($decoded) ? $decoded : [$task->delivery_note];
                    }
                ?>

                <?php if($task->closed && (!empty($deliveryNotes) || $task->delivery_number)): ?>
                    <div class="card mb-4 info-card">
                        <div class="card-header bg-white border-bottom">
                            <h5 class="mb-0 text-dark">
                                <i class="fas fa-file-invoice me-2 text-primary"></i>
                                <?php echo e(__('Delivery Note')); ?>

                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-4">
                                <?php if($task->delivery_number): ?>
                                    <div class="col-md-6">
                                        <div class="border rounded p-3 h-100 bg-light">
                                            <h6 class="text-primary mb-3">
                                                <i class="fas fa-hashtag me-1"></i>
                                                <?php echo e(__('Delivery Number')); ?>

                                            </h6>
                                            <div class="d-flex align-items-center">
                                                <div class="bg-primary text-white rounded-circle p-2 me-3">
                                                    <i class="fas fa-barcode"></i>
                                                </div>
                                                <div>
                                                    <h4 class="mb-0 text-primary fw-bold"><?php echo e($task->delivery_number); ?></h4>
                                                    <small class="text-muted"><?php echo e(__('Reference Number')); ?></small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if(!empty($deliveryNotes)): ?>
                                    <div class="col-md-<?php echo e($task->delivery_number ? '6' : '12'); ?>">
                                        <div class="border rounded p-3 h-100 bg-light">
                                            <h6 class="text-success mb-3">
                                                <i class="fas fa-file-alt me-1"></i>
                                                <?php echo e(__('Delivery Note Files')); ?>

                                            </h6>

                                            <div class="d-flex flex-wrap gap-3">
                                                <?php $__currentLoopData = $deliveryNotes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $filePath): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <?php
                                                        $fileName = basename($filePath);
                                                        $fileExtension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                                                        $isImage = in_array($fileExtension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                                                        $fileIcons = [
                                                            'pdf' => ['icon' => 'fas fa-file-pdf', 'color' => 'text-danger'],
                                                            'doc' => ['icon' => 'fas fa-file-word', 'color' => 'text-primary'],
                                                            'docx' => ['icon' => 'fas fa-file-word', 'color' => 'text-primary'],
                                                            'txt' => ['icon' => 'fas fa-file-alt', 'color' => 'text-secondary'],
                                                            'csv' => ['icon' => 'fas fa-file-csv', 'color' => 'text-success'],
                                                        ];
                                                        $fileIcon = $fileIcons[$fileExtension] ?? ['icon' => 'fas fa-file', 'color' => 'text-muted'];
                                                    ?>

                                                    <?php if($isImage): ?>
                                                        <div class="text-center" style="width: 150px;">
                                                            <a href="<?php echo e(asset('storage/' . $filePath)); ?>" target="_blank">
                                                                <img src="<?php echo e(asset('storage/' . $filePath)); ?>"
                                                                    alt="<?php echo e(__('Delivery Note')); ?>"
                                                                    class="delivery-note-preview img-fluid border shadow-sm"
                                                                    style="cursor: pointer; max-height: 120px; object-fit: contain;">
                                                            </a>
                                                            <div class="mt-2 text-truncate" title="<?php echo e($fileName); ?>">
                                                                <small class="text-muted"><?php echo e($fileName); ?></small>
                                                            </div>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="text-center border rounded p-2 bg-white" style="width: 150px;">
                                                            <div class="mb-2">
                                                                <i class="<?php echo e($fileIcon['icon']); ?> fs-1 <?php echo e($fileIcon['color']); ?>"></i>
                                                            </div>
                                                            <div class="text-truncate mb-2" title="<?php echo e($fileName); ?>">
                                                                <small><?php echo e($fileName); ?></small>
                                                            </div>
                                                            <a href="<?php echo e(asset('storage/' . $filePath)); ?>" target="_blank"
                                                                class="btn btn-outline-primary btn-sm w-100">
                                                                <i class="fas fa-download me-1"></i>
                                                                <?php echo e(__('Download')); ?>

                                                            </a>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if(!empty($deliveryNotes) && $task->delivery_number): ?>
                                <div class="row mt-3">
                                    <div class="col-12">
                                        <div class="alert alert-success d-flex align-items-center mb-0">
                                            <i class="fas fa-check-circle me-2"></i>
                                            <div>
                                                <strong><?php echo e(__('Task Completed Successfully')); ?></strong><br>
                                                <small><?php echo e(__('Delivery completed with reference number')); ?>:
                                                    <strong><?php echo e($task->delivery_number); ?></strong></small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- بيانات إضافية -->
                <?php if($task->additional_data): ?>
                    <div class="card mb-4 info-card">
                        <div class="card-header bg-white border-bottom">
                            <h5 class="mb-0 text-dark">
                                <i class="fas fa-layer-group me-2 text-primary"></i>
                                <?php echo e(__('Additional Data')); ?>

                            </h5>
                        </div>

                        <div class="card-body mt-3">
                            <?php if(is_array($task->additional_data) && count($task->additional_data) > 0): ?>
                                <div class="row">
                                    <?php $__currentLoopData = $task->additional_data; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <div class="col-md-6 mb-4">
                                            <div class="border rounded p-3 h-100 ">
                                                <h6 class="text-muted mb-2">

                                                    <?php echo e($field['label']); ?>

                                                </h6>

                                                <?php switch($field['type']):
                                                    case ('text'): ?>
                                                    <?php case ('string'): ?>

                                                    <?php case ('number'): ?>
                                                        <p class="mb-0"><?php echo e($field['value']); ?></p>
                                                    <?php break; ?>

                                                    <?php case ('image'): ?>
                                                        <img src="<?php echo e(asset('storage/' . $field['value'])); ?>"
                                                            alt="<?php echo e($field['label']); ?>" class="img-fluid rounded border"
                                                            style="max-height: 200px; object-fit: cover;">
                                                    <?php break; ?>

                                                    <?php case ('file'): ?>
                                                        <?php
                                                            $ext = strtolower(
                                                                pathinfo($field['value'], PATHINFO_EXTENSION),
                                                            );
                                                            $icons = [
                                                                'pdf' => 'ti ti-file-text',
                                                                'doc' => 'ti ti-file-description',
                                                                'docx' => 'ti ti-file-description',
                                                                'xls' => 'ti ti-file-spreadsheet',
                                                                'xlsx' => 'ti ti-file-spreadsheet',
                                                                'ppt' => 'ti ti-presentation',
                                                                'pptx' => 'ti ti-presentation',
                                                            ];
                                                            $iconClass = $icons[$ext] ?? 'ti ti-file';
                                                        ?>

                                                        <a href="<?php echo e(asset('storage/' . $field['value'])); ?>" target="_blank"
                                                            class="d-flex align-items-center text-decoration-none mt-1">
                                                            <i class="<?php echo e($iconClass); ?> me-2 fs-4 text-primary"></i>
                                                            <span class="text-truncate"><?php echo e(basename($field['value'])); ?></span>
                                                        </a>
                                                    <?php break; ?>

                                                    <?php case ('file_with_text'): ?>
                                                        <?php if($field['value']): ?>
                                                            <?php
                                                                $ext = strtolower(
                                                                    pathinfo($field['value'], PATHINFO_EXTENSION),
                                                                );
                                                                $icons = [
                                                                    'pdf' => 'ti ti-file-text',
                                                                    'doc' => 'ti ti-file-description',
                                                                    'docx' => 'ti ti-file-description',
                                                                    'xls' => 'ti ti-file-spreadsheet',
                                                                    'xlsx' => 'ti ti-file-spreadsheet',
                                                                    'ppt' => 'ti ti-presentation',
                                                                    'pptx' => 'ti ti-presentation',
                                                                ];
                                                                $iconClass = $icons[$ext] ?? 'ti ti-file';
                                                            ?>

                                                            <div class="d-flex align-items-center mb-2">
                                                                <a href="<?php echo e(asset('storage/' . $field['value'])); ?>"
                                                                    target="_blank"
                                                                    class="d-flex align-items-center text-decoration-none">
                                                                    <i class="<?php echo e($iconClass); ?> me-2 fs-4 text-primary"></i>
                                                                    <span
                                                                        class="text-truncate"><?php echo e(basename($field['value'])); ?></span>
                                                                </a>
                                                            </div>
                                                        <?php endif; ?>

                                                        <?php if(isset($field['text']) && $field['text']): ?>
                                                            <div class="mt-2">
                                                                <small class="text-muted"><?php echo e(__('Additional Info:')); ?></small>
                                                                <p class="mb-0 fw-medium"><?php echo e($field['text']); ?></p>
                                                            </div>
                                                        <?php endif; ?>
                                                    <?php break; ?>

                                                    <?php case ('file_expiration_date'): ?>
                                                        <?php if($field['value']): ?>
                                                            <?php
                                                                $ext = strtolower(
                                                                    pathinfo($field['value'], PATHINFO_EXTENSION),
                                                                );
                                                                $icons = [
                                                                    'pdf' => 'ti ti-file-text',
                                                                    'doc' => 'ti ti-file-description',
                                                                    'docx' => 'ti ti-file-description',
                                                                    'xls' => 'ti ti-file-spreadsheet',
                                                                    'xlsx' => 'ti ti-file-spreadsheet',
                                                                    'ppt' => 'ti ti-presentation',
                                                                    'pptx' => 'ti ti-presentation',
                                                                ];
                                                                $iconClass = $icons[$ext] ?? 'ti ti-file';
                                                            ?>

                                                            <div class="d-flex align-items-center mb-2">
                                                                <a href="<?php echo e(asset('storage/' . $field['value'])); ?>"
                                                                    target="_blank"
                                                                    class="d-flex align-items-center text-decoration-none">
                                                                    <i class="<?php echo e($iconClass); ?> me-2 fs-4 text-primary"></i>
                                                                    <span
                                                                        class="text-truncate"><?php echo e(basename($field['value'])); ?></span>
                                                                </a>
                                                            </div>
                                                        <?php endif; ?>

                                                        <?php if(isset($field['expiration']) && $field['expiration']): ?>
                                                            <div class="mt-2">
                                                                <small class="text-muted"><?php echo e(__('Expires:')); ?></small>
                                                                <p class="mb-0 fw-medium">
                                                                    <?php echo e(\Carbon\Carbon::parse($field['expiration'])->format('Y-m-d')); ?>

                                                                </p>
                                                            </div>
                                                        <?php endif; ?>
                                                    <?php break; ?>

                                                    <?php default: ?>
                                                        <p class="mb-0"><?php echo e($field['value']); ?></p>
                                                <?php endswitch; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info" role="alert">
                                    <?php echo e(__('No additional data found for this customer.')); ?>

                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>




            </div>

            <!-- الشريط الجانبي -->
            <div class="col-lg-4 col-md-12">
                <!-- بطاقة الضمان المالي في متعهد -->
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-header bg-label-primary d-flex justify-content-between align-items-center py-3">
                        <h5 class="mb-0 text-primary">
                            <i class="ti ti-shield-check me-2"></i><?php echo e(__('ضمان مالي (متعهد / Escrow)')); ?>

                        </h5>
                        <?php if($task->amnn_deal_number): ?>
                            <span class="badge bg-primary"><?php echo e($task->mtahd_status_label); ?></span>
                        <?php else: ?>
                            <span class="badge bg-label-secondary"><?php echo e(__('غير منشأ')); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body pt-3">
                        <?php if($task->amnn_deal_number): ?>
                            <div class="mb-2 d-flex justify-content-between">
                                <span class="text-muted"><?php echo e(__('رقم الصفقة:')); ?></span>
                                <span class="fw-bold font-monospace text-dark"><?php echo e($task->amnn_deal_number); ?></span>
                            </div>
                            <div class="mb-2 d-flex justify-content-between">
                                <span class="text-muted"><?php echo e(__('مبلغ الضمان:')); ?></span>
                                <span class="fw-bold text-success"><?php echo e(number_format($task->total_price, 2)); ?> SAR</span>
                            </div>
                            <div class="mb-3 d-flex justify-content-between">
                                <span class="text-muted"><?php echo e(__('حالة الضمان:')); ?></span>
                                <span class="badge bg-label-info"><?php echo e($task->mtahd_status_label); ?></span>
                            </div>

                            <?php if($task->amnn_payment_url): ?>
                                <div class="mb-3">
                                    <label class="form-label text-muted small mb-1"><?php echo e(__('رابط سداد العميل في متعهد:')); ?></label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" class="form-control font-monospace" id="amnn_payment_link_val" value="<?php echo e($task->amnn_payment_url); ?>" readonly>
                                        <button class="btn btn-outline-primary" type="button" onclick="navigator.clipboard.writeText('<?php echo e($task->amnn_payment_url); ?>'); Swal.fire({icon: 'success', title: '<?php echo e(__('تم نسخ الرابط بنجاح')); ?>', timer: 1500, showConfirmButton: false});">
                                            <i class="ti ti-copy"></i>
                                        </button>
                                        <a href="<?php echo e($task->amnn_payment_url); ?>" target="_blank" class="btn btn-primary" title="<?php echo e(__('فتح صفحة السداد')); ?>">
                                            <i class="ti ti-external-link"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex gap-1 justify-content-between mt-3 pt-2 border-top flex-wrap">
                                <button type="button" class="btn btn-xs btn-outline-info" onclick="syncMtahdDeal('<?php echo e($task->amnn_deal_number); ?>')">
                                    <i class="ti ti-refresh me-1"></i><?php echo e(__('مزامنة')); ?>

                                </button>
                                <?php if($task->amnn_deal_status === 'paid'): ?>
                                    <button type="button" class="btn btn-xs btn-outline-success" onclick="releaseMtahdDeal('<?php echo e($task->amnn_deal_number); ?>')">
                                        <i class="ti ti-cash me-1"></i><?php echo e(__('تحرير')); ?>

                                    </button>
                                <?php endif; ?>
                                <?php if(!in_array($task->amnn_deal_status, ['released', 'cancelled'])): ?>
                                    <button type="button" class="btn btn-xs btn-outline-danger" onclick="cancelMtahdDeal('<?php echo e($task->amnn_deal_number); ?>')">
                                        <i class="ti ti-ban me-1"></i><?php echo e(__('إلغاء')); ?>

                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted small mb-3">
                                <?php echo e(__('يمكنك إنشاء صفقة ضمان مالي في منصة متعهد لهذه المهمة بقيمة')); ?> <b class="text-dark"><?php echo e(number_format($task->total_price, 2)); ?> SAR</b> <?php echo e(__('وتوليد رابط سداد آمن لمشاركته مع العميل.')); ?>

                            </p>
                            <?php if(!\App\Services\MtahdService::isServiceEnabled()): ?>
                                <div class="alert alert-warning py-2 mb-0 small text-center">
                                    <i class="ti ti-alert-triangle me-1"></i><?php echo e(__('خدمة متعهد معطلة حالياً في إعدادات النظام')); ?>

                                </div>
                            <?php elseif($task->payment_status !== 'completed' && $task->payment_status !== 'paid'): ?>
                                <button type="button" class="btn btn-sm btn-primary w-100" onclick="createMtahdDealForTask(<?php echo e($task->id); ?>)">
                                    <i class="ti ti-shield-plus me-1"></i><?php echo e(__('إنشاء صفقة متعهد وتوليد رابط السداد')); ?>

                                </button>
                            <?php else: ?>
                                <div class="alert alert-success py-2 mb-0 small text-center">
                                    <i class="ti ti-circle-check me-1"></i><?php echo e(__('المهمة مدفوعة بالكامل مسبقاً')); ?>

                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card info-card">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0 text-dark">
                            <i class="fas fa-history me-2 text-primary"></i>
                            <?php echo e(__('Task History')); ?>

                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if($task->history->count()): ?>
                            <ul class="timeline">
                                <?php $__currentLoopData = $task->history->sortByDesc('created_at'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $entry): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <li class="timeline-item">
                                        <span class="timeline-point"></span>
                                        <div class="timeline-event">
                                            <div class="d-flex justify-content-between mb-1">
                                                <strong><?php echo e(ucfirst($entry->action_type)); ?></strong>
                                                <small
                                                    class="text-muted"><?php echo e($entry->created_at->format('Y-m-d H:i')); ?></small>
                                            </div>
                                            <p class="mb-1"><?php echo e($entry->description); ?></p>
                                            <?php if($entry->file_path): ?>
                                                <a href="<?php echo e(asset('storage/' . $entry->file_path)); ?>" target="_blank"
                                                    class="btn btn-sm btn-outline-primary"><?php echo e(__('View Attachment')); ?></a>
                                            <?php endif; ?>
                                        </div>
                                    </li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        <?php else: ?>
                            <p class="text-muted"><?php echo e(__('No events recorded.')); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php echo $__env->make('admin.tasks.from-modal', [
        'customers' => $customers ?? \App\Models\Customer::where('status', 'active')->get(),
        'vehicles' => $vehicles ?? \App\Models\Vehicle::all(),
        'templates' => $templates ?? \App\Models\Form_Template::all(),
        'task_template' => $task_template ?? null,
        'task_from_template' => $task_from_template ?? null,
        'task_to_template' => $task_to_template ?? null,
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/admin/tasks/show.blade.php ENDPATH**/ ?>