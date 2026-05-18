<?php 
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db_connect.php';

$search_keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$search_type = isset($_GET['search_type']) ? $_GET['search_type'] : 'all';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$results = [];
$has_searched = false;

if($search_keyword || $date_from || $date_to) {
    $has_searched = true;
    $where = [];

    if($search_keyword) {
        $kw = mysqli_real_escape_string($conn, $search_keyword);
        if($search_type == 'name') {
            $where[] = "patient_name LIKE '%$kw%'";
        } elseif($search_type == 'doctor') {
            $where[] = "doctor_name LIKE '%$kw%'";
        } elseif($search_type == 'diagnosis') {
            $where[] = "diagnosis LIKE '%$kw%'";
        } else {
            $where[] = "(patient_name LIKE '%$kw%' OR doctor_name LIKE '%$kw%' OR diagnosis LIKE '%$kw%' OR symptoms LIKE '%$kw%')";
        }
    }

    if($date_from) {
        $where[] = "visit_date >= '" . mysqli_real_escape_string($conn, $date_from) . "'";
    }
    if($date_to) {
        $where[] = "visit_date <= '" . mysqli_real_escape_string($conn, $date_to) . "'";
    }

    $where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    $sql = "SELECT * FROM visits $where_sql ORDER BY visit_date DESC";
    $results = mysqli_query($conn, $sql);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Visits | Clinic Visit Log</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .search-hero {
            background: linear-gradient(135deg, #0a2b5e, #1a4a8a);
            color: white;
            padding: 2.5rem;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(10,43,94,0.2);
        }

        .search-hero h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .search-hero p {
            opacity: 0.9;
            margin-bottom: 1.5rem;
        }

        .main-search-box {
            background: white;
            border-radius: 60px;
            padding: 0.5rem;
            display: flex;
            max-width: 600px;
            margin: 0 auto;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }

        .main-search-box input {
            flex: 1;
            border: none;
            padding: 14px 20px;
            border-radius: 60px;
            font-size: 1rem;
            outline: none;
            font-family: 'Poppins', sans-serif;
        }

        .main-search-box button {
            background: #0a2b5e;
            border: none;
            border-radius: 60px;
            padding: 0 28px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .main-search-box button:hover {
            background: #1a4a8a;
        }

        .filter-chips {
            display: flex;
            gap: 0.8rem;
            flex-wrap: wrap;
            justify-content: center;
            margin-top: 1.2rem;
        }

        .filter-chip {
            padding: 8px 20px;
            border-radius: 30px;
            background: rgba(255,255,255,0.15);
            color: white;
            cursor: pointer;
            font-size: 0.85rem;
            border: 2px solid transparent;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .filter-chip.active, .filter-chip:hover {
            background: white;
            color: #0a2b5e;
        }

        .date-filters {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 1rem;
            flex-wrap: wrap;
        }

        .date-filters input {
            padding: 8px 14px;
            border-radius: 10px;
            border: 1px solid rgba(255,255,255,0.3);
            background: rgba(255,255,255,0.1);
            color: white;
            font-family: 'Poppins', sans-serif;
        }

        .date-filters input::placeholder {
            color: rgba(255,255,255,0.7);
        }

        .results-section {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .results-count {
            background: #e8f0fe;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            color: #0a2b5e;
            font-weight: 500;
        }

        .search-table th {
            background: linear-gradient(135deg, #0a2b5e, #1a4a8a);
            color: white;
            padding: 14px;
            font-weight: 600;
            font-size: 0.8rem;
            text-align: left;
        }

        .search-table td {
            padding: 14px 12px;
            border-bottom: 1px solid #e9ecef;
            font-size: 0.85rem;
        }

        .search-table tr:hover {
            background: #f8f9fa;
        }

        .patient-cell {
            font-weight: 600;
            color: #0a2b5e;
        }

        .empty-search {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }

        .empty-search i {
            font-size: 3rem;
            color: #dee2e6;
            margin-bottom: 1rem;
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

        .btn-edit { background: #0a2b5e; color: white; }
        .btn-view { background: #17a2b8; color: white; }

        .action-btn:hover {
            transform: scale(1.05);
        }

        @media (max-width: 768px) {
            .search-hero h1 { font-size: 1.5rem; }
            .main-search-box { flex-direction: column; border-radius: 20px; }
            .main-search-box input { border-radius: 20px; }
            .main-search-box button { border-radius: 20px; padding: 12px; }
            .date-filters { flex-direction: column; align-items: center; }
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
                <li><a href="statistics.php"><i class="fas fa-chart-bar"></i> Stats</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="search-hero">
            <h1><i class="fas fa-search"></i> Search Patient Visits</h1>
            <p>Quickly find past consultations by patient name, doctor, diagnosis, or date range</p>

            <form method="GET" action="">
                <div class="main-search-box">
                    <input type="text" name="keyword" placeholder="Search by patient, doctor, or diagnosis..." value="<?= htmlspecialchars($search_keyword) ?>">
                    <button type="submit"><i class="fas fa-search"></i> Search</button>
                </div>

                <div class="filter-chips">
                    <label class="filter-chip <?= $search_type == 'all' ? 'active' : '' ?>">
                        <input type="radio" name="search_type" value="all" <?= $search_type == 'all' ? 'checked' : '' ?> onchange="this.form.submit()" style="display:none;"> 
                        <i class="fas fa-globe"></i> All
                    </label>
                    <label class="filter-chip <?= $search_type == 'name' ? 'active' : '' ?>">
                        <input type="radio" name="search_type" value="name" <?= $search_type == 'name' ? 'checked' : '' ?> onchange="this.form.submit()" style="display:none;"> 
                        <i class="fas fa-user"></i> Patient Name
                    </label>
                    <label class="filter-chip <?= $search_type == 'doctor' ? 'active' : '' ?>">
                        <input type="radio" name="search_type" value="doctor" <?= $search_type == 'doctor' ? 'checked' : '' ?> onchange="this.form.submit()" style="display:none;"> 
                        <i class="fas fa-user-md"></i> Doctor
                    </label>
                    <label class="filter-chip <?= $search_type == 'diagnosis' ? 'active' : '' ?>">
                        <input type="radio" name="search_type" value="diagnosis" <?= $search_type == 'diagnosis' ? 'checked' : '' ?> onchange="this.form.submit()" style="display:none;"> 
                        <i class="fas fa-stethoscope"></i> Diagnosis
                    </label>
                </div>

                <div class="date-filters">
                    <input type="date" name="date_from" value="<?= $date_from ?>" placeholder="From Date">
                    <span style="align-self: center;">to</span>
                    <input type="date" name="date_to" value="<?= $date_to ?>" placeholder="To Date">
                </div>
            </form>
        </div>

        <?php if($has_searched): ?>
            <div class="results-section">
                <div class="results-header">
                    <h3><i class="fas fa-search"></i> Search Results</h3>
                    <span class="results-count">
                        <i class="fas fa-list"></i> 
                        <?= $results ? mysqli_num_rows($results) : 0 ?> record(s) found
                    </span>
                </div>

                <?php if($results && mysqli_num_rows($results) > 0): ?>
                    <div class="table-container">
                        <table class="search-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Patient</th>
                                    <th>Age</th>
                                    <th>Diagnosis</th>
                                    <th>Symptoms</th>
                                    <th>Doctor</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = mysqli_fetch_assoc($results)): 
                                    $status_class = strtolower(str_replace(' ', '', $row['visit_status']));
                                ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 500;"><?= date('M d, Y', strtotime($row['visit_date'])) ?></div>
                                        <div style="font-size: 0.75rem; color: #6c757d;"><?= $row['visit_time'] ? date('h:i A', strtotime($row['visit_time'])) : '' ?></div>
                                    </td>
                                    <td><span class="patient-cell"><?= htmlspecialchars($row['patient_name']) ?></span></td>
                                    <td><?= $row['patient_age'] ?> yrs</td>
                                    <td><?= $row['diagnosis'] ? htmlspecialchars(substr($row['diagnosis'], 0, 30)) . (strlen($row['diagnosis']) > 30 ? '...' : '') : '—' ?></td>
                                    <td><?= htmlspecialchars(substr($row['symptoms'], 0, 40)) . (strlen($row['symptoms']) > 40 ? '...' : '') ?></td>
                                    <td><i class="fas fa-user-md" style="color: #0a2b5e; margin-right: 4px;"></i><?= htmlspecialchars($row['doctor_name']) ?></td>
                                    <td><span class="badge badge-<?= $status_class ?>"><?= $row['visit_status'] ?></span></td>
                                    <td>
                                        <div class="action-btns">
                                            <a href="edit.php?id=<?= $row['id'] ?>" class="action-btn btn-edit" title="Edit"><i class="fas fa-edit"></i></a>
                                            <a href="view_detail.php?id=<?= $row['id'] ?>" class="action-btn btn-view" title="View"><i class="fas fa-eye"></i></a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-search">
                        <i class="fas fa-search"></i>
                        <h4>No records found</h4>
                        <p>No results for "<?= htmlspecialchars($search_keyword) ?>"</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="results-section" style="text-align: center; padding: 3rem;">
                <i class="fas fa-search" style="font-size: 3rem; color: #0a2b5e; margin-bottom: 1rem;"></i>
                <h3 style="color: #0a2b5e; margin-bottom: 0.5rem;">Enter a keyword to start searching</h3>
                <p style="color: #6c757d;">Search through patient names, doctors, diagnoses, symptoms, or filter by date range</p>
            </div>
        <?php endif; ?>
    </main>

    <footer>
        <p><i class="fas fa-heartbeat"></i> Clinic Visit Log System | &copy; 2025</p>
    </footer>
</body>
</html>