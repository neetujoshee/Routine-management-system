<?php
session_start();

// Get session values
$org_name = $_SESSION['org_name'] ?? '';
$sub_admin_id = $_SESSION['sub_admin_id'] ?? '';

if (!$org_name || !$sub_admin_id) {
    die("Session not found. Please log in again.");
}

// Normalize table name using org name and session ID to ensure uniqueness
$table_slug = preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($org_name)) . "_" . $sub_admin_id;

// Connect to database
$conn = new mysqli("localhost", "root", "", "dcsp");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create table if it doesn't exist
$check = $conn->query("SHOW TABLES LIKE '$table_slug'");
if ($check->num_rows == 0) {
    $create_sql = "CREATE TABLE `$table_slug` (
        id INT AUTO_INCREMENT PRIMARY KEY,
        org_name VARCHAR(255),
        sub_admin_id INT,
        teacher_reg VARCHAR(255),
        student_reg VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_teacher (teacher_reg, sub_admin_id),
        UNIQUE KEY unique_student (student_reg, sub_admin_id)
    )";
    if (!$conn->query($create_sql)) {
        die("Table creation failed: " . $conn->error);
    }
}

$success = $error = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['submit_teacher'])) {
        $teacher_name = trim($_POST['teacher_name']);
        if (!empty($teacher_name)) {
            // Check for duplicate teacher for this sub_admin
            $stmt = $conn->prepare("SELECT * FROM `$table_slug` WHERE LOWER(teacher_reg) = LOWER(?) AND sub_admin_id = ?");
            $stmt->bind_param("si", $teacher_name, $sub_admin_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $error = "Teacher '$teacher_name' already exists.";
            } else {
                $insert = $conn->prepare("INSERT INTO `$table_slug` (org_name, sub_admin_id, teacher_reg) VALUES (?, ?, ?)");
                $insert->bind_param("sis", $org_name, $sub_admin_id, $teacher_name);
                if ($insert->execute()) {
                    $success = "Teacher '$teacher_name' added successfully.";
                } else {
                    $error = "Error inserting teacher.";
                }
            }
        } else {
            $error = "Please enter a teacher name.";
        }
    }

    if (isset($_POST['submit_student'])) {
        $student_name = trim($_POST['student_name']);
        if (!empty($student_name)) {
            // Check for duplicate student for this sub_admin
            $stmt = $conn->prepare("SELECT * FROM `$table_slug` WHERE LOWER(student_reg) = LOWER(?) AND sub_admin_id = ?");
            $stmt->bind_param("si", $student_name, $sub_admin_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $error = "Student '$student_name' already exists.";
            } else {
                $insert = $conn->prepare("INSERT INTO `$table_slug` (org_name, sub_admin_id, student_reg) VALUES (?, ?, ?)");
                $insert->bind_param("sis", $org_name, $sub_admin_id, $student_name);
                if ($insert->execute()) {
                    $success = "Student '$student_name' added successfully.";
                } else {
                    $error = "Error inserting student.";
                }
            }
        } else {
            $error = "Please enter a student name.";
        }
    }

    if (isset($_POST['done'])) {
        header("Location: sa_dashboard.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Members</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
        }
        .card-form {
            padding: 20px;
            border-radius: 10px;
            background: #ffffff;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
        }
        .fade-out {
            animation: fadeOut 3s forwards;
            animation-delay: 2s;
        }
        @keyframes fadeOut {
            to { opacity: 0; visibility: hidden; }
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <h2 class="text-center mb-4">Add Subjects by Course</h2>

        <form id="subjectForm" method="POST" action="save_subjects.php">
            <div class="form-section">
                <label for="category" class="form-label">Select Category</label>
                <select id="category" class="form-select" required>
                    <option value="">-- Select Category --</option>
                    <option value="Business">Business</option>
                    <option value="Technology">Technology</option>
                    <option value="Engineering">Engineering</option>
                    <option value="Medical">Medical</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div class="form-section" id="facultySection" style="display:none;">
                <label for="faculty" class="form-label">Select Faculty</label>
                <select id="faculty" class="form-select" required disabled>
                    <option value="">-- Select Faculty --</option>
                </select>
            </div>

            <div class="form-section" id="subjectSection" style="display:none;">
                <label for="subjectSelect" class="form-label">Search or Add Subject</label>
                <select id="subjectSelect" class="form-control" multiple="multiple">
                    <!-- Subjects will be populated dynamically -->
                </select>
                <input type="text" id="customSubject" class="form-control mt-2" placeholder="Or type your subject here">
                <button type="button" id="addCustomSubject" class="btn btn-sm btn-outline-primary mt-2">Add Subject</button>

                <div class="mt-3">
                    <strong>Selected Subjects:</strong>
                    <div id="subjectList" class="d-flex flex-wrap"></div>
                    <input type="hidden" id="finalSubjects" name="subjects">
                </div>
            </div>

                    <div class="text-center mt-4">
            <button type="submit" class="btn btn-success">Save Subjects</button>
        </div>

        <div class="text-center mt-4">
            <a href="sa_dashboard.php" class="btn btn-secondary px-4">Back</a>
        </div>
        </form>
    </div>
        

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js "></script>
    <script src="https://cdn.jsdelivr.net/npm/select2 @4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        const subjectsByFaculty = {
            // Business
            "BBA": ["Accounting", "Marketing", "Finance", "Management", "Organizational Behavior", "Business Communication"],
            "BBS": ["Principles of Management", "Financial Accounting", "Business Statistics", "Entrepreneurship", "Taxation"],
            "BBM": ["Business Policy", "Strategic Management", "Operations Management", "Human Resource Management"],
            "MBA": ["Strategic Management", "Marketing Research", "Corporate Finance", "Leadership", "Operations Strategy"],
            "MBS": ["Advanced Financial Accounting", "Business Environment", "Research Methodology", "Marketing Management"],

            // Technology
            "BCA": ["Programming in C", "Data Structures", "Database Management", "Web Technologies", "Operating Systems"],
            "BSc CSIT": ["Computer Organization", "Networking", "Software Engineering", "Artificial Intelligence", "Mobile Computing"],
            "BIT": ["Digital Logic", "System Analysis", "Multimedia", "E-Commerce", "Information Security"],
            "BIM": ["Information System", "Project Management", "Business Analytics", "ERP", "Database Systems"],

            // Engineering
            "Computer Engineering": ["Data Structures", "Microprocessor", "Algorithm Design", "Operating Systems", "Networking"],
            "Civil Engineering": ["Surveying", "Structural Analysis", "Hydraulics", "Construction Materials", "Environmental Engineering"],
            "Mechanical Engineering": ["Thermodynamics", "Fluid Mechanics", "Machine Design", "Production Engineering", "Heat Transfer"],
            "Electrical Engineering": ["Circuits Theory", "Power Systems", "Control Systems", "Electrical Machines", "Renewable Energy"],
            "Electronics Engineering": ["Analog Electronics", "Digital Electronics", "Embedded Systems", "Signal Processing", "VLSI"],
            "Architecture": ["Design Studio", "History of Architecture", "Building Construction", "Urban Planning", "Sustainable Design"],
            "Agricultural Engineering": ["Irrigation Engineering", "Soil and Water Conservation", "Farm Machinery", "Post-Harvest Technology"],
            "Geomatics Engineering": ["Surveying", "Remote Sensing", "GIS", "Photogrammetry", "GPS Technology"],

            // Medical
            "MBBS": ["Anatomy", "Physiology", "Pharmacology", "Pathology", "Medicine", "Pediatrics", "Obstetrics"],
            "BDS": ["Dental Anatomy", "Prosthodontics", "Orthodontics", "Periodontology", "Conservative Dentistry"],
            "BNS": ["Nursing Foundation", "Community Health Nursing", "Medical Surgical Nursing", "Psychiatric Nursing"],
            "B.Pharm": ["Pharmaceutics", "Pharmacology", "Phytochemistry", "Clinical Pharmacy", "Pharmaceutical Analysis"],
            "BPH": ["Public Health Administration", "Health Promotion", "Biostatistics", "Epidemiology", "Environmental Health"],
            "BMLT": ["Clinical Pathology", "Hematology", "Microbiology", "Immunology", "Biochemistry"],
            "B.Optom": ["Optics", "Ocular Anatomy", "Contact Lenses", "Vision Science", "Low Vision"],
            "BPT": ["Human Anatomy", "Physiotherapy Techniques", "Neurological Physiotherapy", "Sports Physiotherapy"],

            // Other
            "BHM": ["Hotel Operations", "Front Office Management", "Food and Beverage Service", "Housekeeping", "Hospitality Law"],
            "BA": ["Sociology", "Political Science", "Economics", "English Literature", "Anthropology"],
            "BSc": ["Physics", "Chemistry", "Mathematics", "Biology", "Computer Science"],
            "BSW": ["Social Work Theories", "Community Development", "Social Policy", "Human Behavior", "Social Case Work"],
            "B.Ed": ["Educational Psychology", "Curriculum Development", "Teaching Methods", "Classroom Management"],
            "BFA": ["Drawing", "Painting", "Sculpture", "Art History", "Graphic Design"],
            "LLB": ["Constitutional Law", "Criminal Law", "Contract Law", "Property Law", "Legal Writing"],
            "BTTM": ["Travel Geography", "Tourism Management", "Airline Operations", "Resort Management", "Event Planning"],
            "BDS": ["Development Studies", "Rural Development", "Poverty Reduction", "NGO Management", "Policy Analysis"],
            "BBIS": ["Information Systems", "Business Process", "Database Management", "Web Development", "Project Management"]
        };

        const facultyByCategory = {
            "Business": ["BBA", "BBS", "BBM", "MBA", "MBS"],
            "Technology": ["BCA", "BSc CSIT", "BIT", "BIM"],
            "Engineering": ["Computer Engineering", "Civil Engineering", "Mechanical Engineering", "Electrical Engineering", "Electronics Engineering", "Architecture", "Agricultural Engineering", "Geomatics Engineering"],
            "Medical": ["MBBS", "BDS", "BNS", "B.Pharm", "BPH", "BMLT", "B.Optom", "BPT"],
            "Other": ["BHM", "BA", "BSc", "BSW", "B.Ed", "BFA", "LLB", "BTTM", "BDS", "BBIS"]
        };

        $('#category').on('change', function () {
            const category = $(this).val();
            const facultySelect = $('#faculty');
            facultySelect.empty().append('<option value="">-- Select Faculty --</option>');
            if (category && facultyByCategory[category]) {
                facultyByCategory[category].forEach(faculty => {
                    facultySelect.append(`<option value="${faculty}">${faculty}</option>`);
                });
                facultySelect.prop('disabled', false);
                $('#facultySection').show();
                $('#subjectSection').hide();
            } else {
                facultySelect.prop('disabled', true);
                $('#facultySection').hide();
                $('#subjectSection').hide();
            }
        });

        $('#faculty').on('change', function () {
            const faculty = $(this).val();
            const subjectSelect = $('#subjectSelect');
            subjectSelect.empty();
            if (faculty && subjectsByFaculty[faculty]) {
                subjectsByFaculty[faculty].forEach(subject => {
                    subjectSelect.append(`<option value="${subject}">${subject}</option>`);
                });
                $('#subjectSection').show();
                subjectSelect.select2({
                    placeholder: "Select or search subjects",
                    allowClear: true
                });
            } else {
                $('#subjectSection').hide();
            }
        });

        $('#addCustomSubject').on('click', function () {
            const customSubject = $('#customSubject').val().trim();
            if (customSubject) {
                const exists = $('#subjectList .subject-tag').filter(function () {
                    return $(this).text() === customSubject;
                }).length > 0;

                if (!exists) {
                    $('#subjectList').append(`<span class="subject-tag">${customSubject}</span>`);
                    $('#customSubject').val('');
                } else {
                    alert('Subject already added!');
                }
            }
        });

        $('#subjectForm').on('submit', function (e) {
            const selected = $('#subjectSelect').val() || [];
            const custom = $('#subjectList .subject-tag').map(function () {
                return $(this).text();
            }).get();
            const allSubjects = [...selected, ...custom];
            $('#finalSubjects').val(JSON.stringify(allSubjects));

            if (isset($_POST['done'])) {
        header("Location: sa_dashboard.php");
        exit;
    }
        });
    </script>
</body>
</html>
