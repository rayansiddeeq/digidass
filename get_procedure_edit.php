<?php
require 'database.php';
$procedure_id = isset($_GET['procedure_id']) ? intval($_GET['procedure_id']) : 0;
$invoice_id = isset($_GET['invoice_id']) ? intval($_GET['invoice_id']) : 0;
$proc = null;
if ($procedure_id) {
    $stmt = $pdo->prepare('SELECT * FROM procedures WHERE id = :id');
    $stmt->execute(['id'=>$procedure_id]);
    $proc = $stmt->fetch(PDO::FETCH_ASSOC);
} elseif ($invoice_id) {
    $stmt = $pdo->prepare('SELECT * FROM procedures WHERE invoice_id = :inv');
    $stmt->execute(['inv'=>$invoice_id]);
    $proc = $stmt->fetch(PDO::FETCH_ASSOC);
}
// load invoice if linked or provided
$invoice = null;
$linked_invoice_id = $invoice_id ?: ($proc['invoice_id'] ?? 0);
if ($linked_invoice_id) {
  try {
    $stmt = $pdo->prepare('SELECT * FROM invoices WHERE id = :id');
    $stmt->execute(['id' => $linked_invoice_id]);
    $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
  } catch (Exception $e) { $invoice = null; }
}

// decode JSON arrays for UI
$canals = [];
$implants = [];
$orthodontic_visits = [];
if (!empty($proc['canals_json'])) {
    $canals = json_decode($proc['canals_json'], true) ?: [];
}
if (!empty($proc['implant_rows'])) {
    $implants = json_decode($proc['implant_rows'], true) ?: [];
}
if (!empty($proc['orthodontic_visits'])) {
    $orthodontic_visits = json_decode($proc['orthodontic_visits'], true) ?: [];
}

// Determine procedure type for conditional display (robust utf-8 matching)
$procedure_type = '';
if ($proc && isset($proc['procedure_name'])) {
  $name = mb_strtolower($proc['procedure_name'], 'UTF-8');
  if (mb_strpos($name, 'حش') !== false && (mb_strpos($name, 'تجميل') !== false || mb_strpos($name, 'اعتيادية') !== false)) {
    $procedure_type = 'filling';
  } elseif (mb_strpos($name, 'حش') !== false && mb_strpos($name, 'جذر') !== false) {
    $procedure_type = 'root';
  } elseif (mb_strpos($name, 'تركيب') !== false || mb_strpos($name, 'تركيبات') !== false || mb_strpos($name, 'ثابتة') !== false) {
    $procedure_type = 'prosthesis';
  } elseif (mb_strpos($name, 'زرع') !== false || mb_strpos($name, 'زراعة') !== false) {
    $procedure_type = 'implant';
  } elseif (mb_strpos($name, 'تقويم') !== false) {
    $procedure_type = 'orthodontic';
  }
}
// load invoice if linked or provided
$invoice = null;
$patient_name = '';
$linked_invoice_id = $invoice_id ?: ($proc['invoice_id'] ?? 0);
if ($linked_invoice_id) {
  try {
    $stmt = $pdo->prepare('SELECT * FROM invoices WHERE id = :id');
    $stmt->execute(['id' => $linked_invoice_id]);
    $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // جلب اسم المريض من جدول patients
    if ($invoice && !empty($invoice['patient_id'])) {
      $stmt2 = $pdo->prepare('SELECT full_name FROM patients WHERE id = :patient_id');
      $stmt2->execute(['patient_id' => $invoice['patient_id']]);
      $patient_row = $stmt2->fetch(PDO::FETCH_ASSOC);
      $patient_name = $patient_row['full_name'] ?? '';
    }
  } catch (Exception $e) { 
    $invoice = null; 
    $patient_name = '';
  }
}

// load lookup lists
$procedure_types = $filling_types = $filling_colors = $sealer_types = $final_filling_types = [];
$prosthesis_types = $prosthesis_colors = $shade_guides = $implant_types = $final_prosthesis_colors = [];
try { $procedure_types = $pdo->query("SELECT name FROM procedure_types ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}
try { $filling_types = $pdo->query("SELECT name FROM filling_types ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}
try { $filling_colors = $pdo->query("SELECT name FROM filling_colors ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}
try { $sealer_types = $pdo->query("SELECT name FROM sealer_types ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}
try { $final_filling_types = $pdo->query("SELECT name FROM final_filling_types ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}
try { $prosthesis_types = $pdo->query("SELECT name FROM prosthesis_types ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}
try { $labs = $pdo->query("SELECT name FROM labs ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}
try { $prosthesis_colors = $pdo->query("SELECT name FROM prosthesis_colors ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}
try { $shade_guides = $pdo->query("SELECT name FROM shade_guides ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}
try { $implant_types = $pdo->query("SELECT name FROM implant_types ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}
// load implant brands for implant rows
$implant_brands = [];
try { $implant_brands = $pdo->query("SELECT name FROM implant_brands ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}
try { $final_prosthesis_colors = $pdo->query("SELECT name FROM final_prosthesis_colors ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}
// load canal lists for root canals UI
$canal_options = [];
$canal_sizes = [];
try { $canal_options = $pdo->query("SELECT name FROM canals ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}
try { $canal_sizes = $pdo->query("SELECT value FROM canal_sizes ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}
// load distinct implant_final_type values from procedures for use as implant_final_color options per request
$implant_final_type_values = [];
try {
    $implant_final_type_values = $pdo->query("SELECT name FROM final_prosthesis_types ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    echo "DB Error: " . $e->getMessage();
}

// load orthodontic wire sizes and types
$orthodontic_wire_sizes = [];
$orthodontic_wire_types = [];
try { $orthodontic_wire_sizes = $pdo->query("SELECT size FROM orthodontic_wire_sizes ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}
try { $orthodontic_wire_types = $pdo->query("SELECT type FROM orthodontic_wire_types ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}

// helper: safe echo (used in template)
function e($v){ return htmlspecialchars($v ?? ''); }

// دمج البيانات القديمة مع الجديدة للحشوات النهائية
$final_fillings = [];
if (!empty($proc['final_fillings_data'])) {
    $final_fillings = json_decode($proc['final_fillings_data'], true);
    if (!is_array($final_fillings)) $final_fillings = [];
}
// إضافة البيانات القديمة إذا لم يكن هناك JSON
if (empty($final_fillings) && (!empty($proc['final_filling_type']) || !empty($proc['filling_color']))) {
    $final_fillings[] = [
        'type' => $proc['final_filling_type'] ?? '',
        'color' => $proc['filling_color'] ?? '',
        'notes' => ''
    ];
}

// دمج البيانات القديمة مع الجديدة للتركيبات
$prosthesis_rows = [];
if (!empty($proc['prosthesis_rows'])) {
    $prosthesis_rows = json_decode($proc['prosthesis_rows'], true);
    if (!is_array($prosthesis_rows)) $prosthesis_rows = [];
}
// إضافة البيانات القديمة إذا لم يكن هناك JSON
if (empty($prosthesis_rows) && (!empty($proc['prosthesis_type']) || !empty($proc['prosthesis_color']))) {
    $prosthesis_rows[] = [
        'type' => $proc['prosthesis_type'] ?? '',
        'color' => $proc['prosthesis_color'] ?? '',
        'notes' => ''
    ];
}

?>
<!-- إضافة مكتبات Flatpickr -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://npmcdn.com/flatpickr/dist/themes/material_blue.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://npmcdn.com/flatpickr/dist/l10n/ar.js"></script>
<div class="modal" style="position:fixed; inset:0; display:flex; align-items:center; justify-content:center; background:rgba(0,0,0,0.65); z-index:9999; backdrop-filter: blur(3px);" onclick="if(event.target === this) this.remove()">
    <div class="procedure-edit-modal-content" style="background:linear-gradient(to bottom, #ffffff 0%, #f8f9fa 100%); padding:24px; border-radius:16px; width:95%; max-width:1400px; max-height:90vh; overflow:auto; direction:rtl; box-shadow:0 20px 60px rgba(0,0,0,0.3), 0 0 0 1px rgba(0,0,0,0.05);">
    <form id="procedureEditorForm" method="post" action="update_procedure.php" enctype="multipart/form-data">
  <div style="position:sticky;top:0;display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;background:linear-gradient(135deg, #667eea 0%, #764ba2 100%);z-index:10002;padding:16px 20px;border-radius:12px;box-shadow:0 4px 15px rgba(102,126,234,0.3);">
        <h4 style="margin:0;color:#fff;font-size:22px;font-weight:600;letter-spacing:0.5px;"><?php echo $proc ? '✏️ تعديل الإجراء' : '➕ إضافة إجراء جديد'; ?></h4>
  <div style="display:flex;gap:10px;align-items:center;">
          <button type="button" class="btn btn-sm" style="background:#fff;color:#667eea;border:none;padding:8px 16px;border-radius:8px;font-weight:600;transition:all 0.3s;box-shadow:0 2px 8px rgba(0,0,0,0.1);" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 4px 12px rgba(0,0,0,0.15)';" onmouseout="this.style.transform='';this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)';" onclick="this.closest('.modal').remove()">إغلاق</button>
          <button type="submit" class="btn btn-sm" style="background:#10b981;color:#fff;border:none;padding:8px 20px;border-radius:8px;font-weight:600;transition:all 0.3s;box-shadow:0 2px 8px rgba(16,185,129,0.3);" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 4px 12px rgba(16,185,129,0.4)';" onmouseout="this.style.transform='';this.style.boxShadow='0 2px 8px rgba(16,185,129,0.3)';">💾 حفظ</button>
        </div>
      </div>
<div style="background:linear-gradient(135deg, #667eea15 0%, #764ba215 100%);border:2px solid #667eea40;padding:14px 20px;border-radius:12px;margin-bottom:20px;display:flex;align-items:center;gap:12px;box-shadow:0 2px 10px rgba(102,126,234,0.1);">
  <span style="font-size:28px;">👤</span>
  <div>
    <div style="font-size:12px;color:#6b7280;font-weight:500;margin-bottom:2px;">اسم المريض</div>
    <div style="font-size:20px;font-weight:700;color:#1f2937;"><?php echo htmlspecialchars($patient_name); ?></div>
  </div>
</div>      <input type="hidden" name="procedure_id" value="<?php echo intval($proc['id'] ?? 0); ?>">
      <input type="hidden" name="invoice_id" value="<?php echo intval($linked_invoice_id ?? 0); ?>">
      <input type="hidden" name="patient_id" value="<?php echo intval($invoice['patient_id'] ?? ($proc['patient_id'] ?? 0)); ?>">
      <!-- invoice editor: moved to top so it appears above chart and attachments -->
      <div style="margin-bottom:20px;">
        <div style="background:linear-gradient(135deg, #3b82f615 0%, #2563eb15 100%);border:2px solid #3b82f640;padding:20px;border-radius:16px;box-shadow:0 8px 20px rgba(59,130,246,0.12);">
          <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px;">
            <span style="font-size:28px;">💰</span>
            <strong style="font-size:18px;color:#1e40af;font-weight:700;">تحرير الفاتورة والإجراء المرتبط</strong>
          </div>
          <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(250px, 1fr));gap:16px;margin-bottom:16px;">
            <div style="background:#fff;padding:14px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);">
              <label class="small" style="display:block;margin-bottom:8px;color:#6b7280;font-weight:600;font-size:13px;">💵 المبلغ الإجمالي</label>
              <input class="form-control money-input" name="invoice_total" value="<?php echo rtrim(rtrim(e($invoice['total_amount'] ?? ''), '0'), '.'); ?>" autocomplete="off" style="border:2px solid #e5e7eb;border-radius:10px;padding:10px 14px;font-size:16px;font-weight:600;transition:all 0.3s;" onfocus="this.style.borderColor='#3b82f6';this.style.boxShadow='0 0 0 3px rgba(59,130,246,0.1)';" onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none';">
            </div>
             <div style="background:#fff;padding:14px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);">
              <label class="small" style="display:block;margin-bottom:8px;color:#6b7280;font-weight:600;font-size:13px;">✅ المبلغ المدفوع</label>
              <input class="form-control money-input" name="invoice_paid" value="<?php echo rtrim(rtrim(e($invoice['paid_amount'] ?? ''), '0'), '.'); ?>" autocomplete="off" style="border:2px solid #e5e7eb;border-radius:10px;padding:10px 14px;font-size:16px;font-weight:600;transition:all 0.3s;" onfocus="this.style.borderColor='#10b981';this.style.boxShadow='0 0 0 3px rgba(16,185,129,0.1)';" onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none';">
            </div>
          </div>
          <div style="background:#fff;padding:14px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
            <label class="small" style="display:block;margin-bottom:8px;color:#6b7280;font-weight:600;font-size:13px;">📅 التاريخ (الإجراء والفاتورة)</label>
            <input type="text" class="form-control" name="unified_date" id="editUnifiedDate" value="<?php echo e($invoice['invoice_date'] ?? ''); ?>" autocomplete="off" readonly style="cursor:pointer;background:#fff;border:2px solid #e5e7eb;border-radius:10px;padding:10px 14px;font-size:15px;transition:all 0.3s;" onfocus="this.style.borderColor='#8b5cf6';this.style.boxShadow='0 0 0 3px rgba(139,92,246,0.1)';" onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none';">
          </div>
          <div style="background:#fff;padding:14px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);">
            <label class="small" style="display:block;margin-bottom:8px;color:#6b7280;font-weight:600;font-size:13px;">📝 ملاحظات الاجراء</label>
            <textarea class="form-control" name="invoice_notes" style="min-height:80px;border:2px solid #e5e7eb;border-radius:10px;padding:10px 14px;font-size:14px;resize:vertical;transition:all 0.3s;" onfocus="this.style.borderColor='#f59e0b';this.style.boxShadow='0 0 0 3px rgba(245,158,11,0.1)';" onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none';"><?php echo e($invoice['notes'] ?? ''); ?></textarea>
          </div>

        </div>
      </div>
  <div style="display:grid; grid-template-columns: 1fr; gap:20px;">
        <div style="background:linear-gradient(135deg, #10b98115 0%, #059669 15 100%);border:2px solid #10b98140;padding:20px;border-radius:16px;box-shadow:0 8px 20px rgba(16,185,129,0.12);">
          <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px;">
            <span style="font-size:28px;">🦷</span>
            <strong style="font-size:18px;color:#065f46;font-weight:700;">تفاصيل الإجراء ومخطط الأسنان</strong>
          </div>
          <!-- procedure_name removed from UI per request; keep as hidden input to preserve data on submit -->
          <input type="hidden" name="procedure_name" value="<?php echo e($proc['procedure_name'] ?? ''); ?>">
          <!-- ملاحظات الإجراء أُزيلت حسب الطلب؛ نعرض المرفقات الحالية مع أزرار للحذف أدناه -->
          <!-- existing attachments moved below dental chart per request (placeholder here removed) -->

          <?php if ($procedure_type === 'filling'): // cosmetic filling handled via table below - fields removed ?>
            <!-- filling_type and composite_filling_color removed; use cosmetic fillings table below -->
          <?php endif; ?>

          <?php if ($procedure_type === 'root'): // root canal specific fields ?>
            <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
              <label style="display:block;margin-bottom:10px;color:#374151;font-weight:600;font-size:14px;">🔬 نوع السيلر</label>
              <select class="form-control" name="sealer_type" style="border:2px solid #e5e7eb;border-radius:10px;padding:10px 14px;font-size:14px;transition:all 0.3s;" onfocus="this.style.borderColor='#10b981';this.style.boxShadow='0 0 0 3px rgba(16,185,129,0.1)';" onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none';">
                <option value="">-- اختر --</option>
                <?php foreach ($sealer_types as $st): ?>
                  <option value="<?php echo e($st); ?>" <?php if(($proc['sealer_type'] ?? '')===$st) echo 'selected'; ?>><?php echo e($st); ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
              <h6 style="margin:0 0 14px 0;color:#374151;font-weight:700;font-size:16px;display:flex;align-items:center;gap:8px;"><span>📍</span> قنوات الجذر</h6>
              <div id="canalsContainer">
                <?php if (!empty($canals) && is_array($canals)): foreach ($canals as $c): ?>
                  <div class="canal-row" style="display:grid;grid-template-columns:2fr 1fr 1.5fr 1fr auto;gap:10px;margin-bottom:10px;padding:12px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;">
                    <select name="canal[]" class="form-control" style="border:2px solid #e5e7eb;border-radius:8px;padding:8px 10px;font-size:13px;">
                      <option value="">-- اختر قناة --</option>
                      <?php foreach ($canal_options as $co): ?>
                        <option value="<?php echo e($co); ?>" <?php if(($c['canal'] ?? '')===$co) echo 'selected'; ?>><?php echo e($co); ?></option>
                      <?php endforeach; ?>
                    </select>
                    <input name="wl[]" placeholder="WL" class="form-control" value="<?php echo e($c['wl'] ?? ''); ?>" autocomplete="off" style="border:2px solid #e5e7eb;border-radius:8px;padding:8px 10px;font-size:13px;">
                    <select name="size[]" class="form-control" style="border:2px solid #e5e7eb;border-radius:8px;padding:8px 10px;font-size:13px;">
                      <option value="">-- اختر الحجم --</option>
                      <?php foreach ($canal_sizes as $cs): ?>
                        <option value="<?php echo e($cs); ?>" <?php if(($c['size'] ?? '')===$cs) echo 'selected'; ?>><?php echo e($cs); ?></option>
                      <?php endforeach; ?>
                    </select>
                    <input name="rp[]" placeholder="RP" class="form-control" value="<?php echo e($c['rp'] ?? ''); ?>" autocomplete="off" style="border:2px solid #e5e7eb;border-radius:8px;padding:8px 10px;font-size:13px;">
                    <button type="button" class="btn btn-sm" style="background:#ef4444;color:#fff;border:none;padding:8px 12px;border-radius:8px;font-weight:600;white-space:nowrap;" onclick="this.parentNode.remove()">🗑️ حذف</button>
                  </div>
                <?php endforeach; endif; ?>
              </div>
              <button type="button" class="btn btn-sm" style="background:#10b981;color:#fff;border:none;padding:8px 16px;border-radius:8px;font-weight:600;margin-top:8px;" id="addCanalBtn">➕ إضافة قناة</button>
            </div>

            <!-- جدول الحشوات النهائية الجديد -->
            <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
              <h6 style="margin:0 0 14px 0;color:#374151;font-weight:700;font-size:16px;display:flex;align-items:center;gap:8px;"><span>🔹</span> الحشوات النهائية</h6>
              <div style="overflow-x: auto; -webkit-overflow-scrolling: touch; width: 100%;border-radius:10px;border:1px solid #e5e7eb;">
                <table class="table table-sm table-bordered" id="finalFillingsTable" style="width: 100%; table-layout: auto; white-space: nowrap;margin-bottom:0;border-radius:10px;overflow:hidden;">
                  <thead>
                    <tr style="background:linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);">
                      <th style="min-width: 100px; width: 30%;color:#fff;font-weight:600;padding:12px;border:none;">نوع الحشوة</th>
                      <th style="min-width: 80px; width: 25%;color:#fff;font-weight:600;padding:12px;border:none;">اللون</th>
                      <th style="min-width: 100px; width: 30%;color:#fff;font-weight:600;padding:12px;border:none;">ملاحظات</th>
                      <th style="width: 30px; min-width: 30px;color:#fff;font-weight:600;padding:12px;border:none;">حذف</th>
                    </tr>
                  </thead>
                <tbody id="finalFillingsBody">
                  <?php if (!empty($final_fillings)): foreach ($final_fillings as $idx => $ff): 
                    // معالجة اللون إذا كان array
                    $saved_color = $ff['color'] ?? '';
                    if (is_array($saved_color)) {
                        $saved_color = !empty($saved_color[0]) ? $saved_color[0] : '';
                    }
                  ?>
                  <tr style="background:#f9fafb;transition:all 0.2s;" onmouseover="this.style.background='#eff6ff'" onmouseout="this.style.background='#f9fafb'">
                    <td style="white-space: normal;padding:10px;">
                      <select name="final_filling_type[]" class="form-control form-control-sm" style="border:2px solid #e5e7eb;border-radius:8px;padding:6px 10px;font-size:13px;">
                        <option value="">-- اختر --</option>
                        <?php foreach ($filling_types as $ft): ?>
                          <option value="<?php echo e($ft); ?>" <?php if(($ff['type'] ?? '') === $ft) echo 'selected'; ?>><?php echo e($ft); ?></option>
                        <?php endforeach; ?>
                      </select>
                    </td>
                    <td style="white-space: normal;padding:10px;">
                      <select name="filling_color[]" class="form-control form-control-sm" style="border:2px solid #e5e7eb;border-radius:8px;padding:6px 10px;font-size:13px;">
                        <option value="">-- اختر --</option>
                        <?php foreach ($filling_colors as $fc): ?>
                          <option value="<?php echo e($fc); ?>" <?php if($saved_color === $fc) echo 'selected'; ?>><?php echo e($fc); ?></option>
                        <?php endforeach; ?>
                      </select>
                    </td>
                    <td style="white-space: normal;padding:10px;"><input type="text" name="filling_notes[]" class="form-control form-control-sm" value="<?php echo e($ff['notes'] ?? ''); ?>" placeholder="ملاحظات" style="width: 100%; max-width: 100%;border:2px solid #e5e7eb;border-radius:8px;padding:6px 10px;font-size:13px;"></td>
                    <td style="padding:10px;text-align:center;"><button type="button" class="btn btn-sm" style="background:#ef4444;color:#fff;border:none;padding:6px 10px;border-radius:6px;font-weight:600;" onclick="this.closest('tr').remove()">×</button></td>
                  </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
            <button type="button" class="btn btn-sm" style="background:#10b981;color:#fff;border:none;padding:8px 16px;border-radius:8px;font-weight:600;margin-top:8px;" id="addFinalFillingBtn">➕ إضافة حشوة</button>
            </div>
          <?php endif; ?>

          <?php if ($procedure_type === 'prosthesis'): // prosthesis fields ?>
            <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
              <label style="display:block;margin-bottom:10px;color:#374151;font-weight:600;font-size:14px;">🎨 Shade Guide</label>
              <select class="form-control" name="prosthesis_shade" style="border:2px solid #e5e7eb;border-radius:10px;padding:10px 14px;font-size:14px;transition:all 0.3s;" onfocus="this.style.borderColor='#8b5cf6';this.style.boxShadow='0 0 0 3px rgba(139,92,246,0.1)';" onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none';">
                <option value="">-- اختر --</option>
                <?php foreach ($shade_guides as $sg): ?>
                  <option value="<?php echo e($sg); ?>" <?php if(($proc['prosthesis_shade'] ?? '')===$sg) echo 'selected'; ?>><?php echo e($sg); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
              <label style="display:block;margin-bottom:10px;color:#374151;font-weight:600;font-size:14px;">🏥 اسم المختبر</label>
              <select class="form-control" name="prosthesis_lab" style="border:2px solid #e5e7eb;border-radius:10px;padding:10px 14px;font-size:14px;transition:all 0.3s;" onfocus="this.style.borderColor='#f59e0b';this.style.boxShadow='0 0 0 3px rgba(245,158,11,0.1)';" onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none';">
                <option value="">-- اختر المختبر --</option>
                <?php foreach ($labs as $lab): ?>
                  <option value="<?php echo e($lab); ?>" <?php if(($proc['prosthesis_lab'] ?? '') === $lab) echo 'selected'; ?>><?php echo e($lab); ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- جدول التركيبات الجديد -->
            <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
              <h6 style="margin:0 0 14px 0;color:#374151;font-weight:700;font-size:16px;display:flex;align-items:center;gap:8px;"><span>🔷</span> تفاصيل التركيبات</h6>
              <div style="overflow-x: auto; -webkit-overflow-scrolling: touch; width: 100%;border-radius:10px;border:1px solid #e5e7eb;">
                <table class="table table-sm table-bordered" id="prosthesisTable" style="width: 100%; table-layout: auto; white-space: nowrap;margin-bottom:0;border-radius:10px;overflow:hidden;">
                  <thead>
                    <tr style="background:linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                      <th style="min-width: 100px; width: 30%;color:#fff;font-weight:600;padding:12px;border:none;">نوع التركيبة</th>
                      <th style="min-width: 80px; width: 25%;color:#fff;font-weight:600;padding:12px;border:none;">اللون</th>
                      <th style="min-width: 120px; width: 35%;color:#fff;font-weight:600;padding:12px;border:none;">ملاحظات</th>
                      <th style="width: 30px; min-width: 30px;color:#fff;font-weight:600;padding:12px;border:none;">حذف</th>
                    </tr>
                  </thead>
                  <tbody id="prosthesisBody">
                    <?php if (!empty($prosthesis_rows)): foreach ($prosthesis_rows as $idx => $pr): ?>
                    <tr style="background:#f9fafb;transition:all 0.2s;" onmouseover="this.style.background='#f3e8ff'" onmouseout="this.style.background='#f9fafb'">
                      <td style="white-space: normal;padding:10px;">
                        <select name="prosthesis_type[]" class="form-control form-control-sm" style="border:2px solid #e5e7eb;border-radius:8px;padding:6px 10px;font-size:13px;">
                          <option value="">-- اختر --</option>
                          <?php foreach ($prosthesis_types as $pt): ?>
                            <option value="<?php echo e($pt); ?>" <?php if(($pr['type'] ?? '') === $pt) echo 'selected'; ?>><?php echo e($pt); ?></option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                      <td style="white-space: normal;padding:10px;">
                        <select name="prosthesis_color[]" class="form-control form-control-sm" style="border:2px solid #e5e7eb;border-radius:8px;padding:6px 10px;font-size:13px;">
                          <option value="">-- اختر --</option>
                          <?php foreach ($prosthesis_colors as $pc): ?>
                            <option value="<?php echo e($pc); ?>" <?php if(($pr['color'] ?? '') === $pc) echo 'selected'; ?>><?php echo e($pc); ?></option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                      <td style="white-space: normal;padding:10px;"><input type="text" name="prosthesis_notes[]" class="form-control form-control-sm" value="<?php echo e($pr['notes'] ?? ''); ?>" placeholder="ملاحظات" style="width: 100%; max-width: 100%;border:2px solid #e5e7eb;border-radius:8px;padding:6px 10px;font-size:13px;"></td>
                      <td style="padding:10px;text-align:center;"><button type="button" class="btn btn-sm" style="background:#ef4444;color:#fff;border:none;padding:6px 10px;border-radius:6px;font-weight:600;" onclick="this.closest('tr').remove()">×</button></td>
                    </tr>
                    <?php endforeach; endif; ?>
                  </tbody>
                </table>
              </div>
              <button type="button" class="btn btn-sm" style="background:#10b981;color:#fff;border:none;padding:8px 16px;border-radius:8px;font-weight:600;margin-top:8px;" id="addProsthesisBtn">➕ إضافة تركيبة</button>
            </div>
          <?php endif; ?>

          <?php if ($procedure_type === 'implant'): // implant fields ?>
           <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
            <label style="display:block;margin-bottom:10px;color:#374151;font-weight:600;font-size:14px;">🦴 هل تم استخدام bone graft؟</label>
            <select class="form-control" name="used_bone_graft" style="border:2px solid #e5e7eb;border-radius:10px;padding:10px 14px;font-size:14px;transition:all 0.3s;" onfocus="this.style.borderColor='#06b6d4';this.style.boxShadow='0 0 0 3px rgba(6,182,212,0.1)';" onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none';">
              <option value="لا" <?php if(($proc['used_bone_graft'] ?? '') === 'لا') echo 'selected'; ?>>لا</option>
              <option value="نعم" <?php if(($proc['used_bone_graft'] ?? '') === 'نعم') echo 'selected'; ?>>نعم</option>
            </select>
          </div>

          <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
            <label style="display:block;margin-bottom:10px;color:#374151;font-weight:600;font-size:14px;">🔧 نوع التركيبة النهائي</label>
            <select class="form-control" name="implant_final_type" style="border:2px solid #e5e7eb;border-radius:10px;padding:10px 14px;font-size:14px;transition:all 0.3s;" onfocus="this.style.borderColor='#8b5cf6';this.style.boxShadow='0 0 0 3px rgba(139,92,246,0.1)';" onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none';">
              <option value="">-- اختر --</option>
              <?php foreach ($implant_final_type_values as $it): ?>
                <option value="<?php echo e($it); ?>" <?php if(($proc['implant_final_type'] ?? '')===$it) echo 'selected'; ?>>
                  <?php echo e($it); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
            <label style="display:block;margin-bottom:10px;color:#374151;font-weight:600;font-size:14px;">🎨 لون التركيبة النهائي</label>
            <select class="form-control" name="implant_final_color" style="border:2px solid #e5e7eb;border-radius:10px;padding:10px 14px;font-size:14px;transition:all 0.3s;" onfocus="this.style.borderColor='#f59e0b';this.style.boxShadow='0 0 0 3px rgba(245,158,11,0.1)';" onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none';">
              <option value="">-- اختر --</option>
              <?php foreach ($prosthesis_colors as $pc): ?>
                <option value="<?php echo e($pc); ?>" <?php if(($proc['implant_final_color'] ?? '')===$pc) echo 'selected'; ?>><?php echo e($pc); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
            <label style="display:block;margin-bottom:10px;color:#374151;font-weight:600;font-size:14px;">🏥 اسم المختبر</label>
            <select class="form-control" name="implant_lab_name" style="border:2px solid #e5e7eb;border-radius:10px;padding:10px 14px;font-size:14px;transition:all 0.3s;" onfocus="this.style.borderColor='#10b981';this.style.boxShadow='0 0 0 3px rgba(16,185,129,0.1)';" onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none';">
              <option value="">-- اختر المختبر --</option>
              <?php foreach ($labs as $lab): ?>
                <option value="<?php echo e($lab); ?>" <?php if(($proc['implant_lab_name'] ?? '') === $lab) echo 'selected'; ?>><?php echo e($lab); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
            <h6 style="margin:0 0 14px 0;color:#374151;font-weight:700;font-size:16px;display:flex;align-items:center;gap:8px;"><span>📋</span> سجل الزراعات</h6>
            <div style="overflow-x:auto;border-radius:10px;border:1px solid #e5e7eb;">
              <table class="table table-sm mb-0" id="implantsTable" style="width:100%;margin-bottom:0;border-radius:10px;overflow:hidden;">
                <thead>
                  <tr style="background:linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);">
                    <th style="width:150px;color:#fff;font-weight:600;padding:12px;border:none;">النوع</th>
                    <th style="width:120px;color:#fff;font-weight:600;padding:12px;border:none;">الشركة</th>
                    <th style="width:80px;color:#fff;font-weight:600;padding:12px;border:none;">الطول</th>
                    <th style="width:80px;color:#fff;font-weight:600;padding:12px;border:none;">القطر</th>
                    <th style="width:80px;color:#fff;font-weight:600;padding:12px;border:none;">رقم السن</th>
                    <th style="min-width:40px;color:#fff;font-weight:600;padding:12px;border:none;">ملاحظات</th>
                    <th style="width:80px;text-align:center;color:#fff;font-weight:600;padding:12px;border:none;">إجراءات</th>
                  </tr>
                </thead>
                <tbody id="implantsContainer">
                  <?php if (!empty($implants) && is_array($implants)): foreach ($implants as $r): ?>
                    <tr class="implant-row" style="background:#f9fafb;transition:all 0.2s;" onmouseover="this.style.background='#cffafe'" onmouseout="this.style.background='#f9fafb'">
                      <td style="padding:10px;">
                        <select name="implant_type[]" class="form-control form-control-sm" style="border:2px solid #e5e7eb;border-radius:8px;padding:6px 10px;font-size:13px;">
                          <option value="">-- اختر نوع --</option>
                          <?php foreach ($implant_types as $it): ?>
                            <option value="<?php echo e($it); ?>" <?php if(($r['type'] ?? '')===$it) echo 'selected'; ?>><?php echo e($it); ?></option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                      <td style="padding:10px;">
                        <select name="implant_brand[]" class="form-control form-control-sm" style="border:2px solid #e5e7eb;border-radius:8px;padding:6px 10px;font-size:13px;">
                          <option value="">-- اختر الشركة --</option>
                          <?php foreach ($implant_brands as $ib): ?>
                            <option value="<?php echo e($ib); ?>" <?php if(($r['brand'] ?? '')===$ib) echo 'selected'; ?>><?php echo e($ib); ?></option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                      <td style="padding:10px;"><input name="implant_length[]" placeholder="الطول" class="form-control form-control-sm" value="<?php echo e($r['length'] ?? ''); ?>" style="border:2px solid #e5e7eb;border-radius:8px;padding:6px 10px;font-size:13px;"></td>
                      <td style="padding:10px;"><input name="implant_diameter[]" placeholder="القطر" class="form-control form-control-sm" value="<?php echo e($r['diameter'] ?? ''); ?>" style="border:2px solid #e5e7eb;border-radius:8px;padding:6px 10px;font-size:13px;"></td>
                     <td style="padding:10px;">
                        <input name="implant_tooth[]" readonly placeholder="اختر السن" class="form-control form-control-sm implant-tooth-input" value="<?php echo e($r['tooth'] ?? $r['tooth_number'] ?? ''); ?>" style="cursor:pointer;background:#fff;border:2px solid #e5e7eb;border-radius:8px;padding:6px 10px;font-size:13px;" onclick="openImplantToothSelector(this)">
                      </td>
                      <td style="padding:10px;"><input name="implant_notes[]" placeholder="ملاحظات" class="form-control form-control-sm" value="<?php echo e($r['notes'] ?? ''); ?>" style="border:2px solid #e5e7eb;border-radius:8px;padding:6px 10px;font-size:13px;"></td>
                      <td style="text-align:center;padding:10px;">
                        <button type="button" class="btn btn-sm" style="background:#ef4444;color:#fff;border:none;padding:6px 10px;border-radius:6px;font-weight:600;" onclick="this.closest('tr').remove()">🗑️</button>
                      </td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
            <button type="button" class="btn btn-sm" style="background:#10b981;color:#fff;border:none;padding:8px 16px;border-radius:8px;font-weight:600;margin-top:8px;" id="addImplantBtn">➕ إضافة سطر زراعة</button>
          </div>
          <?php endif; ?>

          <?php if ($procedure_type === 'orthodontic'): // orthodontic fields ?>
            <div style="background:linear-gradient(135deg, #3b82f615 0%, #2563eb15 100%);border:2px solid #3b82f640;padding:20px;border-radius:16px;margin-bottom:20px;box-shadow:0 4px 15px rgba(59,130,246,0.1);">
              <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px;">
                <span style="font-size:28px;">🦷</span>
                <h5 style="margin:0;color:#1e40af;font-size:18px;font-weight:700;">معلومات التقويم</h5>
              </div>

              <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
                <label style="display:block;margin-bottom:10px;color:#374151;font-weight:600;font-size:14px;">📝 شكوى المريض الرئيسية</label>
                <textarea class="form-control" name="chief_complaint" style="min-height:80px;border:2px solid #e5e7eb;border-radius:10px;padding:10px 14px;font-size:14px;resize:vertical;transition:all 0.3s;" placeholder="أدخل شكوى المريض الرئيسية..." onfocus="this.style.borderColor='#3b82f6';this.style.boxShadow='0 0 0 3px rgba(59,130,246,0.1)';" onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none';"><?php echo e($proc['chief_complaint'] ?? ''); ?></textarea>
              </div>

              <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
                <label style="display:block;margin-bottom:10px;color:#374151;font-weight:600;font-size:14px;">🔬 التشخيص</label>
                <textarea class="form-control" name="diagnosis" style="min-height:80px;border:2px solid #e5e7eb;border-radius:10px;padding:10px 14px;font-size:14px;resize:vertical;transition:all 0.3s;" placeholder="أدخل التشخيص..." onfocus="this.style.borderColor='#10b981';this.style.boxShadow='0 0 0 3px rgba(16,185,129,0.1)';" onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none';"><?php echo e($proc['diagnosis'] ?? ''); ?></textarea>
              </div>

              <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
                <h6 style="margin:0 0 14px 0;color:#374151;font-weight:700;font-size:16px;display:flex;align-items:center;gap:8px;"><span>📅</span> زيارات التقويم</h6>
                <div style="overflow-x:auto;border-radius:10px;border:1px solid #e5e7eb;">
                  <table class="table table-sm mb-0 orthodontic-visits-compact" id="orthodonticVisitsTable">
                    <thead style="background:#eaf1fb;">
                      <tr>
                        <th rowspan="2" style="vertical-align: middle;">التاريخ واليوم</th>
                        <th rowspan="2" style="vertical-align: middle;">رقم الزيارة</th>
                        <th colspan="2">حجم الواير</th>
                        <th colspan="2">نوع الواير</th>
                        <th rowspan="2" style="vertical-align: middle;">ملاحظات</th>
                        <th rowspan="2" style="vertical-align: middle;">إجراءات</th>
                      </tr>
                      <tr>
                        <th>فك علوي</th>
                        <th>فك سفلي</th>
                        <th>فك علوي</th>
                        <th>فك سفلي</th>
                      </tr>
                    </thead>
                    <tbody id="orthodonticVisitsBody">
                      <?php if (!empty($orthodontic_visits) && is_array($orthodontic_visits)): ?>
  <?php 
  $visit_index = 0;
  foreach ($orthodontic_visits as $visit): 
    $visit_index++;
    $unique_id = 'ortho_edit_date_' . $visit_index . '_' . uniqid();
  ?>
    <tr>
      <td>
        <input type="text" 
               id="<?php echo $unique_id; ?>" 
               name="visit_date[]" 
               class="form-control form-control-sm orthodontic-date-picker-edit" 
               value="<?php echo e($visit['visit_date'] ?? date('d/m/Y').' ('.date('l').')'); ?>" 
               placeholder="اختر التاريخ..." 
               readonly 
               style="cursor: pointer; background: white;">
      </td>
      <td style="text-align:center;">
        <input type="number" name="visit_number[]" class="form-control form-control-sm" value="<?php echo e($visit['visit_number'] ?? ''); ?>" min="1" style="text-align:center;">
      </td>
      <td>
        <select name="wire_size_upper[]" class="form-control form-control-sm">
          <option value="">-- اختر --</option>
          <?php foreach ($orthodontic_wire_sizes as $size): ?>
            <option value="<?php echo e($size); ?>" <?php if(($visit['wire_size_upper'] ?? $visit['wire_size'] ?? '') === $size) echo 'selected'; ?>><?php echo e($size); ?></option>
          <?php endforeach; ?>
        </select>
      </td>
      <td>
        <select name="wire_size_lower[]" class="form-control form-control-sm">
          <option value="">-- اختر --</option>
          <?php foreach ($orthodontic_wire_sizes as $size): ?>
            <option value="<?php echo e($size); ?>" <?php if(($visit['wire_size_lower'] ?? $visit['wire_size'] ?? '') === $size) echo 'selected'; ?>><?php echo e($size); ?></option>
          <?php endforeach; ?>
        </select>
      </td>
      <td>
        <select name="wire_type_upper[]" class="form-control form-control-sm">
          <option value="">-- اختر --</option>
          <?php foreach ($orthodontic_wire_types as $type): ?>
            <option value="<?php echo e($type); ?>" <?php if(($visit['wire_type_upper'] ?? $visit['wire_type'] ?? '') === $type) echo 'selected'; ?>><?php echo e($type); ?></option>
          <?php endforeach; ?>
        </select>
      </td>
      <td>
        <select name="wire_type_lower[]" class="form-control form-control-sm">
          <option value="">-- اختر --</option>
          <?php foreach ($orthodontic_wire_types as $type): ?>
            <option value="<?php echo e($type); ?>" <?php if(($visit['wire_type_lower'] ?? $visit['wire_type'] ?? '') === $type) echo 'selected'; ?>><?php echo e($type); ?></option>
          <?php endforeach; ?>
        </select>
      </td>
      <td>
        <input type="text" name="visit_notes[]" class="form-control form-control-sm" value="<?php echo e($visit['visit_notes'] ?? $visit['notes'] ?? ''); ?>" placeholder="ملاحظات..." autocomplete="off">
      </td>
      <td style="text-align:center;">
        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeOrthodonticVisitRowEdit(this)">حذف</button>
      </td>
    </tr>
  <?php endforeach; ?>
<?php endif; ?>
                    </tbody>
                  </table>
                </div>
                <div style="margin-top:8px;">
                  <button type="button" class="btn btn-sm btn-outline-primary" id="addOrthodonticVisitBtn">
                    <i class="fas fa-plus"></i> إضافة زيارة جديدة
                  </button>
                </div>
              </div>
            </div>
          <?php endif; ?>
          <!-- replaced interactive chart with editable tooth_number field and read-only display chart based on invoice.selected_teeth -->
          <div style="background:linear-gradient(135deg, #8b5cf615 0%, #7c3aed15 100%);border:2px solid #8b5cf640;padding:20px;border-radius:16px;margin-bottom:20px;box-shadow:0 4px 15px rgba(139,92,246,0.1);">
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;">
              <span style="font-size:28px;">🦷</span>
              <strong style="font-size:18px;color:#6b21a8;font-weight:700;">مخطط الأسنان</strong>
            </div>
            <div style="background:#fff;padding:20px;border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,0.05);text-align:center;">
              <div class="dental-chart-display" data-selected="<?php echo e($invoice['selected_teeth'] ?? $proc['tooth_number'] ?? ''); ?>" style="padding:12px;background:linear-gradient(to bottom, #fafafa 0%, #ffffff 100%);border-radius:10px;border:2px solid #e9d5ff;display:inline-block;box-shadow:inset 0 2px 6px rgba(139,92,246,0.05);"></div>
            </div>
          </div>
            <!-- cosmetic fillings editable table (show only for filling procedures) -->
            <?php if ($procedure_type === 'filling'): ?>
            <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
              <h6 style="margin:0 0 14px 0;color:#374151;font-weight:700;font-size:16px;display:flex;align-items:center;gap:8px;"><span>💎</span> تفاصيل الحشوات</h6>
              <div style="overflow-x: auto;border-radius:10px;border:1px solid #e5e7eb;">
                <table id="cosmeticTable" class="table table-sm table-bordered" style="width:100%;margin-bottom:0;border-radius:10px;overflow:hidden;">
                  <thead>
                    <tr style="background:linear-gradient(135deg, #10b981 0%, #059669 100%);">
                      <th style="color:#fff;font-weight:600;padding:12px;border:none;">النوع</th>
                      <th style="color:#fff;font-weight:600;padding:12px;border:none;">اللون</th>
                      <th style="color:#fff;font-weight:600;padding:12px;border:none;">ملاحظات</th>
                      <th style="width:90px;color:#fff;font-weight:600;padding:12px;border:none;">إجراءات</th>
                    </tr>
                  </thead>
                  <tbody>
                  <?php
                    // populate from JSON if exists
                    $cf = [];
                    if (!empty($proc['cosmetic_fillings'])) {
                      $tmp = json_decode($proc['cosmetic_fillings'], true);
                      if (is_array($tmp)) $cf = $tmp;
                    }
                    if (empty($cf)) $cf = [];
                    foreach ($cf as $r):
                  ?>
                    <tr style="background:#f9fafb;transition:all 0.2s;" onmouseover="this.style.background='#d1fae5'" onmouseout="this.style.background='#f9fafb'">
                      <td style="padding:10px;">
                        <select class="form-control form-control-sm cosmetic-type-select" name="cosmetic_type[]" style="border:2px solid #e5e7eb;border-radius:8px;padding:6px 10px;font-size:13px;">
                          <option value="">-- اختر --</option>
                          <?php foreach ($filling_types as $ft): ?>
                            <option value="<?php echo e($ft); ?>" <?php if(($r['type'] ?? '')===$ft) echo 'selected'; ?>><?php echo e($ft); ?></option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                      <td style="padding:10px;">
                        <select class="form-control form-control-sm cosmetic-color-select" name="cosmetic_color[]" style="border:2px solid #e5e7eb;border-radius:8px;padding:6px 10px;font-size:13px;">
                          <option value="">-- اختر --</option>
                          <?php foreach ($filling_colors as $fc): ?>
                            <option value="<?php echo e($fc); ?>" <?php if(($r['color'] ?? '')===$fc) echo 'selected'; ?>><?php echo e($fc); ?></option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                      <td style="padding:10px;"><input class="form-control form-control-sm" name="cosmetic_notes[]" value="<?php echo e($r['notes'] ?? ''); ?>" autocomplete="off" style="border:2px solid #e5e7eb;border-radius:8px;padding:6px 10px;font-size:13px;">
                      </td>
                      <td style="padding:10px;text-align:center;"><button type="button" class="btn btn-sm" style="background:#ef4444;color:#fff;border:none;padding:6px 10px;border-radius:6px;font-weight:600;" onclick="this.closest('tr').remove();">حذف</button></td>
                    </tr>
                  <?php endforeach; ?>
                  </tbody>
              </table>
            </div>
            <button type="button" id="addCosmeticRow" class="btn btn-sm" style="background:#10b981;color:#fff;border:none;padding:8px 16px;border-radius:8px;font-weight:600;margin-top:8px;">➕ إضافة حشوة جديدة</button>
            </div>
            <?php endif; ?>
            <!-- existing attachments will be rendered below -->
            <div id="existingAttachments" style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
              <h6 style="margin:0 0 14px 0;color:#374151;font-weight:700;font-size:16px;display:flex;align-items:center;gap:8px;"><span>📎</span> المرفقات المحفوظة</h6>
              <?php
                // attachments stored as JSON or comma-separated or single path
                $attachments = [];
                if (!empty($proc['attachment'])) {
                    $a = json_decode($proc['attachment'], true);
                    if (is_array($a)) $attachments = $a; else $attachments = array_filter(array_map('trim', explode(',', $proc['attachment'])));
                }
                if (empty($attachments)):
              ?>
                <p style="color:#6b7280;margin:0;text-align:center;padding:20px;background:#f9fafb;border-radius:8px;">لا توجد مرفقات محفوظة</p>
              <?php else:
                foreach ($attachments as $att):
              ?>
                <div class="attach-row" data-path="<?php echo e($att); ?>" style="display:flex;align-items:center;justify-content:space-between;padding:12px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;margin-bottom:8px;transition:all 0.2s;" onmouseover="this.style.background='#eff6ff';this.style.borderColor='#3b82f6'" onmouseout="this.style.background='#f9fafb';this.style.borderColor='#e5e7eb'">
                  <a href="<?php echo e($att); ?>" target="_blank" style="color:#3b82f6;font-weight:500;text-decoration:none;display:flex;align-items:center;gap:8px;"><span>📄</span><?php echo e(basename($att)); ?></a>
                  <button type="button" class="btn btn-sm" style="background:#ef4444;color:#fff;border:none;padding:6px 12px;border-radius:6px;font-weight:600;" onclick="deleteProcedureFile(<?php echo intval($proc['id'] ?? 0); ?>, '<?php echo addslashes($att); ?>', 'attachment', this)">🗑️ حذف</button>
                </div>
              <?php endforeach; endif; ?>
            </div>
          </div>

          <div style="background:linear-gradient(135deg, #f59e0b15 0%, #d9770615 100%);border:2px solid #f59e0b40;padding:20px;border-radius:16px;margin-top:20px;box-shadow:0 4px 15px rgba(245,158,11,0.1);">
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px;">
              <span style="font-size:28px;">📷</span>
              <strong style="font-size:18px;color:#d97706;font-weight:700;">الأشعة</strong>
            </div>
            <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:16px;">
              <label style="display:block;margin-bottom:10px;color:#374151;font-weight:600;font-size:14px;">➕ إضافة أشعة جديدة</label>
              <input type="file" name="procedure_xray[]" class="form-control" multiple style="border:2px solid #e5e7eb;border-radius:10px;padding:10px 14px;font-size:14px;transition:all 0.3s;" onfocus="this.style.borderColor='#f59e0b';this.style.boxShadow='0 0 0 3px rgba(245,158,11,0.1)';" onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none';">
            </div>
            <div style="background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);">
              <label style="display:block;margin-bottom:12px;color:#374151;font-weight:600;font-size:14px;">💾 أشعة محفوظة</label>
              <div id="existingXrays" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:14px;padding:16px;background:#fafafa;border-radius:12px;min-height:80px;border:2px dashed #e5e7eb;">
              <?php
                $xrays = [];
                if (!empty($proc['procedure_xray'])) {
                    $x = json_decode($proc['procedure_xray'], true);
                    if (is_array($x)) $xrays = $x; else $xrays = array_filter(array_map('trim', explode(',', $proc['procedure_xray'])));
                }
                if (empty($xrays)):
              ?>
                <p style="color:#6b7280;margin:0;grid-column:1/-1;text-align:center;padding:20px;">لا توجد أشعة محفوظة</p>
              <?php else:
                foreach ($xrays as $index => $xr):
                  $safe_xr = htmlspecialchars($xr, ENT_QUOTES);
              ?>
                <div class="xray-thumbnail-container" data-path="<?php echo e($xr); ?>" style="position:relative;">
                  <div class="xray-thumbnail" style="position:relative;cursor:pointer;border:3px solid #3b82f6;border-radius:12px;overflow:hidden;transition:all 0.3s;box-shadow:0 4px 10px rgba(0,0,0,0.1);" onclick="openXrayViewer('<?php echo $safe_xr; ?>', <?php echo $index; ?>)" onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='0 8px 20px rgba(59,130,246,0.3)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 10px rgba(0,0,0,0.1)'">
                    <img src="<?php echo e($xr); ?>" alt="أشعة" style="width:100%;aspect-ratio:1;object-fit:cover;display:block;">
                    <div style="position:absolute;top:6px;right:6px;background:linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);color:white;padding:4px 10px;border-radius:8px;font-size:13px;font-weight:700;box-shadow:0 2px 8px rgba(0,0,0,0.2);">#<?php echo $index + 1; ?></div>
                  </div>
                  <button type="button" class="btn btn-sm" style="position:absolute;bottom:6px;left:6px;background:#ef4444;color:#fff;border:none;padding:4px 10px;border-radius:8px;font-size:12px;font-weight:600;box-shadow:0 2px 8px rgba(239,68,68,0.3);z-index:10;" onclick="event.stopPropagation();deleteProcedureFile(<?php echo intval($proc['id'] ?? 0); ?>, '<?php echo addslashes($xr); ?>', 'xray', this)" title="حذف الأشعة">🗑️</button>
                </div>
              <?php endforeach; endif; ?>
              </div>
            </div>
          </div>
        </div>
        </div>
  <div style="display:flex;flex-direction:column;gap:10px;"></div>
      </div>

      

      
      <!-- sticky button bar so actions remain inside modal and visible -->
      <div style="position:sticky;bottom:0;background:linear-gradient(#fff,rgba(255,255,255,0.95));padding:10px 0;margin-top:12px;">
       
      </div>
    </form>
  </div>
</div>

<script>
// تنسيق الأرقام بالفواصل العشرية
(function(){
  function formatNumber(input) {
    var cursorPos = input.selectionStart;
    var value = input.value.replace(/,/g, '');
    var oldLength = input.value.length;
    
    if (value && !isNaN(value)) {
      var formatted = parseFloat(value).toLocaleString('en-US');
      input.value = formatted;
      
      // ضبط موضع المؤشر
      var newLength = formatted.length;
      var diff = newLength - oldLength;
      input.setSelectionRange(cursorPos + diff, cursorPos + diff);
    }
  }
  
  function unformatNumber(input) {
    input.value = input.value.replace(/,/g, '');
  }
  
  document.querySelectorAll('.money-input').forEach(function(input) {
    // تنسيق عند التحميل
    formatNumber(input);
    
    // تنسيق أثناء الكتابة
    input.addEventListener('input', function(e) {
      formatNumber(this);
    });
    
    // إزالة التنسيق قبل الإرسال
    input.form.addEventListener('submit', function() {
      unformatNumber(input);
    });
  });
})();

// initialize chart: pre-check from procedure.tooth_number or invoice.selected_teeth
(function(){
  // render a read-only dental chart inside .dental-chart-display based on invoice or proc selected tokens
  (function(){
    function isPrimary(tokens){
      return tokens.some(function(t){ return /[A-Ea-e]/.test(t); });
    }
    function renderChart(container, tokens){
      container.innerHTML = '';
      var mapLetters = ['A','B','C','D','E'];
      var usePrimary = isPrimary(tokens);
      // helper to build quarter
      function buildQuarter(side, row, reverse){
        var div = document.createElement('div'); div.style.display='flex'; div.style.gap='6px';
        var seq = [];
        if (usePrimary) {
          // primary uses A..E (5 positions) mapped to 1..5 indices
          seq = [1,2,3,4,5];
        } else {
          seq = [1,2,3,4,5,6,7,8];
        }
        if (reverse) seq = seq.slice().reverse();
        seq.forEach(function(n,i){
          var span = document.createElement('span');
          // فصل الأحجام بين الحاسوب والهاتف
          var isMobile = window.innerWidth <= 480;
          if (isMobile) {
            // أحجام الهاتف
            span.style.width='11px';
            span.style.height='14px';
            span.style.fontSize='13px';
            span.style.border='1px solid #d0d7de';
          } else {
            // أحجام الحاسوب
            span.style.width='32px';
            span.style.height='32px';
            span.style.fontSize='16px';
            span.style.border='1.5px solid #d0d7de';
            span.style.fontWeight='500';
          }
          span.style.display='inline-flex';
          span.style.alignItems='center';
          span.style.justifyContent='center';
          span.style.borderRadius='50%';
          span.style.background='#fff';
          span.style.color='#333';
          span.style.cursor='pointer';
          span.style.transition='all 0.2s ease';
          var label = usePrimary && n<=5 ? mapLetters[n-1] : String(n);
          var display = (usePrimary ? label.toLowerCase() : label);
          // compute token like UR1 or URA
          var codeBase = (side === 'right' ? (row==='upper' ? 'UR' : 'LR') : (row==='upper' ? 'UL' : 'LL'));
          var token = codeBase + (usePrimary && n<=5 ? mapLetters[n-1] : String(n));
          span.textContent = display;
          // expose token for later updates
          span.setAttribute('data-token', token.toUpperCase());
          // highlight if token present in tokens
          if (tokens.indexOf(token) !== -1) { span.style.background='rgb(63,89,119)'; span.style.color='#fff'; }
          // click toggles token in the chart selection (stored in container.data-selected) and persists to invoice only
          span.addEventListener('click', function(){
            var container = span.closest('.dental-chart-display');
            var rawSel = (container.getAttribute('data-selected')||'').split(',').map(function(s){ return (s||'').trim().toUpperCase(); }).filter(Boolean);
            // compute mirror token: UR<->UL, LR<->LL
            function mirrorTok(t){ return t.replace(/^UR/,'TEMP_').replace(/^UR/,'UR').replace(/^TEMP_/,'UR').replace(/^LR/,'TEMP2_').replace(/^LR/,'LR').replace(/^TEMP2_/,'LR'); }
            var mirror = mirrorTok(token.toUpperCase());
            var idx = rawSel.indexOf(mirror);
            if (idx === -1) {
              rawSel.push(mirror);
              span.style.background='rgb(63,89,119)'; span.style.color='#fff';
            } else {
              rawSel.splice(idx,1);
              span.style.background='#fff'; span.style.color='#333';
            }
            // update container data-selected so chart state is consistent
            container.setAttribute('data-selected', rawSel.join(','));
            // update all spans in this container to reflect current selection
            Array.from(container.querySelectorAll('span')).forEach(function(s){
              var tkn = s.getAttribute('data-token') || '';
              if (!tkn) return;
              if (rawSel.indexOf(tkn) !== -1) { s.style.background='rgb(63,89,119)'; s.style.color='#fff'; }
              else { s.style.background='#fff'; s.style.color='#333'; }
            });
            // persist only to invoices.selected_teeth when invoice present
            var invId = <?php echo intval($linked_invoice_id ?? 0); ?> || 0;
            if (invId) {
              var fd = new FormData(); fd.append('invoice_id', invId); fd.append('selected_teeth', rawSel.join(',') || '');
              fetch('update_invoice_selected_teeth.php', { method: 'POST', body: fd }).then(r=>r.json()).then(function(j){
                if (!j || !j.success) console.warn('failed to update invoice.selected_teeth', j);
              }).catch(function(e){ console.error('network error updating selected_teeth', e); });
            }
          });
          div.appendChild(span);
        });
        return div;
      }

      // layout: upper row (UR reversed, UL normal), lower row (LR reversed, LL normal)
      // إضافة wrapper للمخطط مع خطوط الفاصل
      var chartWrapper = document.createElement('div');
      chartWrapper.style.position = 'relative';
      chartWrapper.style.display = 'inline-block';
      
      var upper = document.createElement('div'); upper.style.display='flex'; upper.style.justifyContent='center'; upper.style.marginBottom='12px'; upper.style.gap='20px';
      var ur = buildQuarter('right','upper', true);
      var ul = buildQuarter('left','upper', false);
      upper.appendChild(ur); upper.appendChild(ul);
      
      var lower = document.createElement('div'); lower.style.display='flex'; lower.style.justifyContent='center'; lower.style.marginTop='12px'; lower.style.gap='20px';
      var lr = buildQuarter('right','lower', true);
      var ll = buildQuarter('left','lower', false);
      lower.appendChild(lr); lower.appendChild(ll);

      chartWrapper.appendChild(upper);
      chartWrapper.appendChild(lower);
      
      // إضافة الخطوط العمودية والأفقية (الكروس)
      var verticalLine = document.createElement('div');
      verticalLine.style.position = 'absolute';
      verticalLine.style.left = '50%';
      verticalLine.style.top = '10px';
      verticalLine.style.bottom = '10px';
      verticalLine.style.width = '2px';
      verticalLine.style.background = 'linear-gradient(to bottom, #cbd5e0 0%, #4a5568 50%, #cbd5e0 100%)';
      verticalLine.style.transform = 'translateX(-50%)';
      verticalLine.style.zIndex = '1';
      chartWrapper.appendChild(verticalLine);
      
      var horizontalLine = document.createElement('div');
      horizontalLine.style.position = 'absolute';
      horizontalLine.style.top = '50%';
      horizontalLine.style.left = '10px';
      horizontalLine.style.right = '10px';
      horizontalLine.style.height = '2px';
      horizontalLine.style.background = 'linear-gradient(to right, #cbd5e0 0%, #4a5568 50%, #cbd5e0 100%)';
      horizontalLine.style.transform = 'translateY(-50%)';
      horizontalLine.style.zIndex = '1';
      chartWrapper.appendChild(horizontalLine);

      container.appendChild(chartWrapper);
    }

    Array.from(document.querySelectorAll('.dental-chart-display')).forEach(function(c){
      var raw = c.getAttribute('data-selected') || '';
      var tokens = raw.split(',').map(function(s){ return (s||'').trim().toUpperCase(); }).filter(Boolean);
      renderChart(c, tokens);
    });
  })();

  // تهيئة Flatpickr لحقل التاريخ الموحد
  (function(){
    var dateInput = document.getElementById('editUnifiedDate');
    if (dateInput && typeof flatpickr !== 'undefined') {
      // تحويل التاريخ من YYYY-MM-DD إلى DD/MM/YYYY إذا كان موجوداً
      var currentValue = dateInput.value;
      var formattedValue = currentValue;
      if (currentValue && currentValue.match(/^\d{4}-\d{2}-\d{2}$/)) {
        var parts = currentValue.split('-');
        formattedValue = parts[2] + '/' + parts[1] + '/' + parts[0];
      }
      
      var fp = flatpickr(dateInput, {
        dateFormat: 'd/m/Y',
        defaultDate: formattedValue || new Date(),
        locale: 'ar',
        allowInput: false,
        clickOpens: true,
        appendTo: document.body,
        static: false,
        onChange: function(selectedDates, dateStr, instance) {
          // تحديث القيمة بتنسيق DD/MM/YYYY
          if (selectedDates[0]) {
            var d = selectedDates[0];
            var day = String(d.getDate()).padStart(2, '0');
            var month = String(d.getMonth() + 1).padStart(2, '0');
            var year = d.getFullYear();
            instance.input.value = day + '/' + month + '/' + year;
          }
        },
        onReady: function(selectedDates, dateStr, instance) {
          if (formattedValue) {
            instance.input.value = formattedValue;
          }
        }
      });
      
      // عند إرسال النموذج، تحويل التاريخ إلى YYYY-MM-DD
      dateInput.form.addEventListener('submit', function(e) {
        var val = dateInput.value;
        if (val && val.match(/^\d{2}\/\d{2}\/\d{4}$/)) {
          var parts = val.split('/');
          dateInput.value = parts[2] + '-' + parts[1] + '-' + parts[0];
        }
      });
    }
  })();

  // on submit, include form fields (tooth_number is a visible input now)
  document.getElementById('procedureEditorForm').addEventListener('submit', function(e){
    console.log('procedureEditorForm submit handler fired');
    var form = e.currentTarget || this;
    // collect canals into JSON if present
    var fd = new FormData(form);
    var canals = [];
    Array.from(document.getElementsByName('canal[]')).forEach(function(el,i){
      var canal = el.value || '';
      var wl = (document.getElementsByName('wl[]')[i]||{value:''}).value;
      var size = (document.getElementsByName('size[]')[i]||{value:''}).value;
      var rp = (document.getElementsByName('rp[]')[i]||{value:''}).value;
      canals.push({canal:canal, wl:wl, size:size, rp:rp});
    });
    if (canals.length) fd.append('canals_json', JSON.stringify(canals));
    // collect implants
    var impls = [];
    var types = document.getElementsByName('implant_type[]');
    var brands = document.getElementsByName('implant_brand[]');
    var lengths = document.getElementsByName('implant_length[]');
    var diameters = document.getElementsByName('implant_diameter[]');
    var teeth = document.getElementsByName('implant_tooth[]');
    var notes = document.getElementsByName('implant_notes[]');
    for (var i = 0; i < types.length; i++) {
      impls.push({
        type: types[i]?.value || '',
        brand: brands[i]?.value || '',
        length: lengths[i]?.value || '',
        diameter: diameters[i]?.value || '',
        tooth: teeth[i]?.value || '',
        notes: notes[i]?.value || ''
      });
    }
    if (impls.length) fd.append('implant_rows', JSON.stringify(impls));

    // collect cosmetic fillings (from the editable cosmeticTable) and append as JSON
    var cosmetics = [];
    var cTypes = document.getElementsByName('cosmetic_type[]') || [];
    Array.from(cTypes).forEach(function(el, i){
      var type = el.value || '';
      var color = (document.getElementsByName('cosmetic_color[]')[i]||{value:''}).value;
      var notes = (document.getElementsByName('cosmetic_notes[]')[i]||{value:''}).value;
      // include row if any field is filled (keeps empty rows out)
      if (type || color || notes) cosmetics.push({type: type, color: color, notes: notes});
    });
  // always send cosmetic_fillings JSON (empty array will clear existing values)
  fd.append('cosmetic_fillings', JSON.stringify(cosmetics));

    // collect orthodontic visits
    var orthodonticVisits = [];
    var visitDates = document.getElementsByName('visit_date[]') || [];
    Array.from(visitDates).forEach(function(el, i){
      var visitDate = el.value || '';
      var visitNumber = (document.getElementsByName('visit_number[]')[i]||{value:''}).value;
      var wireSizeUpper = (document.getElementsByName('wire_size_upper[]')[i]||{value:''}).value;
      var wireSizeLower = (document.getElementsByName('wire_size_lower[]')[i]||{value:''}).value;
      var wireTypeUpper = (document.getElementsByName('wire_type_upper[]')[i]||{value:''}).value;
      var wireTypeLower = (document.getElementsByName('wire_type_lower[]')[i]||{value:''}).value;
      var visitNotes = (document.getElementsByName('visit_notes[]')[i]||{value:''}).value;
      // include row if any field is filled
      if (visitDate || visitNumber || wireSizeUpper || wireSizeLower || wireTypeUpper || wireTypeLower || visitNotes) {
        orthodonticVisits.push({
          visit_date: visitDate,
          visit_number: visitNumber,
          wire_size_upper: wireSizeUpper,
          wire_size_lower: wireSizeLower,
          wire_type_upper: wireTypeUpper,
          wire_type_lower: wireTypeLower,
          visit_notes: visitNotes,
          // حفظ القيم القديمة للتوافق العكسي
          wire_size: wireSizeUpper,
          wire_type: wireTypeUpper
        });
      }
    });
    // always send orthodontic_visits JSON
    fd.append('orthodontic_visits', JSON.stringify(orthodonticVisits));

    // submit via fetch to allow modal-close redirect behavior
    fetch(form.action, { method: 'POST', body: fd }).then(r=>r.text()).then(txt=>{
      // show server response briefly then close or reload
      try {
        console.log('Save response:', txt);
        document.querySelectorAll('.modal').forEach(m=>m.remove());
        var pid = form.querySelector('input[name="patient_id"]').value || '';
        if (pid) window.location='patients.php?id='+encodeURIComponent(pid); else location.reload();
      } catch(e){ location.reload(); }
    }).catch(function(err){ console.error(err); alert('خطأ في الحفظ'); });
    e.preventDefault();
  });

  // add / remove handlers for canals and implants
  // expose canal lists to JS (preserve unicode)
  var _canalOptions = <?php echo json_encode(array_values($canal_options ?? []), JSON_UNESCAPED_UNICODE); ?> || [];
  var _canalSizes = <?php echo json_encode(array_values($canal_sizes ?? []), JSON_UNESCAPED_UNICODE); ?> || [];
  var _fillingTypes = <?php echo json_encode(array_values($filling_types ?? []), JSON_UNESCAPED_UNICODE); ?> || [];
  var _fillingColors = <?php echo json_encode(array_values($filling_colors ?? []), JSON_UNESCAPED_UNICODE); ?> || [];
  var _prosthesisTypes = <?php echo json_encode(array_values($prosthesis_types ?? []), JSON_UNESCAPED_UNICODE); ?> || [];
  var _prosthesisColors = <?php echo json_encode(array_values($prosthesis_colors ?? []), JSON_UNESCAPED_UNICODE); ?> || [];

  // إضافة صف حشوة نهائية جديد
  function addFinalFillingRow() {
    var tbody = document.getElementById('finalFillingsBody');
    if (!tbody) return;
    
    var tr = document.createElement('tr');
    
    // نوع الحشوة
    var td1 = document.createElement('td');
    var sel1 = document.createElement('select');
    sel1.name = 'final_filling_type[]';
    sel1.className = 'form-control form-control-sm';
    var opt1 = document.createElement('option');
    opt1.value = '';
    opt1.textContent = '-- اختر --';
    sel1.appendChild(opt1);
    _fillingTypes.forEach(function(t) {
      var o = document.createElement('option');
      o.value = t;
      o.textContent = t;
      sel1.appendChild(o);
    });
    td1.appendChild(sel1);
    
    // لون الحشوة
    var td2 = document.createElement('td');
    var sel2 = document.createElement('select');
    sel2.name = 'filling_color[]';
    sel2.className = 'form-control form-control-sm';
    var opt2 = document.createElement('option');
    opt2.value = '';
    opt2.textContent = '-- اختر --';
    sel2.appendChild(opt2);
    _fillingColors.forEach(function(c) {
      var o = document.createElement('option');
      o.value = c;
      o.textContent = c;
      sel2.appendChild(o);
    });
    td2.appendChild(sel2);
    
    // الملاحظات
    var td3 = document.createElement('td');
    var inp = document.createElement('input');
    inp.type = 'text';
    inp.name = 'filling_notes[]';
    inp.className = 'form-control form-control-sm';
    inp.placeholder = 'ملاحظات';
    td3.appendChild(inp);
    
    // زر الحذف
    var td4 = document.createElement('td');
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn btn-sm btn-outline-danger';
    btn.textContent = 'حذف';
    btn.onclick = function() { tr.remove(); };
    td4.appendChild(btn);
    
    tr.appendChild(td1);
    tr.appendChild(td2);
    tr.appendChild(td3);
    tr.appendChild(td4);
    tbody.appendChild(tr);
  }

  // إضافة صف تركيبة جديد
  function addProsthesisRow() {
    var tbody = document.getElementById('prosthesisBody');
    if (!tbody) return;
    
    var tr = document.createElement('tr');
    
    // نوع التركيبة
    var td1 = document.createElement('td');
    var sel1 = document.createElement('select');
    sel1.name = 'prosthesis_type[]';
    sel1.className = 'form-control form-control-sm';
    var opt1 = document.createElement('option');
    opt1.value = '';
    opt1.textContent = '-- اختر --';
    sel1.appendChild(opt1);
    _prosthesisTypes.forEach(function(t) {
      var o = document.createElement('option');
      o.value = t;
      o.textContent = t;
      sel1.appendChild(o);
    });
    td1.appendChild(sel1);
    
    // اللون
    var td2 = document.createElement('td');
    var sel2 = document.createElement('select');
    sel2.name = 'prosthesis_color[]';
    sel2.className = 'form-control form-control-sm';
    var opt2 = document.createElement('option');
    opt2.value = '';
    opt2.textContent = '-- اختر --';
    sel2.appendChild(opt2);
    _prosthesisColors.forEach(function(c) {
      var o = document.createElement('option');
      o.value = c;
      o.textContent = c;
      sel2.appendChild(o);
    });
    td2.appendChild(sel2);
    
    // الملاحظات
    var td3 = document.createElement('td');
    var inp = document.createElement('input');
    inp.type = 'text';
    inp.name = 'prosthesis_notes[]';
    inp.className = 'form-control form-control-sm';
    inp.placeholder = 'ملاحظات';
    td3.appendChild(inp);
    
    // زر الحذف
    var td4 = document.createElement('td');
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn btn-sm btn-outline-danger';
    btn.textContent = 'حذف';
    btn.onclick = function() { tr.remove(); };
    td4.appendChild(btn);
    
    tr.appendChild(td1);
    tr.appendChild(td2);
    tr.appendChild(td3);
    tr.appendChild(td4);
    tbody.appendChild(tr);
  }

  // Event listeners for add buttons
  var addFinalFillingBtn = document.getElementById('addFinalFillingBtn');
  if (addFinalFillingBtn) {
    addFinalFillingBtn.addEventListener('click', addFinalFillingRow);
  }

  var addProsthesisBtn = document.getElementById('addProsthesisBtn');
  if (addProsthesisBtn) {
    addProsthesisBtn.addEventListener('click', addProsthesisRow);
  }

  document.getElementById('addCanalBtn') && document.getElementById('addCanalBtn').addEventListener('click', function(){
    var row = document.createElement('div'); row.className='canal-row'; row.style.display='flex'; row.style.gap='8px'; row.style.marginBottom='6px';

    // canal select
    var canalSel = document.createElement('select'); canalSel.name='canal[]'; canalSel.className='form-control';
    var ph = document.createElement('option'); ph.value=''; ph.textContent='-- اختر قناة --'; canalSel.appendChild(ph);
    _canalOptions.forEach(function(opt){ var o=document.createElement('option'); o.value=opt; o.textContent=opt; canalSel.appendChild(o); });

    // WL input
    var wl = document.createElement('input'); wl.name='wl[]'; wl.placeholder='WL'; wl.className='form-control';

    // size select
    var sizeSel = document.createElement('select'); sizeSel.name='size[]'; sizeSel.className='form-control';
    var ph2 = document.createElement('option'); ph2.value=''; ph2.textContent='-- اختر الحجم --'; sizeSel.appendChild(ph2);
    _canalSizes.forEach(function(opt){ var o=document.createElement('option'); o.value=opt; o.textContent=opt; sizeSel.appendChild(o); });

    // RP input and delete button
    var rp = document.createElement('input'); rp.name='rp[]'; rp.placeholder='RP'; rp.className='form-control';
    var del = document.createElement('button'); del.type='button'; del.className='btn btn-sm btn-outline-danger'; del.textContent='حذف'; del.addEventListener('click', function(){ row.remove(); });

    row.appendChild(canalSel); row.appendChild(wl); row.appendChild(sizeSel); row.appendChild(rp); row.appendChild(del);
    document.getElementById('canalsContainer') && document.getElementById('canalsContainer').appendChild(row);
  });
  // delete attachment/xray helper
  window.deleteProcedureFile = function(procId, path, type, btn) {
    if (!confirm('هل تريد حذف الملف؟')) return;
    var fd = new FormData(); fd.append('procedure_id', procId); fd.append('path', path); fd.append('type', type);
    fetch('delete_procedure_file.php', { method: 'POST', body: fd }).then(r=>r.json()).then(function(j){
      if (j && j.success) {
        // remove container from DOM
        var container = btn && btn.closest && (btn.closest('.attach-row') || btn.closest('.xray-thumbnail-container'));
        if (container && container.parentNode) {
          container.parentNode.removeChild(container);
          
          // إذا لم يبق أي أشعة، عرض رسالة "لا توجد أشعة"
          if (type === 'xray') {
            var xraysDiv = document.getElementById('existingXrays');
            if (xraysDiv && xraysDiv.querySelectorAll('.xray-thumbnail-container').length === 0) {
              xraysDiv.innerHTML = '<p style="color:#6c757d;margin:0;width:100%;text-align:center;">لا توجد أشعة محفوظة</p>';
            }
          }
        }
      } else {
        alert((j && j.message) ? j.message : 'خطأ في الحذف');
      }
    }).catch(function(){ alert('خطأ في الشبكة'); });
  };
  // expose implant lists to JS
  var _implantTypes = <?php echo json_encode(array_values($implant_types ?? []), JSON_UNESCAPED_UNICODE); ?> || [];
  var _implantBrands = <?php echo json_encode(array_values($implant_brands ?? []), JSON_UNESCAPED_UNICODE); ?> || [];

  document.getElementById('addImplantBtn') && document.getElementById('addImplantBtn').addEventListener('click', function(){
  var tbody = document.getElementById('implantsContainer');
  var tr = document.createElement('tr'); tr.className='implant-row';

  // Type select cell
  var typeCell = document.createElement('td');
  var typeSel = document.createElement('select'); typeSel.name='implant_type[]'; typeSel.className='form-control form-control-sm';
  var tph = document.createElement('option'); tph.value=''; tph.textContent='-- اختر نوع --'; typeSel.appendChild(tph);
  _implantTypes.forEach(function(it){ var o=document.createElement('option'); o.value=it; o.textContent=it; typeSel.appendChild(o); });
  typeCell.appendChild(typeSel);

  // Brand select cell
  var brandCell = document.createElement('td');
  var brandSel = document.createElement('select'); brandSel.name='implant_brand[]'; brandSel.className='form-control form-control-sm';
  var bph = document.createElement('option'); bph.value=''; bph.textContent='-- اختر الشركة --'; brandSel.appendChild(bph);
  _implantBrands.forEach(function(b){ var o=document.createElement('option'); o.value=b; o.textContent=b; brandSel.appendChild(o); });
  brandCell.appendChild(brandSel);

  // Length input cell
  var lenCell = document.createElement('td');
  var len = document.createElement('input'); len.name='implant_length[]'; len.placeholder='الطول'; len.className='form-control form-control-sm';
  lenCell.appendChild(len);

  // Diameter input cell
  var diaCell = document.createElement('td');
  var dia = document.createElement('input'); dia.name='implant_diameter[]'; dia.placeholder='القطر'; dia.className='form-control form-control-sm';
  diaCell.appendChild(dia);

  // Tooth number input cell
  var toothCell = document.createElement('td');
  var tooth = document.createElement('input'); 
  tooth.name='implant_tooth[]'; 
  tooth.placeholder='اختر السن'; 
  tooth.className='form-control form-control-sm implant-tooth-input';
  tooth.readOnly = true;
  tooth.style.cursor = 'pointer';
  tooth.style.background = '#fff';
  tooth.onclick = function() { openImplantToothSelector(this); };
  toothCell.appendChild(tooth);

  // Notes input cell
  var notesCell = document.createElement('td');
  var notes = document.createElement('input'); notes.name='implant_notes[]'; notes.placeholder='ملاحظات'; notes.className='form-control form-control-sm';
  notesCell.appendChild(notes);

  // Delete button cell
  var delCell = document.createElement('td'); delCell.style.textAlign='center';
  var del = document.createElement('button'); del.type='button'; del.className='btn btn-sm btn-outline-danger'; del.textContent='حذف'; 
  del.addEventListener('click', function(){ tr.remove(); });
  delCell.appendChild(del);

  tr.appendChild(typeCell); tr.appendChild(brandCell); tr.appendChild(lenCell); tr.appendChild(diaCell); tr.appendChild(toothCell); tr.appendChild(notesCell); tr.appendChild(delCell);
  tbody && tbody.appendChild(tr);
  });
  // cosmetic table: add new row
  // lists for dynamic selects (populated from PHP)
  var _fillingTypes = <?php echo json_encode(array_values($filling_types), JSON_UNESCAPED_UNICODE); ?> || [];
  var _fillingColors = <?php echo json_encode(array_values($filling_colors), JSON_UNESCAPED_UNICODE); ?> || [];
  document.getElementById('addCosmeticRow') && document.getElementById('addCosmeticRow').addEventListener('click', function(){
    var tb = document.getElementById('cosmeticTable').querySelector('tbody');
    var tr = document.createElement('tr');
    // build select html
    var typeSel = '<select class="form-control form-control-sm cosmetic-type-select" name="cosmetic_type[]"><option value="">-- اختر --</option>';
    _fillingTypes.forEach(function(t){ typeSel += '<option value="'+escapeHtml(t)+'">'+escapeHtml(t)+'</option>'; });
    typeSel += '</select>';
    var colorSel = '<select class="form-control form-control-sm cosmetic-color-select" name="cosmetic_color[]"><option value="">-- اختر --</option>';
    _fillingColors.forEach(function(c){ colorSel += '<option value="'+escapeHtml(c)+'">'+escapeHtml(c)+'</option>'; });
    colorSel += '</select>';
    tr.innerHTML = '<td>'+typeSel+'</td><td>'+colorSel+'</td><td><input class="form-control form-control-sm" name="cosmetic_notes[]"></td><td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest(\'tr\').remove();">حذف</button></td>';
    tb.appendChild(tr);
  });

  // small helper to escape HTML in JS-built options
  function escapeHtml(s){ return String(s).replace(/[&<>"']/g, function(m){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"})[m]; }); }

  // orthodontic visits management
  var _orthodonticWireSizes = <?php echo json_encode(array_values($orthodontic_wire_sizes ?? []), JSON_UNESCAPED_UNICODE); ?> || [];
  var _orthodonticWireTypes = <?php echo json_encode(array_values($orthodontic_wire_types ?? []), JSON_UNESCAPED_UNICODE); ?> || [];

  // ================ إدارة زيارات التقويم مع Flatpickr ================
var visitCounter = <?php echo count($orthodontic_visits ?? []); ?> || 0;

// دالة لتهيئة Flatpickr لحقل تاريخ محدد
function initOrthodonticDatePickerEdit(inputId) {
    var input = document.getElementById(inputId);
    if (!input) return;
    
    // التحقق من عدم تهيئة Flatpickr مسبقاً
    if (input._flatpickr) return;
    
    var today = new Date();
    var todayFormatted = String(today.getDate()).padStart(2, '0') + '/' + 
                        String(today.getMonth() + 1).padStart(2, '0') + '/' + 
                        today.getFullYear();
    
    var dayNames = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    var dayName = dayNames[today.getDay()];
    
    flatpickr(input, {
        dateFormat: 'd/m/Y',
        defaultDate: input.value || today,
        locale: 'ar',
        allowInput: false,
        clickOpens: true,
        appendTo: document.body,
        static: false,
        onChange: function(selectedDates, dateStr, instance) {
            if (selectedDates[0]) {
                var selectedDay = dayNames[selectedDates[0].getDay()];
                instance.input.value = dateStr + ' (' + selectedDay + ')';
            }
        },
        onReady: function(selectedDates, dateStr, instance) {
            // إذا كان الحقل فارغاً، استخدم تاريخ اليوم
            if (!instance.input.value || instance.input.value.trim() === '') {
                setTimeout(() => {
                    instance.input.value = todayFormatted + ' (' + dayName + ')';
                }, 10);
            } else {
                // إضافة اسم اليوم إذا لم يكن موجوداً
                var currentValue = instance.input.value;
                if (!currentValue.includes('(')) {
                    var date = instance.parseDate(currentValue, 'd/m/Y');
                    if (date) {
                        var day = dayNames[date.getDay()];
                        instance.input.value = currentValue + ' (' + day + ')';
                    }
                }
            }
        }
    });
}

// تهيئة Flatpickr لجميع حقول التاريخ الموجودة في الجدول
document.querySelectorAll('.orthodontic-date-picker-edit').forEach(function(input) {
    if (input.id) {
        initOrthodonticDatePickerEdit(input.id);
    }
});

// إضافة زيارة جديدة مع Flatpickr
document.getElementById('addOrthodonticVisitBtn') && document.getElementById('addOrthodonticVisitBtn').addEventListener('click', function(){
    var tbody = document.getElementById('orthodonticVisitsBody');
    var tr = document.createElement('tr');
    
    visitCounter++;
    var uniqueId = 'ortho_edit_date_new_' + visitCounter + '_' + Date.now();
    
    // get next visit number
    var existingNumbers = Array.from(document.getElementsByName('visit_number[]')).map(function(input) {
      return parseInt(input.value) || 0;
    });
    var nextNumber = existingNumbers.length > 0 ? Math.max.apply(Math, existingNumbers) + 1 : 1;
    
    // current date with day name
    var now = new Date();
    var dateStr = now.toLocaleDateString('en-GB');
    var dayStr = now.toLocaleDateString('ar-SA', { weekday: 'long' });
    var dateWithDay = dateStr + ' (' + dayStr + ')';
    
    // visit date input with Flatpickr
    var visitDateCell = '<td><input type="text" id="' + uniqueId + '" name="visit_date[]" class="form-control form-control-sm orthodontic-date-picker-edit" value="' + dateWithDay + '" placeholder="اختر التاريخ..." readonly style="cursor: pointer;"></td>';
    
    // visit number input
    var visitNumberCell = '<td style="text-align:center;"><input type="number" name="visit_number[]" class="form-control form-control-sm" value="' + nextNumber + '" min="1" style="text-align:center;"></td>';
    
    // wire size upper select
    var wireSizeUpperSelect = '<td><select name="wire_size_upper[]" class="form-control form-control-sm"><option value="">-- اختر --</option>';
    _orthodonticWireSizes.forEach(function(size){ wireSizeUpperSelect += '<option value="'+escapeHtml(size)+'">'+escapeHtml(size)+'</option>'; });
    wireSizeUpperSelect += '</select></td>';
    
    // wire size lower select
    var wireSizeLowerSelect = '<td><select name="wire_size_lower[]" class="form-control form-control-sm"><option value="">-- اختر --</option>';
    _orthodonticWireSizes.forEach(function(size){ wireSizeLowerSelect += '<option value="'+escapeHtml(size)+'">'+escapeHtml(size)+'</option>'; });
    wireSizeLowerSelect += '</select></td>';
    
    // wire type upper select
    var wireTypeUpperSelect = '<td><select name="wire_type_upper[]" class="form-control form-control-sm"><option value="">-- اختر --</option>';
    _orthodonticWireTypes.forEach(function(type){ wireTypeUpperSelect += '<option value="'+escapeHtml(type)+'">'+escapeHtml(type)+'</option>'; });
    wireTypeUpperSelect += '</select></td>';
    
    // wire type lower select
    var wireTypeLowerSelect = '<td><select name="wire_type_lower[]" class="form-control form-control-sm"><option value="">-- اختر --</option>';
    _orthodonticWireTypes.forEach(function(type){ wireTypeLowerSelect += '<option value="'+escapeHtml(type)+'">'+escapeHtml(type)+'</option>'; });
    wireTypeLowerSelect += '</select></td>';
    
    // visit notes input
    var visitNotesCell = '<td><input type="text" name="visit_notes[]" class="form-control form-control-sm" placeholder="ملاحظات..."></td>';
    
    // delete button with Flatpickr cleanup
    var deleteCell = '<td style="text-align:center;"><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeOrthodonticVisitRowEdit(this)">حذف</button></td>';
    
    tr.innerHTML = visitDateCell + visitNumberCell + wireSizeUpperSelect + wireSizeLowerSelect + wireTypeUpperSelect + wireTypeLowerSelect + visitNotesCell + deleteCell;
    tbody.appendChild(tr);
    
    // تهيئة Flatpickr للحقل الجديد
    setTimeout(function() {
        initOrthodonticDatePickerEdit(uniqueId);
    }, 100);
});

// دالة حذف الصف مع تنظيف Flatpickr
window.removeOrthodonticVisitRowEdit = function(btn) {
    var tr = btn.closest('tr');
    if (!tr) return;
    
    // تدمير Flatpickr قبل حذف الصف
    var dateInput = tr.querySelector('.orthodontic-date-picker-edit');
    if (dateInput && dateInput._flatpickr) {
        dateInput._flatpickr.destroy();
    }
    
    tr.remove();
};

 // ================ عارض الأشعة (Image Viewer) ================
  var currentXrays = [];
  var currentXrayIndex = 0;

  // ================ محدد رقم السن للزراعات ================
  var currentImplantToothInput = null;

  window.openImplantToothSelector = function(inputElement) {
    currentImplantToothInput = inputElement;
    
    // إنشاء نافذة منبثقة لاختيار السن
    var modal = document.createElement('div');
    modal.id = 'implantToothSelectorModal';
    modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,0.7);display:flex;align-items:center;justify-content:center;z-index:100000;direction:rtl;';
    
    modal.innerHTML = `
      <div style="background:#fff;padding:20px;border-radius:10px;max-width:800px;width:95%;max-height:90vh;overflow:auto;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
          <h5 style="margin:0;color:#2b5b86;">اختر رقم السن</h5>
          <button onclick="closeImplantToothSelector()" style="background:#dc3545;color:white;border:none;padding:6px 12px;border-radius:6px;cursor:pointer;font-weight:bold;">✖ إغلاق</button>
        </div>
        <div class="implant-tooth-chart-display" data-selected="${inputElement.value || ''}" style="padding:15px;background:#f8f9fa;border-radius:8px;border:1px solid #dee2e6;"></div>
        <div style="margin-top:15px;text-align:center;">
          <button onclick="confirmImplantToothSelection()" style="background:#28a745;color:white;border:none;padding:10px 30px;border-radius:6px;cursor:pointer;font-weight:bold;font-size:16px;">✓ تأكيد الاختيار</button>
        </div>
      </div>
    `;
    
    document.body.appendChild(modal);
    
    // رسم مخطط الأسنان
    renderImplantToothChart(modal.querySelector('.implant-tooth-chart-display'));
    
    // إغلاق عند الضغط على الخلفية
    modal.addEventListener('click', function(e) {
      if (e.target === modal) {
        closeImplantToothSelector();
      }
    });
  };

  function renderImplantToothChart(container) {
    container.innerHTML = '';
    var currentSelection = container.getAttribute('data-selected') || '';
    
    // عكس القيمة المخزنة لعرضها بشكل صحيح في المخطط
    if (currentSelection) {
      var displaySelection = currentSelection.toUpperCase();
      if (displaySelection.startsWith('UR')) {
        displaySelection = 'UL' + displaySelection.substring(2);
      } else if (displaySelection.startsWith('UL')) {
        displaySelection = 'UR' + displaySelection.substring(2);
      } else if (displaySelection.startsWith('LR')) {
        displaySelection = 'LL' + displaySelection.substring(2);
      } else if (displaySelection.startsWith('LL')) {
        displaySelection = 'LR' + displaySelection.substring(2);
      }
      currentSelection = displaySelection;
    }
    // إضافة أنماط متجاوبة للموبايل
    var style = document.createElement('style');
    style.textContent = `
      .implant-tooth-chart-display span {
        width: 35px !important;
        height: 35px !important;
        font-size: 18px !important;
      }
      
      @media (max-width: 768px) {
        .implant-tooth-chart-display span {
          width: 28px !important;
          height: 28px !important;
          font-size: 14px !important;
        }
        .implant-tooth-chart-display > div {
          gap: 4px !important;
        }
        .implant-tooth-chart-display > div > div {
          gap: 4px !important;
        }
      }
      
      @media (max-width: 480px) {
        .implant-tooth-chart-display span {
          width: 22px !important;
          height: 22px !important;
          font-size: 12px !important;
        }
        .implant-tooth-chart-display > div {
          gap: 3px !important;
        }
        .implant-tooth-chart-display > div > div {
          gap: 3px !important;
        }
      }
    `;
    if (!document.getElementById('implant-chart-responsive-styles')) {
      style.id = 'implant-chart-responsive-styles';
      document.head.appendChild(style);
    }
    function buildQuarter(side, row, reverse) {
      var div = document.createElement('div');
      div.style.cssText = 'display:flex;gap:8px;';
      
      var seq = [1,2,3,4,5,6,7];
      if (reverse) seq = seq.slice().reverse();
      
      seq.forEach(function(n) {
        var span = document.createElement('span');
        span.style.cssText = 'display:inline-flex;width:35px;height:35px;align-items:center;justify-content:center;border:2px solid #d0d7de;border-radius:8px;fontSize:18px;font-weight:bold;background:#fff;color:#333;cursor:pointer;transition:all 0.2s;';
        
        var codeBase = (side === 'right' ? (row === 'upper' ? 'UR' : 'LR') : (row === 'upper' ? 'UL' : 'LL'));
        var token = codeBase + String(n);
        span.textContent = String(n);
        span.setAttribute('data-token', token.toUpperCase());
        
        // تحديد السن إذا كان محددًا مسبقًا
        if (currentSelection.toUpperCase() === token.toUpperCase()) {
          span.style.background = '#007bff';
          span.style.color = '#fff';
          span.style.borderColor = '#0056b3';
        }
        
        // عند الضغط على السن
        span.addEventListener('click', function() {
          // إلغاء تحديد جميع الأسنان الأخرى
          container.querySelectorAll('span').forEach(function(s) {
            s.style.background = '#fff';
            s.style.color = '#333';
            s.style.borderColor = '#d0d7de';
          });
          
          // تحديد السن الحالي
          span.style.background = '#007bff';
          span.style.color = '#fff';
          span.style.borderColor = '#0056b3';
          
          // عكس الجهة: UL<->UR و LL<->LR
          var mirroredToken = token.toUpperCase();
          if (mirroredToken.startsWith('UR')) {
            mirroredToken = 'UL' + mirroredToken.substring(2);
          } else if (mirroredToken.startsWith('UL')) {
            mirroredToken = 'UR' + mirroredToken.substring(2);
          } else if (mirroredToken.startsWith('LR')) {
            mirroredToken = 'LL' + mirroredToken.substring(2);
          } else if (mirroredToken.startsWith('LL')) {
            mirroredToken = 'LR' + mirroredToken.substring(2);
          }
          
          // تحديث البيانات بالسن المعكوس
          container.setAttribute('data-selected', mirroredToken);
        });
        
        // تأثيرات hover
        span.addEventListener('mouseenter', function() {
          if (span.style.background !== 'rgb(0, 123, 255)') {
            span.style.background = '#e7f3ff';
            span.style.borderColor = '#007bff';
          }
        });
        
        span.addEventListener('mouseleave', function() {
          if (span.style.background !== 'rgb(0, 123, 255)') {
            span.style.background = '#fff';
            span.style.borderColor = '#d0d7de';
          }
        });
        
        div.appendChild(span);
      });
      
      return div;
    }

    // الفك العلوي
    var upper = document.createElement('div');
    upper.style.cssText = 'display:flex;justify-content:center;margin-bottom:15px;gap:30px;';
    var ur = buildQuarter('right', 'upper', true);
    var ul = buildQuarter('left', 'upper', false);
    upper.appendChild(ur);
    upper.appendChild(ul);

    // الفك السفلي
    var lower = document.createElement('div');
    lower.style.cssText = 'display:flex;justify-content:center;margin-top:15px;gap:30px;';
    var lr = buildQuarter('right', 'lower', true);
    var ll = buildQuarter('left', 'lower', false);
    lower.appendChild(lr);
    lower.appendChild(ll);

    container.appendChild(upper);
    container.appendChild(lower);
  }

  window.closeImplantToothSelector = function() {
    var modal = document.getElementById('implantToothSelectorModal');
    if (modal) modal.remove();
    currentImplantToothInput = null;
  };

  window.confirmImplantToothSelection = function() {
    if (!currentImplantToothInput) return;
    
    var modal = document.getElementById('implantToothSelectorModal');
    var chart = modal.querySelector('.implant-tooth-chart-display');
    var selectedTooth = chart.getAttribute('data-selected') || '';
    
    currentImplantToothInput.value = selectedTooth;
    closeImplantToothSelector();
  };

  // ================ عارض الأشعة (Image Viewer) ================
  // فتح عارض الأشعة
  window.openXrayViewer = function(imagePath, imageIndex) {
    // جمع جميع الأشعة
    currentXrays = [];
    document.querySelectorAll('.xray-thumbnail').forEach(function(thumb) {
      var container = thumb.closest('.xray-thumbnail-container');
      if (container) {
        currentXrays.push(container.getAttribute('data-path'));
      }
    });
    
    currentXrayIndex = imageIndex;
    showXrayViewer();
  };

  // عرض عارض الأشعة
  function showXrayViewer() {
    if (currentXrays.length === 0) {
      alert('لا توجد أشعة للعرض');
      return;
    }
    
    // التأكد من صحة الفهرس
    if (currentXrayIndex >= currentXrays.length) {
      currentXrayIndex = 0;
    }
    
    var viewer = document.getElementById('xrayViewer');
    if (!viewer) {
      // إنشاء العارض إذا لم يكن موجوداً
      viewer = document.createElement('div');
      viewer.id = 'xrayViewer';
      viewer.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,0.95);display:none;align-items:center;justify-content:center;z-index:99999;direction:rtl;';
      
      viewer.innerHTML = `
        <div style="position:relative;max-width:90vw;max-height:90vh;display:flex;flex-direction:column;align-items:center;">
          <div style="position:absolute;top:-50px;right:0;display:flex;gap:10px;align-items:center;">
            <span id="xrayCounter" style="color:white;font-size:16px;font-weight:bold;background:rgba(0,0,0,0.7);padding:8px 15px;border-radius:6px;">صورة 1 من 1</span>
            <button onclick="closeXrayViewer()" style="background:#dc3545;color:white;border:none;padding:8px 15px;border-radius:6px;cursor:pointer;font-size:16px;font-weight:bold;">✖ إغلاق</button>
          </div>
          
          <img id="xrayViewerImage" src="" alt="أشعة" style="max-width:100%;max-height:85vh;object-fit:contain;border-radius:8px;box-shadow:0 0 30px rgba(0,0,0,0.8);">
          
          <div style="position:absolute;top:50%;transform:translateY(-50%);width:100%;display:flex;justify-content:space-between;padding:0 20px;pointer-events:none;">
            <button onclick="nextXray()" style="background:rgba(0,0,0,0.7);color:white;border:none;padding:15px 20px;border-radius:50%;cursor:pointer;font-size:24px;pointer-events:all;transition:background 0.2s;" onmouseover="this.style.background='rgba(0,0,0,0.9)'" onmouseout="this.style.background='rgba(0,0,0,0.7)'">←</button>
            <button onclick="prevXray()" style="background:rgba(0,0,0,0.7);color:white;border:none;padding:15px 20px;border-radius:50%;cursor:pointer;font-size:24px;pointer-events:all;transition:background 0.2s;" onmouseover="this.style.background='rgba(0,0,0,0.9)'" onmouseout="this.style.background='rgba(0,0,0,0.7)'">→</button>
          </div>
          
          <div style="margin-top:15px;display:flex;gap:10px;">
            <button onclick="downloadXray()" style="background:#28a745;color:white;border:none;padding:10px 20px;border-radius:6px;cursor:pointer;font-size:14px;font-weight:bold;">📥 تحميل</button>
            <button onclick="window.open(currentXrays[currentXrayIndex], '_blank')" style="background:#007bff;color:white;border:none;padding:10px 20px;border-radius:6px;cursor:pointer;font-size:14px;font-weight:bold;">🔍 فتح في نافذة جديدة</button>
          </div>
        </div>
      `;
      
      document.body.appendChild(viewer);
      
      // إغلاق عند الضغط على خلفية العارض
      viewer.addEventListener('click', function(e) {
        if (e.target === viewer) {
          closeXrayViewer();
        }
      });
      
      // التحكم بلوحة المفاتيح
      document.addEventListener('keydown', function(e) {
        if (viewer.style.display === 'flex') {
          if (e.key === 'Escape') closeXrayViewer();
          else if (e.key === 'ArrowRight') prevXray();
          else if (e.key === 'ArrowLeft') nextXray();
        }
      });
    }
    
    // تحديث الصورة والعداد
    document.getElementById('xrayViewerImage').src = currentXrays[currentXrayIndex];
    document.getElementById('xrayCounter').textContent = `صورة ${currentXrayIndex + 1} من ${currentXrays.length}`;
    viewer.style.display = 'flex';
  }

  // إغلاق عارض الأشعة
  window.closeXrayViewer = function() {
    var viewer = document.getElementById('xrayViewer');
    if (viewer) viewer.style.display = 'none';
  };

  // الصورة التالية
  window.nextXray = function() {
    if (currentXrays.length === 0) return;
    currentXrayIndex = (currentXrayIndex + 1) % currentXrays.length;
    showXrayViewer();
  };

  // الصورة السابقة
  window.prevXray = function() {
    if (currentXrays.length === 0) return;
    currentXrayIndex = (currentXrayIndex - 1 + currentXrays.length) % currentXrays.length;
    showXrayViewer();
  };

  // تحميل الأشعة
  window.downloadXray = function() {
    if (currentXrays.length === 0) return;
    var link = document.createElement('a');
    link.href = currentXrays[currentXrayIndex];
    link.download = 'xray_' + (currentXrayIndex + 1) + '.jpg';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  };

})();
</script>

<style>
/* Orthodox specific styles for edit modal */
#orthodonticVisitsTable {
  border-collapse: collapse;
  font-size: 12.2px;
  color: #1e3555;
}

#orthodonticVisitsTable th,
#orthodonticVisitsTable td {
  padding: 5px 6px;
  vertical-align: middle;
  border: 1px solid #d5e2f2;
}

#orthodonticVisitsTable th {
  background-color: #eaf1fb;
  font-weight: 700;
  color: #244a7b;
  font-size: 11.5px;
}

#orthodonticVisitsTable tbody tr:hover {
  background-color: #f4f8ff;
}

#orthodonticVisitsTable tbody tr:nth-child(even) {
  background-color: #f9fcff;
}

#orthodonticVisitsTable .form-control-sm {
  font-size: 11.4px;
  padding: 2px 6px;
  min-height: 28px;
  border-color: #c7d8ef;
  border-radius: 6px;
}

#addOrthodonticVisitBtn {
  border-radius: 6px;
  padding: 4px 9px;
  font-size: 11.5px;
  border: 1px solid #2d5f9b;
  background-color: #fff;
  color: #2d5f9b;
  transition: all 0.2s;
}

#addOrthodonticVisitBtn:hover {
  background-color: #2d5f9b;
  color: #fff;
}

/* Mobile responsive adjustments */
@media (max-width: 768px) {
  #orthodonticVisitsTable {
    font-size: 11px;
  }
  
  #orthodonticVisitsTable th,
  #orthodonticVisitsTable td {
    padding: 3px;
  }
  
  #orthodonticVisitsTable .form-control-sm {
    font-size: 10.5px;
    padding: 2px 4px;
  }
  
  /* تصغير جداول الحشوات النهائية والتركيبات للهواتف */
  #finalFillingsTable,
  #prosthesisTable {
    font-size: 11px !important;
    display: block !important;
    overflow-x: auto !important;
  }
  
  #finalFillingsTable thead,
  #finalFillingsTable tbody,
  #finalFillingsTable tr,
  #prosthesisTable thead,
  #prosthesisTable tbody,
  #prosthesisTable tr {
    display: table !important;
    width: 100% !important;
    table-layout: fixed !important;
  }
  
  #finalFillingsTable th,
  #finalFillingsTable td,
  #prosthesisTable th,
  #prosthesisTable td {
    padding: 3px 2px !important;
    font-size: 10px !important;
  }
  
  #finalFillingsTable .form-control-sm,
  #prosthesisTable .form-control-sm {
    font-size: 9px !important;
    padding: 2px 3px !important;
    height: auto !important;
    min-height: 26px !important;
  }
  
  #finalFillingsTable .btn-sm,
  #prosthesisTable .btn-sm {
    font-size: 11px !important;
    padding: 2px 4px !important;
    line-height: 1.2 !important;
  }
  
  #finalFillingsTable th:nth-child(1),
  #finalFillingsTable td:nth-child(1),
  #prosthesisTable th:nth-child(1),
  #prosthesisTable td:nth-child(1) {
    width: 28% !important;
  }
  
  #finalFillingsTable th:nth-child(2),
  #finalFillingsTable td:nth-child(2),
  #prosthesisTable th:nth-child(2),
  #prosthesisTable td:nth-child(2) {
    width: 23% !important;
  }
  
  #finalFillingsTable th:nth-child(3),
  #finalFillingsTable td:nth-child(3),
  #prosthesisTable th:nth-child(3),
  #prosthesisTable td:nth-child(3) {
    width: 34% !important;
  }
  
  #finalFillingsTable th:nth-child(4),
  #finalFillingsTable td:nth-child(4),
  #prosthesisTable th:nth-child(4),
  #prosthesisTable td:nth-child(4) {
    width: 15% !important;
  }
}

/* Dental chart responsive styles for mobile */
@media (max-width: 480px) {
  .dental-chart-display {
    padding: 8px 2px !important;
    overflow: hidden !important;
  }
  
  .dental-chart-display span {
    width: 14px !important;
    height: 14px !important;
    font-size: 8px !important;
    margin: 0 0.5px !important;
    border-width: 1px !important;
  }
  
  .dental-chart-display > div {
    gap: 2px !important;
    margin-bottom: 4px !important;
  }
  
  .dental-chart-display > div > div {
    gap: 2px !important;
    margin: 0 1px !important;
  }
  
  /* قفل عرض النافذة على شاشة الهاتف */
  .procedure-edit-modal-content {
    width: 100% !important;
    max-width: 100% !important;
    padding: 10px !important;
    margin: 0 !important;
    border-radius: 0 !important;
    max-height: 100vh !important;
    height: 100vh !important;
  }
}

/* تحسين شكل الحقول والخانات */
.form-control {
  background-color: #f8f9fa !important;
  border: 1px solid #dee2e6 !important;
  transition: all 0.2s ease;
}

.form-control:focus {
  background-color: #fff !important;
  border-color: #80bdff !important;
  box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25) !important;
}

.form-control:disabled,
.form-control[readonly] {
  background-color: #e9ecef !important;
  opacity: 0.8;
}

select.form-control {
  background-color: #f8f9fa !important;
  cursor: pointer;
}

textarea.form-control {
  background-color: #f8f9fa !important;
}

.table {
  background-color: #fff !important;
}

.table thead {
  background-color: #e9ecef !important;
}

.table tbody tr:hover {
  background-color: #f1f3f5 !important;
}

/* تحسين أزرار الإضافة */
.btn-outline-primary,
.btn-outline-secondary {
  transition: all 0.3s ease;
}

.btn-outline-primary:hover,
.btn-outline-secondary:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

/* تحسين مظهر الأقسام */
strong {
  text-shadow: 0 1px 2px rgba(0,0,0,0.05);
}

/* تحسين مظهر التقويم */
.flatpickr-calendar {
  box-shadow: 0 8px 16px rgba(0,0,0,0.15) !important;
  border-radius: 8px !important;
}
}
</style>
 
