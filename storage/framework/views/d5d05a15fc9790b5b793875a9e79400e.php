<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title><?php echo e($typeLabel); ?></title>
</head>
<body style="font-family: Tahoma, Arial, sans-serif; background:#f4f4f7; margin:0; padding:20px; direction:rtl; text-align:right;">
    <div style="max-width:600px; margin:0 auto; background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 2px 10px rgba(0,0,0,.06);">
        <div style="background:#1e293b; color:#fff; padding:20px; text-align:center;">
            <h2 style="margin:0;">SafeDest لخدمات النقل اللوجستي</h2>
        </div>
        <div style="padding:28px; color:#334155; line-height:1.8;">
            <p>السيد/ة <strong><?php echo e($recipient->name); ?></strong><?php echo e($recipient->title ? ' (' . $recipient->title . ')' : ''); ?>،</p>
            <p>تحية طيبة، نرفق لكم <strong><?php echo e($typeLabel); ?></strong> الخاص بالسائق التالي لغرض التجهيز والاعتماد:</p>
            <table style="width:100%; border-collapse:collapse; margin:16px 0;">
                <tr><td style="padding:8px; border:1px solid #e2e8f0; background:#f8fafc; width:35%;">اسم السائق</td><td style="padding:8px; border:1px solid #e2e8f0;"><?php echo e($driver->name); ?></td></tr>
                <tr><td style="padding:8px; border:1px solid #e2e8f0; background:#f8fafc;">رقم الجوال</td><td style="padding:8px; border:1px solid #e2e8f0;" dir="ltr"><?php echo e(trim(($driver->phone_code ?? '') . ' ' . ($driver->phone ?? ''))); ?></td></tr>
                <tr><td style="padding:8px; border:1px solid #e2e8f0; background:#f8fafc;">رقم المهمة</td><td style="padding:8px; border:1px solid #e2e8f0;">#<?php echo e($task->id); ?></td></tr>
            </table>
            <p>الملف مرفق بصيغة PDF ويتضمن بيانات السائق والصور والمستندات المسجلة له.</p>
            <p style="color:#64748b; font-size:13px;">هذه رسالة آلية من منصة SafeDest، يرجى عدم الرد عليها.</p>
        </div>
    </div>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/emails/driver-document.blade.php ENDPATH**/ ?>