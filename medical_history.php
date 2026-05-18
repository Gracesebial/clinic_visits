<?php 
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db_connect.php';

$message = "";
$search_keyword = isset($_GET['search_keyword']) ? trim($_GET['search_keyword']) : '';
$search_type = isset($_GET['search_type']) ? $_GET['search_type'] : 'all';
$filter_severity = isset($_GET['filter_severity']) ? $_GET['filter_severity'] : 'all';

if(isset($_POST['add_history'])) {
    $pname = mysqli_real_escape_string($conn, trim($_POST['patient_name']));
    $cond = mysqli_real_escape_string($conn, trim($_POST['condition_name']));
    $date = $_POST['diagnosed_date'];
    $severity = $_POST['severity'];
    $status = $_POST['status'];
    $notes = mysqli_real_escape_string($conn, trim($_POST['notes']));
    $recorded_by = mysqli_real_escape_string($conn, trim($_POST['recorded_by']));

    if(!empty($pname) && !empty($cond)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO medical_history (patient_name, condition_name, diagnosed_date, severity, status, notes, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssssss", $pname, $cond, $date, $severity, $status, $notes, $recorded_by);
        
        if(mysqli_stmt_execute($stmt)) {
            $message = "<div class='alert alert-success'><i class='fas fa-check-circle'></i> Medical history added successfully!</div>";
        } else {
            $message = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle'></i> Error: " . mysqli_error($conn) . "</div>";
        }
        mysqli_stmt_close($stmt);
    } else {
        $message = "<div class='alert alert-warning'><i class='fas fa-times-circle'></i> Patient name and condition are required!</div>";
    }
}

if(isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = mysqli_prepare($conn, "DELETE FROM medical_history WHERE history_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: medical_history.php?deleted=1");
    exit();
}

if(isset($_GET['deleted'])) {
    $message = "<div class='alert alert-success'><i class='fas fa-check-circle'></i> Record deleted successfully!</div>";
}

$where_clauses = [];
if($search_keyword) {
    if($search_type == 'patient') {
        $where_clauses[] = "patient_name LIKE '%" . mysqli_real_escape_string($conn, $search_keyword) . "%'";
    } elseif($search_type == 'condition') {
        $where_clauses[] = "condition_name LIKE '%" . mysqli_real_escape_string($conn, $search_keyword) . "%'";
    } else {
        $where_clauses[] = "(patient_name LIKE '%" . mysqli_real_escape_string($conn, $search_keyword) . "%' OR condition_name LIKE '%" . mysqli_real_escape_string($conn, $search_keyword) . "%' OR notes LIKE '%" . mysqli_real_escape_string($conn, $search_keyword) . "%')";
    }
}

if($filter_severity != 'all') {
    $where_clauses[] = "severity = '" . mysqli_real_escape_string($conn, $filter_severity) . "'";
}

$where_sql = !empty($where_clauses) ? "WHERE " . implode(" AND ", $where_clauses) : "";
$history_query = mysqli_query($conn, "SELECT * FROM medical_history $where_sql ORDER BY diagnosed_date DESC");

$total_records = mysqli_num_rows($history_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical History | Clinic Visit Log</title>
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

        .search-section {
            background: linear-gradient(135deg, #ffffff 0%, #f0f4ff 100%);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 5px 20px rgba(10,43,94,0.08);
            border: 1px solid rgba(10,43,94,0.1);
        }

        .search-grid {
            display: grid;
            grid-template-columns: 1fr auto auto;
            gap: 1rem;
            align-items: center;
        }

        .search-input-wrapper {
            position: relative;
        }

        .search-input-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #0a2b5e;
            font-size: 1rem;
        }

        .search-input-wrapper input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid #dee2e6;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .search-input-wrapper input:focus {
            border-color: #1a4a8a;
            outline: none;
            box-shadow: 0 0 0 4px rgba(26,74,138,0.1);
        }

        .filter-select {
            padding: 12px 15px;
            border: 2px solid #dee2e6;
            border-radius: 12px;
            font-size: 0.9rem;
            background: white;
            cursor: pointer;
            min-width: 150px;
        }

        .search-btn {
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

        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(10,43,94,0.3);
        }

        .filter-tags {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-top: 1rem;
        }

        .filter-tag {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            border: 2px solid transparent;
            background: #f0f4fa;
            color: #6c757d;
        }

        .filter-tag.active {
            background: #0a2b5e;
            color: white;
            border-color: #0a2b5e;
        }

        .filter-tag:hover {
            background: #e7f1ff;
            color: #0a2b5e;
        }

        .filter-tag.active:hover {
            background: #1a4a8a;
            color: white;
        }

        .result-info {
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

        .severity-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .severity-mild { background: #d4edda; color: #155724; }
        .severity-moderate { background: #fff3cd; color: #856404; }
        .severity-severe { background: #f8d7da; color: #721c24; }
        .severity-critical { background: #6c1c24; color: white; }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .status-active { background: #d4edda; color: #155724; }
        .status-managed { background: #cfe2ff; color: #0a58ca; }
        .status-resolved { background: #e2e3e5; color: #383d41; }

        .history-table th {
            background: linear-gradient(135deg, #0a2b5e, #1a4a8a);
            color: white;
            padding: 14px;
            font-weight: 600;
            font-size: 0.8rem;
            text-align: left;
        }

        .history-table td {
            padding: 14px 12px;
            border-bottom: 1px solid #e9ecef;
            font-size: 0.85rem;
            vertical-align: top;
        }

        .history-table tr:hover {
            background: #f8f9fa;
        }

        .patient-name {
            font-weight: 600;
            color: #0a2b5e;
            font-size: 0.9rem;
        }

        .condition-name {
            font-weight: 500;
            color: #1a4a8a;
        }

        .notes-text {
            color: #6c757d;
            font-size: 0.8rem;
            max-width: 200px;
            line-height: 1.4;
        }

        .action-btns {
            display: flex;
            gap: 6px;
        }

        .action-btn {
            padding: 6px 10px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 0.8rem;
        }

        .action-btn-edit {
            background: #0a2b5e;
            color: white;
        }

        .action-btn-delete {
            background: #dc3545;
            color: white;
        }

        .action-btn:hover {
            transform: scale(1.05);
        }

        .add-form-section {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 20px;
            padding: 1.5rem;
            margin-top: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .form-grid-custom {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .form-grid-custom input,
        .form-grid-custom select,
        .form-grid-custom textarea {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #dee2e6;
            border-radius: 12px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }

        .form-grid-custom input:focus,
        .form-grid-custom select:focus,
        .form-grid-custom textarea:focus {
            border-color: #1a4a8a;
            outline: none;
            box-shadow: 0 0 0 3px rgba(26,74,138,0.1);
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .save-btn {
            grid-column: 1 / -1;
            background: linear-gradient(135deg, #0a2b5e, #1a4a8a);
            color: white;
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 1rem;
        }

        .save-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(10,43,94,0.3);
        }

        .alert {
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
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

        .print-header p {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .print-date {
            display: none;
            text-align: right;
            color: #6c757d;
            font-size: 0.8rem;
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .search-grid {
                grid-template-columns: 1fr;
            }
            .form-grid-custom {
                grid-template-columns: 1fr;
            }
            .full-width {
                grid-column: 1;
            }
            .save-btn {
                grid-column: 1;
            }
            .page-header {
                flex-direction: column;
                text-align: center;
            }
        }

        @media print {
            header, footer, .no-print, .search-section, .add-form-section, .action-btns, .alert {
                display: none !important;
            }
            .print-header, .print-date {
                display: block !important;
            }
            body {
                background: white;
                margin: 0;
                padding: 20px;
            }
            .table-container {
                box-shadow: none;
                border: 1px solid #dee2e6;
            }
            .history-table th {
                background: #0a2b5e !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .severity-mild, .severity-moderate, .severity-severe, .severity-critical,
            .status-active, .status-managed, .status-resolved {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            main {
                padding: 0;
                max-width: 100%;
            }
            .dashboard-section {
                box-shadow: none;
                border: 1px solid #dee2e6;
                page-break-inside: avoid;
            }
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
            <h2><i class="fas fa-notes-medical"></i> Patient Medical History Report</h2>
            <p>Clinic Visit Log System - Comprehensive Medical History Records</p>
        </div>
        <div class="print-date">
            Printed on: <?= date('F j, Y h:i A') ?>
        </div>

        <div class="page-header no-print">
            <div>
                <h2><i class="fas fa-notes-medical"></i> Patient Medical History</h2>
                <p style="color: #6c757d; margin-top: 5px;">Track chronic conditions, allergies, and long-term medical history</p>
            </div>
            <button onclick="window.print()" class="btn btn-primary no-print">
                <i class="fas fa-print"></i> Print Report
            </button>
        </div>

        <?= $message ?>

        <div class="search-section no-print">
            <h3 style="color: #0a2b5e; margin-bottom: 1rem; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-search"></i> Search & Filter Medical History
            </h3>
            <form method="GET" action="">
                <div class="search-grid">
                    <div class="search-input-wrapper">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search_keyword" placeholder="Search by patient name, condition, or notes..." value="<?= htmlspecialchars($search_keyword) ?>">
                    </div>
                    <select name="search_type" class="filter-select">
                        <option value="all" <?= $search_type == 'all' ? 'selected' : '' ?>>All Fields</option>
                        <option value="patient" <?= $search_type == 'patient' ? 'selected' : '' ?>>Patient Name</option>
                        <option value="condition" <?= $search_type == 'condition' ? 'selected' : '' ?>>Medical Condition</option>
                    </select>
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>

                <div class="filter-tags">
                    <span style="font-weight: 600; color: #0a2b5e; margin-right: 0.5rem;">Filter by Severity:</span>
                    <a href="?search_keyword=<?= urlencode($search_keyword) ?>&search_type=<?= $search_type ?>&filter_severity=all" class="filter-tag <?= $filter_severity == 'all' ? 'active' : '' ?>">All</a>
                    <a href="?search_keyword=<?= urlencode($search_keyword) ?>&search_type=<?= $search_type ?>&filter_severity=Mild" class="filter-tag <?= $filter_severity == 'Mild' ? 'active' : '' ?>">Mild</a>
                    <a href="?search_keyword=<?= urlencode($search_keyword) ?>&search_type=<?= $search_type ?>&filter_severity=Moderate" class="filter-tag <?= $filter_severity == 'Moderate' ? 'active' : '' ?>">Moderate</a>
                    <a href="?search_keyword=<?= urlencode($search_keyword) ?>&search_type=<?= $search_type ?>&filter_severity=Severe" class="filter-tag <?= $filter_severity == 'Severe' ? 'active' : '' ?>">Severe</a>
                    <a href="?search_keyword=<?= urlencode($search_keyword) ?>&search_type=<?= $search_type ?>&filter_severity=Critical" class="filter-tag <?= $filter_severity == 'Critical' ? 'active' : '' ?>">Critical</a>
                </div>
            </form>

            <?php if($search_keyword || $filter_severity != 'all'): ?>
                <div class="result-info">
                    <span>
                        <i class="fas fa-filter"></i> 
                        Results for: <strong>"<?= htmlspecialchars($search_keyword ?: 'All Records') ?>"</strong>
                        <?= $filter_severity != 'all' ? ' | Severity: <strong>' . htmlspecialchars($filter_severity) . '</strong>' : '' ?>
                    </span>
                    <span><strong><?= $total_records ?></strong> record(s) found</span>
                </div>
            <?php endif; ?>
        </div>

        <div class="dashboard-section">
            <div class="table-container">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Patient Name</th>
                            <th>Medical Condition</th>
                            <th>Diagnosed Date</th>
                            <th>Severity</th>
                            <th>Status</th>
                            <th>Notes</th>
                            <th>Recorded By</th>
                            <th class="no-print">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($total_records > 0): 
                            $counter = 1;
                            while($h = mysqli_fetch_assoc($history_query)): 
                                $severity_class = '';
                                if($h['severity'] == 'Mild') $severity_class = 'severity-mild';
                                elseif($h['severity'] == 'Moderate') $severity_class = 'severity-moderate';
                                elseif($h['severity'] == 'Severe') $severity_class = 'severity-severe';
                                else $severity_class = 'severity-critical';

                                $status_class = '';
                                if($h['status'] == 'Active') $status_class = 'status-active';
                                elseif($h['status'] == 'Managed') $status_class = 'status-managed';
                                else $status_class = 'status-resolved';
                        ?>
                        <tr>
                            <td><?= $counter++ ?></td>
                            <td><span class="patient-name"><?= htmlspecialchars($h['patient_name']) ?></span></td>
                            <td><span class="condition-name"><?= htmlspecialchars($h['condition_name']) ?></span></td>
                            <td><?= $h['diagnosed_date'] ? date('M d, Y', strtotime($h['diagnosed_date'])) : '—' ?></td>
                            <td><span class="severity-badge <?= $severity_class ?>"><i class="fas fa-circle" style="font-size: 6px;"></i> <?= $h['severity'] ?></span></td>
                            <td><span class="status-badge <?= $status_class ?>"><?= $h['status'] ?: 'Active' ?></span></td>
                            <td><span class="notes-text"><?= htmlspecialchars($h['notes'] ?: '—') ?></span></td>
                            <td><?= htmlspecialchars($h['recorded_by'] ?: '—') ?></td>
                            <td class="no-print">
                                <div class="action-btns">
                                    <a href="edit_history.php?id=<?= $h['history_id'] ?>" class="action-btn action-btn-edit" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?delete=<?= $h['history_id'] ?>" class="action-btn action-btn-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this medical history record?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr>
                            <td colspan="9">
                                <div class="empty-state">
                                    <i class="fas fa-folder-open"></i>
                                    <h4>No medical history records found</h4>
                                    <p><?= $search_keyword ? 'Try adjusting your search criteria' : 'Add your first medical history record below' ?></p>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="add-form-section no-print">
            <h3 style="color: #0a2b5e; margin-bottom: 1rem; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-plus-circle"></i> Add New Medical History Record
            </h3>
            <form method="POST">
                <div class="form-grid-custom">
                    <input type="text" name="patient_name" placeholder="👤 Patient Full Name *" required>
                    <input type="text" name="condition_name" placeholder="🏥 Medical Condition *" required>
                    <input type="date" name="diagnosed_date" placeholder="📅 Diagnosed Date">
                    <select name="severity" required>
                        <option value="">⚠️ Select Severity *</option>
                        <option value="Mild">Mild</option>
                        <option value="Moderate">Moderate</option>
                        <option value="Severe">Severe</option>
                        <option value="Critical">Critical</option>
                    </select>
                    <select name="status">
                        <option value="Active">🟢 Active</option>
                        <option value="Managed">🔵 Managed</option>
                        <option value="Resolved">⚪ Resolved</option>
                    </select>
                    <input type="text" name="recorded_by" placeholder="👨‍⚕️ Recorded By (Doctor/Staff)">
                    <textarea name="notes" rows="3" placeholder="📝 Additional notes, symptoms, or remarks..." class="full-width"></textarea>
                    <button type="submit" name="add_history" class="save-btn">
                        <i class="fas fa-save"></i> Save Medical History Record
                    </button>
                </div>
            </form>
        </div>
    </main>

    <footer class="no-print">
        <p><i class="fas fa-heartbeat"></i> Clinic Visit Log System | Medical History Module | &copy; 2025</p>
    </footer>
</body>
</html>