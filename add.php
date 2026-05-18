<?php 
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db_connect.php';
$message = "";

// List of chronic conditions that auto-trigger history
$chronic_conditions = [
    'diabetes', 'hypertension', 'asthma', 'cancer', 'tuberculosis', 
    'hepatitis', 'hiv', 'epilepsy', 'arthritis', 'bronchitis',
    'anemia', 'glaucoma', 'cataract', 'pneumonia', 'stroke',
    'heart disease', 'kidney disease', 'liver disease', 'thyroid',
    'depression', 'anxiety', 'bipolar', 'schizophrenia'
];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = mysqli_real_escape_string($conn, trim($_POST['patient_name']));
    $age = intval($_POST['patient_age']);
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    $bp = mysqli_real_escape_string($conn, trim($_POST['blood_pressure']));
    $temp = mysqli_real_escape_string($conn, trim($_POST['temperature']));
    $hr = mysqli_real_escape_string($conn, trim($_POST['heart_rate']));
    $date = $_POST['visit_date'];
    $time = $_POST['visit_time'];
    $symptoms = mysqli_real_escape_string($conn, trim($_POST['symptoms']));
    $diagnosis = mysqli_real_escape_string($conn, trim($_POST['diagnosis']));
    $medication = mysqli_real_escape_string($conn, trim($_POST['medication']));
    $followup = $_POST['follow_up_date'];
    $status = mysqli_real_escape_string($conn, $_POST['visit_status']);
    $doctor = mysqli_real_escape_string($conn, trim($_POST['doctor_name']));
    $staff = mysqli_real_escape_string($conn, trim($_POST['staff_name']));
    
    // History fields
    $save_to_history = isset($_POST['save_to_history']) ? true : false;
    $history_condition = mysqli_real_escape_string($conn, trim($_POST['history_condition'] ?? ''));
    $history_severity = mysqli_real_escape_string($conn, $_POST['history_severity'] ?? 'Mild');
    $history_status = mysqli_real_escape_string($conn, $_POST['history_status'] ?? 'Active');
    $history_notes = mysqli_real_escape_string($conn, trim($_POST['history_notes'] ?? ''));

    $errors = [];
    if (empty($name)) $errors[] = "Patient name is required";
    if ($age < 0 || $age > 120) $errors[] = "Age must be between 0 and 120";
    if (empty($symptoms)) $errors[] = "Symptoms are required";
    if (empty($doctor)) $errors[] = "Doctor name is required";
    if (empty($date)) $errors[] = "Visit date is required";

    if (empty($errors)) {
        // Start transaction
        mysqli_begin_transaction($conn);
        
        try {
            // Insert visit record
            $stmt = mysqli_prepare($conn, "INSERT INTO visits (patient_name, patient_age, gender, blood_pressure, temperature, heart_rate, visit_date, visit_time, symptoms, diagnosis, medication, follow_up_date, visit_status, doctor_name, staff_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sisssssssssssss", $name, $age, $gender, $bp, $temp, $hr, $date, $time, $symptoms, $diagnosis, $medication, $followup, $status, $doctor, $staff);
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Error saving visit: " . mysqli_error($conn));
            }
            mysqli_stmt_close($stmt);
            
            // Check if auto-save to history is needed
            $auto_history = false;
            $detected_condition = '';
            
            if (!empty($diagnosis)) {
                $diag_lower = strtolower($diagnosis);
                foreach ($chronic_conditions as $condition) {
                    if (strpos($diag_lower, $condition) !== false) {
                        $auto_history = true;
                        $detected_condition = ucfirst($condition);
                        break;
                    }
                }
            }
            
            // Save to medical history if checkbox checked OR auto-detected
            if ($save_to_history || $auto_history) {
                $hist_condition = !empty($history_condition) ? $history_condition : ($detected_condition ?: $diagnosis);
                $hist_severity = $history_severity;
                $hist_status = $history_status;
                $hist_notes = !empty($history_notes) ? $history_notes : "Auto-detected from visit on " . date('M d, Y', strtotime($date)) . ". Symptoms: " . substr($symptoms, 0, 100);
                
                $stmt2 = mysqli_prepare($conn, "INSERT INTO medical_history (patient_name, condition_name, diagnosed_date, severity, status, notes, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt2, "sssssss", $name, $hist_condition, $date, $hist_severity, $hist_status, $hist_notes, $doctor);
                
                if (!mysqli_stmt_execute($stmt2)) {
                    throw new Exception("Error saving history: " . mysqli_error($conn));
                }
                mysqli_stmt_close($stmt2);
            }
            
            mysqli_commit($conn);
            
            $history_msg = ($save_to_history || $auto_history) ? " + Medical History recorded" : "";
            $message = "<div class='alert alert-success'><i class='fas fa-check-circle'></i> Patient visit logged successfully{$history_msg}! <a href='view.php' style='color: #155724; text-decoration: underline;'>View Records</a></div>";
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $message = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle'></i> " . $e->getMessage() . "</div>";
        }
    } else {
        $message = "<div class='alert alert-danger'><i class='fas fa-times-circle'></i> " . implode("<br>", $errors) . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Patient Visit | Clinic Visit Log</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .form-page {
            max-width: 1000px;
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

        .form-header p {
            color: #6c757d;
        }

        .form-card {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
        }

        .form-section-title {
            color: #0a2b5e;
            font-weight: 600;
            font-size: 1rem;
            margin: 1.5rem 0 1rem 0;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #cfe2ff;
            display: flex;
            align-items: center;
            gap: 8px;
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

        .vital-box {
            background: linear-gradient(135deg, #e7f1ff, #cfe2ff);
            padding: 1.2rem;
            border-radius: 16px;
            grid-column: span 2;
            border: 1px solid rgba(10,43,94,0.1);
        }

        .vital-box h4 {
            color: #0a2b5e;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1rem;
        }

        .vital-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
        }

        .vital-grid input {
            background: white;
            border: 2px solid #b8d4ff;
        }

        .vital-grid input:focus {
            border-color: #0a2b5e;
        }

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

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        /* History Section Styles */
        .history-section {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            padding: 1.2rem;
            border-radius: 16px;
            grid-column: span 2;
            border: 2px solid #ffc107;
            margin-top: 1rem;
        }

        .history-section h4 {
            color: #856404;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1rem;
        }

        .history-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 1rem;
            padding: 10px;
            background: rgba(255,255,255,0.5);
            border-radius: 10px;
        }

        .history-toggle input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        .history-toggle label {
            color: #856404;
            font-weight: 600;
            cursor: pointer;
            margin: 0;
        }

        .history-fields {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .auto-detect-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            background: #28a745;
            color: white;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
            .form-group.full-width { grid-column: span 1; }
            .vital-box { grid-column: span 1; }
            .vital-grid { grid-template-columns: 1fr; }
            .form-card { padding: 1.2rem; }
            .history-section { grid-column: span 1; }
            .history-fields { grid-template-columns: 1fr; }
        }
    </style>
    <script>
        function validateForm() {
            let name = document.forms["visitForm"]["patient_name"].value.trim();
            let age = document.forms["visitForm"]["patient_age"].value;
            let symptoms = document.forms["visitForm"]["symptoms"].value.trim();
            let doctor = document.forms["visitForm"]["doctor_name"].value.trim();
            let date = document.forms["visitForm"]["visit_date"].value;

            if (name == "") { alert("Patient name is required"); return false; }
            if (age < 0 || age > 120) { alert("Age must be between 0 and 120"); return false; }
            if (symptoms == "") { alert("Symptoms are required"); return false; }
            if (doctor == "") { alert("Doctor name is required"); return false; }
            if (date == "") { alert("Visit date is required"); return false; }
            return true;
        }

        function toggleHistoryFields() {
            const checkbox = document.getElementById('save_to_history');
            const fields = document.getElementById('history_fields');
            fields.style.display = checkbox.checked ? 'grid' : 'none';
        }

        function checkDiagnosis() {
            const diagnosis = document.getElementById('diagnosis').value.toLowerCase();
            const chronicConditions = ['diabetes', 'hypertension', 'asthma', 'cancer', 'tuberculosis', 
                'hepatitis', 'hiv', 'epilepsy', 'arthritis', 'bronchitis', 'anemia', 'glaucoma', 
                'cataract', 'pneumonia', 'stroke', 'heart disease', 'kidney disease', 'liver disease', 
                'thyroid', 'depression', 'anxiety', 'bipolar', 'schizophrenia'];
            
            const autoDetect = document.getElementById('auto_detect');
            const checkbox = document.getElementById('save_to_history');
            
            let detected = false;
            let condition = '';
            
            for (let cond of chronicConditions) {
                if (diagnosis.includes(cond)) {
                    detected = true;
                    condition = cond.charAt(0).toUpperCase() + cond.slice(1);
                    break;
                }
            }
            
            if (detected) {
                autoDetect.innerHTML = '<span class="auto-detect-badge"><i class="fas fa-robot"></i> Auto-detected: ' + condition + '</span>';
                checkbox.checked = true;
                document.getElementById('history_condition').value = condition;
                toggleHistoryFields();
            } else {
                autoDetect.innerHTML = '';
            }
        }
    </script>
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

    <main class="form-page">
        <div class="form-header">
            <h2><i class="fas fa-notes-medical"></i> Log New Patient Visit</h2>
            <p>Enter patient details, vital signs, and medical information</p>
        </div>

        <?php echo $message; ?>

        <div class="form-card">
            <form name="visitForm" method="POST" onsubmit="return validateForm()">

                <div class="form-section-title"><i class="fas fa-user"></i> Patient Information</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Patient Full Name <span class="required">*</span></label>
                        <input type="text" name="patient_name" placeholder="Enter full name" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Age <span class="required">*</span></label>
                        <input type="number" name="patient_age" placeholder="0-120 years" min="0" max="120" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-venus-mars"></i> Gender <span class="required">*</span></label>
                        <select name="gender" required>
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar-day"></i> Visit Date <span class="required">*</span></label>
                        <input type="date" name="visit_date" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Visit Time</label>
                        <input type="time" name="visit_time">
                    </div>
                </div>

                <div class="form-section-title"><i class="fas fa-heartbeat"></i> Vital Signs</div>
                <div class="vital-box">
                    <div class="vital-grid">
                        <div class="form-group">
                            <label><i class="fas fa-heartbeat"></i> Blood Pressure</label>
                            <input type="text" name="blood_pressure" placeholder="e.g., 120/80 mmHg">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-thermometer-half"></i> Temperature</label>
                            <input type="text" name="temperature" placeholder="e.g., 36.5 °C">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-pulse"></i> Heart Rate</label>
                            <input type="text" name="heart_rate" placeholder="e.g., 72 bpm">
                        </div>
                    </div>
                </div>

                <div class="form-section-title"><i class="fas fa-stethoscope"></i> Medical Details</div>
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label><i class="fas fa-stethoscope"></i> Symptoms <span class="required">*</span></label>
                        <textarea name="symptoms" rows="3" placeholder="Describe patient's symptoms in detail..." required></textarea>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-diagnoses"></i> Diagnosis</label>
                        <input type="text" name="diagnosis" id="diagnosis" placeholder="Doctor's diagnosis" onblur="checkDiagnosis()">
                        <div id="auto_detect" style="margin-top: 8px;"></div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-pills"></i> Medication</label>
                        <textarea name="medication" rows="2" placeholder="List medications with dosage..."></textarea>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar-check"></i> Follow-up Date</label>
                        <input type="date" name="follow_up_date">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-chart-simple"></i> Visit Status</label>
                        <select name="visit_status">
                            <option value="Check-up">Check-up</option>
                            <option value="Follow-up">Follow-up</option>
                            <option value="Emergency">Emergency</option>
                            <option value="Admitted">Admitted</option>
                            <option value="Discharged">Discharged</option>
                        </select>
                    </div>
                </div>

                <div class="form-section-title"><i class="fas fa-user-md"></i> Staff Information</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-user-md"></i> Doctor Name <span class="required">*</span></label>
                        <input type="text" name="doctor_name" placeholder="Attending physician" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user-nurse"></i> Staff Name</label>
                        <input type="text" name="staff_name" placeholder="Nurse/Staff name">
                    </div>
                </div>

                <!-- Medical History Section -->
                <div class="history-section">
                    <h4><i class="fas fa-history"></i> Medical History Record</h4>
                    
                    <div class="history-toggle">
                        <input type="checkbox" name="save_to_history" id="save_to_history" onchange="toggleHistoryFields()">
                        <label for="save_to_history">
                            <i class="fas fa-save"></i> Save to Patient's Medical History
                            <span style="font-size: 0.8rem; display: block; font-weight: 400; margin-top: 2px;">
                                (Auto-detected for chronic conditions, or manually check)
                            </span>
                        </label>
                    </div>

                    <div id="history_fields" class="history-fields" style="display: none;">
                        <div class="form-group">
                            <label><i class="fas fa-hospital"></i> Condition Name <span class="required">*</span></label>
                            <input type="text" name="history_condition" id="history_condition" placeholder="e.g., Type 2 Diabetes">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-exclamation-triangle"></i> Severity <span class="required">*</span></label>
                            <select name="history_severity" required>
                                <option value="Mild">Mild</option>
                                <option value="Moderate" selected>Moderate</option>
                                <option value="Severe">Severe</option>
                                <option value="Critical">Critical</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-info-circle"></i> Status</label>
                            <select name="history_status">
                                <option value="Active" selected>Active</option>
                                <option value="Managed">Managed</option>
                                <option value="Resolved">Resolved</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-sticky-note"></i> Notes</label>
                            <input type="text" name="history_notes" placeholder="Additional notes about condition">
                        </div>
                    </div>
                </div>

                <button type="submit" class="submit-btn">
                    <i class="fas fa-save"></i> Save Visit Record
                </button>
            </form>
        </div>
    </main>

    <footer>
        <p><i class="fas fa-heartbeat"></i> Clinic Visit Log System | &copy; 2025</p>
    </footer>
</body>
</html>