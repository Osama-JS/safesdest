<div class="table-responsive">
    <table class="table table-hover align-middle mb-0" style="border: 1px solid #e0e7ff;">
        <thead style="background: linear-gradient(135deg, #6366f1, #4f46e5); color: #fff;">
            <tr>
                <th style="color: #fff;" class="py-3"><?php echo e(__('رقم المرجع')); ?></th>
                <th style="color: #fff;" class="py-3"><?php echo e(__('المبلغ المطلوب')); ?></th>
                <th style="color: #fff;" class="py-3"><?php echo e(__('الحساب البنكي المحول إليه')); ?></th>
                <th style="color: #fff;" class="py-3"><?php echo e(__('تاريخ الطلب')); ?></th>
                <th style="color: #fff;" class="py-3"><?php echo e(__('الحالة')); ?></th>
                <th style="color: #fff;" class="py-3"><?php echo e(__('ملاحظات / سبب الرفض')); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $payoutRequests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $payout): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                    $details = $payout->transaction_details ?? [];
                    $iban = $details['iban'] ?? ($user->iban_number ?? '—');
                    $bankName = $details['bank_name'] ?? ($user->bank_name ?? '—');
                    $beneficiary = $details['beneficiary_name'] ?? ($user->beneficiary_name ?? '—');
                ?>
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td>
                        <span class="font-monospace fw-bold text-primary">#<?php echo e($payout->reference_id); ?></span>
                    </td>
                    <td>
                        <span class="fw-bold text-success fs-6"><?php echo e(number_format($payout->amount, 2)); ?></span>
                        <small class="text-dark fw-bold">ر.س</small>
                    </td>
                    <td>
                        <div class="d-flex flex-column small">
                            <span class="fw-bold text-dark"><?php echo e($beneficiary); ?></span>
                            <span class="font-monospace text-primary fw-semibold" dir="ltr"><?php echo e($iban); ?></span>
                            <span class="text-info fw-semibold"><?php echo e($bankName); ?></span>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex flex-column">
                            <span class="fw-bold text-dark"><?php echo e($payout->created_at->format('Y-m-d')); ?></span>
                            <small class="text-primary fw-semibold"><?php echo e($payout->created_at->format('H:i')); ?></small>
                        </div>
                    </td>
                    <td>
                        <?php echo $payout->status_badge; ?>

                    </td>
                    <td>
                        <?php if($payout->status === 'rejected' && $payout->rejection_reason): ?>
                            <span class="badge bg-label-danger text-wrap" style="max-width: 250px;">
                                <i class="ti ti-alert-circle me-1"></i><?php echo e($payout->rejection_reason); ?>

                            </span>
                        <?php elseif($payout->failure_reason): ?>
                            <span class="badge bg-label-danger text-wrap" style="max-width: 250px;">
                                <i class="ti ti-alert-triangle me-1"></i><?php echo e($payout->failure_reason); ?>

                            </span>
                        <?php elseif(!empty($details['description'])): ?>
                            <span class="text-dark small fw-semibold"><?php echo e($details['description']); ?></span>
                        <?php else: ?>
                            <span class="text-dark small">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="6" class="text-center py-5">
                        <div class="d-flex flex-column align-items-center">
                            <i class="ti ti-receipt text-primary mb-2" style="font-size: 3.2rem;"></i>
                            <h6 class="text-dark fw-bold mb-1"><?php echo e(__('لا توجد طلبات سحب سابقة')); ?></h6>
                            <p class="small text-dark mb-0"><?php echo e(__('عند تقديم طلب سحب عمولة سيظهر سجل الطلب وحالته المباشرة هنا.')); ?></p>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if($payoutRequests->hasPages()): ?>
    <div class="d-flex justify-content-between align-items-center p-3 border-top flex-wrap gap-2" style="border-color: #e0e7ff !important; background: #fafafa;">
        <small class="text-dark fw-bold">
            <?php echo e(__('عرض :from إلى :to من أصل :total طلب', [
                'from' => $payoutRequests->firstItem(),
                'to' => $payoutRequests->lastItem(),
                'total' => $payoutRequests->total()
            ])); ?>

        </small>
        <div class="payouts-pagination">
            <?php echo e($payoutRequests->links()); ?>

        </div>
    </div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/admin/my-wallet/partials/payouts_table.blade.php ENDPATH**/ ?>