<?php $__env->startSection('title', __('Investment Wallet - :name', ['name' => $user->name])); ?>

<?php $__env->startSection('vendor-style'); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('vendor-script'); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/moment/moment.js', 'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.js']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
    <script>
        const investorId = <?php echo e($user->id); ?>;
        const transactionsDataUrl = '<?php echo route('admin.investors.invest-wallet.getTransactions', ['userId' => $user->id, 'from_date' => request('from_date'), 'to_date' => request('to_date')]); ?>';
        const addTransactionUrl = '<?php echo e(route('admin.investors.invest-wallet.addTransaction')); ?>';
        const convertTransactionUrl = '<?php echo e(url('admin/investors/invest-wallet/transaction/convert')); ?>';
        const cancelInvestmentUrl = '<?php echo e(url('admin/investors/invest-wallet/transaction/cancel-investment')); ?>';
        const isOsama = <?php echo e(auth()->user()->email === 'osama.samomy@gmail.com' ? 'true' : 'false'); ?>;
    </script>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/js/admin/investor-wallets.js']); ?>
    <?php
        $investWalletTranslations = [
            'checkedSummaryNote' => __('Checked :checked funded task(s) and excluded :skipped cancelled/unlinked task(s) whose full funding amount was already refunded.'),
            'noFundingConflicts' => __('No funding conflicts found.'),
            'foundConflictsCount' => __('Found :count conflict(s).'),
            'conflictNumber' => __('Conflict #:num'),
            'taskNumber' => __('Task #:id'),
            'operationNumber' => __('Transaction #:id'),
            'unlinkTask' => __('Unlink Task'),
            'createFunding' => __('Create Funding'),
            'deleteTransaction' => __('Delete Transaction'),
            'linkTask' => __('Link Task'),
            'errorPrefix' => __('An error occurred:'),
            'connectionError' => __('Connection error occurred.'),
            'errorWord' => __('Error:'),
            'loading' => __('Loading...'),
            'sar' => __('SAR'),
            'noPendingSettlementTasks' => __('No pending tasks for settlement'),
            'selectAtLeastOneTask' => __('Please select at least one task'),
            'enterValidAmount' => __('Please enter a valid amount'),
            'settlementSuccess' => __('Settlement completed successfully'),
            'settlementError' => __('An error occurred during settlement'),
            'errorOccurred' => __('An error occurred'),
            'confirmDebitBtn' => __('Confirm Amount Debit'),
            'saveTransactionBtn' => __('Save Transaction'),
            'confirmCapitalWithdrawalText' => __('Are you sure you want to approve the capital withdrawal request of :amount SAR? The request will be recorded directly in the Payout Requests screen for banking authorization and transfer.'),
            'investorExtraNotesPlaceholder' => __('Additional notes for the investor (optional)...'),
            'approveError' => __('An error occurred while approving'),
            'rejectionReasonRequiredPlaceholder' => __('Rejection reason (required)...'),
            'rejectionReasonRequired' => __('Rejection reason is required!'),
            'rejectError' => __('An error occurred while rejecting'),
        ];
    ?>
    <script>
        const INVEST_T = <?php echo json_encode($investWalletTranslations, 15, 512) ?>;
        // ===== الدوال التي تُستدعى من onclick في HTML - يجب أن تكون عالمية =====

        window.checkFunding = function() {
            $('#fundingCheckModal').modal('show');
            $('#fundingCheckLoading').removeClass('d-none');
            $('#fundingCheckResults').addClass('d-none').html('');
            $.ajax({
                url: baseUrl + 'admin/investors/<?php echo e($user->id); ?>/invest-wallet/check-funding',
                type: 'GET',
                success: function(response) {
                    $('#fundingCheckLoading').addClass('d-none');
                    $('#fundingCheckResults').removeClass('d-none');
                    if (response.status === 1) {
                        let html = '';
                        if (response.anomalies.length === 0) {
                            let skippedNote = '';
                            if (response.summary && response.summary.refunded_unlinked_skipped > 0) {
                                skippedNote = '<div class="small text-muted mt-1">' + INVEST_T.checkedSummaryNote
                                    .replace(':checked', response.summary.funded_tasks_checked)
                                    .replace(':skipped', response.summary.refunded_unlinked_skipped) + '</div>';
                            }
                            html = '<div class="alert alert-success mb-0"><i class="ti ti-circle-check me-2"></i>' + INVEST_T.noFundingConflicts + skippedNote + '</div>';
                        } else {
                            html = '<div class="alert alert-danger"><i class="ti ti-alert-triangle me-2"></i>' + INVEST_T.foundConflictsCount.replace(':count', response.anomalies.length) + '</div><div class="list-group">';
                            response.anomalies.forEach(function(anomaly, index) {
                                html += '<div class="list-group-item border-start border-4 border-danger mb-2 rounded">';
                                html += '<div class="d-flex w-100 justify-content-between mb-2"><h6 class="mb-0 text-danger fw-bold">' + INVEST_T.conflictNumber.replace(':num', index + 1) + '</h6>';
                                html += anomaly.type === 'task_without_transaction'
                                    ? '<span class="badge bg-label-warning">' + INVEST_T.taskNumber.replace(':id', anomaly.task_id) + '</span>'
                                    : '<span class="badge bg-label-info">' + INVEST_T.operationNumber.replace(':id', anomaly.transaction_id) + '</span>';
                                html += '</div><p class="mb-3">' + anomaly.message + '</p><div class="d-flex gap-2">';
                                if (anomaly.type === 'task_without_transaction') {
                                    html += '<button class="btn btn-sm btn-outline-danger" onclick="fixAnomaly(\'' + anomaly.type + '\',\'unlink_task\',' + anomaly.task_id + ',null)"><i class="ti ti-unlink me-1"></i>' + INVEST_T.unlinkTask + '</button>';
                                    html += '<button class="btn btn-sm btn-primary" onclick="fixAnomaly(\'' + anomaly.type + '\',\'create_funding\',' + anomaly.task_id + ',null)"><i class="ti ti-plus me-1"></i>' + INVEST_T.createFunding + '</button>';
                                } else if (anomaly.type === 'transaction_without_task') {
                                    html += '<button class="btn btn-sm btn-outline-danger" onclick="fixAnomaly(\'' + anomaly.type + '\',\'delete_transaction\',' + anomaly.task_id + ',' + anomaly.transaction_id + ')"><i class="ti ti-trash me-1"></i>' + INVEST_T.deleteTransaction + '</button>';
                                    html += '<button class="btn btn-sm btn-primary" onclick="fixAnomaly(\'' + anomaly.type + '\',\'link_task\',' + anomaly.task_id + ',' + anomaly.transaction_id + ')"><i class="ti ti-link me-1"></i>' + INVEST_T.linkTask + '</button>';
                                }
                                html += '</div></div>';
                            });
                            html += '</div>';
                        }
                        $('#fundingCheckResults').html(html);
                    } else {
                        $('#fundingCheckResults').html('<div class="alert alert-danger">' + INVEST_T.errorPrefix + ' ' + response.error + '</div>');
                    }
                },
                error: function() {
                    $('#fundingCheckLoading').addClass('d-none');
                    $('#fundingCheckResults').removeClass('d-none').html('<div class="alert alert-danger">' + INVEST_T.connectionError + '</div>');
                }
            });
        };

        window.fixAnomaly = function(anomalyType, fixAction, taskId, transactionId) {
            if (!confirm('<?php echo e(__('Are you sure?')); ?>')) return;
            $('#fundingCheckLoading').removeClass('d-none');
            $('#fundingCheckResults').addClass('d-none');
            $.ajax({
                url: baseUrl + 'admin/investors/<?php echo e($user->id); ?>/invest-wallet/fix-funding',
                type: 'POST',
                data: { _token: $('meta[name="csrf-token"]').attr('content'), anomaly_type: anomalyType, fix_action: fixAction, task_id: taskId, transaction_id: transactionId },
                success: function(response) {
                    if (response.status === 1) { alert(response.success); window.checkFunding(); }
                    else { alert(INVEST_T.errorWord + ' ' + response.error); $('#fundingCheckLoading').addClass('d-none'); $('#fundingCheckResults').removeClass('d-none'); }
                },
                error: function() { alert('<?php echo e(__('Connection error occurred.')); ?>'); $('#fundingCheckLoading').addClass('d-none'); $('#fundingCheckResults').removeClass('d-none'); }
            });
        };

        window.openManualSettlementModal = function() {
            $('#manualSettlementAmount').val('');
            $('#manualSettlementNote').val('');
            $('#unsettledTasksTableBody').html('<tr><td colspan="5" class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary" role="status"></div> ' + INVEST_T.loading + '</td></tr>');
            $('#manualSettlementTotal').text('0.00 ' + INVEST_T.sar);
            $('#manualSettlementError').addClass('d-none');
            $('#submitManualSettlementBtn').prop('disabled', true);
            $('#selectAllUnsettledTasks').prop('checked', false);
            $('#manualSettlementModal').modal('show');
            $.ajax({
                url: baseUrl + 'admin/investors/<?php echo e($user->id); ?>/invest-wallet/unsettled-tasks',
                type: 'GET',
                success: function(response) {
                    if (response.status === 1) {
                        let html = '';
                        if (response.data.length === 0) {
                            html = '<tr><td colspan="5" class="text-center py-3 text-muted">' + INVEST_T.noPendingSettlementTasks + '</td></tr>';
                        } else {
                            response.data.forEach(function(task) {
                                html += '<tr><td><input class="form-check-input task-checkbox" type="checkbox" value="' + task.id + '" data-price="' + task.total_price + '"></td>';
                                html += '<td>#' + task.id + '</td><td>' + task.customer_name + '</td><td>' + task.created_at + '</td>';
                                html += '<td class="fw-bold">' + parseFloat(task.total_price).toFixed(2) + '</td></tr>';
                            });
                        }
                        $('#unsettledTasksTableBody').html(html);
                        bindSettlementEvents();
                    } else {
                        $('#unsettledTasksTableBody').html('<tr><td colspan="5" class="text-center text-danger py-3">' + INVEST_T.errorPrefix + ' ' + response.error + '</td></tr>');
                    }
                },
                error: function() {
                    $('#unsettledTasksTableBody').html('<tr><td colspan="5" class="text-center text-danger py-3">' + INVEST_T.connectionError + '</td></tr>');
                }
            });
        };

        // ===== دوال داخلية + event listeners =====
        function validateManualSettlement() {
            let total = 0;
            $('.task-checkbox:checked').each(function() { total += parseFloat($(this).data('price')); });
            $('#manualSettlementTotal').text(total.toFixed(2) + ' ' + INVEST_T.sar);
            let entered = parseFloat($('#manualSettlementAmount').val()) || 0;
            if (entered > 0 && Math.abs(total - entered) < 0.01) {
                $('#submitManualSettlementBtn').prop('disabled', false);
                $('#manualSettlementError').addClass('d-none');
            } else {
                $('#submitManualSettlementBtn').prop('disabled', true);
                entered > 0 ? $('#manualSettlementError').removeClass('d-none') : $('#manualSettlementError').addClass('d-none');
            }
        }

        function bindSettlementEvents() {
            $(document).off('change keyup', '.task-checkbox, #manualSettlementAmount')
                       .on('change keyup',  '.task-checkbox, #manualSettlementAmount', validateManualSettlement);
            $('#selectAllUnsettledTasks').off('change').on('change', function() {
                $('.task-checkbox').prop('checked', this.checked);
                validateManualSettlement();
            });
        }

        window.addEventListener('load', function () {
            $(document).on('click', '#submitManualSettlementBtn', function() {
                let selectedTasks = [];
                $('.task-checkbox:checked').each(function() { selectedTasks.push($(this).val()); });
                if (selectedTasks.length === 0) { toastr.warning(INVEST_T.selectAtLeastOneTask); return; }
                let amount = parseFloat($('#manualSettlementAmount').val()) || 0;
                if (amount <= 0) { toastr.warning(INVEST_T.enterValidAmount); return; }
                let adminNote = $('#manualSettlementNote').val();
                let btn = $(this);
                btn.prop('disabled', true);
                btn.find('.spinner-border').removeClass('d-none');
                $.ajax({
                    url: baseUrl + 'admin/investors/<?php echo e($user->id); ?>/invest-wallet/manual-settlement',
                    type: 'POST', dataType: 'json',
                    data: { _token: $('meta[name="csrf-token"]').attr('content'), amount: amount, task_ids: selectedTasks, admin_note: adminNote },
                    success: function(response) {
                        btn.find('.spinner-border').addClass('d-none');
                        if (response.status === 1) {
                            $('#manualSettlementModal').modal('hide');
                            toastr.options = { closeButton: true, progressBar: true, timeOut: 4000, positionClass: 'toast-top-center', preventDuplicates: true };
                            toastr.success(response.success || INVEST_T.settlementSuccess);
                            setTimeout(() => { window.location.reload(); }, 1800);
                        } else {
                            btn.prop('disabled', false); validateManualSettlement();
                            toastr.options = { closeButton: true, progressBar: true, timeOut: 7000, positionClass: 'toast-top-center', preventDuplicates: true };
                            toastr.error(response.error || INVEST_T.settlementError);
                        }
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false); btn.find('.spinner-border').addClass('d-none'); validateManualSettlement();
                        let errMsg = xhr.responseJSON ? (xhr.responseJSON.message || xhr.responseJSON.error || INVEST_T.errorOccurred) : INVEST_T.connectionError;
                        toastr.options = { closeButton: true, progressBar: true, timeOut: 7000, positionClass: 'toast-top-center', preventDuplicates: true };
                        toastr.error(errMsg);
                    }
                });
            });

            // Toggle Credit / Debit in Transaction Modal
            $('input[name="type"]').on('change', function() {
                if ($(this).val() === 'debit') {
                    $('#creditAlert').addClass('d-none');
                    $('#debitAlert').removeClass('d-none');
                    $('#adminPasswordGroup').removeClass('d-none');
                    $('#admin_password').prop('required', true);
                    $('#modalSubmitBtn').removeClass('btn-primary').addClass('btn-danger').text(INVEST_T.confirmDebitBtn);
                } else {
                    $('#creditAlert').removeClass('d-none');
                    $('#debitAlert').addClass('d-none');
                    $('#adminPasswordGroup').addClass('d-none');
                    $('#admin_password').prop('required', false).val('');
                    $('#modalSubmitBtn').removeClass('btn-danger').addClass('btn-primary').text(INVEST_T.saveTransactionBtn);
                }
            });

            // Capital Withdrawal Actions
            window.approveCapitalWithdrawal = function(id, amount) {
                Swal.fire({
                    title: '<?php echo e(__('Approve and send request to Payout')); ?>',
                    text: INVEST_T.confirmCapitalWithdrawalText.replace(':amount', amount),
                    icon: 'question',
                    input: 'textarea',
                    inputPlaceholder: INVEST_T.investorExtraNotesPlaceholder,
                    showCancelButton: true,
                    confirmButtonText: '<?php echo e(__('Yes, approve and send to Payout')); ?>',
                    cancelButtonText: '<?php echo e(__('Cancel')); ?>',
                    customClass: {
                        confirmButton: 'btn btn-primary me-2',
                        cancelButton: 'btn btn-label-secondary'
                    },
                    buttonsStyling: false,
                    showLoaderOnConfirm: true,
                    preConfirm: (notes) => {
                        return $.ajax({
                            url: baseUrl + 'admin/investors/invest-wallet/withdraw-request/approve/' + id,
                            type: 'POST',
                            data: {
                                _token: $('meta[name="csrf-token"]').attr('content'),
                                admin_notes: notes
                            }
                        }).then(response => {
                            if (response.status !== 1) {
                                throw new Error(response.error || INVEST_T.approveError);
                            }
                            return response;
                        }).catch(error => {
                            Swal.showValidationMessage(error.message || INVEST_T.connectionError);
                        });
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            icon: 'success',
                            title: '<?php echo e(__('Approved Successfully!')); ?>',
                            text: result.value.success,
                            showCancelButton: true,
                            confirmButtonText: '<?php echo e(__('Go to Payout Requests Screen')); ?>',
                            cancelButtonText: '<?php echo e(__('Stay here')); ?>',
                            customClass: { confirmButton: 'btn btn-primary me-2', cancelButton: 'btn btn-label-secondary' },
                            buttonsStyling: false
                        }).then((r) => {
                            if (r.isConfirmed && result.value.redirect_url) {
                                window.location.href = result.value.redirect_url;
                            } else {
                                location.reload();
                            }
                        });
                    }
                });
            };

            window.rejectCapitalWithdrawal = function(id) {
                Swal.fire({
                    title: '<?php echo e(__('Reject Capital Withdrawal Request')); ?>',
                    text: '<?php echo e(__('Please enter rejection reason to be sent to investor:')); ?>',
                    icon: 'warning',
                    input: 'textarea',
                    inputPlaceholder: INVEST_T.rejectionReasonRequiredPlaceholder,
                    inputValidator: (value) => {
                        if (!value || !value.trim()) {
                            return INVEST_T.rejectionReasonRequired;
                        }
                    },
                    showCancelButton: true,
                    confirmButtonText: '<?php echo e(__('Confirm Rejection')); ?>',
                    cancelButtonText: '<?php echo e(__('Cancel')); ?>',
                    customClass: {
                        confirmButton: 'btn btn-danger me-2',
                        cancelButton: 'btn btn-label-secondary'
                    },
                    buttonsStyling: false,
                    showLoaderOnConfirm: true,
                    preConfirm: (notes) => {
                        return $.ajax({
                            url: baseUrl + 'admin/investors/invest-wallet/withdraw-request/reject/' + id,
                            type: 'POST',
                            data: {
                                _token: $('meta[name="csrf-token"]').attr('content'),
                                admin_notes: notes
                            }
                        }).then(response => {
                            if (response.status !== 1) {
                                throw new Error(response.error || INVEST_T.rejectError);
                            }
                            return response;
                        }).catch(error => {
                            Swal.showValidationMessage(error.message || INVEST_T.connectionError);
                        });
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            icon: 'success',
                            title: '<?php echo e(__('Rejected!')); ?>',
                            text: result.value.success,
                            customClass: { confirmButton: 'btn btn-success' }
                        }).then(() => location.reload());
                    }
                });
            };

            window.executeCapitalWithdrawal = function(id, amount) {
                window.approveCapitalWithdrawal(id, amount);
            };
        }); // end window.load
    </script>
<?php $__env->stopSection(); ?>


<?php $__env->startSection('content'); ?>
    <!-- User Info -->
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card bg-primary text-white border-0 shadow-sm">
                <div class="card-body d-flex align-items-center">
                    <div class="avatar avatar-xl me-4 shadow-lg border border-2 border-white rounded-circle bg-white p-1">
                        <span class="avatar-initial rounded-circle bg-label-primary">
                            <i class="ti ti-user ti-lg"></i>
                        </span>
                    </div>
                    <div>
                        <h4 id="investorName" class="mb-1 text-white fw-bold"><?php echo e($user->name); ?></h4>
                        <p class="mb-0 opacity-75"><?php echo e($user->email); ?></p>
                        <span class="badge bg-white text-primary mt-2"><?php echo e(__('Investor #:id', ['id' => $user->id])); ?></span>
                    </div>
                    <div class="ms-auto d-none d-md-block">
                        <a href="<?php echo e(route('admin.investors.index')); ?>" class="btn btn-outline-white btn-sm">
                            <i class="ti ti-arrow-right me-1"></i> <?php echo e(__('Back to Investors List')); ?>

                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <?php if(isset($dueDisbursementRequests) && $dueDisbursementRequests->isNotEmpty()): ?>
        <?php $__currentLoopData = $dueDisbursementRequests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dueReq): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="alert alert-danger d-flex align-items-center mb-4 shadow-sm border-start border-4 border-danger" role="alert">
            <span class="alert-icon text-danger me-3 fs-3">
                <i class="ti ti-bell-ringing"></i>
            </span>
            <div class="flex-grow-1">
                <h5 class="alert-heading fw-bold mb-1 text-danger">
                    <i class="ti ti-alert-circle me-1"></i><?php echo e(__('Alert: Capital Return Disbursement is Due!')); ?>

                </h5>
                <p class="mb-0">
                    <?php echo e(__('There is a capital withdrawal request of :amount SAR for investor :name, scheduled for disbursement on :date (the 3-month period has ended).', [
                        'amount' => number_format($dueReq->amount, 2),
                        'name'   => $user->name,
                        'date'   => $dueReq->scheduled_disbursement_date->format('Y-m-d')
                    ])); ?>

                </p>
            </div>
            <?php if($dueReq->payout): ?>
                <a href="<?php echo e(route('investors.payout-requests.index')); ?>?search=<?php echo e($dueReq->payout->reference_id); ?>" class="btn btn-danger btn-sm shadow ms-3 px-3 py-2">
                    <i class="ti ti-send me-1"></i><?php echo e(__('متابعة بالـ Payout')); ?>

                </a>
            <?php else: ?>
                <button type="button" class="btn btn-danger btn-sm shadow ms-3 px-3 py-2" onclick="approveCapitalWithdrawal(<?php echo e($dueReq->id); ?>, '<?php echo e(number_format($dueReq->amount, 2)); ?>')">
                    <i class="ti ti-check me-1"></i><?php echo e(__('تحويل إلى Payout للصرف')); ?>

                </button>
            <?php endif; ?>
        </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php endif; ?>

    <?php if(isset($pendingDisbursementRequests) && $pendingDisbursementRequests->isNotEmpty()): ?>
        <?php $__currentLoopData = $pendingDisbursementRequests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pendReq): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="alert alert-warning d-flex align-items-center mb-4 shadow-sm border-start border-4 border-warning" role="alert">
            <span class="alert-icon text-warning me-3 fs-3">
                <i class="ti ti-calendar-time"></i>
            </span>
            <div class="flex-grow-1">
                <h6 class="alert-heading fw-bold mb-1 text-warning">
                    <i class="ti ti-clock me-1"></i><?php echo e(__('Approved Capital Withdrawal Request (Scheduled for Disbursement):')); ?>

                </h6>
                <p class="mb-0 small">
                    <?php echo e(__('Capital withdrawal request #:id of :amount SAR has been approved. Scheduled disbursement date: :date (Remaining: :remaining).', [
                        'id'        => $pendReq->id,
                        'amount'    => number_format($pendReq->amount, 2),
                        'date'      => $pendReq->scheduled_disbursement_date->format('Y-m-d'),
                        'remaining' => $pendReq->remaining_duration_human
                    ])); ?>

                </p>
            </div>
            <?php if($pendReq->payout): ?>
                <a href="<?php echo e(route('investors.payout-requests.index')); ?>?search=<?php echo e($pendReq->payout->reference_id); ?>" class="btn btn-outline-warning btn-sm ms-3">
                    <i class="ti ti-send me-1"></i><?php echo e(__('متابعة بالـ Payout')); ?>

                </a>
            <?php else: ?>
                <button type="button" class="btn btn-outline-warning btn-sm ms-3" onclick="approveCapitalWithdrawal(<?php echo e($pendReq->id); ?>, '<?php echo e(number_format($pendReq->amount, 2)); ?>')">
                    <i class="ti ti-send me-1"></i><?php echo e(__('تحويل إلى Payout')); ?>

                </button>
            <?php endif; ?>
        </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php endif; ?>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <form action="<?php echo e(route('admin.investors.invest-wallet', $user->id)); ?>" method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="from_date" class="form-label"><?php echo e(__('From Date')); ?></label>
                            <input type="date" class="form-control" id="from_date" name="from_date" value="<?php echo e(request('from_date')); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="to_date" class="form-label"><?php echo e(__('To Date')); ?></label>
                            <input type="date" class="form-control" id="to_date" name="to_date" value="<?php echo e(request('to_date')); ?>">
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-filter me-1"></i> <?php echo e(__('Filter')); ?>

                            </button>
                            <a href="<?php echo e(route('admin.investors.invest-wallet', $user->id)); ?>" class="btn btn-outline-secondary">
                                <?php echo e(__('Reset')); ?>

                            </a>
                            <a href="<?php echo e(route('admin.investors.invest-wallet.export', ['userId' => $user->id, 'from_date' => request('from_date'), 'to_date' => request('to_date')])); ?>" class="btn btn-success ms-auto">
                                <i class="ti ti-file-spreadsheet me-1"></i> <?php echo e(__('Export Excel')); ?>

                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Wallet Statistics -->
    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm overflow-hidden h-100">
                <div class="card-body position-relative d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center mb-2">
                            <div class="avatar bg-label-success rounded me-3">
                                <i class="ti ti-wallet ti-md"></i>
                            </div>
                            <div>
                                <span class="text-heading fw-bold d-block"><?php echo e(__('Available Investment Balance')); ?></span>
                                <small class="text-muted" style="font-size: 0.78rem;"><?php echo e(__('Available for task funding')); ?></small>
                            </div>
                        </div>
                        <div class="d-flex align-items-baseline mt-2">
                            <h3 class="mb-0 fw-bold text-success"><?php echo e(number_format($balance, 2)); ?></h3>
                            <span class="ms-2 text-muted"><?php echo e(__('SAR')); ?></span>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top small text-muted">
                        <span><i class="ti ti-circle-check text-success me-1"></i><?php echo e(__('Ready for active funding')); ?></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm overflow-hidden h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center mb-2">
                            <div class="avatar bg-label-primary rounded me-3">
                                <i class="ti ti-building-bank ti-md"></i>
                            </div>
                            <div>
                                <span class="text-heading fw-bold d-block"><?php echo e(__('Net Base Capital')); ?></span>
                                <small class="text-muted" style="font-size: 0.78rem;"><?php echo e(__('Net deposited & retained capital')); ?></small>
                            </div>
                        </div>
                        <div class="d-flex align-items-baseline mt-2">
                            <h3 class="mb-0 fw-bold text-primary"><?php echo e(number_format($baseCapital ?? $credit, 2)); ?></h3>
                            <span class="ms-2 text-muted"><?php echo e(__('SAR')); ?></span>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center small">
                        <span class="text-muted" title="<?php echo e(__('Gross Deposited Capital')); ?>">
                            <?php echo e(__('Gross:')); ?> <strong class="text-heading"><?php echo e(number_format($depositedCapital ?? $credit, 2)); ?></strong>
                        </span>
                        <?php if(isset($withdrawnCapital) && $withdrawnCapital > 0): ?>
                            <span class="text-danger" title="<?php echo e(__('Capital Withdrawals')); ?>">
                                <i class="ti ti-arrow-down-left"></i> <?php echo e(__('Withdrawn:')); ?> <strong><?php echo e(number_format($withdrawnCapital, 2)); ?></strong>
                            </span>
                        <?php else: ?>
                            <span class="text-muted small"><?php echo e(__('No withdrawals')); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm overflow-hidden h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center mb-2">
                            <div class="avatar bg-label-info rounded me-3">
                                <i class="ti ti-arrow-back-up ti-md"></i>
                            </div>
                            <div>
                                <span class="text-heading fw-bold d-block"><?php echo e(__('Total Returned Capital')); ?></span>
                                <small class="text-muted" style="font-size: 0.78rem;"><?php echo e(__('Returned after task settlements')); ?></small>
                            </div>
                        </div>
                        <div class="d-flex align-items-baseline mt-2">
                            <h3 class="mb-0 fw-bold text-info"><?php echo e(number_format($returned_capital, 2)); ?></h3>
                            <span class="ms-2 text-muted"><?php echo e(__('SAR')); ?></span>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center small">
                        <span class="text-muted" title="<?php echo e(__('Capital currently active in tasks in the market')); ?>">
                            <?php echo e(__('Still in Market:')); ?>

                        </span>
                        <span class="badge bg-label-warning px-2 py-1 fw-bold font-monospace" style="font-size: 0.8rem;" title="<?php echo e(__('Funded in active tasks and not yet returned')); ?>">
                            <i class="ti ti-hourglass-empty me-1"></i><?php echo e(number_format($activeMarketCapital ?? max(0, ($baseCapital ?? $credit) - $balance), 2)); ?> <?php echo e(__('SAR')); ?>

                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm overflow-hidden h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center mb-2">
                            <div class="avatar bg-label-danger rounded me-3">
                                <i class="ti ti-trending-down ti-md"></i>
                            </div>
                            <div>
                                <span class="text-heading fw-bold d-block"><?php echo e(__('Total Funding and Withdrawals')); ?></span>
                                <small class="text-muted" style="font-size: 0.78rem;"><?php echo e(__('Task funding and capital payouts')); ?></small>
                            </div>
                        </div>
                        <div class="d-flex align-items-baseline mt-2">
                            <h3 class="mb-0 fw-bold text-danger"><?php echo e(number_format($debit, 2)); ?></h3>
                            <span class="ms-2 text-muted"><?php echo e(__('SAR')); ?></span>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top small text-muted">
                        <span><i class="ti ti-arrow-up-right text-danger me-1"></i><?php echo e(__('All debits from investment wallet')); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Wallet Transactions -->
    <div class="card border-0 shadow-sm">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center py-3">
            <h5 class="card-title mb-0 fw-bold"><?php echo e(__('Wallet transactions log investor')); ?></h5>
            <div>
                <?php if($user->activeInvestmentContract): ?>
                <a href="<?php echo e(route('admin.user-wallets.tasks-funding', $user->id)); ?>" class="btn btn-secondary me-2">
                    <i class="ti ti-cash me-1"></i> <?php echo e(__('Task Funding')); ?>

                </a>
                <?php endif; ?>
                <?php if(auth()->user()->email === 'osama.samomy@gmail.com'): ?>
                <button class="btn btn-dark me-2" data-bs-toggle="modal" data-bs-target="#restorePaymentsModal" onclick="fetchMissingPayments()">
                    <i class="ti ti-history me-1"></i> <?php echo e(__('Restore Payment')); ?>

                </button>
                <?php endif; ?>
                <button class="btn btn-warning me-2" onclick="checkFunding()">
                    <i class="ti ti-search me-1"></i> <?php echo e(__('Check Funding')); ?>

                </button>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('manual_investment_settlement')): ?>
                <button class="btn btn-success me-2" onclick="openManualSettlementModal()">
                    <i class="ti ti-cash-banknote me-1"></i> <?php echo e(__('Manual Settlement')); ?>

                </button>
                <?php endif; ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#transactionModal">
                    <i class="ti ti-plus me-1"></i> <?php echo e(__('Add new operation')); ?>

                </button>
            </div>
        </div>
        <div class="card-datatable table-responsive">
            <table id="investorTransactionsTable" class="datatables-transactions table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?php echo e(__('Amount')); ?></th>
                        <th><?php echo e(__('Type')); ?></th>
                        <th><?php echo e(__('Source Type')); ?></th>
                        <th><?php echo e(__('Statement description')); ?></th>
                        <th><?php echo e(__('Task ID')); ?></th>
                        <th><?php echo e(__('Date')); ?></th>
                        <th><?php echo e(__('Actions')); ?></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    
    <?php if(isset($capitalWithdrawalRequests) && $capitalWithdrawalRequests->isNotEmpty()): ?>
    <div class="card border-0 shadow-sm mt-4 mb-4">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center py-3 bg-label-secondary">
            <h5 class="card-title mb-0 fw-bold text-heading">
                <i class="ti ti-arrow-up-right text-danger me-2"></i><?php echo e(__('Capital Withdrawal Requests from Wallet')); ?>

            </h5>
            <span class="badge bg-label-danger fs-6"><?php echo e($capitalWithdrawalRequests->count()); ?> <?php echo e(__('registered requests')); ?></span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th><?php echo e(__('Requested Amount')); ?></th>
                        <th><?php echo e(__('Request Date')); ?></th>
                        <th><?php echo e(__('Scheduled Disbursement Date (after 3 months)')); ?></th>
                        <th><?php echo e(__('Remaining Duration')); ?></th>
                        <th><?php echo e(__('Status')); ?></th>
                        <th><?php echo e(__('Notes')); ?></th>
                        <th><?php echo e(__('Actions')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $capitalWithdrawalRequests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wReq): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><strong>#<?php echo e($wReq->id); ?></strong></td>
                        <td class="fw-bold text-danger"><?php echo e(number_format($wReq->amount, 2)); ?> <?php echo e(__('SAR')); ?></td>
                        <td><?php echo e($wReq->request_date->format('Y-m-d H:i')); ?></td>
                        <td>
                            <span class="badge bg-label-info">
                                <i class="ti ti-calendar me-1"></i><?php echo e($wReq->scheduled_disbursement_date ? $wReq->scheduled_disbursement_date->format('Y-m-d') : '—'); ?>

                            </span>
                        </td>
                        <td>
                            <?php if($wReq->status === 'completed'): ?>
                                <span class="badge bg-label-success"><?php echo e(__('Disbursed')); ?></span>
                            <?php elseif($wReq->status === 'rejected'): ?>
                                <span class="badge bg-label-danger"><?php echo e(__('Rejected')); ?></span>
                            <?php elseif($wReq->is_due_for_disbursement): ?>
                                <span class="badge bg-danger animate__animated animate__pulse animate__infinite"><?php echo e(__('Due for Disbursement')); ?></span>
                            <?php else: ?>
                                <span class="text-muted fw-medium"><?php echo e($wReq->remaining_duration_human); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $wReq->status_badge; ?></td>
                        <td class="small">
                            <?php if($wReq->investor_notes): ?>
                                <div><strong class="text-muted"><?php echo e(__('Investor:')); ?></strong> <?php echo e($wReq->investor_notes); ?></div>
                            <?php endif; ?>
                            <?php if($wReq->admin_notes): ?>
                                <div><strong class="text-dark"><?php echo e(__('Admin:')); ?></strong> <?php echo e($wReq->admin_notes); ?></div>
                            <?php endif; ?>
                            <?php if(!$wReq->investor_notes && !$wReq->admin_notes): ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-1">
                                <?php if($wReq->status === 'pending'): ?>
                                    <button type="button" class="btn btn-sm btn-success" title="<?php echo e(__('الموافقة والتحويل إلى Payout')); ?>" onclick="approveCapitalWithdrawal(<?php echo e($wReq->id); ?>, '<?php echo e(number_format($wReq->amount, 2)); ?>')">
                                        <i class="ti ti-check me-1"></i><?php echo e(__('موافقة وإرسال لـ Payout')); ?>

                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" title="<?php echo e(__('Reject')); ?>" onclick="rejectCapitalWithdrawal(<?php echo e($wReq->id); ?>)">
                                        <i class="ti ti-x me-1"></i><?php echo e(__('Reject')); ?>

                                    </button>
                                <?php elseif($wReq->status === 'approved'): ?>
                                    <?php if($wReq->payout): ?>
                                        <a href="<?php echo e(route('investors.payout-requests.index')); ?>?search=<?php echo e($wReq->payout->reference_id); ?>" class="btn btn-sm btn-info shadow-sm" title="<?php echo e(__('متابعة في طلبات الصرف Payout')); ?>">
                                            <i class="ti ti-send me-1"></i><?php echo e(__('متابعة في Payout')); ?>

                                        </a>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-primary shadow-sm" title="<?php echo e(__('إرسال لـ Payout')); ?>" onclick="approveCapitalWithdrawal(<?php echo e($wReq->id); ?>, '<?php echo e(number_format($wReq->amount, 2)); ?>')">
                                            <i class="ti ti-send me-1"></i><?php echo e(__('إرسال لـ Payout')); ?>

                                        </button>
                                    <?php endif; ?>
                                <?php elseif($wReq->status === 'completed'): ?>
                                    <span class="badge bg-label-success small"><i class="ti ti-check-double me-1"></i><?php echo e(__('تم التحويل والصرف')); ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Transaction Modal -->
    <div class="modal fade" id="transactionModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalTitle"><?php echo e(__('Add New Transaction')); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="transactionForm" class="pt-0" onsubmit="return false" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="transaction_id">
                        <input type="hidden" name="user" value="<?php echo e($user->id); ?>">

                        <!-- Transaction Type -->
                        <div class="mb-4">
                            <label class="form-label d-block fw-bold">* <?php echo e(__('Transaction Type')); ?></label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="type" id="typeCredit" value="credit" checked>
                                <label class="btn btn-outline-success py-2" for="typeCredit">
                                    <i class="ti ti-circle-plus me-1"></i> <?php echo e(__('Capital Deposit (Credit)')); ?>

                                </label>

                                <input type="radio" class="btn-check" name="type" id="typeDebit" value="debit">
                                <label class="btn btn-outline-danger py-2" for="typeDebit">
                                    <i class="ti ti-circle-minus me-1"></i> <?php echo e(__('Withdrawal / Debit from Capital (Debit)')); ?>

                                </label>
                            </div>
                        </div>

                        <!-- Alerts Dynamic based on Type -->
                        <div id="creditAlert" class="alert alert-primary d-flex align-items-center mb-4" role="alert">
                            <span class="alert-icon text-primary me-2">
                                <i class="ti ti-info-circle ti-xs"></i>
                            </span>
                            <span><?php echo e(__('This transaction will increase the investor available balance.')); ?></span>
                        </div>

                        <div id="debitAlert" class="alert alert-danger d-none mb-4" role="alert">
                            <div class="d-flex align-items-center mb-1">
                                <span class="alert-icon text-danger me-2">
                                    <i class="ti ti-alert-triangle ti-xs"></i>
                                </span>
                                <strong class="text-danger"><?php echo e(__('Important Security Warning:')); ?></strong>
                            </div>
                            <span class="small" style="line-height: 1.5;">
                                <?php echo e(__('Debit Capital Warning Notice')); ?>

                            </span>
                        </div>

                        <!-- Amount -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold" for="amount">* <?php echo e(__('Amount')); ?></label>
                            <div class="input-group">
                                <input type="number" name="amount" id="amount" class="form-control"
                                    placeholder="<?php echo e(__('Enter the amount')); ?>" step="0.01" min="0.01" required>
                                <span class="input-group-text"><?php echo e(__('SAR')); ?></span>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold" for="description">* <?php echo e(__('Description / Notes')); ?></label>
                            <textarea name="description" id="description" class="form-control" rows="3"
                                placeholder="<?php echo e(__('Enter transaction details...')); ?>" required></textarea>
                        </div>

                        <!-- Admin Password for Debit Confirmation -->
                        <div id="adminPasswordGroup" class="mb-4 d-none">
                            <label class="form-label text-danger fw-bold" for="admin_password">
                                <i class="ti ti-lock me-1"></i><?php echo e(__('* Admin Password to Confirm Debit')); ?>

                            </label>
                            <input type="password" name="admin_password" id="admin_password" class="form-control border-danger"
                                placeholder="<?php echo e(__('Enter your password to confirm debit')); ?>" autocomplete="new-password">
                            <div class="form-text text-muted"><?php echo e(__('Admin password required note for debit')); ?></div>
                        </div>

                        <!-- Attachment -->
                        <div class="mb-0">
                            <label class="form-label fw-semibold" for="attachment"><?php echo e(__('Upload Receipt / Attachment')); ?></label>
                            <input type="file" name="attachment" id="attachment" class="form-control"
                                accept=".jpg,.jpeg,.png,.pdf">
                            <div class="form-text text-muted mt-1">
                                <small><?php echo e(__('Supported formats: JPEG, PNG, PDF. Max size: 2MB')); ?></small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal"><?php echo e(__('Cancel')); ?></button>
                        <button type="submit" id="modalSubmitBtn" class="btn btn-primary btn-submit">
                            <span class="spinner-border spinner-border-sm d-none me-1" role="status"
                                aria-hidden="true"></span>
                            <?php echo e(__('Submit Transaction')); ?>

                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Convert Deposit To Refund Modal -->
    <div class="modal fade" id="convertTransactionModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><?php echo e(__('Convert deposit modal title')); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3"><?php echo __('Convert deposit confirm'); ?></p>
                    <p class="text-muted"><?php echo e(__('Convert deposit note')); ?></p>
                    <input type="hidden" id="convert_transaction_id">
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(__('Transaction reference')); ?></label>
                        <div id="convertTransactionReference" class="fw-bold">-</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(__('Amount')); ?></label>
                        <div id="convertTransactionAmount" class="fw-bold text-success">-</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="convertTransactionPassword"><?php echo e(__('Password required for conversion')); ?></label>
                        <input type="text" name="fakeusernameremembered" style="display:none" autocomplete="username"><input type="password" id="convertTransactionPassword" class="form-control"
                            placeholder="<?php echo e(__('Enter password')); ?>" autocomplete="new-password" required>
                        <div class="form-text text-muted"><?php echo e(__('Password required for conversion')); ?></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal"><?php echo e(__('Cancel')); ?></button>
                    <button type="button" id="confirmConvertTransaction" class="btn btn-warning"><?php echo e(__('Yes convert now')); ?></button>
                </div>
            </div>
        </div>
    </div>

    <!-- Image/File Modal -->
    <div class="modal fade" id="fileModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo e(__('View Attachment')); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center" id="modalFileContent">
                    <!-- Dynamic content will be injected here -->
                </div>
            </div>
        </div>
    </div>
    <!-- Funding Check Modal -->
    <div class="modal fade" id="fundingCheckModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title text-white"><?php echo e(__('Funding Check Results')); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="fundingCheckLoading" class="text-center py-4">
                        <div class="spinner-border text-warning" role="status">
                            <span class="visually-hidden"><?php echo e(__('Checking...')); ?></span>
                        </div>
                        <p class="mt-2"><?php echo e(__('Checking funding conflicts...')); ?></p>
                    </div>
                    <div id="fundingCheckResults" class="d-none">
                        <!-- Dynamic Results -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal"><?php echo e(__('Close')); ?></button>
                </div>
            </div>
        </div>
    </div>

    <!-- Manual Settlement Modal -->
    <div class="modal fade" id="manualSettlementModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-white border-bottom">
                    <h5 class="modal-title text-dark fw-bold">
                        <i class="ti ti-cash-banknote me-2 text-success"></i> <?php echo e(__('Manual Investment Settlement by Admin')); ?>

                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body mt-2">
                    <div class="alert alert-info d-flex align-items-center mb-4" role="alert">
                        <span class="alert-icon text-info me-2">
                            <i class="ti ti-info-circle ti-xs"></i>
                        </span>
                        <span><?php echo e(__('This feature is used to return task capital to the investor if the customer delays payment. The entered amount must match the total cost of the selected tasks.')); ?></span>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="manualSettlementAmount">* <?php echo e(__('Amount to Settle (SAR)')); ?></label>
                            <input type="number" id="manualSettlementAmount" class="form-control" placeholder="<?php echo e(__('Enter amount...')); ?>" step="0.01" min="0.01" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="manualSettlementNote"><?php echo e(__('Admin Note')); ?></label>
                            <input type="text" id="manualSettlementNote" class="form-control" placeholder="<?php echo e(__('Example: Thank you, the investment amount has been settled by administration...')); ?>">
                        </div>
                    </div>

                    <h6 class="fw-bold mt-4 mb-2"><?php echo e(__('Unsettled Funded Tasks:')); ?></h6>
                    <div class="table-responsive border rounded" style="max-height: 300px; overflow-y: auto;">
                        <table class="table table-hover table-sm">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th style="width: 50px;">
                                        <input class="form-check-input" type="checkbox" id="selectAllUnsettledTasks">
                                    </th>
                                    <th><?php echo e(__('Task Number')); ?></th>
                                    <th><?php echo e(__('Task Owner (Customer)')); ?></th>
                                    <th><?php echo e(__('Funding Date')); ?></th>
                                    <th><?php echo e(__('Cost (SAR)')); ?></th>
                                </tr>
                            </thead>
                            <tbody id="unsettledTasksTableBody">
                                <!-- Tasks will be loaded here via AJAX -->
                                <tr>
                                    <td colspan="5" class="text-center py-3">
                                        <div class="spinner-border spinner-border-sm text-primary" role="status"></div> <?php echo e(__('Loading...')); ?>

                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mt-3 p-3 bg-light rounded">
                        <span class="fw-bold"><?php echo e(__('Selected Total:')); ?></span>
                        <span id="manualSettlementTotal" class="fw-bold text-success fs-5">0.00 <?php echo e(__('SAR')); ?></span>
                    </div>
                    <div id="manualSettlementError" class="text-danger mt-2 d-none fw-bold small">
                        <?php echo e(__('Selected amount does not match entered amount!')); ?>

                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal"><?php echo e(__('Cancel')); ?></button>
                    <button type="button" id="submitManualSettlementBtn" class="btn btn-success" disabled>
                        <span class="spinner-border spinner-border-sm d-none me-1" role="status" aria-hidden="true"></span>
                        <?php echo e(__('Save Settlement')); ?>

                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Settlement Transaction Modal -->
    <div class="modal fade" id="deleteSettlementModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold">
                        <i class="ti ti-trash-off me-2"></i>
                        <?php echo e(__('Delete Settlement Transaction')); ?>

                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger d-flex align-items-start mb-3">
                        <i class="ti ti-alert-triangle ti-lg me-2 mt-1 flex-shrink-0"></i>
                        <div>
                            <strong><?php echo e(__('Warning:')); ?></strong> <?php echo e(__('You are about to delete a task-linked settlement transaction from the investment wallet.')); ?>

                            <?php echo __('This action <strong>cannot be undone</strong> and will affect the wallet balance.'); ?>

                        </div>
                    </div>
                    <input type="hidden" id="deleteSettlementId">
                    <div class="mb-3">
                        <label class="form-label fw-medium" for="deleteSettlementPassword">
                            <i class="ti ti-lock me-1"></i>
                            <?php echo e(__('Confirmation Password')); ?>

                        </label>
                        <input type="text" name="fakeusernameremembered" style="display:none" autocomplete="username"><input type="password" id="deleteSettlementPassword" class="form-control"
                            placeholder="<?php echo e(__('Enter password')); ?>" autocomplete="new-password">
                        <div class="form-text text-muted"><?php echo e(__('Required to protect the operation from unintended execution.')); ?></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal"><?php echo e(__('Cancel')); ?></button>
                    <button type="button" id="confirmDeleteSettlement" class="btn btn-danger">
                        <i class="ti ti-trash me-1"></i>
                        <?php echo e(__('Confirm Deletion')); ?>

                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Restore Payments Modal -->
    <?php if(auth()->user()->email === 'osama.samomy@gmail.com'): ?>
    <div class="modal fade" id="restorePaymentsModal" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title text-white"><i class="ti ti-history me-2"></i> <?php echo e(__('Restore Missing HyperPay Payments')); ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label"><?php echo e(__('Search by Amount')); ?></label>
                            <div class="input-group">
                                <input type="number" id="restorePaymentAmountFilter" class="form-control" placeholder="<?php echo e(__('Enter amount to search...')); ?>">
                                <button class="btn btn-outline-primary" type="button" onclick="fetchMissingPayments()"><?php echo e(__('Search')); ?></button>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th># ID</th>
                                    <th><?php echo e(__('Amount')); ?></th>
                                    <th><?php echo e(__('Transaction Date')); ?></th>
                                    <th><?php echo e(__('Reference (Checkout ID)')); ?></th>
                                    <th><?php echo e(__('Status')); ?></th>
                                    <th><?php echo e(__('Action')); ?></th>
                                </tr>
                            </thead>
                            <tbody id="restorePaymentsTableBody">
                                <tr>
                                    <td colspan="6" class="text-center"><?php echo e(__('Loading...')); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal"><?php echo e(__('Close')); ?></button>
                </div>
            </div>
        </div>
    </div>

    <!-- Confirm Restore Payment Password Modal -->
    <div class="modal fade" id="confirmRestorePaymentModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold text-white">
                        <i class="ti ti-restore me-2"></i>
                        <?php echo e(__('Restore Topup Transaction')); ?>

                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center mt-3">
                    <p><?php echo e(__('Enter password to confirm adding this transaction to the wallet:')); ?></p>
                    <input type="hidden" id="restorePaymentIdInput">
                    <div class="mb-3 text-start">
                        <label class="form-label fw-medium" for="restorePaymentPasswordInput"><?php echo e(__('Password')); ?></label>
                        <input type="text" name="fakeusernameremembered" style="display:none" autocomplete="username"><input type="password" id="restorePaymentPasswordInput" class="form-control" placeholder="<?php echo e(__('Password')); ?>" autocomplete="new-password">
                    </div>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal"><?php echo e(__('Cancel')); ?></button>
                    <button type="button" id="submitRestorePaymentBtn" class="btn btn-primary"><?php echo e(__('Confirm Restore')); ?></button>
                </div>
            </div>
        </div>
    </div>
    <!-- Confirm Cancel Investment Modal -->
    <div class="modal fade" id="cancelInvestmentModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold text-white">
                        <i class="ti ti-trash-off me-2"></i>
                        <?php echo e(__('Cancel Investment')); ?>

                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center mt-3">
                    <p><?php echo e(__('Enter password to confirm cancellation. The funding transaction will be deleted, the task unlinked, and all related investor and broker commissions deleted.')); ?></p>
                    <input type="hidden" id="cancelInvestmentTransactionIdInput">
                    <div class="mb-3 text-start">
                        <label class="form-label fw-medium" for="cancelInvestmentPasswordInput"><?php echo e(__('Password')); ?></label>
                        <input type="text" name="fakeusernameremembered" style="display:none" autocomplete="username"><input type="password" id="cancelInvestmentPasswordInput" class="form-control" placeholder="<?php echo e(__('Password')); ?>" autocomplete="new-password">
                    </div>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal"><?php echo e(__('Back')); ?></button>
                    <button type="button" id="submitCancelInvestmentBtn" class="btn btn-danger"><?php echo e(__('Confirm Cancellation')); ?></button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/admin/investors/wallets/invest.blade.php ENDPATH**/ ?>