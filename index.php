<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Clinic Visit Log System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard-hero {
            background: linear-gradient(135deg, #ffffff 0%, #e7f1ff 100%);
            padding: 2.5rem;
            border-radius: 20px;
            margin-bottom: 2rem;
            text-align: center;
            border: 1px solid rgba(13,110,253,0.2);
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }

        .dashboard-hero h1 {
            color: #0a2b5e;
            font-size: 2.2rem;
            margin-bottom: 0.5rem;
        }

        .dashboard-hero p {
            color: #6c757d;
            margin-bottom: 1.5rem;
            font-size: 1.05rem;
        }

        .hero-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .hero-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 28px;
            text-decoration: none;
            border-radius: 40px;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .hero-btn-primary {
            background: linear-gradient(135deg, #0a2b5e, #1a4a8a);
            color: white;
            box-shadow: 0 2px 8px rgba(10,43,94,0.3);
        }

        .hero-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(10,43,94,0.4);
        }

        .hero-btn-secondary {
            background: white;
            color: #0a2b5e;
            border: 2px solid #0a2b5e;
        }

        .hero-btn-secondary:hover {
            background: #0a2b5e;
            color: white;
        }

        .stat-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.2rem;
            margin-bottom: 2rem;
        }

        .stat-card-item {
            background: white;
            padding: 1.5rem;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border-top: 4px solid #0a2b5e;
            position: relative;
            overflow: hidden;
        }

        .stat-card-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .stat-card-item::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, transparent 50%, rgba(10,43,94,0.05) 50%);
            border-radius: 0 0 0 60px;
        }

        .stat-card-item .stat-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: #0a2b5e;
        }

        .stat-card-item .stat-number {
            font-size: 2.2rem;
            font-weight: 700;
            color: #0a2b5e;
            line-height: 1;
        }

        .stat-card-item .stat-label {
            color: #6c757d;
            font-size: 0.85rem;
            margin-top: 8px;
            font-weight: 500;
        }

        .stat-card-item.emergency {
            border-top-color: #dc3545;
        }

        .stat-card-item.emergency .stat-icon {
            color: #dc3545;
        }

        .stat-card-item.emergency .stat-number {
            color: #dc3545;
        }

        .recent-section {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .section-header h3 {
            color: #0a2b5e;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .view-all-link {
            color: #0a2b5e;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s ease;
        }

        .view-all-link:hover {
            color: #1a4a8a;
            gap: 8px;
        }

        .recent-table th {
            background: linear-gradient(135deg, #0a2b5e, #1a4a8a);
            color: white;
            padding: 12px;
            font-weight: 600;
            font-size: 0.8rem;
            text-align: left;
        }

        .recent-table td {
            padding: 12px 10px;
            border-bottom: 1px solid #e9ecef;
            font-size: 0.85rem;
        }

        .recent-table tr:hover {
            background: #f8f9fa;
        }

        .patient-name-cell {
            font-weight: 600;
            color: #0a2b5e;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .quick-action-card {
            background: white;
            border-radius: 16px;
            padding: 1.2rem;
            text-decoration: none;
            color: inherit;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 1rem;
            border: 2px solid transparent;
        }

        .quick-action-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border-color: #cfe2ff;
        }

        .quick-action-icon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .quick-action-icon.blue { background: #e7f1ff; color: #0a2b5e; }
        .quick-action-icon.green { background: #d4edda; color: #198754; }
        .quick-action-icon.orange { background: #fff3cd; color: #856404; }
        .quick-action-icon.red { background: #f8d7da; color: #721c24; }

        .quick-action-text h4 {
            color: #0a2b5e;
            font-size: 0.95rem;
            margin-bottom: 2px;
        }

        .quick-action-text p {
            color: #6c757d;
            font-size: 0.8rem;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            color: white;
            font-size: 0.85rem;
        }
        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .user-info {
            line-height: 1.2;
        }
        .user-name {
            font-weight: 600;
        }
        .user-role {
            font-size: 0.75rem;
            opacity: 0.8;
        }
        .logout-btn {
            background: rgba(255,255,255,0.15);
            color: white;
            border: none;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        @media (max-width: 768px) {
            .dashboard-hero h1 { font-size: 1.6rem; }
            .stat-cards { grid-template-columns: 1fr; }
            .quick-actions { grid-template-columns: 1fr; }
            .user-profile { display: none; }
        }
    </style>
</head>
<body>
    <header>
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
            <div class="user-profile">
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['full_name'], 0, 2)) ?></div>
                <div class="user-info">
                    <div class="user-name"><?= htmlspecialchars($_SESSION['full_name']) ?></div>
                    <div class="user-role"><?= htmlspecialchars($_SESSION['role']) ?></div>
                </div>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </nav>
    </header>

    <main>
        <section class="dashboard-hero">
            <h1>🏥 Welcome to Clinic Visit Log System</h1>
            <p>Track patient visits, consultations, medical history, and healthcare analytics</p>
            <div class="hero-buttons">
                <a href="add.php" class="hero-btn hero-btn-primary"><i class="fas fa-plus"></i> Log New Patient Visit</a>
                <a href="view.php" class="hero-btn hero-btn-secondary"><i class="fas fa-eye"></i> View All Records</a>
            </div>
        </section>

        <div class="quick-actions">
            <a href="add.php" class="quick-action-card">
                <div class="quick-action-icon blue"><i class="fas fa-plus"></i></div>
                <div class="quick-action-text">
                    <h4>New Visit</h4>
                    <p>Log a new patient visit</p>
                </div>
            </a>
            <a href="view.php" class="quick-action-card">
                <div class="quick-action-icon green"><i class="fas fa-list"></i></div>
                <div class="quick-action-text">
                    <h4>View Records</h4>
                    <p>Browse all visit records</p>
                </div>
            </a>
            <a href="search.php" class="quick-action-card">
                <div class="quick-action-icon orange"><i class="fas fa-search"></i></div>
                <div class="quick-action-text">
                    <h4>Search</h4>
                    <p>Find specific records</p>
                </div>
            </a>
            <a href="statistics.php" class="quick-action-card">
                <div class="quick-action-icon red"><i class="fas fa-chart-bar"></i></div>
                <div class="quick-action-text">
                    <h4>Statistics</h4>
                    <p>View analytics & reports</p>
                </div>
            </a>
        </div>

        <?php
        $total_visits = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM visits"))['total'];
        $total_patients = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT patient_name) as total FROM visits"))['total'];
        $emergency_cases = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as emergency FROM visits WHERE visit_status='Emergency'"))['emergency'];
        $followups = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as followup FROM visits WHERE follow_up_date >= CURDATE()"))['followup'];
        ?>

        <div class="stat-cards">
            <div class="stat-card-item">
                <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                <div class="stat-number"><?php echo $total_visits; ?></div>
                <div class="stat-label">Total Visits</div>
            </div>
            <div class="stat-card-item">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-number"><?php echo $total_patients; ?></div>
                <div class="stat-label">Unique Patients</div>
            </div>
            <div class="stat-card-item emergency">
                <div class="stat-icon"><i class="fas fa-ambulance"></i></div>
                <div class="stat-number"><?php echo $emergency_cases; ?></div>
                <div class="stat-label">Emergency Cases</div>
            </div>
            <div class="stat-card-item">
                <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
                <div class="stat-number"><?php echo $followups; ?></div>
                <div class="stat-label">Upcoming Follow-ups</div>
            </div>
        </div>

        <div class="recent-section">
            <div class="section-header">
                <h3><i class="fas fa-clock"></i> Recent Patient Visits</h3>
                <a href="view.php" class="view-all-link">View All <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="table-container">
                <table class="recent-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Patient</th>
                            <th>Age</th>
                            <th>Diagnosis</th>
                            <th>Doctor</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $recent = mysqli_query($conn, "SELECT * FROM visits ORDER BY visit_date DESC, visit_time DESC LIMIT 5");
                        while($row = mysqli_fetch_assoc($recent)) {
                            $status_class = strtolower(str_replace(' ', '', $row['visit_status']));
                            echo "<tr>
                                <td>" . date('M d, Y', strtotime($row['visit_date'])) . "</td>
                                <td><span class='patient-name-cell'>" . htmlspecialchars($row['patient_name']) . "</span></td>
                                <td>{$row['patient_age']} yrs</td>
                                <td>" . ($row['diagnosis'] ? htmlspecialchars(substr($row['diagnosis'], 0, 30)) : '<span style="color: #adb5bd;">—</span>') . "</td>
                                <td><i class='fas fa-user-md' style='color: #0a2b5e; margin-right: 4px;'></i>" . htmlspecialchars($row['doctor_name']) . "</td>
                                <td><span class='badge badge-{$status_class}'>{$row['visit_status']}</span></td>
                                <td><a href='edit.php?id={$row['id']}' class='btn btn-primary' style='padding:4px 12px; font-size: 0.75rem;'><i class='fas fa-edit'></i> Edit</a></td>
                            </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <footer>
        <p><i class="fas fa-heartbeat"></i> Clinic Visit Log System | For Clinic Staff Use | &copy; 2025</p>
    </footer>
</body>
</html>