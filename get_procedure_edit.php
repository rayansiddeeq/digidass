<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل الإجراء</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Cairo', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            direction: rtl;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }

        /* Header Section */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .header h1 {
            font-size: 32px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header h1 i {
            background: rgba(255, 255, 255, 0.2);
            padding: 15px;
            border-radius: 12px;
        }

        .header-actions {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: 'Cairo', sans-serif;
        }

        .btn-primary {
            background: #4CAF50;
            color: white;
        }

        .btn-primary:hover {
            background: #45a049;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(76, 175, 80, 0.4);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid white;
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        /* Main Content */
        .content {
            padding: 40px;
        }

        /* Form Section */
        .form-section {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid #e9ecef;
        }

        .form-section h2 {
            color: #667eea;
            font-size: 24px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 15px;
            border-bottom: 3px solid #667eea;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-weight: 600;
            color: #495057;
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group label i {
            color: #667eea;
            font-size: 14px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 15px;
            font-family: 'Cairo', sans-serif;
            transition: all 0.3s ease;
            background: white;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        /* Statistics Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card .icon {
            font-size: 36px;
            margin-bottom: 15px;
            opacity: 0.9;
        }

        .stat-card h3 {
            font-size: 16px;
            font-weight: 400;
            margin-bottom: 10px;
            opacity: 0.9;
        }

        .stat-card .value {
            font-size: 32px;
            font-weight: 700;
        }

        /* Tables */
        .table-container {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            overflow-x: auto;
        }

        .table-container h2 {
            color: #667eea;
            font-size: 24px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        th {
            padding: 18px 15px;
            text-align: right;
            font-weight: 600;
            font-size: 15px;
        }

        tbody tr {
            border-bottom: 1px solid #e9ecef;
            transition: background 0.3s ease;
        }

        tbody tr:hover {
            background: #f8f9fa;
        }

        tbody tr:last-child {
            border-bottom: none;
        }

        td {
            padding: 15px;
            text-align: right;
            color: #495057;
        }

        .badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }

        /* Charts Section */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 30px;
            border: 1px solid #e9ecef;
        }

        .chart-card h3 {
            color: #667eea;
            font-size: 20px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-placeholder {
            background: white;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            color: #6c757d;
            border: 2px dashed #dee2e6;
        }

        .chart-placeholder i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #667eea;
        }

        /* Action Buttons in Table */
        .action-btn {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            margin: 0 3px;
        }

        .action-btn i {
            margin-left: 5px;
        }

        .action-btn-edit {
            background: #17a2b8;
            color: white;
        }

        .action-btn-edit:hover {
            background: #138496;
        }

        .action-btn-delete {
            background: #dc3545;
            color: white;
        }

        .action-btn-delete:hover {
            background: #c82333;
        }

        .action-btn-view {
            background: #28a745;
            color: white;
        }

        .action-btn-view:hover {
            background: #218838;
        }

        /* Timeline */
        .timeline {
            position: relative;
            padding: 20px 0;
        }

        .timeline-item {
            position: relative;
            padding: 20px 0 20px 60px;
            border-right: 3px solid #667eea;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            right: -9px;
            width: 15px;
            height: 15px;
            background: #667eea;
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.3);
        }

        .timeline-content {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .timeline-content h4 {
            color: #667eea;
            margin-bottom: 10px;
        }

        .timeline-date {
            color: #6c757d;
            font-size: 14px;
            margin-bottom: 10px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .header {
                padding: 20px;
            }

            .header h1 {
                font-size: 24px;
            }

            .content {
                padding: 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .charts-grid {
                grid-template-columns: 1fr;
            }

            .header-actions {
                width: 100%;
                margin-top: 15px;
            }

            .btn {
                flex: 1;
            }
        }

        /* Loading Animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeIn 0.5s ease-in-out;
        }

        /* Info Box */
        .info-box {
            background: #e7f3ff;
            border-right: 4px solid #2196F3;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }

        .info-box i {
            color: #2196F3;
            font-size: 24px;
            margin-left: 15px;
            float: right;
        }

        .info-box h3 {
            color: #1976D2;
            margin-bottom: 10px;
        }

        .info-box p {
            color: #0d47a1;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="container fade-in">
        <!-- Header -->
        <div class="header">
            <h1>
                <i class="fas fa-file-medical"></i>
                تعديل بيانات الإجراء الطبي
            </h1>
            <div class="header-actions">
                <button class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    حفظ التغييرات
                </button>
                <button class="btn btn-secondary">
                    <i class="fas fa-times"></i>
                    إلغاء
                </button>
            </div>
        </div>

        <!-- Main Content -->
        <div class="content">
            <!-- Info Box -->
            <div class="info-box">
                <i class="fas fa-info-circle"></i>
                <h3>معلومات مهمة</h3>
                <p>يرجى ملء جميع الحقول المطلوبة بدقة. ستساعد هذه المعلومات في تحسين جودة الرعاية الصحية المقدمة للمرضى.</p>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="icon"><i class="fas fa-user-injured"></i></div>
                    <h3>إجمالي المرضى</h3>
                    <div class="value">245</div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <div class="icon"><i class="fas fa-procedures"></i></div>
                    <h3>الإجراءات المكتملة</h3>
                    <div class="value">189</div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <div class="icon"><i class="fas fa-clock"></i></div>
                    <h3>الإجراءات المعلقة</h3>
                    <div class="value">56</div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <div class="icon"><i class="fas fa-percentage"></i></div>
                    <h3>معدل النجاح</h3>
                    <div class="value">96%</div>
                </div>
            </div>

            <!-- Basic Information Form -->
            <div class="form-section">
                <h2>
                    <i class="fas fa-clipboard-list"></i>
                    المعلومات الأساسية
                </h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-hashtag"></i> رقم الإجراء</label>
                        <input type="text" value="PROC-2024-001" readonly>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-file-signature"></i> اسم الإجراء</label>
                        <input type="text" placeholder="أدخل اسم الإجراء">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> تاريخ الإجراء</label>
                        <input type="date">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user-md"></i> الطبيب المسؤول</label>
                        <select>
                            <option>د. أحمد محمد</option>
                            <option>د. فاطمة علي</option>
                            <option>د. محمود حسن</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-hospital"></i> القسم</label>
                        <select>
                            <option>الجراحة</option>
                            <option>الباطنية</option>
                            <option>الأشعة</option>
                            <option>العناية المركزة</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-info-circle"></i> الحالة</label>
                        <select>
                            <option>قيد الانتظار</option>
                            <option>جاري التنفيذ</option>
                            <option>مكتمل</option>
                            <option>ملغي</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-comment-medical"></i> الوصف والملاحظات</label>
                    <textarea placeholder="أدخل وصف تفصيلي للإجراء والملاحظات الطبية"></textarea>
                </div>
            </div>

            <!-- Patient Information Form -->
            <div class="form-section">
                <h2>
                    <i class="fas fa-user"></i>
                    بيانات المريض
                </h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> رقم المريض</label>
                        <input type="text" placeholder="رقم السجل الطبي">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> اسم المريض</label>
                        <input type="text" placeholder="الاسم الكامل">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-birthday-cake"></i> العمر</label>
                        <input type="number" placeholder="العمر">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-venus-mars"></i> الجنس</label>
                        <select>
                            <option>ذكر</option>
                            <option>أنثى</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> رقم الهاتف</label>
                        <input type="tel" placeholder="رقم التواصل">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tint"></i> فصيلة الدم</label>
                        <select>
                            <option>A+</option>
                            <option>A-</option>
                            <option>B+</option>
                            <option>B-</option>
                            <option>AB+</option>
                            <option>AB-</option>
                            <option>O+</option>
                            <option>O-</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Medical Details Table -->
            <div class="table-container">
                <h2>
                    <i class="fas fa-notes-medical"></i>
                    التفاصيل الطبية
                </h2>
                <table>
                    <thead>
                        <tr>
                            <th>التاريخ</th>
                            <th>الفحص</th>
                            <th>النتيجة</th>
                            <th>الطبيب</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>2024-03-15</td>
                            <td>فحص الدم الشامل</td>
                            <td>طبيعي</td>
                            <td>د. أحمد محمد</td>
                            <td><span class="badge badge-success">مكتمل</span></td>
                            <td>
                                <button class="action-btn action-btn-view">عرض <i class="fas fa-eye"></i></button>
                                <button class="action-btn action-btn-edit">تعديل <i class="fas fa-edit"></i></button>
                            </td>
                        </tr>
                        <tr>
                            <td>2024-03-16</td>
                            <td>أشعة سينية</td>
                            <td>قيد المراجعة</td>
                            <td>د. فاطمة علي</td>
                            <td><span class="badge badge-warning">معلق</span></td>
                            <td>
                                <button class="action-btn action-btn-view">عرض <i class="fas fa-eye"></i></button>
                                <button class="action-btn action-btn-edit">تعديل <i class="fas fa-edit"></i></button>
                            </td>
                        </tr>
                        <tr>
                            <td>2024-03-17</td>
                            <td>تخطيط القلب</td>
                            <td>طبيعي</td>
                            <td>د. محمود حسن</td>
                            <td><span class="badge badge-success">مكتمل</span></td>
                            <td>
                                <button class="action-btn action-btn-view">عرض <i class="fas fa-eye"></i></button>
                                <button class="action-btn action-btn-edit">تعديل <i class="fas fa-edit"></i></button>
                            </td>
                        </tr>
                        <tr>
                            <td>2024-03-18</td>
                            <td>فحص السكر</td>
                            <td>مرتفع قليلاً</td>
                            <td>د. سارة أحمد</td>
                            <td><span class="badge badge-info">تحت المراقبة</span></td>
                            <td>
                                <button class="action-btn action-btn-view">عرض <i class="fas fa-eye"></i></button>
                                <button class="action-btn action-btn-edit">تعديل <i class="fas fa-edit"></i></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Charts Section -->
            <div class="charts-grid">
                <div class="chart-card">
                    <h3>
                        <i class="fas fa-chart-line"></i>
                        تطور الحالة الصحية
                    </h3>
                    <div class="chart-placeholder">
                        <i class="fas fa-chart-area"></i>
                        <p>مخطط تطور الحالة الصحية</p>
                    </div>
                </div>
                <div class="chart-card">
                    <h3>
                        <i class="fas fa-chart-pie"></i>
                        توزيع الإجراءات
                    </h3>
                    <div class="chart-placeholder">
                        <i class="fas fa-chart-pie"></i>
                        <p>مخطط دائري لتوزيع الإجراءات</p>
                    </div>
                </div>
            </div>

            <!-- Timeline Section -->
            <div class="form-section">
                <h2>
                    <i class="fas fa-history"></i>
                    السجل الزمني للإجراء
                </h2>
                <div class="timeline">
                    <div class="timeline-item">
                        <div class="timeline-content">
                            <h4>تم إنشاء الإجراء</h4>
                            <div class="timeline-date">
                                <i class="fas fa-clock"></i> 2024-03-15 - 09:00 صباحاً
                            </div>
                            <p>تم إنشاء إجراء طبي جديد من قبل د. أحمد محمد</p>
                        </div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-content">
                            <h4>تحديث البيانات</h4>
                            <div class="timeline-date">
                                <i class="fas fa-clock"></i> 2024-03-16 - 02:30 مساءً
                            </div>
                            <p>تم تحديث نتائج الفحوصات الأولية</p>
                        </div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-content">
                            <h4>اعتماد النتائج</h4>
                            <div class="timeline-date">
                                <i class="fas fa-clock"></i> 2024-03-17 - 11:15 صباحاً
                            </div>
                            <p>تم اعتماد النتائج من قبل المشرف الطبي</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Details Table -->
            <div class="table-container">
                <h2>
                    <i class="fas fa-list-alt"></i>
                    معلومات إضافية
                </h2>
                <table>
                    <thead>
                        <tr>
                            <th>البند</th>
                            <th>القيمة</th>
                            <th>الوحدة</th>
                            <th>النطاق الطبيعي</th>
                            <th>الملاحظات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>ضغط الدم</td>
                            <td>120/80</td>
                            <td>mmHg</td>
                            <td>90-120 / 60-80</td>
                            <td><span class="badge badge-success">طبيعي</span></td>
                        </tr>
                        <tr>
                            <td>نبضات القلب</td>
                            <td>72</td>
                            <td>نبضة/دقيقة</td>
                            <td>60-100</td>
                            <td><span class="badge badge-success">طبيعي</span></td>
                        </tr>
                        <tr>
                            <td>درجة الحرارة</td>
                            <td>37.2</td>
                            <td>°C</td>
                            <td>36.5-37.5</td>
                            <td><span class="badge badge-success">طبيعي</span></td>
                        </tr>
                        <tr>
                            <td>الوزن</td>
                            <td>75</td>
                            <td>كجم</td>
                            <td>-</td>
                            <td><span class="badge badge-info">مسجل</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Add smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });

        // Add animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in');
                }
            });
        }, observerOptions);

        document.querySelectorAll('.form-section, .table-container, .chart-card').forEach(el => {
            observer.observe(el);
        });

        // Form validation placeholder
        document.querySelector('.btn-primary').addEventListener('click', function() {
            // Add your save functionality here
            alert('سيتم حفظ التغييرات');
        });

        document.querySelector('.btn-secondary').addEventListener('click', function() {
            // Add your cancel functionality here
            if (confirm('هل أنت متأكد من إلغاء التعديلات؟')) {
                window.history.back();
            }
        });
    </script>
</body>
</html>
