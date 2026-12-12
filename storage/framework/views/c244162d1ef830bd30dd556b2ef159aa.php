<div class="table-responsive">
    <table class="table table-hover align-middle mb-0" style="border: 1px solid #e0e7ff;">
        <thead style="background: linear-gradient(135deg, #6366f1, #4f46e5); color: #fff;">
            <tr>
                <th style="width: 70px; color: #fff;" class="py-3">#</th>
                <th style="color: #fff;" class="py-3"><?php echo e(__('التاريخ والوقت')); ?></th>
                <th style="color: #fff;" class="py-3"><?php echo e(__('النوع')); ?></th>
                <th style="color: #fff;" class="py-3"><?php echo e(__('المبلغ (ر.س)')); ?></th>
                <th style="color: #fff;" class="py-3"><?php echo e(__('الوصف والملاحظات')); ?></th>
                <th style="color: #fff;" class="py-3"><?php echo e(__('رقم المهمة')); ?></th>
                <th style="color: #fff;" class="py-3"><?php echo e(__('الرصيد بعد العملية')); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $transactions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $trx): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                    $balanceAfter = $runningBalances[$trx->id] ?? (float) ($trx->balance_after ?? 0);
                ?>
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td>
                        <span class="fw-bold text-primary font-monospace small">#<?php echo e($trx->id); ?></span>
                    </td>
                    <td>
                        <div class="d-flex flex-column">
                            <span class="fw-bold text-dark"><?php echo e($trx->created_at->format('Y-m-d')); ?></span>
                            <small class="text-primary fw-semibold"><?php echo e($trx->created_at->format('H:i')); ?></small>
                        </div>
                    </td>
                    <td>
                        <?php if($trx->transaction_type === 'credit'): ?>
                            <span class="badge bg-label-success">
                                <i class="ti ti-arrow-down-left me-1"></i> <?php echo e(__('إحتساب')); ?>

                            </span>
                        <?php else: ?>
                            <span class="badge bg-label-danger">
                                <i class="ti ti-arrow-up-right me-1"></i> <?php echo e(__('سحب')); ?>

                            </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if($trx->transaction_type === 'credit'): ?>
                            <span class="fw-bold text-success fs-6">+<?php echo e(number_format($trx->amount, 2)); ?></span>
                        <?php else: ?>
                            <span class="fw-bold text-danger fs-6">-<?php echo e(number_format($trx->amount, 2)); ?></span>
                        <?php endif; ?>
                        <small class="text-dark fw-bold">ر.س</small>
                    </td>
                    <td>
                        <span class="small fw-semibold text-dark"><?php echo e($trx->description ?: '—'); ?></span>
                    </td>
                    <td>
                        <?php if($trx->task_id): ?>
                            <?php if(auth()->user()->can('show_tasks')): ?>
                                <a href="<?php echo e(route('tasks.list.show', $trx->task_id)); ?>" class="badge bg-label-info font-monospace text-decoration-none" target="_blank" title="<?php echo e(__('عرض تفاصيل المهمة')); ?>">
                                    <i class="ti ti-truck-delivery me-1"></i>#<?php echo e($trx->task_id); ?>

                                </a>
                            <?php else: ?>
                                <span class="badge bg-label-info font-monospace">
                                    <i class="ti ti-truck-delivery me-1"></i>#<?php echo e($trx->task_id); ?>

                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-dark small">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="fw-bold text-primary font-monospace fs-6"><?php echo e(number_format($balanceAfter, 2)); ?></span>
                        <small class="text-dark fw-bold">ر.س</small>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="7" class="text-center py-5">
                        <div class="d-flex flex-column align-items-center">
                            <i class="ti ti-receipt-off text-primary mb-2" style="font-size: 3.2rem;"></i>
                            <h6 class="text-dark fw-bold mb-1"><?php echo e(__('لا توجد حركات مالية مسجلة مطابقة للبحث')); ?></h6>
                            <p class="small text-dark mb-0"><?php echo e(__('جرّب تعديل خيارات التصفية أو البحث لعرض النتائج.')); ?></p>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>


<?php if($transactions->hasPages()): ?>
    <div class="d-flex justify-content-between align-items-center p-3 border-top flex-wrap gap-2" style="border-color: #e0e7ff !important; background: #fafafa;">
        <small class="text-dark fw-bold">
            <?php echo e(__('عرض :from إلى :to من أصل :total حركة مالية', [
                'from' => $transactions->firstItem(),
                'to' => $transactions->lastItem(),
                'total' => $transactions->total()
            ])); ?>

        </small>
        <div class="transactions-pagination">
            <?php echo e($transactions->links()); ?>

        </div>
    </div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/admin/my-wallet/partials/transactions_table.blade.php ENDPATH**/ ?>