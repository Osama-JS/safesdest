<?php $__env->startSection('title', __('إعدادات وتخصيص إشعارات الإدارة')); ?>

<?php $__env->startSection('vendor-style'); ?>
    <?php echo app('Illuminate\Foundation\Vite')([
        'resources/assets/vendor/libs/select2/select2.scss',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'
    ]); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('vendor-script'); ?>
    <?php echo app('Illuminate\Foundation\Vite')([
        'resources/assets/vendor/libs/select2/select2.js',
        'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'
    ]); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
    <script>
        window.notificationSettingsConfig = {
            toggleUrl: "<?php echo e(url('admin/settings/notifications')); ?>",
            csrfToken: "<?php echo e(csrf_token()); ?>"
        };
    </script>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/js/admin/notifications-settings.js']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<?php
    $allSettings = $settings->flatten();
    $totalEvents = $allSettings->count();
    $inAppCount  = $allSettings->where('in_app_enabled', true)->count();
    $emailCount  = $allSettings->where('email_enabled', true)->count();
    $webpushCount = $allSettings->where('webpush_enabled', true)->count();
?>

<div class="container-xxl flex-grow-1 container-p-y">
    <!-- Breadcrumbs -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb breadcrumb-style1 mb-0">
            <li class="breadcrumb-item">
                <a href="<?php echo e(url('admin')); ?>"><i class="ti ti-home-2 me-1"></i><?php echo e(__('الرئيسية')); ?></a>
            </li>
            <li class="breadcrumb-item">
                <a href="javascript:void(0);"><?php echo e(__('الإعدادات')); ?></a>
            </li>
            <li class="breadcrumb-item active"><?php echo e(__('إعدادات الإشعارات')); ?></li>
        </ol>
    </nav>

    <!-- Hero Header Banner -->
    <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, rgba(115, 103, 240, 0.08) 0%, rgba(115, 103, 240, 0.02) 100%);">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar avatar-xl bg-primary text-white rounded-3 shadow-sm d-flex align-items-center justify-content-center p-2">
                        <i class="ti ti-bell-ringing fs-1"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                            <h4 class="fw-bold mb-0 text-heading"><?php echo e(__('إعدادات وتخصيص إشعارات الإدارة')); ?></h4>
                            <span class="badge bg-label-primary rounded-pill px-3 py-1 fs-tiny fw-semibold">
                                <i class="ti ti-shield-check me-1"></i> <?php echo e(__('مركز التحكم الموحد')); ?>

                            </span>
                        </div>
                        <p class="text-muted mb-0">
                            <?php echo e(__('التحكم الشامل في قنوات إرسال التنبيهات (لوحة التحكم الحية، البريد الإلكتروني، إشعارات المتصفح) وتخصيص مستلمي كل حدث تشغيلي ومالي.')); ?>

                        </p>
                    </div>
                </div>
                <div>
                    <a href="<?php echo e(url('admin/settings#mail_settings_card')); ?>" class="btn btn-primary shadow-sm">
                        <i class="ti ti-mail-cog me-1"></i> <?php echo e(__('إعدادات خادم البريد (SMTP)')); ?>

                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Stats Cards Row -->
    <div class="row g-3 mb-4">
        <!-- Total Events -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted d-block small mb-1"><?php echo e(__('إجمالي الأحداث')); ?></span>
                            <h4 class="fw-bold mb-0 text-heading"><?php echo e($totalEvents); ?></h4>
                            <small class="text-success"><i class="ti ti-check me-1"></i><?php echo e(__('معرفة بالنظام')); ?></small>
                        </div>
                        <div class="avatar avatar-md bg-label-primary rounded">
                            <i class="ti ti-bell fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- In-App Notifications -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted d-block small mb-1"><?php echo e(__('لوحة التحكم (داخلي)')); ?></span>
                            <h4 class="fw-bold mb-0 text-primary"><?php echo e($inAppCount); ?> / <?php echo e($totalEvents); ?></h4>
                            <small class="text-muted"><?php echo e(__('تنبيهات صوتية وفورية')); ?></small>
                        </div>
                        <div class="avatar avatar-md bg-label-primary rounded">
                            <i class="ti ti-layout-navbar fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Email Notifications -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted d-block small mb-1"><?php echo e(__('البريد الإلكتروني')); ?></span>
                            <h4 class="fw-bold mb-0 text-success"><?php echo e($emailCount); ?> / <?php echo e($totalEvents); ?></h4>
                            <small class="text-muted"><?php echo e(__('إرسال عبر الـ Queue')); ?></small>
                        </div>
                        <div class="avatar avatar-md bg-label-success rounded">
                            <i class="ti ti-mail fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- WebPush Notifications -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted d-block small mb-1"><?php echo e(__('إشعارات المتصفح')); ?></span>
                            <h4 class="fw-bold mb-0 text-info"><?php echo e($webpushCount); ?> / <?php echo e($totalEvents); ?></h4>
                            <small class="text-muted"><?php echo e(__('WebPush فوري')); ?></small>
                        </div>
                        <div class="avatar avatar-md bg-label-info rounded">
                            <i class="ti ti-browser-check fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php
        $categoryNames = [
            'financial' => ['title' => 'الأحداث والعمليات المالية والمحافظ', 'icon' => 'ti-wallet', 'color' => 'warning', 'desc' => 'طلبات سحب الرصيد، مصادقات دفعات الـ Payout، وتحديثات التحويل البنكي'],
            'tasks'     => ['title' => 'أحداث المهام والرحلات والعروض', 'icon' => 'ti-package', 'color' => 'primary', 'desc' => 'إنشاء المهام، طلبات الإلغاء العاجلة، تحديث الحالات، وعروض الأسعار'],
            'users'     => ['title' => 'أحداث المستخدمين والشركاء', 'icon' => 'ti-users', 'color' => 'info', 'desc' => 'تسجيل السائقين، تسجيل العملاء، وإنشاء فرق العمل'],
            'system'    => ['title' => 'أحداث النظام والمستندات', 'icon' => 'ti-settings', 'color' => 'secondary', 'desc' => 'تنبيهات النظام العامة وإشعارات المستندات الإدارية'],
        ];
    ?>

    <?php $__currentLoopData = $categoryNames; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $catKey => $catMeta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php if(isset($settings[$catKey]) && $settings[$catKey]->isNotEmpty()): ?>
            <div class="card mb-4 shadow-sm border-0">
                <div class="card-header border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center bg-label-<?php echo e($catMeta['color']); ?>">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-sm me-2 bg-<?php echo e($catMeta['color']); ?> text-white rounded d-flex align-items-center justify-content-center">
                            <i class="ti <?php echo e($catMeta['icon']); ?> fs-5"></i>
                        </div>
                        <div>
                            <h5 class="card-title mb-0 fw-bold"><?php echo e(__($catMeta['title'])); ?></h5>
                            <small class="text-muted d-none d-sm-inline"><?php echo e(__($catMeta['desc'])); ?></small>
                        </div>
                    </div>
                    <span class="badge bg-<?php echo e($catMeta['color']); ?> text-white rounded-pill px-3 py-1">
                        <?php echo e($settings[$catKey]->count()); ?> <?php echo e(__('أحداث')); ?>

                    </span>
                </div>
                <div class="table-responsive text-nowrap">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 32%;"><?php echo e(__('نوع الحدث / الإشعار')); ?></th>
                                <th class="text-center" style="width: 14%;">
                                    <i class="ti ti-layout-navbar me-1 text-primary"></i> <?php echo e(__('لوحة التحكم')); ?>

                                </th>
                                <th class="text-center" style="width: 14%;">
                                    <i class="ti ti-mail me-1 text-success"></i> <?php echo e(__('البريد الإلكتروني')); ?>

                                </th>
                                <th class="text-center" style="width: 14%;">
                                    <i class="ti ti-browser-check me-1 text-info"></i> <?php echo e(__('إشعار المتصفح')); ?>

                                </th>
                                <th style="width: 16%;"><?php echo e(__('المستلمون المصرح لهم')); ?></th>
                                <th class="text-center" style="width: 10%;"><?php echo e(__('الإجراء')); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $settings[$catKey]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar avatar-sm me-3 flex-shrink-0">
                                                <span class="avatar-initial rounded-circle bg-label-<?php echo e($item->priority == 'urgent' ? 'danger' : ($item->priority == 'high' ? 'warning' : 'primary')); ?>">
                                                    <i class="ti <?php echo e(\App\Services\AdminNotificationDispatcher::getDefaultIcon($item->event_key)); ?>"></i>
                                                </span>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-heading">
                                                    <?php echo e($item->name_ar); ?>

                                                    <?php if($item->priority == 'urgent'): ?>
                                                        <span class="badge bg-label-danger ms-1 fs-tiny"><?php echo e(__('عاجل')); ?></span>
                                                    <?php elseif($item->priority == 'high'): ?>
                                                        <span class="badge bg-label-warning ms-1 fs-tiny"><?php echo e(__('هام')); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <small class="text-muted d-block text-truncate" style="max-width: 320px;" title="<?php echo e($item->description_ar); ?>">
                                                    <?php echo e($item->description_ar); ?>

                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <!-- In-App Switch -->
                                    <td class="text-center">
                                        <label class="switch switch-primary switch-sm m-0">
                                            <input type="checkbox" class="switch-input channel-toggle" 
                                                   data-id="<?php echo e($item->id); ?>" data-channel="in_app"
                                                   <?php echo e($item->in_app_enabled ? 'checked' : ''); ?>>
                                            <span class="switch-toggle-slider">
                                                <span class="switch-on"><i class="ti ti-check"></i></span>
                                                <span class="switch-off"><i class="ti ti-x"></i></span>
                                            </span>
                                        </label>
                                    </td>
                                    <!-- Email Switch -->
                                    <td class="text-center">
                                        <label class="switch switch-success switch-sm m-0">
                                            <input type="checkbox" class="switch-input channel-toggle" 
                                                   data-id="<?php echo e($item->id); ?>" data-channel="email"
                                                   <?php echo e($item->email_enabled ? 'checked' : ''); ?>>
                                            <span class="switch-toggle-slider">
                                                <span class="switch-on"><i class="ti ti-check"></i></span>
                                                <span class="switch-off"><i class="ti ti-x"></i></span>
                                            </span>
                                        </label>
                                    </td>
                                    <!-- WebPush Switch -->
                                    <td class="text-center">
                                        <label class="switch switch-info switch-sm m-0">
                                            <input type="checkbox" class="switch-input channel-toggle" 
                                                   data-id="<?php echo e($item->id); ?>" data-channel="webpush"
                                                   <?php echo e($item->webpush_enabled ? 'checked' : ''); ?>>
                                            <span class="switch-toggle-slider">
                                                <span class="switch-on"><i class="ti ti-check"></i></span>
                                                <span class="switch-off"><i class="ti ti-x"></i></span>
                                            </span>
                                        </label>
                                    </td>
                                    <!-- Target Recipients -->
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php if(!empty($item->target_roles) && count($item->target_roles) > 0): ?>
                                                <?php $__currentLoopData = $item->target_roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <span class="badge bg-label-dark py-1"><?php echo e($role); ?></span>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            <?php else: ?>
                                                <span class="badge bg-label-secondary py-1"><?php echo e(__('كل المدراء')); ?></span>
                                            <?php endif; ?>
                                            <?php if(!empty($item->target_user_ids) && count($item->target_user_ids) > 0): ?>
                                                <span class="badge bg-label-primary py-1">+<?php echo e(count($item->target_user_ids)); ?> <?php echo e(__('مستخدمين')); ?></span>
                                            <?php endif; ?>
                                            <?php if(!empty($item->custom_emails)): ?>
                                                <span class="badge bg-label-warning py-1" title="<?php echo e($item->custom_emails); ?>"><i class="ti ti-mail"></i></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <!-- Actions -->
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-icon btn-label-primary btn-edit-setting"
                                                data-id="<?php echo e($item->id); ?>"
                                                data-name="<?php echo e($item->name_ar); ?>"
                                                data-roles="<?php echo e(json_encode($item->target_roles ?? [])); ?>"
                                                data-users="<?php echo e(json_encode($item->target_user_ids ?? [])); ?>"
                                                data-emails="<?php echo e($item->custom_emails ?? ''); ?>"
                                                data-priority="<?php echo e($item->priority); ?>"
                                                title="<?php echo e(__('تعديل التخصيص والمستلمين')); ?>">
                                            <i class="ti ti-edit"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<!-- Edit Setting Modal -->
<div class="modal fade" id="editNotificationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom bg-label-primary py-3">
                <div class="d-flex align-items-center">
                    <i class="ti ti-adjustments-alt fs-4 me-2 text-primary"></i>
                    <h5 class="modal-title fw-bold mb-0 text-heading" id="modalSettingTitle"><?php echo e(__('تخصيص مستلمي الإشعار')); ?></h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editSettingForm">
                <input type="hidden" id="edit_setting_id">
                <div class="modal-body p-4">
                    <!-- Target Roles -->
                    <div class="mb-3">
                        <label class="form-label fw-bold"><?php echo e(__('الأدوار المستلمة (Roles)')); ?></label>
                        <select id="modal_target_roles" class="select2 form-select" multiple="multiple" data-placeholder="<?php echo e(__('اختر الأدوار المصرح لها')); ?>">
                            <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($role->name); ?>"><?php echo e($role->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <small class="text-muted d-block mt-1"><?php echo e(__('إذا تركت فارغة، سيتم إرسال الإشعار لجميع المدراء (Owner و Admin).')); ?></small>
                    </div>

                    <!-- Target Specific Users -->
                    <div class="mb-3">
                        <label class="form-label fw-bold"><?php echo e(__('مستخدمون محددون (اختياري)')); ?></label>
                        <select id="modal_target_user_ids" class="select2 form-select" multiple="multiple" data-placeholder="<?php echo e(__('اختر مستخدمين بعينهم')); ?>">
                            <?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($u->id); ?>"><?php echo e($u->name); ?> (<?php echo e($u->email); ?>)</option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <small class="text-muted d-block mt-1"><?php echo e(__('يمكنك اختيار موظفين محددين لتوجيه الإشعار لهم مباشرة.')); ?></small>
                    </div>

                    <!-- Custom Emails -->
                    <div class="mb-3">
                        <label class="form-label fw-bold"><?php echo e(__('إيميلات إضافية مخصصة للبريد الخارجي')); ?></label>
                        <textarea id="modal_custom_emails" class="form-control" rows="2" placeholder="finance@safedest.com, management@safedest.com"></textarea>
                        <small class="text-muted d-block mt-1"><?php echo e(__('افصل بين الإيميلات بفاصلة (,).')); ?></small>
                    </div>

                    <!-- Priority -->
                    <div class="mb-2">
                        <label class="form-label fw-bold"><?php echo e(__('درجة الأهمية والتنبيه')); ?></label>
                        <select id="modal_priority" class="form-select">
                            <option value="normal"><?php echo e(__('عادي (Normal)')); ?></option>
                            <option value="high"><?php echo e(__('هام ومستعجل (High)')); ?></option>
                            <option value="urgent"><?php echo e(__('طارئ وحرج (Urgent)')); ?></option>
                            <option value="low"><?php echo e(__('منخفض (Low)')); ?></option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal"><?php echo e(__('إلغاء')); ?></button>
                    <button type="submit" class="btn btn-primary" id="btnSaveSetting">
                        <i class="ti ti-device-floppy me-1"></i> <?php echo e(__('حفظ التعديلات')); ?>

                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/admin/settings/notifications/index.blade.php ENDPATH**/ ?>