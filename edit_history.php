<?php 
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db_connect.php';

if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: medical_history.php");
    exit();
}

$id = intval($_GET['id']);
$stmt = mysqli_prepare($conn, "SELECT * FROM medical_history WHERE history_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if(mysqli_num_rows($result) == 0) {
    header("Location: medical_history.php");
    exit();
}

$row = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if(isset($_POST['update_history'])) {
    $pname = mysqli_real_escape_string($conn, trim($_POST['patient_name']));
    $cond = mysqli_real_escape_string($conn, trim($_POST['condition_name']));
    $date = $_POST['diagnosed_date'];
    $severity = $_POST['severity'];
    $status = $_POST['status'];
    $notes = mysqli_real_escape_string($conn, trim($_POST['notes']));
    $recorded_by = mysqli_real_escape_string($conn, trim($_POST['recorded_by']));

    if(!empty($pname) && !empty($cond)) {
        $stmt = mysqli_prepare($conn, "UPDATE medical_history SET patient_name=?, condition_name=?, diagnosed_date=?, severity=?, status=?, notes=?, recorded_by=? WHERE history_id=?");
        mysqli_stmt_bind_param($stmt, "sssssssi", $pname, $cond, $date, $severity, $status, $notes, $recorded_by, $id);
        
        if(mysqli_stmt_execute($stmt)) {
            header("Location: medical_history.php?updated=1");
            exit();
        } else {
            $message = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle'></i> Error: " . mysqli_error($conn) . "</div>";
        }
        mysqli_stmt_close($stmt);
    } else {
        $message = "<div class='alert alert-warning'><i class='fas fa-times-circle'></i> Patient name and condition are required!</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Medical History #<?= $id ?> | Clinic Visit Log</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .form-page {
            max-width: 800px;
            margin: 0 auto;
        }

        .form-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .form-header h2 {
            color: #0a2b5e;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        .record-id-badge {
            display: inline-block;
            background: linear-gradient(135deg, #0a2b5e, #1a4a8a);
            color: white;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-top: 0.5rem;
        }

        .form-card {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.2rem;
        }

        .form-group { margin-bottom: 0.5rem; }

        .form-group label {
            display: block;
            margin-bottom: 0.4rem;
            font-weight: 600;
            color: #0a2b5e;
            font-size: 0.85rem;
        }

        .form-group label .required {
            color: #dc3545;
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #dee2e6;
            border-radius: 12px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }

        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: #1a4a8a;
            outline: none;
            box-shadow: 0 0 0 4px rgba(26,74,138,0.1);
        }

        .form-group.full-width { grid-column: span 2; }

        .submit-btn {
            width: 100%;
            margin-top: 1.5rem;
            padding: 14px;
            font-size: 1rem;
            background: linear-gradient(135deg, #0a2b5e, #1a4a8a);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(10,43,94,0.3);
        }

        .cancel-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            margin-top: 1rem;
            transition: all 0.3s ease;
        }

        .cancel-btn:hover {
            background: #5a6268;
            transform: translateY(-2px);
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

        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
            .form-group.full-width { grid-column: span 1; }
            .form-card { padding: 1.2rem; }
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo"><span class="logo-icon">🏥</span> Clinic Visit Log</div>
            <ul class="nav-menu">
                <li><a href="index.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                <li><a href="medical_history.php"><i class="fas fa-history"></i> History</a></li>
            </ul>
        </nav>
    </header>

    <main class="form-page">
        <div class="form-header">
            <h2><i class="fas fa-edit"></i> Edit Medical History Record</h2>
            <span class="record-id-badge">Record #<?= $id ?></span>
            <p style="margin-top: 0.5rem; color: #6c757d;">Update medical history information</p>
        </div>

        <?php if(isset($message)) echo $message; ?>

        <div class="form-card">
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Patient Name <span class="required">*</span></label>
                        <input type="text" name="patient_name" value="<?= htmlspecialchars($row['patient_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-hospital"></i> Medical Condition <span class="required">*</span></label>
                        <input type="text" name="condition_name" value="<?= htmlspecialchars($row['condition_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Diagnosed Date</label>
                        <input type="date" name="diagnosed_date" value="<?= $row['diagnosed_date'] ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-exclamation-triangle"></i> Severity <span class="required">*</span></label>
                        <select name="severity" required>
                            <option value="Mild" <?= $row['severity']=='Mild'?'selected':'' ?>>Mild</option>
                            <option value="Moderate" <?= $row['severity']=='Moderate'?'selected':'' ?>>Moderate</option>
                            <option value="Severe" <?= $row['severity']=='Severe'?'selected':'' ?>>Severe</option>
                            <option value="Critical" <?= $row['severity']=='Critical'?'selected':'' ?>>Critical</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-info-circle"></i> Status</label>
                        <select name="status">
                            <option value="Active" <?= $row['status']=='Active'?'selected':'' ?>>Active</option>
                            <option value="Managed" <?= $row['status']=='Managed'?'selected':'' ?>>Managed</option>
                            <option value="Resolved" <?= $row['status']=='Resolved'?'selected':'' ?>>Resolved</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user-md"></i> Recorded By</label>
                        <input type="text" name="recorded_by" value="<?= htmlspecialchars($row['recorded_by']) ?>" placeholder="Doctor/Staff name">
                    </div>
                    <div class="form-group full-width">
                        <label><i class="fas fa-sticky-note"></i> Notes</label>
                        <textarea name="notes" rows="3" placeholder="Additional notes..."><?= htmlspecialchars($row['notes']) ?></textarea>
                    </div>
                </div>

                <button type="submit" name="update_history" class="submit-btn">
                    <i class="fas fa-save"></i> Update Medical History
                </button>
            </form>

            <div style="text-align: center;">
                <a href="medical_history.php" class="cancel-btn"><i class="fas fa-times"></i> Cancel & Go Back</a>
            </div>
        </div>
    </main>

    <footer>
        <p><i class="fas fa-heartbeat"></i> Clinic Visit Log System | &copy; 2025</p>
    </footer>
</body>
</html>