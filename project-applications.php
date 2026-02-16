<?php
require_once 'config.php';
requireClient();

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

$project_id = $_GET['id'] ?? 0;
$success = '';
$error = '';

// Get project details and verify ownership
$stmt = $conn->prepare("SELECT p.*, c.name as category_name FROM projects p 
                       JOIN categories c ON p.category_id = c.id 
                       WHERE p.id = ? AND p.client_id = ?");
if (!$stmt) {
    die("Database error: " . $conn->error);
}
$stmt->bind_param("ii", $project_id, $user_id);
$stmt->execute();
$project = $stmt->get_result()->fetch_assoc();

if (!$project) {
    die("Project not found or you don't have permission.");
}

// Get applications for this project
$applications = [];
$stmt = $conn->prepare("SELECT a.*, u.username, u.email, u.profile_picture, u.bio, u.skills 
                       FROM job_applications a 
                       JOIN users u ON a.freelancer_id = u.id 
                       WHERE a.project_id = ? 
                       ORDER BY 
                         CASE a.status 
                           WHEN 'accepted' THEN 1
                           WHEN 'submitted' THEN 2
                           WHEN 'rejected' THEN 3
                           WHEN 'withdrawn' THEN 4
                           ELSE 5
                         END, 
                         a.expected_salary ASC");
if (!$stmt) {
    die("Database error: " . $conn->error);
}
$stmt->bind_param("i", $project_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $applications[] = $row;
}

// Handle application acceptance
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['accept_application'])) {
        $application_id = intval($_POST['application_id']);
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Get application details
            $stmt = $conn->prepare("SELECT * FROM job_applications WHERE id = ? AND project_id = ?");
            if (!$stmt) {
                throw new Exception("Database error: " . $conn->error);
            }
            $stmt->bind_param("ii", $application_id, $project_id);
            $stmt->execute();
            $application = $stmt->get_result()->fetch_assoc();
            
            if (!$application) {
                throw new Exception("Application not found.");
            }
            
            // Check if project is still open
            if ($project['status'] != 'open') {
                throw new Exception("This project is no longer accepting applications.");
            }
            
            // Check if this application is still submitted
            $allowed_statuses = ['submitted', 'pending', 'reviewing'];
            if (!in_array($application['status'], $allowed_statuses)) {
                throw new Exception("This application has already been processed (Status: {$application['status']}).");
            }
            
            // Create contract - FIXED: Changed 'agreed_amount' to 'salary' and added 'duration_months'
            $stmt = $conn->prepare("INSERT INTO contracts (project_id, freelancer_id, client_id, salary, start_date, end_date, status, duration_months) 
                                   VALUES (?, ?, ?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL ? MONTH), 'active', ?)");
            if (!$stmt) {
                throw new Exception("Database error: " . $conn->error);
            }
            $contract_duration = $project['contract_duration_months'] ?? 1;
            $stmt->bind_param("iiidii", $project_id, $application['freelancer_id'], $user_id, 
                             $application['expected_salary'], $contract_duration, $contract_duration);
            if (!$stmt->execute()) {
                throw new Exception("Failed to create contract: " . $stmt->error);
            }
            $contract_id = $conn->insert_id;
            
            // Update project status to in_progress
            $stmt = $conn->prepare("UPDATE projects SET status = 'in_progress' WHERE id = ?");
            if (!$stmt) {
                throw new Exception("Database error: " . $conn->error);
            }
            $stmt->bind_param("i", $project_id);
            $stmt->execute();
            
            // Update this application status to accepted
            $stmt = $conn->prepare("UPDATE job_applications SET status = 'accepted' WHERE id = ?");
            if (!$stmt) {
                throw new Exception("Database error: " . $conn->error);
            }
            $stmt->bind_param("i", $application_id);
            $stmt->execute();
            
            // Reject all other submitted applications for this project
            $stmt = $conn->prepare("UPDATE job_applications SET status = 'rejected' WHERE project_id = ? AND id != ? AND status IN ('submitted', 'pending', 'reviewing')");
            if (!$stmt) {
                throw new Exception("Database error: " . $conn->error);
            }
            $stmt->bind_param("ii", $project_id, $application_id);
            $stmt->execute();
            
            // Create notification for freelancer - FIXED: Removed 'type' column
            $message = "Congratulations! Your application for '{$project['title']}' has been accepted!";
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, action_url) VALUES (?, ?, ?)");
            if (!$stmt) {
                throw new Exception("Database error: " . $conn->error);
            }
            $action_url = "contract-details.php?id=" . $contract_id;
            $stmt->bind_param("iss", $application['freelancer_id'], $message, $action_url);
            $stmt->execute();
            
            // Update project variable for immediate display
            $project['status'] = 'in_progress';
            
            $conn->commit();
            $success = "Application accepted successfully! Contract created.";
            
            // Refresh applications to show updated statuses
            $stmt = $conn->prepare("SELECT a.*, u.username, u.email, u.profile_picture, u.bio, u.skills 
                                   FROM job_applications a 
                                   JOIN users u ON a.freelancer_id = u.id 
                                   WHERE a.project_id = ? 
                                   ORDER BY 
                                     CASE a.status 
                                       WHEN 'accepted' THEN 1
                                       WHEN 'submitted' THEN 2
                                       WHEN 'rejected' THEN 3
                                       WHEN 'withdrawn' THEN 4
                                       ELSE 5
                                     END, 
                                     a.expected_salary ASC");
            if (!$stmt) {
                throw new Exception("Database error: " . $conn->error);
            }
            $stmt->bind_param("i", $project_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $applications = [];
            while ($row = $result->fetch_assoc()) {
                $applications[] = $row;
            }
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to accept application: " . $e->getMessage();
        }
    }
    // Handle application rejection
    elseif (isset($_POST['reject_application'])) {
        $application_id = intval($_POST['application_id']);
        $freelancer_id = intval($_POST['freelancer_id']);
        
        try {
            // Get current application status
            $stmt = $conn->prepare("SELECT status FROM job_applications WHERE id = ? AND project_id = ?");
            if (!$stmt) {
                throw new Exception("Database error: " . $conn->error);
            }
            $stmt->bind_param("ii", $application_id, $project_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                throw new Exception("Application not found.");
            }
            
            $app_status = $result->fetch_assoc()['status'];
            
            // Allow rejection only for pending/submitted/reviewing applications
            if (!in_array($app_status, ['submitted', 'pending', 'reviewing'])) {
                throw new Exception("This application cannot be rejected (Status: " . $app_status . ").");
            }
            
            // Update application status to rejected
            $stmt = $conn->prepare("UPDATE job_applications SET status = 'rejected' WHERE id = ? AND project_id = ?");
            if (!$stmt) {
                throw new Exception("Database error: " . $conn->error);
            }
            $stmt->bind_param("ii", $application_id, $project_id);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0) {
                // Create notification for freelancer - FIXED: Removed 'type' column
                $message = "Your application for '{$project['title']}' has been reviewed but not selected.";
                $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, action_url) VALUES (?, ?, ?)");
                if (!$stmt) {
                    throw new Exception("Database error: " . $conn->error);
                }
                $action_url = "my-applications.php";
                $stmt->bind_param("iss", $freelancer_id, $message, $action_url);
                $stmt->execute();
                
                $success = "Application rejected successfully.";
                
                // Refresh applications
                $stmt = $conn->prepare("SELECT a.*, u.username, u.email, u.profile_picture, u.bio, u.skills 
                                       FROM job_applications a 
                                       JOIN users u ON a.freelancer_id = u.id 
                                       WHERE a.project_id = ? 
                                       ORDER BY 
                                         CASE a.status 
                                           WHEN 'accepted' THEN 1
                                           WHEN 'submitted' THEN 2
                                           WHEN 'rejected' THEN 3
                                           WHEN 'withdrawn' THEN 4
                                           ELSE 5
                                         END, 
                                         a.expected_salary ASC");
                if (!$stmt) {
                    throw new Exception("Database error: " . $conn->error);
                }
                $stmt->bind_param("i", $project_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $applications = [];
                while ($row = $result->fetch_assoc()) {
                    $applications[] = $row;
                }
            } else {
                $error = "Failed to reject application.";
            }
            
        } catch (Exception $e) {
            $error = "Failed to reject application: " . $e->getMessage();
        }
    }
    // Handle withdraw action
    elseif (isset($_POST['withdraw_decision'])) {
        $application_id = intval($_POST['application_id']);
        
        try {
            // Only allow withdrawing if no contract exists yet
            $stmt = $conn->prepare("SELECT status FROM job_applications WHERE id = ?");
            if (!$stmt) {
                throw new Exception("Database error: " . $conn->error);
            }
            $stmt->bind_param("i", $application_id);
            $stmt->execute();
            $current_status = $stmt->get_result()->fetch_assoc()['status'];
            
            if ($current_status != 'accepted') {
                // If not accepted, just reset to submitted
                $stmt = $conn->prepare("UPDATE job_applications SET status = 'submitted' WHERE id = ? AND project_id = ?");
                if (!$stmt) {
                    throw new Exception("Database error: " . $conn->error);
                }
                $stmt->bind_param("ii", $application_id, $project_id);
                $stmt->execute();
                
                $success = "Application status reset to submitted.";
            } else {
                // If accepted, check if contract exists
                $stmt = $conn->prepare("SELECT id FROM contracts WHERE project_id = ?");
                if (!$stmt) {
                    throw new Exception("Database error: " . $conn->error);
                }
                $stmt->bind_param("i", $project_id);
                $stmt->execute();
                
                if ($stmt->get_result()->num_rows > 0) {
                    throw new Exception("Cannot withdraw acceptance because a contract already exists.");
                } else {
                    // Reset project status and application status
                    $conn->begin_transaction();
                    
                    $stmt = $conn->prepare("UPDATE projects SET status = 'open' WHERE id = ?");
                    if (!$stmt) {
                        throw new Exception("Database error: " . $conn->error);
                    }
                    $stmt->bind_param("i", $project_id);
                    $stmt->execute();
                    
                    $stmt = $conn->prepare("UPDATE job_applications SET status = 'submitted' WHERE id = ?");
                    if (!$stmt) {
                        throw new Exception("Database error: " . $conn->error);
                    }
                    $stmt->bind_param("i", $application_id);
                    $stmt->execute();
                    
                    // Reset other applications that were rejected because of this acceptance
                    $stmt = $conn->prepare("UPDATE job_applications SET status = 'submitted' WHERE project_id = ? AND status = 'rejected'");
                    if (!$stmt) {
                        throw new Exception("Database error: " . $conn->error);
                    }
                    $stmt->bind_param("i", $project_id);
                    $stmt->execute();
                    
                    $conn->commit();
                    $project['status'] = 'open';
                    $success = "Acceptance withdrawn. Project is now open for applications again.";
                }
            }
            
            // Refresh applications
            $stmt = $conn->prepare("SELECT a.*, u.username, u.email, u.profile_picture, u.bio, u.skills 
                                   FROM job_applications a 
                                   JOIN users u ON a.freelancer_id = u.id 
                                   WHERE a.project_id = ? 
                                   ORDER BY 
                                     CASE a.status 
                                       WHEN 'accepted' THEN 1
                                       WHEN 'submitted' THEN 2
                                       WHEN 'rejected' THEN 3
                                       WHEN 'withdrawn' THEN 4
                                       ELSE 5
                                     END, 
                                     a.expected_salary ASC");
            if (!$stmt) {
                throw new Exception("Database error: " . $conn->error);
            }
            $stmt->bind_param("i", $project_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $applications = [];
            while ($row = $result->fetch_assoc()) {
                $applications[] = $row;
            }
            
        } catch (Exception $e) {
            if (isset($conn) && method_exists($conn, 'rollback')) {
                $conn->rollback();
            }
            $error = "Failed to withdraw decision: " . $e->getMessage();
        }
    }
}

// Calculate statistics
$statistics = [
    'total' => count($applications),
    'submitted' => 0,
    'accepted' => 0,
    'rejected' => 0,
    'withdrawn' => 0
];

foreach ($applications as $app) {
    $status = $app['status'] ?? 'submitted';
    if (isset($statistics[$status])) {
        $statistics[$status]++;
    } elseif ($status == 'pending' || $status == 'reviewing') {
        $statistics['submitted']++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Applications - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-right: 0.5rem;
        }
        .status-submitted, .status-pending, .status-reviewing { background: #ffc107; color: #000; }
        .status-accepted { background: #28a745; color: white; }
        .status-rejected { background: #dc3545; color: white; }
        .status-withdrawn { background: #6c757d; color: white; }
        
        .btn-action-group {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .project-status-banner {
            background: #e7f3ff;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #007bff;
        }
        
        .application-card {
            transition: all 0.3s ease;
        }
        
        .application-card:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .stats-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        
        .stat-item {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            flex: 1;
            min-width: 150px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #007bff;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 5px;
            margin-bottom: 2rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-primary {
            background: #007bff;
            color: white;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #000;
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
        
        .btn-sm {
            padding: 0.25rem 0.75rem;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px;">
        <!-- Project Header with Status -->
        <div style="background: white; padding: 2rem; border-radius: 10px; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h1><?php echo htmlspecialchars($project['title']); ?></h1>
                    <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; margin: 0.5rem 0;">
                        <span style="color: #666; font-weight: 500;"><?php echo htmlspecialchars($project['category_name']); ?></span>
                        <span style="font-size: 1.25rem; font-weight: bold; color: #007bff;">
                            KES <?php echo number_format($project['salary']); ?>
                        </span>
                    </div>
                </div>
                <div>
                    <span class="status-badge status-<?php echo $project['status']; ?>">
                        <?php echo ucwords(str_replace('_', ' ', $project['status'])); ?>
                    </span>
                </div>
            </div>
            <p style="margin: 1rem 0;"><?php echo nl2br(htmlspecialchars($project['description'])); ?></p>
            
            <?php if ($project['status'] == 'in_progress'): ?>
            <div class="project-status-banner">
                <strong>📝 Project in Progress</strong>
                <p>This project is currently ongoing. You can manage the contract from your contracts page.</p>
                <a href="contracts.php?project_id=<?php echo $project_id; ?>" class="btn btn-primary">View Contracts</a>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                ✅ <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                ❌ <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Application Statistics -->
        <?php if (!empty($applications)): ?>
        <div class="stats-bar">
            <div class="stat-item">
                <div class="stat-number"><?php echo $statistics['total']; ?></div>
                <div class="stat-label">Total Applications</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $statistics['submitted']; ?></div>
                <div class="stat-label">Submitted / Pending</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $statistics['accepted']; ?></div>
                <div class="stat-label">Accepted</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $statistics['rejected'] + $statistics['withdrawn']; ?></div>
                <div class="stat-label">Rejected / Withdrawn</div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Applications List -->
        <div class="applications-section">
            <h2>Applications Received (<?php echo count($applications); ?>)</h2>
            
            <?php if (empty($applications)): ?>
                <div style="background: white; padding: 3rem; text-align: center; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <h3 style="color: #6c757d;">No applications yet</h3>
                    <p style="color: #868e96;">Your project hasn't received any applications yet. Check back later.</p>
                    <a href="edit-project.php?id=<?php echo $project_id; ?>" class="btn btn-primary">Edit Project Details</a>
                </div>
            <?php else: ?>
                <?php foreach ($applications as $app): 
                    // Determine if accept button should be shown
                    $show_accept_button = in_array($app['status'], ['submitted', 'pending', 'reviewing']) 
                                           && $project['status'] == 'open'
                                           && $statistics['accepted'] == 0;
                ?>
                <div class="application-card" style="background: white; padding: 2rem; margin-bottom: 1.5rem; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                    <?php echo $app['status'] == 'accepted' ? 'border-left: 4px solid #28a745;' : 
                           ($app['status'] == 'rejected' ? 'border-left: 4px solid #dc3545;' : 
                           ($app['status'] == 'withdrawn' ? 'border-left: 4px solid #6c757d;' : 'border-left: 4px solid #ffc107;')); ?>">
                    
                    <!-- Application Header -->
                    <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
                        <div style="display: flex; align-items: start; gap: 1rem;">
                            <img src="<?php echo htmlspecialchars($app['profile_picture'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($app['username']) . '&background=4a6bff&color=fff'); ?>" 
                                 alt="Profile" style="width: 60px; height: 60px; border-radius: 50%; object-fit: cover;">
                            <div>
                                <h3 style="margin: 0 0 0.25rem 0;"><?php echo htmlspecialchars($app['username']); ?></h3>
                                <p style="margin: 0; color: #666;"><?php echo htmlspecialchars($app['email']); ?></p>
                                <div style="margin-top: 0.5rem;">
                                    <span class="status-badge status-<?php echo $app['status']; ?>">
                                        <?php echo ucfirst($app['status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div style="text-align: right;">
                            <div style="font-size: 1.5rem; font-weight: bold; color: #007bff;">
                                KES <?php echo number_format($app['expected_salary'] ?? 0); ?>
                            </div>
                            <div style="color: #666; margin-top: 0.5rem;">
                                Applied: <?php echo date('M d, Y', strtotime($app['applied_at'] ?? $app['created_at'])); ?>
                            </div>
                        </div>
                    </div>

                    <!-- Freelancer Info -->
                    <?php if ($app['bio'] || $app['skills']): ?>
                    <div style="margin-bottom: 1.5rem;">
                        <?php if ($app['bio']): ?>
                            <p style="margin: 0 0 1rem 0; line-height: 1.6;"><?php echo nl2br(htmlspecialchars($app['bio'])); ?></p>
                        <?php endif; ?>
                        
                        <?php if ($app['skills']): ?>
                            <div>
                                <strong>Skills:</strong>
                                <div style="margin-top: 0.5rem; display: flex; flex-wrap: wrap; gap: 0.5rem;">
                                    <?php 
                                    $skills = explode(',', $app['skills']);
                                    foreach ($skills as $skill): 
                                        $skill = trim($skill);
                                        if (!empty($skill)):
                                    ?>
                                        <span style="background: #e9ecef; padding: 0.25rem 0.75rem; border-radius: 15px; font-size: 0.8rem;">
                                            <?php echo htmlspecialchars($skill); ?>
                                        </span>
                                    <?php 
                                        endif;
                                    endforeach; 
                                    ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Cover Letter -->
                    <div style="margin-bottom: 1.5rem;">
                        <h4 style="margin: 0 0 0.5rem 0;">Cover Letter</h4>
                        <div style="background: #f8f9fa; padding: 1rem; border-radius: 5px;">
                            <p style="margin: 0; line-height: 1.6;"><?php echo nl2br(htmlspecialchars($app['cover_letter'])); ?></p>
                        </div>
                    </div>

                    <!-- CV File -->
                    <?php if (!empty($app['cv_file'])): ?>
                    <div style="margin-bottom: 1.5rem;">
                        <h4 style="margin: 0 0 0.5rem 0;">Attached CV</h4>
                        <a href="<?php echo htmlspecialchars($app['cv_file']); ?>" target="_blank" class="btn btn-outline" style="text-decoration: none;">
                            📄 View CV
                        </a>
                    </div>
                    <?php endif; ?>

                    <!-- Actions -->
                    <div class="btn-action-group">
                        <?php if ($show_accept_button): ?>
                            <form method="POST" style="margin: 0;">
                                <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                <button type="submit" name="accept_application" class="btn btn-success" 
                                        onclick="return confirm('Are you sure you want to accept <?php echo htmlspecialchars(addslashes($app['username'])); ?>? This will start a contract and reject all other applications.')">
                                    ✓ Accept Application
                                </button>
                            </form>
                            
                            <form method="POST" style="margin: 0;">
                                <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                <input type="hidden" name="freelancer_id" value="<?php echo $app['freelancer_id']; ?>">
                                <button type="submit" name="reject_application" class="btn btn-danger"
                                        onclick="return confirm('Are you sure you want to reject <?php echo htmlspecialchars(addslashes($app['username'])); ?>?')">
                                    ✗ Reject Application
                                </button>
                            </form>
                        <?php elseif ($app['status'] == 'accepted'): ?>
                            <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                                <div style="color: #28a745; font-weight: bold;">
                                    ✓ Accepted - Contract Created
                                </div>
                                <a href="contracts.php?project_id=<?php echo $project_id; ?>" class="btn btn-success">View Contract</a>
                                <?php if ($project['status'] == 'in_progress'): ?>
                                    <form method="POST" style="margin: 0;">
                                        <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                        <button type="submit" name="withdraw_decision" class="btn btn-warning"
                                                onclick="return confirm('WARNING: This will cancel the contract and reopen the project. Are you sure?')">
                                            ↶ Withdraw Acceptance
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php elseif ($app['status'] == 'rejected'): ?>
                            <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                                <div style="color: #dc3545; font-weight: bold;">
                                    ✗ Rejected
                                </div>
                                <form method="POST" style="margin: 0;">
                                    <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                    <input type="hidden" name="freelancer_id" value="<?php echo $app['freelancer_id']; ?>">
                                    <button type="submit" name="withdraw_decision" class="btn btn-outline"
                                            onclick="return confirm('Reset this application to submitted?')">
                                        ↶ Undo Rejection
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Always show these buttons -->
                        <a href="chat.php?user_id=<?php echo $app['freelancer_id']; ?>" class="btn btn-primary">💬 Message</a>
                        <a href="profile.php?user_id=<?php echo $app['freelancer_id']; ?>" class="btn btn-outline">👤 View Profile</a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Confirmation for actions
        document.addEventListener('DOMContentLoaded', function() {
            const acceptButtons = document.querySelectorAll('[name="accept_application"]');
            acceptButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('Are you sure you want to accept this freelancer? This will start a contract and reject all other applications.')) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>