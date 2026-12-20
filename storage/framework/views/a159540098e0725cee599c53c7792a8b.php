<?php $__env->startSection('title', __('Backup Management')); ?>

<?php $__env->startSection('vendor-style'); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss', 'resources/assets/vendor/libs/select2/select2.scss', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('vendor-script'); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js', 'resources/assets/vendor/libs/select2/select2.js', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.js']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header border-bottom">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="card-title mb-1">
                                <i class="ti ti-server-cog me-2 fs-3 text-white bg-primary rounded p-1"></i>
                                <?php echo e(__('Settings')); ?> | <?php echo e(__('Backup Management')); ?>

                            </h5>
                            <p class="text-muted mb-0"><?php echo e(__('إدارة النسخ الاحتياطي لقاعدة البيانات والملفات مع الرفع السحابي والجدولة التلقائية')); ?></p>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createBackupModal">
                                <i class="ti ti-plus me-1"></i>
                                <?php echo e(__('Create Backup')); ?>

                            </button>
                            <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#cloudSettingsModal">
                                <i class="ti ti-cloud-computing me-1"></i>
                                <?php echo e(__('النسخ التلقائي والسحابي')); ?>

                            </button>
                            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#uploadRestoreModal">
                                <i class="ti ti-upload me-1"></i>
                                <?php echo e(__('Upload restore Backup')); ?>

                            </button>
                            <button type="button" class="btn btn-outline-info" id="refreshBackups">
                                <i class="ti ti-refresh me-1"></i>
                                <?php echo e(__('Refresh')); ?>

                            </button>
                            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#statisticsModal">
                                <i class="ti ti-chart-bar me-1"></i>
                                <?php echo e(__('Statistics')); ?>

                            </button>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="card-body border-bottom mt-3">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <div class="card bg-white border shadow-none">
                                <div class="card-body text-center p-3">
                                    <h3 class="card-title text-dark mb-1" id="totalBackups">0</h3>
                                    <p class="card-text text-muted mb-0"><?php echo e(__('Total Backups')); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-white border shadow-none">
                                <div class="card-body text-center p-3">
                                    <h3 class="card-title text-dark mb-1" id="totalSize">0 MB</h3>
                                    <p class="card-text text-muted mb-0"><?php echo e(__('Total Size')); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-white border shadow-none">
                                <div class="card-body text-center p-3">
                                    <h3 class="card-title text-dark mb-1" id="latestBackup">-</h3>
                                    <p class="card-text text-muted mb-0"><?php echo e(__('Latest Backup')); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-white border shadow-none">
                                <div class="card-body text-center p-3">
                                    <h3 class="card-title text-dark mb-1" id="autoBackupStatus">-</h3>
                                    <p class="card-text text-muted mb-0"><?php echo e(__('النسخ التلقائي')); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-datatable table-responsive">
                    <table id="backupsTable" class="datatables-backups table border-top">
                        <thead>
                            <tr>
                                <th><?php echo e(__('Backup Name')); ?></th>
                                <th><?php echo e(__('Type')); ?></th>
                                <th><?php echo e(__('Description')); ?></th>
                                <th><?php echo e(__('Size')); ?></th>
                                <th><?php echo e(__('Status')); ?></th>
                                <th><?php echo e(__('Created At')); ?></th>
                                <th class="text-center"><?php echo e(__('Actions')); ?></th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Backup Modal -->
    <div class="modal fade" id="createBackupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ti ti-plus me-1 text-primary"></i>
                        <?php echo e(__('Create New Backup')); ?>

                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="createBackupForm">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold"><?php echo e(__('Backup Type')); ?></label>
                                <select name="backup_type" class="form-select" required>
                                    <option value="database_only" selected><?php echo e(__('Database Only (قاعدة البيانات فقط)')); ?></option>
                                    <option value="full"><?php echo e(__('Full Backup (Database + Files) (شامل قاعدة البيانات والملفات)')); ?></option>
                                    <option value="files_only"><?php echo e(__('Files Only (ملفات التخزين فقط)')); ?></option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold"><?php echo e(__('Description (Optional)')); ?></label>
                                <input type="text" name="description" class="form-control"
                                    placeholder="<?php echo e(__('وصف أو ملاحظة حول النسخة')); ?>">
                            </div>

                            <!-- Destinations -->
                            <div class="col-12 mt-3">
                                <label class="form-label fw-bold"><?php echo e(__('وجهات حفظ وإرسال النسخة')); ?></label>
                                <div class="d-flex gap-4 flex-wrap border rounded p-3 bg-light">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="destinations[]" value="local" id="destLocal" checked>
                                        <label class="form-check-label" for="destLocal">
                                            <i class="ti ti-device-floppy text-primary me-1"></i>
                                            <?php echo e(__('Save locally on server')); ?>

                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="destinations[]" value="telegram" id="destTelegram">
                                        <label class="form-check-label" for="destTelegram">
                                            <i class="ti ti-brand-telegram text-info me-1"></i>
                                            <?php echo e(__('Instant send to Telegram')); ?>

                                            <span class="badge bg-label-info ms-1"><?php echo e(__('Up to 50MB')); ?></span>
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="destinations[]" value="email" id="destEmail">
                                        <label class="form-check-label" for="destEmail">
                                            <i class="ti ti-mail text-danger me-1"></i>
                                            <?php echo e(__('Instant send to Email')); ?>

                                            <span class="badge bg-label-danger ms-1"><?php echo e(__('Up to 20MB')); ?></span>
                                        </label>
                                    </div>
                                </div>
                                <div class="alert alert-warning py-2 px-3 mt-2 mb-0 d-flex align-items-center">
                                    <i class="ti ti-info-circle me-2 fs-5"></i>
                                    <small><strong><?php echo e(__('Size Notice:')); ?></strong> <?php echo e(__('Email accepts attachments up to 20MB and Telegram up to 50MB. For large backups (such as Full Backup), please save them locally and use direct download.')); ?></small>
                                </div>
                            </div>

                            <!-- Encryption -->
                            <div class="col-12">
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" id="is_encrypted" name="is_encrypted" value="1">
                                    <label class="form-check-label fw-bold" for="is_encrypted">
                                        <i class="ti ti-lock me-1"></i>
                                        <?php echo e(__('Encrypt Backup (AES-256)')); ?>

                                    </label>
                                </div>
                                <div class="mt-2" id="passwordInputContainer" style="display: none;">
                                    <input type="password" name="password" class="form-control" placeholder="<?php echo e(__('Enter encryption password (optional - a secure password will be generated automatically)')); ?>">
                                    <small class="text-muted"><?php echo e(__('If left empty, the system will automatically generate and store an encrypted complex password.')); ?></small>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-info mt-3 mb-0">
                            <i class="ti ti-info-circle me-2"></i>
                            <strong><?php echo e(__('Note:')); ?></strong>
                            <?php echo e(__('The backup creation process may take several minutes depending on the data size.')); ?>

                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php echo e(__('Cancel')); ?></button>
                        <button type="submit" class="btn btn-primary">
                            <i class="ti ti-device-floppy me-1"></i>
                            <?php echo e(__('Create Backup')); ?>

                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Real-time Live Progress Modal -->
    <div class="modal fade" id="backupProgressModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow-lg border-0">
                <div class="modal-header bg-label-primary py-3">
                    <h5 class="modal-title d-flex align-items-center mb-0">
                        <i class="ti ti-loader ti-spin text-primary me-2 fs-4" id="backupProgressSpinner"></i>
                        <span id="backupProgressModalHeader"><?php echo e(__('جاري إنشاء النسخة الاحتياطية في الخلفية')); ?></span>
                    </h5>
                </div>
                <div class="modal-body p-4 text-center">
                    <!-- Progress Running Body -->
                    <div id="backupProgressRunningBody">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold text-dark fs-6" id="backupProgressTitle"><?php echo e(__('Initializing and starting process...')); ?></span>
                            <span class="badge bg-primary fs-6" id="backupProgressPercent">2%</span>
                        </div>

                        <div class="progress mb-3" style="height: 16px; border-radius: 8px;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                                 id="backupProgressBar"
                                 role="progressbar"
                                 style="width: 2%"
                                 aria-valuenow="2"
                                 aria-valuemin="0"
                                 aria-valuemax="100"></div>
                        </div>

                        <p class="text-muted small mb-3" id="backupProgressDetails"><?php echo e(__('Please wait, the archive and data are being processed in the background without interruption...')); ?></p>

                        <div class="d-flex justify-content-center align-items-center gap-3 text-muted small">
                            <span class="badge bg-label-secondary py-2 px-3 rounded-pill">
                                <i class="ti ti-clock me-1"></i><?php echo e(__('الوقت المنقضي:')); ?> <strong id="backupElapsedTime">00:00</strong>
                            </span>
                        </div>
                    </div>

                    <!-- Success State -->
                    <div id="backupProgressSuccessBody" style="display: none;" class="py-2">
                        <div class="mb-3">
                            <span class="badge bg-label-success p-3 rounded-circle">
                                <i class="ti ti-check fs-1 text-success"></i>
                            </span>
                        </div>
                        <h5 class="text-success fw-bold mb-2"><?php echo e(__('تم إنشاء النسخة الاحتياطية بنجاح!')); ?></h5>
                        <p class="text-muted mb-3" id="backupSuccessSummary"></p>
                        <button type="button" class="btn btn-success px-4" data-bs-dismiss="modal">
                            <i class="ti ti-check me-1"></i> <?php echo e(__('تم، إغلاق')); ?>

                        </button>
                    </div>

                    <!-- Error State -->
                    <div id="backupProgressErrorBody" style="display: none;" class="py-2">
                        <div class="mb-3">
                            <span class="badge bg-label-danger p-3 rounded-circle">
                                <i class="ti ti-alert-triangle fs-1 text-danger"></i>
                            </span>
                        </div>
                        <h5 class="text-danger fw-bold mb-2"><?php echo e(__('فشل إنشاء النسخة الاحتياطية')); ?></h5>
                        <p class="text-danger small mb-3" id="backupErrorMessage"></p>
                        <button type="button" class="btn btn-label-secondary px-4" data-bs-dismiss="modal">
                            <?php echo e(__('إغلاق')); ?>

                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cloud & Automated Backup Settings Modal -->
    <div class="modal fade" id="cloudSettingsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ti ti-cloud-computing text-warning me-1"></i>
                        <?php echo e(__('إعدادات النسخ الاحتياطي التلقائي والسحابي')); ?>

                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="cloudBackupSettingsForm">
                    <div class="modal-body">
                        <!-- Nav Tabs -->
                        <ul class="nav nav-tabs nav-fill mb-3" role="tablist">
                            <li class="nav-item">
                                <button type="button" class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-auto-schedule">
                                    <i class="ti ti-calendar-time me-1"></i>
                                    <?php echo e(__('Auto Schedule')); ?>

                                </button>
                            </li>
                            <li class="nav-item">
                                <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-telegram">
                                    <i class="ti ti-brand-telegram me-1"></i>
                                    <?php echo e(__('Telegram')); ?>

                                </button>
                            </li>
                            <li class="nav-item">
                                <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-email">
                                    <i class="ti ti-mail me-1"></i>
                                    <?php echo e(__('Email')); ?>

                                </button>
                            </li>
                        </ul>

                        <div class="tab-content pt-2">
                            <!-- Tab 1: Auto Schedule -->
                            <div class="tab-pane fade show active" id="tab-auto-schedule" role="tabpanel">
                                <div class="form-check form-switch mb-3 p-2 bg-label-warning rounded">
                                    <input class="form-check-input ms-0 me-2" type="checkbox" id="cfg_backup_auto_enabled" name="backup_auto_enabled" value="1">
                                    <label class="form-check-label fw-bold text-dark" for="cfg_backup_auto_enabled">
                                        <?php echo e(__('Enable Scheduled Auto Backup (Cron Scheduler)')); ?>

                                    </label>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label"><?php echo e(__('Backup Frequency')); ?></label>
                                        <select class="form-select" name="backup_schedule_frequency" id="cfg_backup_schedule_frequency">
                                            <option value="daily"><?php echo e(__('Daily')); ?></option>
                                            <option value="weekly"><?php echo e(__('Weekly')); ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label"><?php echo e(__('Daily Execution Time')); ?></label>
                                        <input type="time" class="form-control" name="backup_schedule_time" id="cfg_backup_schedule_time" value="02:00">
                                        <small class="text-muted"><?php echo e(__('Time in server timezone (preferably during low-activity hours such as 02:00 AM)')); ?></small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label"><?php echo e(__('Maximum Backups to Retain on Server (Retention)')); ?></label>
                                        <input type="number" class="form-control" name="backup_max_retention_count" id="cfg_backup_max_retention_count" min="1" max="100" value="15">
                                        <small class="text-muted"><?php echo e(__('The system automatically deletes and rotates excess old backups to save space.')); ?></small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label"><?php echo e(__('Auto-Send Destinations')); ?></label>
                                        <input type="text" class="form-control" name="backup_auto_destinations" id="cfg_backup_auto_destinations" value="local,telegram" placeholder="local,telegram,email">
                                        <small class="text-muted"><?php echo e(__('Comma-separated values:')); ?> <code>local</code>, <code>telegram</code>, <code>email</code></small>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check form-switch mt-2">
                                            <input class="form-check-input" type="checkbox" id="cfg_backup_auto_encrypt" name="backup_auto_encrypt" value="1">
                                            <label class="form-check-label" for="cfg_backup_auto_encrypt">
                                                <?php echo e(__('Automatically Encrypt Scheduled Backups (AES-256)')); ?>

                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="alert alert-info py-2 px-3 mt-2 mb-0 d-flex align-items-center">
                                            <i class="ti ti-rotate-clockwise me-2 fs-5"></i>
                                            <small><strong><?php echo e(__('Periodic Backup Policy:')); ?></strong> <?php echo e(__('In auto-scheduling, the backup is uploaded to the cloud and immediately cleared from the server to save space, with an instant notification sent to admins with the result (whether succeeded or failed).')); ?></small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tab 2: Telegram -->
                            <div class="tab-pane fade" id="tab-telegram" role="tabpanel">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="cfg_telegram_backup_enabled" name="telegram_backup_enabled" value="1">
                                    <label class="form-check-label fw-bold" for="cfg_telegram_backup_enabled">
                                        <?php echo e(__('Enable Telegram Cloud Destination')); ?>

                                        <span class="badge bg-label-info ms-1"><?php echo e(__('Up to 50MB')); ?></span>
                                    </label>
                                </div>

                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label fw-bold"><?php echo e(__('Telegram Bot Token')); ?></label>
                                        <input type="text" class="form-control" name="backup_telegram_bot_token" id="cfg_backup_telegram_bot_token" placeholder="<?php echo e(__('Example: 123456789:ABCdefGhIJKlmNoPQRstuvWXyz')); ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-bold"><?php echo e(__('Telegram Chat / Channel ID')); ?></label>
                                        <input type="text" class="form-control" name="backup_telegram_chat_id" id="cfg_backup_telegram_chat_id" placeholder="<?php echo e(__('Example: 123456789 or for channel -100123456789')); ?>">
                                    </div>
                                    <div class="col-12">
                                        <button type="button" class="btn btn-outline-info" id="btnTestTelegram">
                                            <i class="ti ti-brand-telegram me-1"></i>
                                            <?php echo e(__('Test Telegram Bot Connection')); ?>

                                        </button>
                                    </div>
                                </div>

                                <div class="alert alert-warning py-2 px-3 mt-3 mb-2 d-flex align-items-center">
                                    <i class="ti ti-alert-circle me-2 fs-5"></i>
                                    <small><strong><?php echo e(__('Size Limit:')); ?></strong> <?php echo e(__('Telegram bot only accepts files up to 50MB. If the backup exceeds 50MB, it is saved on the server and a text notification is sent to the chat.')); ?></small>
                                </div>

                                <div class="alert alert-info mt-2 mb-0">
                                    <h6 class="alert-heading fw-bold mb-1"><i class="ti ti-help me-1"></i> <?php echo e(__('How to setup:')); ?></h6>
                                    <ol class="ps-3 mb-0">
                                        <li><?php echo __('Talk to :bot in Telegram, create a new bot via :cmd, and copy the Token.', ['bot' => '<code>@BotFather</code>', 'cmd' => '<code>/newbot</code>']); ?></li>
                                        <li><?php echo __('Send a message to the bot, then get your Chat ID via :bot or add the bot to a group and grant it permission to send messages.', ['bot' => '<code>@userinfobot</code>']); ?></li>
                                    </ol>
                                </div>
                            </div>

                            <!-- Tab 3: Email -->
                            <div class="tab-pane fade" id="tab-email" role="tabpanel">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="cfg_email_backup_enabled" name="email_backup_enabled" value="1">
                                    <label class="form-check-label fw-bold" for="cfg_email_backup_enabled">
                                        <?php echo e(__('Enable Email Destination')); ?>

                                        <span class="badge bg-label-danger ms-1"><?php echo e(__('Up to 20MB')); ?></span>
                                    </label>
                                </div>

                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label fw-bold"><?php echo e(__('Recipient Email(s)')); ?></label>
                                        <input type="text" class="form-control" name="backup_email_recipient" id="cfg_backup_email_recipient" placeholder="admin@safedest.com, backup@safedest.com">
                                        <small class="text-muted"><?php echo e(__('You can enter multiple emails separated by commas.')); ?></small>
                                    </div>
                                    <div class="col-12">
                                        <button type="button" class="btn btn-outline-danger" id="btnTestEmail">
                                            <i class="ti ti-mail-fast me-1"></i>
                                            <?php echo e(__('Send Test Email')); ?>

                                        </button>
                                    </div>
                                </div>

                                <div class="alert alert-warning py-2 px-3 mt-3 mb-2 d-flex align-items-center">
                                    <i class="ti ti-alert-triangle me-2 fs-5"></i>
                                    <small><strong><?php echo e(__('Size Limit:')); ?></strong> <?php echo e(__('Mail servers reject attachments larger than 20MB. If the backup exceeds this size, a detailed notification is sent without the attachment while saving the backup in the dashboard.')); ?></small>
                                </div>

                                <div class="alert alert-secondary mt-2 mb-0">
                                    <i class="ti ti-info-circle me-1"></i>
                                    <?php echo e(__('The approved system SMTP server settings are used to automatically send backups and ZIP attachments.')); ?>

                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php echo e(__('Close')); ?></button>
                        <button type="submit" class="btn btn-warning">
                            <i class="ti ti-check me-1"></i>
                            <?php echo e(__('Save Settings')); ?>

                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Restore Backup Modal -->
    <div class="modal fade" id="restoreBackupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ti ti-restore text-warning me-1"></i>
                        <?php echo e(__('Restore Backup')); ?>

                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="restoreBackupForm">
                    <div class="modal-body">
                        <input type="hidden" name="backup_name" id="restoreBackupName">

                        <div class="alert alert-warning">
                            <i class="ti ti-alert-triangle me-2"></i>
                            <strong><?php echo e(__('Warning:')); ?></strong>
                            <?php echo e(__('The restore process will replace current data. The system automatically creates a safety rollback backup before restoring.')); ?>

                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label"><?php echo e(__('Restore Type')); ?></label>
                                <select name="restore_type" class="form-select" required>
                                    <option value="database_only" selected><?php echo e(__('Database Only')); ?></option>
                                    <option value="full"><?php echo e(__('Full Restore (Database + Files)')); ?></option>
                                    <option value="files_only"><?php echo e(__('Files Only')); ?></option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label"><?php echo e(__('Decryption Password (if backup is encrypted)')); ?></label>
                                <input type="password" name="password" class="form-control" placeholder="<?php echo e(__('Leave blank if backup is unencrypted or stored in system')); ?>">
                            </div>
                        </div>

                        <div class="form-check mt-3">
                            <input class="form-check-input" type="checkbox" id="confirmRestore" required>
                            <label class="form-check-label text-danger fw-bold" for="confirmRestore">
                                <?php echo e(__('I confirm that I understand this process will replace current data')); ?>

                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php echo e(__('Cancel')); ?></button>
                        <button type="submit" class="btn btn-warning">
                            <i class="ti ti-restore me-1"></i>
                            <?php echo e(__('Restore Backup')); ?>

                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Statistics Modal -->
    <div class="modal fade" id="statisticsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo e(__('Backup Statistics')); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="statisticsContent">
                        <div class="text-center">
                            <div class="spinner-border" role="status">
                                <span class="visually-hidden"><?php echo e(__('Loading...')); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Restore Backups From Uploaded File Modal -->
    <div class="modal fade" id="uploadRestoreModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ti ti-upload text-success me-1"></i>
                        <?php echo e(__('Restore Backup from Uploaded File')); ?>

                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="uploadRestoreForm" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(__('Backup File (ZIP)')); ?></label>
                            <input type="file" class="form-control" name="backup_file" accept=".zip" required>
                            <small class="text-muted"><?php echo e(__('Maximum size: 1 GB')); ?></small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(__('Backup Password (إذا كانت مشفرة)')); ?></label>
                            <input type="password" class="form-control" name="backup_password" placeholder="<?php echo e(__('Password if any')); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(__('Restore Type')); ?></label>
                            <select class="form-select" name="restore_type" required>
                                <option value="database_only" selected><?php echo e(__('Database Only')); ?></option>
                                <option value="full"><?php echo e(__('Full Restore')); ?></option>
                                <option value="files_only"><?php echo e(__('Files Only')); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo e(__('Cancel')); ?></button>
                        <button type="submit" class="btn btn-primary"><?php echo e(__('Restore Backup')); ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/js/admin/settings/backup.js', 'resources/js/ajax.js']); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/admin/settings/backup/index.blade.php ENDPATH**/ ?>