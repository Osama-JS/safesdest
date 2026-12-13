<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title><?php echo e($typeLabel); ?> - <?php echo e($driver->name); ?></title>
  <style>
    body {
      font-family: 'tajawal';
      margin: 0;
      padding: 0;
      color: #2c3e50;
      font-size: 12px;
      direction: rtl;
      text-align: right;
    }
    .header-table {
      width: 100%;
      margin-bottom: 10px;
    }
    .header-table td {
      vertical-align: top;
    }
    .platform-info {
      font-size: 11px;
      line-height: 1.4;
      color: #555;
    }
    .logo img {
      height: 40px;
    }
    h1 {
      text-align: center;
      font-size: 18px;
      color: #1a2733;
      margin: 4px 0 2px 0;
    }
    .subtitle {
      text-align: center;
      font-size: 11px;
      color: #64748b;
      margin-bottom: 12px;
    }
    .section {
      margin-bottom: 12px;
      padding: 0 4px;
    }
    .section-title {
      font-size: 14px;
      font-weight: bold;
      color: #34495e;
      margin-bottom: 6px;
      padding-bottom: 3px;
      padding-right: 8px;
      border-right: 4px solid #070000;
    }
    table.info-table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 8px 8px;
    }
    table.info-table td {
      background-color: #f5f7fa;
      padding: 6px 8px;
      border-radius: 6px;
      width: 33.33%;
      vertical-align: top;
    }
    .label {
      font-size: 10.5px;
      color: #555;
      font-weight: bold;
      margin-bottom: 2px;
    }
    .value {
      font-size: 12px;
      color: #1a2733;
      font-weight: bold;
    }
    .badge-type {
      display: inline-block;
      color: #1a2733;
      font-size: 15px;
      font-weight: bold;
    }
    .toc td {
      padding: 4px 8px;
      border-bottom: 1px dashed #cbd5e1;
      font-size: 11.5px;
    }
    .img-page-title {
      text-align: center;
      font-size: 17px;
      font-weight: bold;
      color: #1a2733;
      margin-bottom: 4px;
    }
    .img-page-sub {
      text-align: center;
      font-size: 11.5px;
      color: #64748b;
      margin-bottom: 12px;
    }
    .img-wrap {
      text-align: center;
      padding: 6px;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      background-color: #fafafa;
    }
    .img-wrap img {
      max-width: 100%;
      max-height: 215mm;
    }
    footer {
      text-align: center;
      font-size: 10.5px;
      color: #888;
      border-top: 1px solid #e1e1e1;
      margin-top: 14px;
      padding-top: 8px;
    }
  </style>
</head>
<body>

  <table class="header-table">
    <tr>
      <td style="width: 50%; text-align: right;">
        <div class="logo">
          <img src="<?php echo e(public_path('assets/img/logo.png')); ?>" alt="Logo" height="45">
        </div>
        <div class="platform-info" style="margin-top: 8px;">
          <div><strong>SafeDest لخدمات النقل اللوجستي</strong></div>
          <div>info@safedest.com</div>
          <div dir="ltr" style="text-align: right;">+966556978782</div>
        </div>
      </td>
      <td style="width: 50%; text-align: left;">
        <span class="badge-type"><?php echo e($typeLabel); ?></span>
        <div class="platform-info" style="margin-top: 8px;">
          <div>تاريخ الإصدار: <?php echo e($issuedAt->format('Y-m-d H:i')); ?></div>
          <?php if($issuedBy): ?><div>أصدره: <?php echo e($issuedBy); ?></div><?php endif; ?>
          <?php if($task): ?><div>رقم المهمة: #<?php echo e($task->id); ?></div><?php endif; ?>
        </div>
      </td>
    </tr>
  </table>

  <h1><?php echo e($typeLabel); ?></h1>
  <div class="subtitle">بيانات السائق والمستندات المرفقة</div>

  
  <div class="section">
    <div class="section-title">بيانات السائق</div>
    <table class="info-table">
      <tr>
        <td><div class="label">اسم السائق</div><div class="value"><?php echo e($driver->name ?? '-'); ?></div></td>
        <td><div class="label">رقم الجوال</div><div class="value" dir="ltr" style="text-align:right;"><?php echo e(trim(($driver->phone_code ?? '') . ' ' . ($driver->phone ?? '')) ?: '-'); ?></div></td>
        <td><div class="label">رقم الواتساب</div><div class="value" dir="ltr" style="text-align:right;"><?php echo e($driver->full_whatsapp_number ?: '-'); ?></div></td>
      </tr>
      <tr>
        <td><div class="label">رمز السائق</div><div class="value"><?php echo e($driver->driver_code ?: ('#' . $driver->id)); ?></div></td>
        <td><div class="label">الفريق</div><div class="value"><?php echo e($driver->team?->name ?? 'سائق فردي'); ?></div></td>
        <td><div class="label">البريد الإلكتروني</div><div class="value"><?php echo e($driver->email ?: '-'); ?></div></td>
      </tr>
      <?php
        $driverVehicle = collect([
            $driver->vehicle_size?->type?->vehicle?->name,
            $driver->vehicle_size?->type?->name,
            $driver->vehicle_size?->name,
        ])->filter()->implode(' / ');
      ?>
      <tr>
        <td><div class="label">المركبة</div><div class="value"><?php echo e($driverVehicle ?: '-'); ?></div></td>
        <td><div class="label">العنوان</div><div class="value"><?php echo e($driver->address ?: '-'); ?></div></td>
        <td></td>
      </tr>
      <?php
        $textItems = collect(is_array($driver->additional_data) ? $driver->additional_data : [])
            ->filter(fn($i) => is_array($i) && !empty($i['value']) && is_string($i['value'])
                && !preg_match('/\.(jpg|jpeg|png|gif|webp|pdf|doc|docx|xls|xlsx|zip|rar)$/i', $i['value'])
                && in_array(($i['type'] ?? 'text'), ['text', 'string', 'number', 'select', 'date']))
            ->values();
      ?>
      <?php $__currentLoopData = $textItems->chunk(3); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $chunk): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr>
          <?php $__currentLoopData = $chunk; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <td><div class="label"><?php echo e($item['label'] ?? '-'); ?></div><div class="value"><?php echo e($item['value']); ?></div></td>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
          <?php for($i = $chunk->count(); $i < 3; $i++): ?><td></td><?php endfor; ?>
        </tr>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </table>
  </div>

  
  <?php if($task): ?>
  <div class="section">
    <div class="section-title">بيانات المهمة</div>
    <table class="info-table">
      <tr>
        <td><div class="label">رقم المهمة</div><div class="value">#<?php echo e($task->id); ?></div></td>
        <td><div class="label">العميل</div><div class="value"><?php echo e($task->customer?->company_name ?? $task->customer?->name ?? '-'); ?></div></td>
        <td><div class="label">رقم بوليصة / تسليم</div><div class="value"><?php echo e($task->delivery_number ?: ($task->customer_task_number ?: '-')); ?></div></td>
      </tr>
      <tr>
        <td colspan="3"><div class="label">من (الاستلام)</div><div class="value"><?php echo e($task->pickup?->address ?? '-'); ?></div></td>
      </tr>
      <tr>
        <td colspan="3"><div class="label">إلى (التسليم)</div><div class="value"><?php echo e($task->delivery?->address ?? '-'); ?></div></td>
      </tr>
    </table>
  </div>
  <?php endif; ?>

  
  <?php
    $pdfFilesList = $pdfFiles ?? [];
    $totalDocsCount = count($images) + count($pdfFilesList);
  ?>
  <div class="section">
    <div class="section-title">المستندات والصور المرفقة (<?php echo e($totalDocsCount); ?>)</div>
    <?php if($totalDocsCount > 0): ?>
      <table class="toc" style="width:100%; border-collapse:collapse;">
        <?php $__currentLoopData = $images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $idx => $img): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <tr><td style="width:40px;"><?php echo e($idx + 1); ?></td><td><?php echo e($img['label']); ?></td><td style="text-align:left; color:#15803d;">صورة — صفحة <?php echo e($idx + 2); ?></td></tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php $__currentLoopData = $pdfFilesList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pIdx => $pdfItem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <tr><td style="width:40px;"><?php echo e(count($images) + $pIdx + 1); ?></td><td><?php echo e($pdfItem['label']); ?></td><td style="text-align:left; color:#0369a1;">ملف PDF — مدمج في الملف</td></tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
      </table>
    <?php else: ?>
      <div style="color:#b45309; padding:10px; background:#fef3c7; border-radius:6px;">لا توجد صور أو مستندات PDF مسجلة في البيانات الإضافية لهذا السائق.</div>
    <?php endif; ?>
  </div>

  <footer>SafeDest لخدمات النقل اللوجستي — <?php echo e($typeLabel); ?> — السائق: <?php echo e($driver->name); ?></footer>

  
  <?php $__currentLoopData = $images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $idx => $img): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <pagebreak />
    <div class="img-page-title"><?php echo e($img['label']); ?></div>
    <div class="img-page-sub">
      <?php echo e($driver->name); ?> — <?php echo e($typeLabel); ?> — صورة <?php echo e($idx + 1); ?> من <?php echo e(count($images)); ?>

      <?php if(!empty($img['text'])): ?> | <?php echo e($img['text']); ?> <?php endif; ?>
      <?php if(!empty($img['expiration'])): ?> | تاريخ الانتهاء: <?php echo e(\Carbon\Carbon::parse($img['expiration'])->format('Y-m-d')); ?> <?php endif; ?>
    </div>
    <div class="img-wrap">
      <img src="<?php echo e($img['path']); ?>" alt="<?php echo e($img['label']); ?>">
    </div>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

</body>
</html>
<?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/admin/tasks/driver_document_pdf.blade.php ENDPATH**/ ?>