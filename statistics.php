<?php 
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db_connect.php';

$total_visits = 0;
$total_patients = 0;
$emergency_cases = 0;
$admitted_cases = 0;
$checkup_cases = 0;
$followup_cases = 0;
$discharged_cases = 0;
$male_count = 0;
$female_count = 0;

$result1 = mysqli_query($conn, "SELECT COUNT(*) as total FROM visits");
if($result1) { $total_visits = mysqli_fetch_assoc($result1)['total']; }

$result2 = mysqli_query($conn, "SELECT COUNT(DISTINCT patient_name) as total FROM visits");
if($result2) { $total_patients = mysqli_fetch_assoc($result2)['total']; }

$result3 = mysqli_query($conn, "SELECT COUNT(*) as total FROM visits WHERE visit_status='Emergency'");
if($result3) { $emergency_cases = mysqli_fetch_assoc($result3)['total']; }

$result4 = mysqli_query($conn, "SELECT COUNT(*) as total FROM visits WHERE visit_status='Admitted'");
if($result4) { $admitted_cases = mysqli_fetch_assoc($result4)['total']; }

$result5 = mysqli_query($conn, "SELECT COUNT(*) as total FROM visits WHERE visit_status='Check-up'");
if($result5) { $checkup_cases = mysqli_fetch_assoc($result5)['total']; }

$result6 = mysqli_query($conn, "SELECT COUNT(*) as total FROM visits WHERE visit_status='Follow-up'");
if($result6) { $followup_cases = mysqli_fetch_assoc($result6)['total']; }

$result7 = mysqli_query($conn, "SELECT COUNT(*) as total FROM visits WHERE visit_status='Discharged'");
if($result7) { $discharged_cases = mysqli_fetch_assoc($result7)['total']; }

$result8 = mysqli_query($conn, "SELECT COUNT(*) as total FROM visits WHERE gender='Male'");
if($result8) { $male_count = mysqli_fetch_assoc($result8)['total']; }
$female_count = $total_visits - $male_count;

$diagnosis_data = [];
$diag_query = mysqli_query($conn, "SELECT diagnosis, COUNT(*) as count FROM visits WHERE diagnosis IS NOT NULL AND diagnosis != '' GROUP BY diagnosis ORDER BY count DESC LIMIT 5");
if($diag_query) {
    while($d = mysqli_fetch_assoc($diag_query)) {
        $diagnosis_data[] = $d;
    }
}

$monthly_data = [];
$monthly_query = mysqli_query($conn, "SELECT DATE_FORMAT(visit_date, '%M %Y') as month, DATE_FORMAT(visit_date, '%Y-%m') as month_sort, COUNT(*) as total FROM visits GROUP BY month_sort ORDER BY month_sort DESC LIMIT 6");
if($monthly_query) {
    while($m = mysqli_fetch_assoc($monthly_query)) {
        $monthly_data[] = $m;
    }
}

$doctor_data = [];
$doctor_query = mysqli_query($conn, "SELECT doctor_name, COUNT(*) as total, 
    SUM(CASE WHEN visit_status='Admitted' THEN 1 ELSE 0 END) as admitted,
    SUM(CASE WHEN visit_status='Emergency' THEN 1 ELSE 0 END) as emergency
    FROM visits GROUP BY doctor_name ORDER BY total DESC");
if($doctor_query) {
    while($doc = mysqli_fetch_assoc($doctor_query)) {
        $doctor_data[] = $doc;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Healthcare Statistics | Clinic Visit Log</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .stats-hero {
            background: linear-gradient(135deg, #0a2b5e, #1a4a8a);
            color: white;
            padding: 2rem;
            border-radius: 20px;
            margin-bottom: 2rem;
            text-align: center;
            box-shadow: 0 10px 30px rgba(10,43,94,0.2);
        }

        .stats-hero h1 { font-size: 1.8rem; margin-bottom: 0.5rem; }
        .stats-hero p { opacity: 0.9; margin-bottom: 1rem; }

        .print-btn {
            background: white;
            color: #0a2b5e;
            border: none;
            padding: 10px 24px;
            border-radius: 30px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .print-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .summary-card {
            background: white;
            padding: 1.2rem;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-top: 4px solid #0a2b5e;
            transition: all 0.3s ease;
        }

        .summary-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .summary-card .number {
            font-size: 1.8rem;
            font-weight: 700;
            color: #0a2b5e;
        }

        .summary-card .label {
            color: #6c757d;
            font-size: 0.8rem;
            margin-top: 5px;
        }

        .stat-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 12px 0;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .stat-label {
            font-weight: 600;
            width: 150px;
            color: #0a2b5e;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .stat-bar-container {
            flex: 1;
            background: #e0e0e0;
            border-radius: 20px;
            height: 30px;
            margin: 0 15px;
            overflow: hidden;
            min-width: 100px;
        }

        .stat-bar {
            height: 100%;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding-right: 10px;
            color: white;
            font-size: 12px;
            font-weight: bold;
            transition: width 0.5s ease;
        }

        .stat-value {
            width: 80px;
            text-align: right;
            font-weight: bold;
            color: #0a2b5e;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: linear-gradient(135deg, #0a2b5e, #1a4a8a);
            color: white;
            padding: 12px;
            font-weight: 600;
            font-size: 0.8rem;
            text-align: left;
        }

        .data-table td {
            padding: 10px;
            border-bottom: 1px solid #e9ecef;
            font-size: 0.85rem;
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        .progress-item {
            margin-bottom: 15px;
        }

        .progress-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 0.9rem;
        }

        .progress-header strong {
            color: #0a2b5e;
        }

        .progress-bar {
            width: 100%;
            height: 12px;
            border-radius: 10px;
            background: #e0e0e0;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            border-radius: 10px;
            background: linear-gradient(135deg, #0a2b5e, #1a4a8a);
            transition: width 0.5s ease;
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

        @media print {
            header, footer, .no-print, .print-btn {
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
            .dashboard-section {
                box-shadow: none;
                border: 1px solid #dee2e6;
                page-break-inside: avoid;
            }
            .summary-card {
                box-shadow: none;
                border: 1px solid #dee2e6;
            }
            .stat-bar, .progress-fill, .data-table th {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            main {
                padding: 0;
                max-width: 100%;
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
                <li><a href="statistics.php"><i class="fas fa-chart-bar"></i> Statistics</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="print-header">
            <h2><i class="fas fa-chart-line"></i> Healthcare Analytics Report</h2>
            <p>Clinic Visit Log System - Statistical Analysis</p>
        </div>
        <div class="print-date">
            Generated on: <?= date('F j, Y h:i A') ?>
        </div>

        <div class="stats-hero">
            <h1><i class="fas fa-chart-line"></i> Healthcare Analytics Dashboard</h1>
            <p>Real-time medical statistics and patient insights</p>
            <button onclick="window.print()" class="print-btn no-print">
                <i class="fas fa-print"></i> Print Report
            </button>
        </div>

        <div class="summary-grid">
            <div class="summary-card">
                <div class="number"><?php echo $total_visits; ?></div>
                <div class="label"><i class="fas fa-calendar-check"></i> Total Visits</div>
            </div>
            <div class="summary-card">
                <div class="number"><?php echo $total_patients; ?></div>
                <div class="label"><i class="fas fa-users"></i> Unique Patients</div>
            </div>
            <div class="summary-card" style="border-top-color: #dc3545;">
                <div class="number" style="color: #dc3545;"><?php echo $emergency_cases; ?></div>
                <div class="label"><i class="fas fa-ambulance"></i> Emergency</div>
            </div>
            <div class="summary-card" style="border-top-color: #fd7e14;">
                <div class="number" style="color: #fd7e14;"><?php echo $admitted_cases; ?></div>
                <div class="label"><i class="fas fa-procedures"></i> Admitted</div>
            </div>
        </div>

        <div class="dashboard-section">
            <h3><i class="fas fa-chart-pie"></i> Visit Status Distribution</h3>
            <?php
            $statuses = ['Check-up', 'Follow-up', 'Emergency', 'Admitted', 'Discharged'];
            $colors = ['#0a58ca', '#ffc107', '#dc3545', '#fd7e14', '#198754'];
            foreach($statuses as $index => $status) {
                $count = 0;
                if($status == 'Check-up') $count = $checkup_cases;
                elseif($status == 'Follow-up') $count = $followup_cases;
                elseif($status == 'Emergency') $count = $emergency_cases;
                elseif($status == 'Admitted') $count = $admitted_cases;
                elseif($status == 'Discharged') $count = $discharged_cases;
                $percentage = $total_visits > 0 ? round(($count / $total_visits) * 100) : 0;
                echo "
                <div class='stat-row'>
                    <div class='stat-label'><i class='fas fa-circle' style='color: {$colors[$index]}; font-size: 8px;'></i> {$status}</div>
                    <div class='stat-bar-container'>
                        <div class='stat-bar' style='width: {$percentage}%; background: {$colors[$index]};'>{$percentage}%</div>
                    </div>
                    <div class='stat-value'>{$count} visits</div>
                </div>";
            }
            ?>
        </div>

        <div class="dashboard-section">
            <h3><i class="fas fa-venus-mars"></i> Patient Demographics</h3>
            <div class="stat-row">
                <div class="stat-label"><i class="fas fa-mars" style="color: #3498db;"></i> Male</div>
                <div class="stat-bar-container">
                    <div class="stat-bar" style="width: <?php echo $total_visits > 0 ? round(($male_count/$total_visits)*100) : 0; ?>%; background: #3498db;">
                        <?php echo $total_visits > 0 ? round(($male_count/$total_visits)*100) : 0; ?>%
                    </div>
                </div>
                <div class="stat-value"><?php echo $male_count; ?></div>
            </div>
            <div class="stat-row">
                <div class="stat-label"><i class="fas fa-venus" style="color: #e91e63;"></i> Female</div>
                <div class="stat-bar-container">
                    <div class="stat-bar" style="width: <?php echo $total_visits > 0 ? round(($female_count/$total_visits)*100) : 0; ?>%; background: #e91e63;">
                        <?php echo $total_visits > 0 ? round(($female_count/$total_visits)*100) : 0; ?>%
                    </div>
                </div>
                <div class="stat-value"><?php echo $female_count; ?></div>
            </div>
        </div>

        <div class="dashboard-section">
            <h3><i class="fas fa-stethoscope"></i> Most Common Diagnoses</h3>
            <?php if(count($diagnosis_data) > 0): 
                $max_count = $diagnosis_data[0]['count'];
                foreach($diagnosis_data as $d): ?>
                <div class="progress-item">
                    <div class="progress-header">
                        <strong><?= htmlspecialchars($d['diagnosis']) ?></strong>
                        <span><?= $d['count'] ?> cases</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?= min(100, ($d['count'] / $max_count) * 100) ?>%;"></div>
                    </div>
                </div>
            <?php endforeach; else: ?>
                <p style="color: #6c757d; text-align: center; padding: 1rem;">No diagnosis data available.</p>
            <?php endif; ?>
        </div>

        <div class="dashboard-section">
            <h3><i class="fas fa-chart-line"></i> Monthly Visit Trend</h3>
            <?php if(count($monthly_data) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th style="text-align: center;">Visits</th>
                            <th>Trend</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($monthly_data as $m): 
                            $trend_width = min(100, $m['total'] * 10);
                        ?>
                        <tr>
                            <td style="font-weight: 500;"><?= $m['month'] ?></td>
                            <td style="text-align: center;"><strong><?= $m['total'] ?></strong></td>
                            <td>
                                <div style="background:#e0e0e0; border-radius:10px; height:20px; width:100%;">
                                    <div style="background: linear-gradient(135deg, #0a2b5e, #1a4a8a); width:<?= $trend_width ?>%; height:100%; border-radius:10px; transition: width 0.5s ease;"></div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: #6c757d; text-align: center; padding: 1rem;">No monthly data available.</p>
            <?php endif; ?>
        </div>

        <div class="dashboard-section">
            <h3><i class="fas fa-user-md"></i> Doctor Performance</h3>
            <?php if(count($doctor_data) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Doctor Name</th>
                            <th style="text-align: center;">Total Patients</th>
                            <th style="text-align: center;">Emergency</th>
                            <th style="text-align: center;">Admitted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($doctor_data as $doc): ?>
                        <tr>
                            <td style="font-weight: 500;"><i class="fas fa-user-md" style="color: #0a2b5e; margin-right: 6px;"></i><?= htmlspecialchars($doc['doctor_name']) ?></td>
                            <td style="text-align: center;"><?= $doc['total'] ?></td>
                            <td style="text-align: center;"><span class="badge badge-emergency"><?= $doc['emergency'] ?></span></td>
                            <td style="text-align: center;"><span class="badge badge-admitted"><?= $doc['admitted'] ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: #6c757d; text-align: center; padding: 1rem;">No doctor data available.</p>
            <?php endif; ?>
        </div>
    </main>

    <footer class="no-print">
        <p><i class="fas fa-heartbeat"></i> Clinic Visit Log System | Healthcare Analytics | &copy; 2025</p>
    </footer>
</body>
</html>