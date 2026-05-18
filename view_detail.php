<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
include 'db_connect.php';

if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: view.php");
    exit();
}

$id = intval($_GET['id']);
$stmt = mysqli_prepare($conn, "SELECT * FROM visits WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if(mysqli_num_rows($result) == 0) {
    header("Location: view.php");
    exit();
}

$row = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visit Details #<?= $id ?> | Clinic Visit Log</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .detail-card {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
            max-width: 900px;
            margin: 0 auto;
        }
        .detail-header {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #cfe2ff;
        }
        .detail-header h1 {
            color: #0a2b5e;
            font-size: 1.5rem;
        }
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }
        .detail-item {
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 12px;
        }
        .detail-item label {
            display: block;
            color: #6c757d;
            font-size: 0.8rem;
            margin-bottom: 0.3rem;
        }
        .detail-item strong {
            color: #0a2b5e;
            font-size: 1rem;
        }
        .detail-item.full-width {
            grid-column: span 2;
        }
        .badge-detail {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 24px;
            background: #0a2b5e;
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            margin-top: 1.5rem;
        }
        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(10,43,94,0.3);
        }
        @media (max-width: 768px) {
            .detail-grid { grid-template-columns: 1fr; }
            .detail-item.full-width { grid-column: span 1; }
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo"><span class="logo-icon">🏥</span> Clinic Visit Log</div>
            <ul class="nav-menu">
                <li><a href="index.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                <li><a href="view.php"><i class="fas fa-list"></i> Records</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="detail-card">
            <div class="detail-header">
                <h1><i class="fas fa-file-medical"></i> Patient Visit Details</h1>
                <span style="color: #6c757d;">Record #<?= $id ?></span>
            </div>

            <div class="detail-grid">
                <div class="detail-item">
                    <label><i class="fas fa-user"></i> Patient Name</label>
                    <strong><?= htmlspecialchars($row['patient_name']) ?></strong>
                </div>
                <div class="detail-item">
                    <label><i class="fas fa-calendar-alt"></i> Age / Gender</label>
                    <strong><?= $row['patient_age'] ?> yrs / <?= $row['gender'] ?></strong>
                </div>
                <div class="detail-item">
                    <label><i class="fas fa-calendar-day"></i> Visit Date & Time</label>
                    <strong><?= date('F d, Y', strtotime($row['visit_date'])) ?> <?= $row['visit_time'] ? date('h:i A', strtotime($row['visit_time'])) : '' ?></strong>
                </div>
                <div class="detail-item">
                    <label><i class="fas fa-chart-simple"></i> Status</label>
                    <span class="badge badge-<?= strtolower(str_replace(' ', '', $row['visit_status'])) ?>"><?= $row['visit_status'] ?></span>
                </div>
                <div class="detail-item">
                    <label><i class="fas fa-heartbeat"></i> Blood Pressure</label>
                    <strong><?= htmlspecialchars($row['blood_pressure'] ?: '—') ?></strong>
                </div>
                <div class="detail-item">
                    <label><i class="fas fa-thermometer-half"></i> Temperature</label>
                    <strong><?= htmlspecialchars($row['temperature'] ?: '—') ?></strong>
                </div>
                <div class="detail-item">
                    <label><i class="fas fa-pulse"></i> Heart Rate</label>
                    <strong><?= htmlspecialchars($row['heart_rate'] ?: '—') ?></strong>
                </div>
                <div class="detail-item">
                    <label><i class="fas fa-user-md"></i> Doctor</label>
                    <strong><?= htmlspecialchars($row['doctor_name']) ?></strong>
                </div>
                <div class="detail-item full-width">
                    <label><i class="fas fa-stethoscope"></i> Symptoms</label>
                    <strong><?= nl2br(htmlspecialchars($row['symptoms'])) ?></strong>
                </div>
                <div class="detail-item full-width">
                    <label><i class="fas fa-diagnoses"></i> Diagnosis</label>
                    <strong><?= $row['diagnosis'] ? nl2br(htmlspecialchars($row['diagnosis'])) : '—' ?></strong>
                </div>
                <div class="detail-item full-width">
                    <label><i class="fas fa-pills"></i> Medication</label>
                    <strong><?= $row['medication'] ? nl2br(htmlspecialchars($row['medication'])) : '—' ?></strong>
                </div>
                <div class="detail-item">
                    <label><i class="fas fa-calendar-check"></i> Follow-up Date</label>
                    <strong><?= $row['follow_up_date'] ? date('F d, Y', strtotime($row['follow_up_date'])) : '—' ?></strong>
                </div>
                <div class="detail-item">
                    <label><i class="fas fa-user-nurse"></i> Staff</label>
                    <strong><?= htmlspecialchars($row['staff_name'] ?: '—') ?></strong>
                </div>
            </div>

            <div style="text-align: center;">
                <a href="view.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Records</a>
            </div>
        </div>
    </main>

    <footer>
        <p><i class="fas fa-heartbeat"></i> Clinic Visit Log System | &copy; 2025</p>
    </footer>
</body>
</html>