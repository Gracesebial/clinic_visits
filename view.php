<?php 
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db_connect.php'; 

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status_filter']) ? $_GET['status_filter'] : 'all';

$where_clauses = [];
if($search) {
    $search_esc = mysqli_real_escape_string($conn, $search);
    $where_clauses[] = "(patient_name LIKE '%$search_esc%' OR diagnosis LIKE '%$search_esc%' OR doctor_name LIKE '%$search_esc%' OR symptoms LIKE '%$search_esc%')";
}
if($status_filter != 'all') {
    $where_clauses[] = "visit_status = '" . mysqli_real_escape_string($conn, $status_filter) . "'";
}

$where_sql = !empty($where_clauses) ? "WHERE " . implode(" AND ", $where_clauses) : "";
$records = mysqli_query($conn, "SELECT * FROM visits $where_sql ORDER BY visit_date DESC, visit_time DESC");
$total_records = mysqli_num_rows($records);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visit Records | Clinic Visit Log</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .search-bar {
            background: linear-gradient(135deg, #ffffff 0%, #f0f4ff 100%);
            border-radius: 20px;
            padding: 1.2rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 5px 20px rgba(10,43,94,0.08);
            border: 1px solid rgba(10,43,94,0.1);
        }

        .search-row {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .search-input-wrap {
            position: relative;
            flex: 1;
            min-width: 250px;
        }

        .search-input-wrap i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #0a2b5e;
        }

        .search-input-wrap input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid #dee2e6;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .search-input-wrap input:focus {
            border-color: #1a4a8a;
            outline: none;
            box-shadow: 0 0 0 4px rgba(26,74,138,0.1);
        }

        .status-filter {
            padding: 12px 15px;
            border: 2px solid #dee2e6;
            border-radius: 12px;
            font-size: 0.9rem;
            background: white;
            cursor: pointer;
            min-width: 160px;
        }

        .search-action-btn {
            background: linear-gradient(135deg, #0a2b5e, #1a4a8a);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .search-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(10,43,94,0.3);
        }

        .result-count {
            background: #e8f0fe;
            border-radius: 12px;
            padding: 0.8rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .records-table th {
            background: linear-gradient(135deg, #0a2b5e, #1a4a8a);
            color: white;
            padding: 14px;
            font-weight: 600;
            font-size: 0.8rem;
            text-align: left;
        }

        .records-table td {
            padding: 14px 12px;
            border-bottom: 1px solid #e9ecef;
            font-size: 0.85rem;
            vertical-align: middle;
        }

        .records-table tr:hover {
            background: #f8f9fa;
        }

        .patient-cell {
            font-weight: 600;
            color: #0a2b5e;
        }

        .vital-signs {
            display: flex;
            flex-direction: column;
            gap: 2px;
            font-size: 0.75rem;
            color: #6c757d;
        }

        .vital-signs span {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .action-group {
            display: flex;
            gap: 6px;
        }

        .action-icon-btn {
            padding: 8px 12px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .action-icon-btn:hover {
            transform: scale(1.05);
        }

        .btn-edit { background: #0a2b5e; color: white; }
        .btn-delete { background: #dc3545; color: white; }
        .btn-view { background: #17a2b8; color: white; }

        /* ===== MODAL STYLES ===== */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(10, 43, 94, 0.4);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .delete-modal {
            background: white;
            border-radius: 24px;
            padding: 0;
            width: 90%;
            max-width: 420px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25), 0 0 0 1px rgba(255, 255, 255, 0.1);
            transform: scale(0.9) translateY(20px);
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            overflow: hidden;
            position: relative;
        }

        .modal-overlay.active .delete-modal {
            transform: scale(1) translateY(0);
        }

        .modal-header {
            background: linear-gradient(135deg, #dc3545, #c82333);
            padding: 2rem 2rem 1.5rem;
            text-align: center;
            position: relative;
        }

        .modal-icon-circle {
            width: 70px;
            height: 70px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            animation: pulse-ring 2s infinite;
        }

        @keyframes pulse-ring {
            0% { box-shadow: 0 0 0 0 rgba(255, 255, 255, 0.4); }
            70% { box-shadow: 0 0 0 20px rgba(255, 255, 255, 0); }
            100% { box-shadow: 0 0 0 0 rgba(255, 255, 255, 0); }
        }

        .modal-icon-circle i {
            font-size: 2rem;
            color: white;
        }

        .modal-header h3 {
            color: white;
            font-size: 1.3rem;
            margin-bottom: 0.3rem;
        }

        .modal-header p {
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.85rem;
        }

        .modal-body {
            padding: 1.5rem 2rem;
            text-align: center;
        }

        .modal-patient-info {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 16px;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 2px dashed #dee2e6;
        }

        .modal-patient-info .label {
            font-size: 0.75rem;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.3rem;
        }

        .modal-patient-info .value {
            font-size: 1.1rem;
            font-weight: 700;
            color: #0a2b5e;
        }

        .modal-warning {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 12px;
            padding: 12px;
            text-align: left;
            font-size: 0.85rem;
            color: #856404;
        }

        .modal-warning i {
            font-size: 1.1rem;
            margin-top: 2px;
            flex-shrink: 0;
        }

        .modal-footer {
            padding: 0 2rem 2rem;
            display: flex;
            gap: 0.8rem;
        }

        .modal-btn {
            flex: 1;
            padding: 12px 20px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s ease;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .modal-btn:hover {
            transform: translateY(-2px);
        }

        .modal-btn-cancel {
            background: #f8f9fa;
            color: #6c757d;
            border: 2px solid #dee2e6;
        }

        .modal-btn-cancel:hover {
            background: #e9ecef;
            border-color: #ced4da;
        }

        .modal-btn-confirm {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
        }

        .modal-btn-confirm:hover {
            background: linear-gradient(135deg, #c82333, #bd2130);
            box-shadow: 0 6px 20px rgba(220, 53, 69, 0.4);
        }

        .modal-btn-confirm i {
            transition: transform 0.2s ease;
        }

        .modal-btn-confirm:hover i {
            transform: rotate(15deg);
        }

        /* Shake animation for warning */
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-4px); }
            20%, 40%, 60%, 80% { transform: translateX(4px); }
        }

        .delete-modal.shake {
            animation: shake 0.5s ease-in-out;
        }

        /* Trash icon wiggle on hover */
        .btn-delete:hover i {
            animation: wiggle 0.3s ease-in-out;
        }

        @keyframes wiggle {
            0%, 100% { transform: rotate(0); }
            25% { transform: rotate(-10deg); }
            75% { transform: rotate(10deg); }
        }

        .print-header {
            display: none;
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #0a2b5e;
        }

        .print-header h2 {
            color: #0a2b5e;
            margin-bottom: 0.5rem;
        }

        .print-date {
            display: none;
            text-align: right;
            color: #6c757d;
            font-size: 0.8rem;
            margin-bottom: 1rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 3rem;
            color: #dee2e6;
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .search-row { flex-direction: column; }
            .search-input-wrap { width: 100%; }
            .page-header { flex-direction: column; text-align: center; }
            .modal-footer { flex-direction: column; }
            .delete-modal { width: 95%; }
        }

        @media print {
            header, footer, .no-print, .search-bar, .action-group, .result-count, .modal-overlay {
                display: none !important;
            }
            .print-header, .print-date { display: block !important; }
            body { background: white; margin: 0; padding: 20px; }
            .table-container { box-shadow: none; border: 1px solid #dee2e6; }
            .records-table th { background: #0a2b5e !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .badge { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            main { padding: 0; max-width: 100%; }
            .dashboard-section { box-shadow: none; border: 1px solid #dee2e6; page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <header class="no-print">
        <nav>
            <div class="logo"><span class="logo-icon">🏥</span> Clinic Visit Log</div>
            <ul class="nav-menu">
                <li><a href="index.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                <li><a href="add.php"><i class="fas fa-plus-circle"></i> New Visit</a></li>
                <li><a href="view.php"><i class="fas fa-list"></i> Records</a></li>
                <li><a href="search.php"><i class="fas fa-search"></i> Search</a></li>
                <li><a href="medical_history.php"><i class="fas fa-history"></i> History</a></li>
                <li><a href="statistics.php"><i class="fas fa-chart-bar"></i> Stats</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="print-header">
            <h2><i class="fas fa-list-alt"></i> Patient Visit Records Report</h2>
            <p>Clinic Visit Log System - Complete Visit Records</p>
        </div>
        <div class="print-date">
            Printed on: <?= date('F j, Y h:i A') ?>
        </div>

        <div class="page-header no-print">
            <div>
                <h2><i class="fas fa-list-alt"></i> All Patient Visit Records</h2>
                <p style="color: #6c757d; margin-top: 5px;">View, search, and manage all patient visit records</p>
            </div>
            <button onclick="window.print()" class="btn btn-primary no-print">
                <i class="fas fa-print"></i> Print Report
            </button>
        </div>

        <div class="search-bar no-print">
            <form method="GET" action="">
                <div class="search-row">
                    <div class="search-input-wrap">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" placeholder="Search by patient name, diagnosis, doctor, or symptoms..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <select name="status_filter" class="status-filter">
                        <option value="all" <?= $status_filter == 'all' ? 'selected' : '' ?>>All Statuses</option>
                        <option value="Check-up" <?= $status_filter == 'Check-up' ? 'selected' : '' ?>>Check-up</option>
                        <option value="Follow-up" <?= $status_filter == 'Follow-up' ? 'selected' : '' ?>>Follow-up</option>
                        <option value="Emergency" <?= $status_filter == 'Emergency' ? 'selected' : '' ?>>Emergency</option>
                        <option value="Admitted" <?= $status_filter == 'Admitted' ? 'selected' : '' ?>>Admitted</option>
                        <option value="Discharged" <?= $status_filter == 'Discharged' ? 'selected' : '' ?>>Discharged</option>
                    </select>
                    <button type="submit" class="search-action-btn">
                        <i class="fas fa-filter"></i> Filter Records
                    </button>
                    <?php if($search || $status_filter != 'all'): ?>
                        <a href="view.php" class="search-action-btn" style="background: #6c757d; text-decoration: none;">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <?php if($search || $status_filter != 'all'): ?>
            <div class="result-count no-print">
                <span>
                    <i class="fas fa-filter"></i> 
                    Showing <strong><?= $total_records ?></strong> record(s)
                    <?= $search ? 'for "<strong>' . htmlspecialchars($search) . '</strong>"' : '' ?>
                    <?= $status_filter != 'all' ? 'with status <strong>' . htmlspecialchars($status_filter) . '</strong>' : '' ?>
                </span>
            </div>
        <?php endif; ?>

        <div class="dashboard-section">
            <div class="table-container">
                <table class="records-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date & Time</th>
                            <th>Patient</th>
                            <th>Age/Gender</th>
                            <th>Vital Signs</th>
                            <th>Diagnosis</th>
                            <th>Doctor</th>
                            <th>Status</th>
                            <th class="no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($total_records > 0): 
                            while($row = mysqli_fetch_assoc($records)): 
                                $status_class = strtolower(str_replace(' ', '', $row['visit_status']));
                        ?>
                        <tr>
                            <td><strong>#<?= $row['id'] ?></strong></td>
                            <td>
                                <div style="font-weight: 500;"><?= date('M d, Y', strtotime($row['visit_date'])) ?></div>
                                <div style="font-size: 0.75rem; color: #6c757d;"><?= $row['visit_time'] ? date('h:i A', strtotime($row['visit_time'])) : '—' ?></div>
                            </td>
                            <td><span class="patient-cell"><?= htmlspecialchars($row['patient_name']) ?></span></td>
                            <td>
                                <div style="font-weight: 500;"><?= $row['patient_age'] ?> yrs</div>
                                <div style="font-size: 0.75rem; color: #6c757d;"><?= $row['gender'] ?></div>
                            </td>
                            <td>
                                <div class="vital-signs">
                                    <?php if($row['blood_pressure']): ?>
                                        <span><i class="fas fa-heartbeat" style="color: #dc3545;"></i> <?= $row['blood_pressure'] ?> mmHg</span>
                                    <?php endif; ?>
                                    <?php if($row['temperature']): ?>
                                        <span><i class="fas fa-thermometer-half" style="color: #ffc107;"></i> <?= $row['temperature'] ?>°C</span>
                                    <?php endif; ?>
                                    <?php if($row['heart_rate']): ?>
                                        <span><i class="fas fa-pulse" style="color: #0a2b5e;"></i> <?= $row['heart_rate'] ?> bpm</span>
                                    <?php endif; ?>
                                    <?php if(!$row['blood_pressure'] && !$row['temperature'] && !$row['heart_rate']): ?>
                                        <span>—</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?= $row['diagnosis'] ? htmlspecialchars(substr($row['diagnosis'], 0, 30)) . (strlen($row['diagnosis']) > 30 ? '...' : '') : '<span style="color: #adb5bd;">—</span>' ?></td>
                            <td><i class="fas fa-user-md" style="color: #0a2b5e; margin-right: 4px;"></i><?= htmlspecialchars($row['doctor_name']) ?></td>
                            <td><span class="badge badge-<?= $status_class ?>"><?= $row['visit_status'] ?></span></td>
                            <td class="no-print">
                                <div class="action-group">
                                    <a href="view_detail.php?id=<?= $row['id'] ?>" class="action-icon-btn btn-view" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit.php?id=<?= $row['id'] ?>" class="action-icon-btn btn-edit" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button" class="action-icon-btn btn-delete" title="Delete" 
                                            onclick="openDeleteModal(<?= $row['id'] ?>, '<?= htmlspecialchars(addslashes($row['patient_name'])) ?>', '<?= date('M d, Y', strtotime($row['visit_date'])) ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr>
                            <td colspan="9">
                                <div class="empty-state">
                                    <i class="fas fa-folder-open"></i>
                                    <h4>No records found</h4>
                                    <p><?= $search ? 'Try adjusting your search criteria' : 'No visit records available' ?></p>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <footer class="no-print">
        <p><i class="fas fa-heartbeat"></i> Clinic Visit Log System | &copy; 2025</p>
    </footer>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal-overlay">
        <div class="delete-modal" id="modalContent">
            <div class="modal-header">
                <div class="modal-icon-circle">
                    <i class="fas fa-trash-alt"></i>
                </div>
                <h3>Delete Record?</h3>
                <p>This action cannot be undone</p>
            </div>
            <div class="modal-body">
                <div class="modal-patient-info">
                    <div class="label">Patient Name</div>
                    <div class="value" id="modalPatientName">—</div>
                </div>
                <div class="modal-patient-info" style="margin-top: 0.5rem;">
                    <div class="label">Visit Date</div>
                    <div class="value" id="modalVisitDate">—</div>
                </div>
                <div class="modal-warning" style="margin-top: 1rem;">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <strong>Warning:</strong> Deleting this record will permanently remove all visit data including vital signs, diagnosis, and medication history from the database.
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="modal-btn modal-btn-cancel" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <a href="#" id="confirmDeleteBtn" class="modal-btn modal-btn-confirm" style="text-decoration: none;">
                    <i class="fas fa-trash"></i> Yes, Delete
                </a>
            </div>
        </div>
    </div>

    <script>
        let currentDeleteUrl = '';

        function openDeleteModal(id, patientName, visitDate) {
            currentDeleteUrl = 'delete.php?id=' + id;
            document.getElementById('modalPatientName').textContent = patientName;
            document.getElementById('modalVisitDate').textContent = visitDate;
            document.getElementById('confirmDeleteBtn').href = currentDeleteUrl;
            
            const modal = document.getElementById('deleteModal');
            modal.classList.add('active');
            
            // Add entrance animation
            const modalContent = document.getElementById('modalContent');
            modalContent.style.animation = 'none';
            setTimeout(() => {
                modalContent.style.animation = '';
            }, 10);
        }

        function closeDeleteModal() {
            const modal = document.getElementById('deleteModal');
            modal.classList.remove('active');
        }

        // Close modal when clicking outside
        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeDeleteModal();
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeDeleteModal();
            }
        });

        // Add shake animation on hover of confirm button for extra warning
        document.getElementById('confirmDeleteBtn').addEventListener('mouseenter', function() {
            document.getElementById('modalContent').classList.add('shake');
            setTimeout(() => {
                document.getElementById('modalContent').classList.remove('shake');
            }, 500);
        });
    </script>
</body>
</html>