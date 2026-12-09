<?php $__env->startSection('title', __('Server Error')); ?>
<?php $__env->startSection('code', '500'); ?>
<?php $__env->startSection('message', __('Server Error')); ?>
<?php $__env->startSection('desc', __('Something went wrong on our end. We’re working to resolve the issue as quickly as possible. Please try again later. If the problem persists, contact our support team.')); ?>


<?php echo $__env->make('errors::minimal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/errors/500.blade.php ENDPATH**/ ?>