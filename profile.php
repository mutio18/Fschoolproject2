<?php
require_once 'config.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Get user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bio = trim($_POST['bio']);
    $skills = trim($_POST['skills']);
    $monthly_rate = $_POST['monthly_rate'];
    $experience = $_POST['experience'] ?? '';
    $education = trim($_POST['education'] ?? '');
    $certifications = trim($_POST['certifications'] ?? '');
    
    // Handle file upload
    $profile_picture = $user['profile_picture'];
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = $_FILES['profile_picture']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $upload_dir = 'uploads/profiles/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $file_path)) {
                $profile_picture = $file_path;
            } else {
                $error = 'Failed to upload profile picture.';
            }
        } else {
            $error = 'Only JPG, PNG, and GIF files are allowed.';
        }
    }
    
    if (empty($error)) {
        if ($_SESSION['user_type'] === 'freelancer') {
            $stmt = $conn->prepare("UPDATE users SET bio = ?, skills = ?, monthly_rate = ?, profile_picture = ?, experience = ?, education = ?, certifications = ? WHERE id = ?");
            $stmt->bind_param("ssdssssi", $bio, $skills, $monthly_rate, $profile_picture, $experience, $education, $certifications, $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET bio = ?, profile_picture = ? WHERE id = ?");
            $stmt->bind_param("ssi", $bio, $profile_picture, $user_id);
        }
        
        if ($stmt->execute()) {
            $success = 'Profile updated successfully!';
            // Refresh user data
            $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
        } else {
            $error = 'Failed to update profile. Please try again.';
        }
    }
}

// Get user stats based on type
if ($_SESSION['user_type'] === 'freelancer') {
    $stats_stmt = $conn->prepare("
        SELECT 
            COUNT(DISTINCT b.id) as total_bids,
            COUNT(DISTINCT c.id) as total_contracts,
            COUNT(DISTINCT r.id) as total_reviews,
            COALESCE(AVG(r.rating), 0) as avg_rating
        FROM users u
        LEFT JOIN bids b ON u.id = b.freelancer_id
        LEFT JOIN contracts c ON u.id = c.freelancer_id
        LEFT JOIN reviews r ON u.id = r.reviewee_id
        WHERE u.id = ?
    ");
} else {
    $stats_stmt = $conn->prepare("
        SELECT 
            COUNT(DISTINCT p.id) as total_projects,
            COUNT(DISTINCT c.id) as total_contracts,
            COUNT(DISTINCT r.id) as total_reviews
        FROM users u
        LEFT JOIN projects p ON u.id = p.client_id
        LEFT JOIN contracts c ON u.id = c.client_id
        LEFT JOIN reviews r ON u.id = r.reviewee_id
        WHERE u.id = ?
    ");
}
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px;">
        <h1>My Profile</h1>

        <div class="profile-layout" style="display: grid; grid-template-columns: 1fr 2fr; gap: 2rem;">
            <!-- Profile Sidebar -->
            <div class="profile-sidebar" style="background: white; padding: 2rem; border-radius: 10px; height: fit-content;">
                <div class="profile-picture text-center">
                    <img src="<?php echo $user['profile_picture'] ?: 'https://via.placeholder.com/150'; ?>" 
                         alt="Profile Picture" 
                         style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; margin-bottom: 1rem;">
                </div>
                
                <h2 class="text-center"><?php echo htmlspecialchars($user['username']); ?></h2>
                <p class="text-center" style="color: #007bff; font-weight: bold;">
                    <?php echo ucfirst($user['user_type']); ?>
                </p>
                
                <?php if ($user['monthly_rate']): ?>
                    <p class="text-center" style="font-size: 1.2rem; font-weight: bold;">
                        KES <?php echo number_format($user['monthly_rate'], 2); ?>/month
                    </p>
                <?php endif; ?>

                <!-- Qualification Summary (for freelancers) -->
                <?php if ($_SESSION['user_type'] === 'freelancer' && ($user['experience'] || $user['education'])): ?>
                <div class="qualification-summary" style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #eee;">
                    <h4>Qualifications</h4>
                    <?php if ($user['experience']): ?>
                        <p style="margin: 0.25rem 0;"><strong>Experience:</strong> <?php echo htmlspecialchars($user['experience']); ?> years</p>
                    <?php endif; ?>
                    <?php if ($user['education']): ?>
                        <p style="margin: 0.25rem 0;"><strong>Education:</strong> <?php echo htmlspecialchars($user['education']); ?></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- User Stats -->
                <div class="profile-stats" style="margin-top: 2rem;">
                    <h3>Stats</h3>
                    <?php if ($_SESSION['user_type'] === 'freelancer'): ?>
                        <p>Bids: <?php echo $stats['total_bids']; ?></p>
                        <p>Contracts: <?php echo $stats['total_contracts']; ?></p>
                        <p>Reviews: <?php echo $stats['total_reviews']; ?></p>
                        <p>Rating: <?php echo number_format($stats['avg_rating'], 1); ?> ★</p>
                    <?php else: ?>
                        <p>Projects: <?php echo $stats['total_projects']; ?></p>
                        <p>Contracts: <?php echo $stats['total_contracts']; ?></p>
                        <p>Reviews: <?php echo $stats['total_reviews']; ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Profile Edit Form -->
            <div class="profile-form" style="background: white; padding: 2rem; border-radius: 10px;">
                <h2>Edit Profile</h2>
                
                <?php if ($success): ?>
                    <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 5px; margin-bottom: 1rem;">
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 5px; margin-bottom: 1rem;">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="profile_picture">Profile Picture</label>
                        <input type="file" id="profile_picture" name="profile_picture" accept="image/*">
                    </div>
                    
                    <div class="form-group">
                        <label for="bio">Bio</label>
                        <textarea id="bio" name="bio" rows="5" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                    </div>
                    
                    <?php if ($_SESSION['user_type'] === 'freelancer'): ?>
                    <div class="form-group">
                        <label for="skills">Skills (comma separated)</label>
                        <input type="text" id="skills" name="skills" 
                               value="<?php echo htmlspecialchars($user['skills'] ?? ''); ?>"
                               placeholder="e.g., PHP, HTML, CSS, JavaScript">
                    </div>
                    
                    <div class="form-group">
                        <label for="monthly_rate">Monthly Rate (KES)</label>
                        <input type="number" id="monthly_rate" name="monthly_rate" min="0"
                               value="<?php echo $user['monthly_rate'] ?? ''; ?>">
                    </div>

                    <!-- ADDED QUALIFICATION FIELDS -->
                    <div class="form-group">
                        <label for="experience">Years of Experience</label>
                        <select id="experience" name="experience" class="form-control">
                            <option value="">Select experience level</option>
                            <option value="0-1" <?php echo ($user['experience'] ?? '') == '0-1' ? 'selected' : ''; ?>>0-1 years</option>
                            <option value="1-3" <?php echo ($user['experience'] ?? '') == '1-3' ? 'selected' : ''; ?>>1-3 years</option>
                            <option value="3-5" <?php echo ($user['experience'] ?? '') == '3-5' ? 'selected' : ''; ?>>3-5 years</option>
                            <option value="5-10" <?php echo ($user['experience'] ?? '') == '5-10' ? 'selected' : ''; ?>>5-10 years</option>
                            <option value="10+" <?php echo ($user['experience'] ?? '') == '10+' ? 'selected' : ''; ?>>10+ years</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="education">Education</label>
                        <input type="text" id="education" name="education" 
                               value="<?php echo htmlspecialchars($user['education'] ?? ''); ?>"
                               placeholder="e.g., Bachelor's in Computer Science, MBA, etc.">
                    </div>

                    <div class="form-group">
                        <label for="certifications">Certifications</label>
                        <textarea id="certifications" name="certifications" rows="3" placeholder="List your certifications, one per line..."><?php echo htmlspecialchars($user['certifications'] ?? ''); ?></textarea>
                        <small>List one certification per line</small>
                    </div>
                    <?php endif; ?>
                    
                    <button type="submit" class="btn btn-primary">Update Profile</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>