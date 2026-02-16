<?php
require_once 'config.php';
require_once 'bookmark_function.php';

// Include PHPMailer files manually - adjust paths as needed
require_once 'PHPMailer/src/Exception.php';
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ========== ADD THIS HELPER FUNCTION ==========
function sendApplicationEmails($freelancerEmail, $freelancerName, $clientEmail, $clientName, $projectTitle, $expectedSalary, $coverLetter, $projectId) {
    try {
        // Email to Freelancer
        $mail1 = new PHPMailer(true);
        $mail1->isSMTP();
        $mail1->Host = 'smtp.gmail.com';
        $mail1->SMTPAuth = true;
        $mail1->Username = 'fmutunga533@gmail.com'; // CHANGE TO YOUR GMAIL
        $mail1->Password = 'yetlaceapxindbul';    // CHANGE TO YOUR APP PASSWORD
        $mail1->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail1->Port = 587;
        
        $mail1->setFrom('noreply@freelancehub.com', 'FreelanceHub');
        $mail1->addAddress($freelancerEmail, $freelancerName);
        
        $mail1->isHTML(true);
        $mail1->Subject = 'Application Submitted: ' . htmlspecialchars($projectTitle);
        
        $mail1->Body = '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { padding: 30px; background-color: #f9f9f9; border: 1px solid #ddd; border-top: none; }
                .details-box { background: white; border-left: 4px solid #667eea; padding: 20px; margin: 20px 0; border-radius: 0 5px 5px 0; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; border-top: 1px solid #eee; margin-top: 30px; }
                .btn { display: inline-block; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1 style="margin:0;">🎉 Application Submitted!</h1>
                </div>
                <div class="content">
                    <h2>Hello ' . htmlspecialchars($freelancerName) . ',</h2>
                    
                    <p>Thank you for applying to <strong>' . htmlspecialchars($projectTitle) . '</strong> on FreelanceHub.</p>
                    
                    <div class="details-box">
                        <h3 style="margin-top:0; color: #667eea;">Application Details</h3>
                        <table style="width:100%;">
                            <tr>
                                <td style="padding:8px 0;"><strong>Project:</strong></td>
                                <td>' . htmlspecialchars($projectTitle) . '</td>
                            </tr>
                            <tr>
                                <td style="padding:8px 0;"><strong>Client:</strong></td>
                                <td>' . htmlspecialchars($clientName) . '</td>
                            </tr>
                            <tr>
                                <td style="padding:8px 0;"><strong>Expected Salary:</strong></td>
                                <td>KES ' . number_format($expectedSalary) . '</td>
                            </tr>
                            <tr>
                                <td style="padding:8px 0;"><strong>Submitted:</strong></td>
                                <td>' . date('F j, Y, g:i a') . '</td>
                            </tr>
                        </table>
                    </div>
                    
                    <h3>⏳ What Happens Next?</h3>
                    <ol>
                        <li>The client will review your application along with others</li>
                        <li>If shortlisted, you\'ll be contacted for an interview</li>
                        <li>Client\'s typical review period: <strong>3-5 business days</strong></li>
                        <li>You\'ll receive notification of any updates</li>
                    </ol>
                    
                    <p><strong>Note:</strong> The review timeframe may vary depending on the client\'s schedule.</p>
                    
                    <div style="text-align:center; margin:30px 0;">
                        <a href="http://localhost/Fschoolproject2/my-applications.php" class="btn">View My Applications</a>
                    </div>
                    
                    <p>You can check your application status anytime from your dashboard.</p>
                    
                    <p>Best of luck!<br>
                    <strong>The FreelanceHub Team</strong></p>
                </div>
                <div class="footer">
                    <p>This is an automated message. Please do not reply to this email.</p>
                    <p>Need help? <a href="http://localhost/Fschoolproject2/contact.php">Contact Support</a></p>
                    <p>&copy; ' . date('Y') . ' FreelanceHub. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ';
        
        $mail1->AltBody = "Application Submitted Successfully\n\nHello " . $freelancerName . ",\n\nThank you for applying to " . $projectTitle . " on FreelanceHub.\n\nApplication Details:\nProject: " . $projectTitle . "\nClient: " . $clientName . "\nExpected Salary: KES " . number_format($expectedSalary) . "\nSubmitted: " . date('F j, Y, g:i a') . "\n\nWhat Happens Next:\n1. The client will review your application\n2. If shortlisted, you'll be contacted for interview\n3. Typical review period: 3-5 business days\n\nYou can check your application status from your dashboard.\n\nBest regards,\nFreelanceHub Team";
        
        $mail1->send();
        
        // Email to Client
        $mail2 = new PHPMailer(true);
        $mail2->isSMTP();
        $mail2->Host = 'smtp.gmail.com';
        $mail2->SMTPAuth = true;
        $mail2->Username = 'fmutunga533@gmail.com'; // SAME AS ABOVE
        $mail2->Password = 'yetlaceapxindbul';    // SAME AS ABOVE
        $mail2->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail2->Port = 587;
        
        $mail2->setFrom('noreply@freelancehub.com', 'FreelanceHub');
        $mail2->addAddress($clientEmail, $clientName);
        
        $mail2->isHTML(true);
        $mail2->Subject = 'New Application: ' . htmlspecialchars($projectTitle);
        
        $mail2->Body = '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; }
                .header { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 30px 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { padding: 30px; background-color: #f9f9f9; border: 1px solid #ddd; border-top: none; }
                .applicant-box { background: white; border-left: 4px solid #28a745; padding: 20px; margin: 20px 0; border-radius: 0 5px 5px 0; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; border-top: 1px solid #eee; margin-top: 30px; }
                .btn { display: inline-block; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1 style="margin:0;">📬 New Application Received!</h1>
                </div>
                <div class="content">
                    <h2>Hello ' . htmlspecialchars($clientName) . ',</h2>
                    
                    <p>You have received a new application for your project: <strong>' . htmlspecialchars($projectTitle) . '</strong></p>
                    
                    <div class="applicant-box">
                        <h3 style="margin-top:0; color: #28a745;">Applicant Details</h3>
                        <table style="width:100%;">
                            <tr>
                                <td style="padding:8px 0;"><strong>Applicant:</strong></td>
                                <td>' . htmlspecialchars($freelancerName) . '</td>
                            </tr>
                            <tr>
                                <td style="padding:8px 0;"><strong>Expected Salary:</strong></td>
                                <td>KES ' . number_format($expectedSalary) . '</td>
                            </tr>
                            <tr>
                                <td style="padding:8px 0;"><strong>Applied:</strong></td>
                                <td>' . date('F j, Y, g:i a') . '</td>
                            </tr>
                        </table>
                        
                        <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee;">
                            <strong>Cover Letter Preview:</strong>
                            <p style="font-style: italic; margin-top: 5px;">' . nl2br(htmlspecialchars(substr($coverLetter, 0, 200))) . '...</p>
                        </div>
                    </div>
                    
                    <h3>📋 Next Steps</h3>
                    <ol>
                        <li>Review the applicant\'s profile and cover letter</li>
                        <li>Check their attached CV for qualifications</li>
                        <li>Compare with other applications</li>
                        <li>Contact promising candidates for interviews</li>
                    </ol>
                    
                    <div style="text-align:center; margin:30px 0;">
                        <a href="http://localhost/Fschoolproject2/project-applications.php?id=' . $projectId . '" class="btn">View All Applications</a>
                    </div>
                    
                    <p>You can manage all applications from your project dashboard.</p>
                    
                    <p>Best regards,<br>
                    <strong>The FreelanceHub Team</strong></p>
                </div>
                <div class="footer">
                    <p>This is an automated message. Please do not reply to this email.</p>
                    <p>&copy; ' . date('Y') . ' FreelanceHub. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ';
        
        $mail2->AltBody = "New Application Received\n\nHello " . $clientName . ",\n\nYou have received a new application for your project: " . $projectTitle . "\n\nApplicant: " . $freelancerName . "\nExpected Salary: KES " . number_format($expectedSalary) . "\nApplied: " . date('F j, Y, g:i a') . "\n\nCover Letter Preview:\n" . substr($coverLetter, 0, 200) . "...\n\nTo view all applications, visit: http://localhost/Fschoolproject2/project-applications.php?id=" . $projectId . "\n\nBest regards,\nFreelanceHub Team";
        
        $mail2->send();
        
        return ['freelancer_sent' => true, 'client_sent' => true];
        
    } catch (Exception $e) {
        error_log("Email sending failed: " . $e->getMessage());
        return ['freelancer_sent' => false, 'client_sent' => false, 'error' => $e->getMessage()];
    }
}
// ========== END HELPER FUNCTION ==========

$db = new Database();
$conn = $db->getConnection();

$project_id = $_GET['id'] ?? 0;
$project = [];
$success = '';
$error = '';
$is_owner = false;
$edit_mode = isset($_GET['edit']) && $_GET['edit'] == 'true';

// ===============================
// GET PROJECT DETAILS
// ===============================
$stmt = $conn->prepare("
    SELECT p.*, u.username AS client_name, c.name AS category_name, u.email as client_email
    FROM projects p
    JOIN users u ON p.client_id = u.id
    JOIN categories c ON p.category_id = c.id
    WHERE p.id = ?
");
$stmt->bind_param("i", $project_id);
$stmt->execute();
$project = $stmt->get_result()->fetch_assoc();

if (!$project) {
    die("Project not found");
}

// ===============================
// CHECK OWNER
// ===============================
$is_owner = isset($_SESSION['user_id']) && $_SESSION['user_id'] == $project['client_id'];

// ===============================
// HANDLE PROJECT UPDATE
// ===============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_project']) && $is_owner) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $salary = $_POST['salary'] ? intval($_POST['salary']) : 0;
    $qualifications = trim($_POST['qualifications'] ?? '');
    $deadline = $_POST['deadline'];
    $category_id = intval($_POST['category_id']);
    $contract_duration_months = intval($_POST['contract_duration_months'] ?? 1);
    $status = $_POST['status'] ?? 'open';

    // Validate inputs
    if (empty($title) || empty($description) || $salary <= 0 || empty($deadline)) {
        $error = "Please fill in all required fields.";
    } else {
        // Get categories for validation
        $cat_stmt = $conn->prepare("SELECT id FROM categories WHERE id = ?");
        $cat_stmt->bind_param("i", $category_id);
        $cat_stmt->execute();
        
        if (!$cat_stmt->get_result()->fetch_assoc()) {
            $error = "Invalid category selected.";
        } else {
            // Update project
            $stmt = $conn->prepare("
                UPDATE projects 
                SET title = ?, description = ?, salary = ?, qualifications = ?, 
                    deadline = ?, category_id = ?, contract_duration_months = ?, status = ?
                WHERE id = ? AND client_id = ?
            ");
            $stmt->bind_param(
                "ssisssiisi",
                $title,
                $description,
                $salary,
                $qualifications,
                $deadline,
                $category_id,
                $contract_duration_months,
                $status,
                $project_id,
                $_SESSION['user_id']
            );

            if ($stmt->execute()) {
                $success = "Project updated successfully!";
                // Refresh project data
                $stmt = $conn->prepare("
                    SELECT p.*, u.username AS client_name, c.name AS category_name, u.email as client_email
                    FROM projects p
                    JOIN users u ON p.client_id = u.id
                    JOIN categories c ON p.category_id = c.id
                    WHERE p.id = ?
                ");
                $stmt->bind_param("i", $project_id);
                $stmt->execute();
                $project = $stmt->get_result()->fetch_assoc();
                // Exit edit mode after successful update
                $edit_mode = false;
            } else {
                $error = "Failed to update project: " . $conn->error;
            }
        }
    }
}

// ===============================
// HANDLE PROJECT DELETE
// ===============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_project']) && $is_owner) {
    // Check if there are applications
    $check_stmt = $conn->prepare("SELECT COUNT(*) as app_count FROM job_applications WHERE project_id = ?");
    $check_stmt->bind_param("i", $project_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result()->fetch_assoc();
    
    if ($result['app_count'] > 0) {
        $error = "Cannot delete project with existing applications. Please close the project instead.";
    } else {
        $stmt = $conn->prepare("DELETE FROM projects WHERE id = ? AND client_id = ?");
        $stmt->bind_param("ii", $project_id, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            header("Location: my-projects.php?success=Project deleted successfully");
            exit();
        } else {
            $error = "Failed to delete project.";
        }
    }
}

// ===============================
// HANDLE PROJECT CLOSE/REOPEN
// ===============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_project_status']) && $is_owner) {
    $new_status = ($project['status'] == 'open') ? 'closed' : 'open';
    
    // Check if we can close (if there's an accepted application, we should use 'in_progress' instead)
    if ($new_status == 'closed') {
        $check_stmt = $conn->prepare("SELECT COUNT(*) as accepted_count FROM job_applications WHERE project_id = ? AND status = 'accepted'");
        $check_stmt->bind_param("i", $project_id);
        $check_stmt->execute();
        $result = $check_stmt->get_result()->fetch_assoc();
        
        if ($result['accepted_count'] > 0) {
            $error = "Cannot close project with accepted freelancer. Please manage from contracts.";
            $new_status = 'in_progress';
        }
    }
    
    if (!$error) {
        $stmt = $conn->prepare("UPDATE projects SET status = ? WHERE id = ? AND client_id = ?");
        $stmt->bind_param("sii", $new_status, $project_id, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            $success = "Project " . ($new_status == 'closed' ? "closed" : "reopened") . " successfully!";
            // Refresh project data
            $project['status'] = $new_status;
        } else {
            $error = "Failed to update project status.";
        }
    }
}

// ===============================
// GET CATEGORIES FOR EDIT FORM
// ===============================
$categories = [];
$cat_stmt = $conn->prepare("SELECT id, name FROM categories ORDER BY name");
$cat_stmt->execute();
$cat_result = $cat_stmt->get_result();
while ($row = $cat_result->fetch_assoc()) {
    $categories[] = $row;
}

// ===============================
// HANDLE APPLICATION SUBMISSION
// ===============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_application'])) {

    if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'freelancer') {
        $error = "Only freelancers can apply.";
    } else {

        $freelancer_id = $_SESSION['user_id'];
        $expected_salary = $_POST['expected_salary'] ?: null;
        $cover_letter = trim($_POST['cover_letter']);

        if (empty($cover_letter)) {
            $error = "Cover letter is required.";
        } elseif (!isset($_FILES['cv']) || $_FILES['cv']['error'] !== 0) {
            $error = "Please upload your CV.";
        } else {

            $allowed_types = [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            ];

            if (!in_array($_FILES['cv']['type'], $allowed_types)) {
                $error = "CV must be PDF, DOC, or DOCX.";
            } else {

                // Create uploads directory if it doesn't exist
                $uploads_dir = 'uploads/';
                $cvs_dir = $uploads_dir . 'cvs/';
                
                // Create directories if they don't exist
                if (!is_dir($uploads_dir)) {
                    mkdir($uploads_dir, 0777, true);
                }
                if (!is_dir($cvs_dir)) {
                    mkdir($cvs_dir, 0777, true);
                }

                // Generate a unique filename
                $original_name = basename($_FILES['cv']['name']);
                $file_extension = pathinfo($original_name, PATHINFO_EXTENSION);
                $cv_name = time() . '_' . uniqid() . '.' . $file_extension;
                $cv_path = $cvs_dir . $cv_name;

                if (move_uploaded_file($_FILES['cv']['tmp_name'], $cv_path)) {
                    
                    // Get freelancer details for email
                    $user_stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
                    $user_stmt->bind_param("i", $freelancer_id);
                    $user_stmt->execute();
                    $freelancer_result = $user_stmt->get_result();
                    $freelancer = $freelancer_result->fetch_assoc();
                    $user_stmt->close();
                    
                    $stmt = $conn->prepare("
                        INSERT INTO job_applications
                        (project_id, freelancer_id, cover_letter, expected_salary, cv_file, applied_at)
                        VALUES (?, ?, ?, ?, ?, NOW())
                    ");
                    $stmt->bind_param(
                        "iisds",
                        $project_id,
                        $freelancer_id,
                        $cover_letter,
                        $expected_salary,
                        $cv_path
                    );

                    if ($stmt->execute()) {
                        $success = "Application submitted successfully!";
                        
                        // ===============================
                        // SEND EMAILS TO BOTH FREELANCER AND CLIENT
                        // ===============================
                        $emailResult = sendApplicationEmails(
                            $freelancer['email'],           // Freelancer email
                            $freelancer['username'],        // Freelancer name
                            $project['client_email'],       // Client email
                            $project['client_name'],        // Client name
                            $project['title'],              // Project title
                            $expected_salary ?? 0,          // Expected salary
                            $cover_letter,                  // Cover letter
                            $project_id                     // Project ID for link
                        );
                        
                        if ($emailResult['freelancer_sent'] && $emailResult['client_sent']) {
                            $success .= " Confirmation emails have been sent.";
                        } elseif ($emailResult['freelancer_sent']) {
                            $success .= " Confirmation email sent to you.";
                        } elseif ($emailResult['client_sent']) {
                            $success .= " Notification sent to client.";
                        } else {
                            // Emails failed but application was saved
                            $success .= " (Emails could not be sent but application was saved)";
                        }
                        
                    } else {
                        $error = "Failed to submit application.";
                        // Remove uploaded file if DB insertion failed
                        if (file_exists($cv_path)) {
                            unlink($cv_path);
                        }
                    }
                } else {
                    $error = "Failed to upload CV. Please try again.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($project['title']); ?> - FreelanceHub</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <style>
        .project-actions {
            display: flex;
            gap: 10px;
            margin: 20px 0;
            flex-wrap: wrap;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
            margin-left: 10px;
        }
        
        .status-open { background: #28a745; color: white; }
        .status-closed { background: #dc3545; color: white; }
        .status-in_progress { background: #007bff; color: white; }
        
        .edit-form-container {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
        }
        
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 1rem;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: #007bff;
            color: white;
        }
        
        .btn-primary:hover {
            background: #0056b3;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #1e7e34;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #000;
        }
        
        .btn-warning:hover {
            background: #e0a800;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid #007bff;
            color: #007bff;
        }
        
        .btn-outline:hover {
            background: #007bff;
            color: white;
        }
        
        .project-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        
        .project-meta {
            display: flex;
            gap: 2rem;
            margin: 1.5rem 0;
            flex-wrap: wrap;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .meta-item i {
            color: #6c757d;
        }
    </style>
</head>
<body>

<?php include 'header.php'; ?>

<div class="container" style="padding-top: 100px; max-width: 1200px; margin: 0 auto;">

    <?php if ($success): ?>
        <div style="background:#d4edda;color:#155724;padding:1rem;border-radius:5px;margin-bottom:2rem;">
            ✅ <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div style="background:#f8d7da;color:#721c24;padding:1rem;border-radius:5px;margin-bottom:2rem;">
            ❌ <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <!-- EDIT PROJECT FORM -->
    <?php if ($is_owner && $edit_mode): ?>
        <div class="edit-form-container">
            <div class="project-header">
                <h1>Edit Project</h1>
                <a href="?id=<?php echo $project_id; ?>" class="btn btn-outline">Cancel Edit</a>
            </div>
            
            <form method="POST">
                <input type="hidden" name="update_project" value="1">
                
                <div class="form-group">
                    <label for="title">Project Title *</label>
                    <input type="text" id="title" name="title" class="form-control" 
                           value="<?php echo htmlspecialchars($project['title']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="category_id">Category *</label>
                    <select id="category_id" name="category_id" class="form-control" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>" 
                                <?php echo $category['id'] == $project['category_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="description">Project Description *</label>
                    <textarea id="description" name="description" class="form-control" rows="8" required><?php echo htmlspecialchars($project['description']); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="qualifications">Required Qualifications (Optional)</label>
                    <textarea id="qualifications" name="qualifications" class="form-control" rows="4"><?php echo htmlspecialchars($project['qualifications'] ?? ''); ?></textarea>
                </div>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem;">
                    <div class="form-group">
                        <label for="salary">Budget (KES) *</label>
                        <input type="number" id="salary" name="salary" class="form-control" 
                               value="<?php echo $project['salary']; ?>" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="deadline">Application Deadline *</label>
                        <input type="date" id="deadline" name="deadline" class="form-control" 
                               value="<?php echo date('Y-m-d', strtotime($project['deadline'])); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="contract_duration_months">Contract Duration (Months)</label>
                        <input type="number" id="contract_duration_months" name="contract_duration_months" class="form-control" 
                               value="<?php echo $project['contract_duration_months'] ?? 1; ?>" min="1" max="36">
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Project Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="open" <?php echo $project['status'] == 'open' ? 'selected' : ''; ?>>Open for Applications</option>
                            <option value="closed" <?php echo $project['status'] == 'closed' ? 'selected' : ''; ?>>Closed</option>
                            <option value="in_progress" <?php echo $project['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                        </select>
                    </div>
                </div>
                
                <div class="btn-group">
                    <button type="submit" class="btn btn-success">Update Project</button>
                    <a href="?id=<?php echo $project_id; ?>" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    <?php else: ?>
        <!-- PROJECT DETAILS VIEW -->
        <div class="project-details" style="background:white;padding:2rem;border-radius:10px;margin-bottom:2rem;box-shadow:0 2px 10px rgba(0,0,0,0.1);">
            <div class="project-header">
                <div>
                    <h1><?php echo htmlspecialchars($project['title']); ?></h1>
                    <div style="display: flex; align-items: center; margin-top: 0.5rem;">
                        <span class="status-badge status-<?php echo $project['status']; ?>">
                            <?php echo ucwords(str_replace('_', ' ', $project['status'])); ?>
                        </span>
                        <?php if ($is_owner): ?>
                            <form method="POST" style="margin: 0; margin-left: 10px;">
                                <input type="hidden" name="toggle_project_status" value="1">
                                <button type="submit" class="btn btn-sm <?php echo $project['status'] == 'open' ? 'btn-warning' : 'btn-success'; ?>" 
                                        onclick="return confirm('Are you sure you want to <?php echo $project['status'] == 'open' ? 'close' : 'reopen'; ?> this project?')">
                                    <?php echo $project['status'] == 'open' ? 'Close Project' : 'Reopen Project'; ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ($is_owner): ?>
                    <div class="project-actions">
                        <a href="?id=<?php echo $project_id; ?>&edit=true" class="btn btn-primary">✏️ Edit Project</a>
                        <a href="project-applications.php?id=<?php echo $project_id; ?>" class="btn btn-success">👥 View Applications</a>
                        <form method="POST" style="margin: 0;" onsubmit="return confirm('Are you sure you want to delete this project? This cannot be undone!');">
                            <input type="hidden" name="delete_project" value="1">
                            <button type="submit" class="btn btn-danger">🗑️ Delete Project</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <div class="project-meta">
                <div class="meta-item">
                    <i class="fas fa-money-bill-wave"></i>
                    <span style="font-size:1.5rem;font-weight:bold;color:#007bff;">
                        KES <?php echo number_format($project['salary']); ?>
                    </span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Deadline: <?php echo date('M d, Y', strtotime($project['deadline'])); ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-tag"></i>
                    <span>Category: <?php echo htmlspecialchars($project['category_name']); ?></span>
                </div>
                <?php if ($project['contract_duration_months']): ?>
                    <div class="meta-item">
                        <i class="fas fa-clock"></i>
                        <span>Duration: <?php echo $project['contract_duration_months']; ?> month(s)</span>
                    </div>
                <?php endif; ?>
            </div>

            <h3>📋 Project Description</h3>
            <div style="background:#f8f9fa;padding:1.5rem;border-radius:8px;margin:1rem 0;">
                <?php echo nl2br(htmlspecialchars($project['description'])); ?>
            </div>

            <?php if (!empty($project['qualifications'])): ?>
                <h3>🎓 Required Qualifications</h3>
                <div style="background:#fff3cd;padding:1.5rem;border-radius:8px;border-left:4px solid #ffc107;margin:1rem 0;">
                    <?php echo nl2br(htmlspecialchars($project['qualifications'])); ?>
                </div>
            <?php endif; ?>

            <div style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid #eee; color: #6c757d;">
                <small>
                    <i class="fas fa-user"></i> Posted by <?php echo htmlspecialchars($project['client_name']); ?> •
                    <i class="fas fa-calendar"></i> <?php echo date('M j, Y', strtotime($project['created_at'])); ?> •
                    <i class="fas fa-eye"></i> Project ID: <?php echo $project_id; ?>
                </small>
            </div>
        </div>
    <?php endif; ?>

    <!-- APPLICATION FORM (ONLY FOR FREELANCERS WHEN PROJECT IS OPEN) -->
    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'freelancer' && $project['status'] === 'open' && !$edit_mode && !$is_owner): ?>
        <div class="bid-form" style="background:white;padding:2rem;border-radius:10px;margin-bottom:2rem;box-shadow:0 2px 10px rgba(0,0,0,0.1);">
            <h2>Apply for This Job</h2>
            <p style="color: #666; margin-bottom: 1.5rem;">Fill out the form below to submit your application for this project.</p>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="submit_application" value="1">

                <div class="form-group">
                    <label>Expected Salary (KES) *</label>
                    <input type="number" name="expected_salary" min="1" 
                           placeholder="e.g., 50000" style="padding: 0.75rem; width: 100%; border: 1px solid #ddd; border-radius: 5px;"
                           required value="<?php echo $project['salary']; ?>">
                    <small style="color: #666;">Suggested: Project budget is KES <?php echo number_format($project['salary']); ?></small>
                </div>

                <div class="form-group">
                    <label>Cover Letter *</label>
                    <textarea name="cover_letter" required rows="8"
                        placeholder="Describe your experience, why you're the best fit for this project, and how you plan to approach it..." 
                        style="padding: 0.75rem; width: 100%; border: 1px solid #ddd; border-radius: 5px;"></textarea>
                    <small style="color: #666;">Tip: Mention specific skills and experiences relevant to this project.</small>
                </div>

                <div class="form-group">
                    <label>Upload CV (PDF / DOC / DOCX) *</label>
                    <input type="file" name="cv" required 
                           style="padding: 0.75rem; width: 100%; border: 1px solid #ddd; border-radius: 5px;"
                           accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                    <small style="color: #666;">Maximum file size: 5MB</small>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <button type="submit" class="btn btn-success" style="flex: 1;">
                        <i class="fas fa-paper-plane"></i> Submit Application
                    </button>
                    <a href="my-applications.php" class="btn btn-outline" style="flex: 1; text-align: center;">
                        <i class="fas fa-list"></i> View My Applications
                    </a>
                </div>
                
                <p style="margin-top: 1.5rem; font-size: 0.9rem; color: #666; padding: 1rem; background: #f8f9fa; border-radius: 5px;">
                    <small>
                        <strong>Application Process:</strong><br>
                        1. Submit your application with CV and cover letter<br>
                        2. Client reviews applications (typically 3-5 business days)<br>
                        3. If shortlisted, you'll be contacted for an interview<br>
                        4. Successful candidates start working with a contract
                    </small>
                </p>
            </form>
        </div>
    <?php elseif ($project['status'] !== 'open' && !$edit_mode): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 1.5rem; border-radius: 8px; text-align: center; margin-bottom: 2rem;">
            <h3 style="margin: 0 0 1rem 0;"><i class="fas fa-lock"></i> Applications Closed</h3>
            <p style="margin: 0;">This project is no longer accepting applications. Status: <strong><?php echo ucwords(str_replace('_', ' ', $project['status'])); ?></strong></p>
        </div>
    <?php endif; ?>

</div>

<!-- Font Awesome for icons -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>

<script>
    // Set minimum date for deadline to today
    document.addEventListener('DOMContentLoaded', function() {
        const deadlineInput = document.getElementById('deadline');
        if (deadlineInput) {
            const today = new Date().toISOString().split('T')[0];
            deadlineInput.min = today;
        }
    });
</script>

</body>
</html>