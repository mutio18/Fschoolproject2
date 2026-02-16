<?php
require_once 'config.php';
$db = new Database();
$conn = $db->getConnection();

// Get all freelancers with their stats
$freelancers = [];
$stmt = $conn->prepare("
    SELECT 
        u.id, 
        u.username, 
        u.profile_picture, 
        u.bio, 
        u.skills, 
        u.monthly_rate,
        u.experience,
        u.education,
        u.certifications,
        COUNT(DISTINCT c.id) as total_contracts,
        COUNT(DISTINCT r.id) as total_reviews,
        COALESCE(AVG(r.rating), 0) as avg_rating
    FROM users u
    LEFT JOIN contracts c ON u.id = c.freelancer_id AND c.status = 'completed'
    LEFT JOIN reviews r ON u.id = r.reviewee_id
    WHERE u.user_type = 'freelancer'
    GROUP BY u.id
    ORDER BY avg_rating DESC, total_contracts DESC
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $freelancers[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Freelancers - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .freelancer-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            transition: transform 0.3s;
        }
        .freelancer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .profile-header {
            display: flex;
            gap: 1.5rem;
            align-items: start;
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #eee;
        }
        .profile-pic {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #007bff;
        }
        .skills-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin: 1rem 0;
        }
        .skill-tag {
            background: #e7f3ff;
            color: #0066cc;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        .qualifications {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin: 1.5rem 0;
            border-left: 4px solid #28a745;
        }
        .stats {
            display: flex;
            gap: 2rem;
            margin: 1.5rem 0;
            padding: 1rem;
            background: #f8f9ff;
            border-radius: 8px;
        }
        .stat-item {
            text-align: center;
        }
        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #007bff;
            display: block;
        }
        .stat-label {
            font-size: 0.85rem;
            color: #666;
        }
        .rating-stars {
            color: #ffc107;
            font-size: 1.1rem;
        }
        .certifications-list {
            margin-top: 0.5rem;
        }
        .cert-item {
            padding: 0.5rem 0;
            border-bottom: 1px dashed #eee;
        }
        .cert-item:last-child {
            border-bottom: none;
        }
        .actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #eee;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px;">
        <h1>Browse Freelancers</h1>
        <p style="color: #666; margin-bottom: 2rem; text-align: center;">
            Find talented freelancers for your projects
        </p>
        
        <div class="freelancers-grid">
            <?php if (empty($freelancers)): ?>
                <div style="text-align: center; padding: 3rem; background: white; border-radius: 10px;">
                    <h3>No freelancers available</h3>
                    <p>Check back later or encourage freelancers to join!</p>
                </div>
            <?php else: ?>
                <?php foreach ($freelancers as $freelancer): ?>
                <div class="freelancer-card">
                    <!-- Profile Header -->
                    <div class="profile-header">
                        <img src="<?php echo $freelancer['profile_picture'] ?: 'https://via.placeholder.com/100'; ?>" 
                             alt="<?php echo htmlspecialchars($freelancer['username']); ?>"
                             class="profile-pic">
                        <div style="flex: 1;">
                            <div style="display: flex; justify-content: space-between; align-items: start;">
                                <div>
                                    <h2 style="margin: 0 0 0.5rem 0;"><?php echo htmlspecialchars($freelancer['username']); ?></h2>
                                    <?php if ($freelancer['experience']): ?>
                                        <p style="margin: 0; color: #666;">
                                            <strong>Experience:</strong> <?php echo htmlspecialchars($freelancer['experience']); ?> years
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <?php if ($freelancer['monthly_rate']): ?>
                                    <div style="text-align: right;">
                                        <div style="font-size: 1.5rem; font-weight: bold; color: #007bff;">
                                            KES <?php echo number_format($freelancer['monthly_rate']); ?>/month
                                        </div>
                                        <small style="color: #666;">Starting rate</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Rating -->
                            <?php if ($freelancer['avg_rating'] > 0): ?>
                            <div style="margin-top: 0.5rem;">
                                <span class="rating-stars">
                                    <?php
                                    $full_stars = floor($freelancer['avg_rating']);
                                    $half_star = ($freelancer['avg_rating'] - $full_stars) >= 0.5;
                                    
                                    for ($i = 0; $i < $full_stars; $i++) echo '★';
                                    if ($half_star) echo '½';
                                    for ($i = 0; $i < (5 - $full_stars - ($half_star ? 1 : 0)); $i++) echo '☆';
                                    ?>
                                </span>
                                <span style="color: #666; margin-left: 0.5rem;">
                                    <?php echo number_format($freelancer['avg_rating'], 1); ?> 
                                    (<?php echo $freelancer['total_reviews']; ?> reviews)
                                </span>
                            </div>
                            <?php else: ?>
                                <div style="color: #999; margin-top: 0.5rem;">No reviews yet</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Bio -->
                    <?php if ($freelancer['bio']): ?>
                    <div style="margin-bottom: 1.5rem;">
                        <h4 style="margin: 0 0 0.5rem 0; color: #333;">About</h4>
                        <p style="margin: 0; line-height: 1.6;"><?php echo nl2br(htmlspecialchars($freelancer['bio'])); ?></p>
                    </div>
                    <?php endif; ?>

                    <!-- Qualifications Section -->
                    <div class="qualifications">
                        <h4 style="margin: 0 0 1rem 0; color: #28a745;">Qualifications</h4>
                        
                        <!-- Skills -->
                        <?php if ($freelancer['skills']): ?>
                        <div style="margin-bottom: 1.5rem;">
                            <strong style="display: block; margin-bottom: 0.5rem;">Skills:</strong>
                            <div class="skills-list">
                                <?php 
                                $skills = explode(',', $freelancer['skills']);
                                foreach ($skills as $skill): 
                                    $skill = trim($skill);
                                    if (!empty($skill)):
                                ?>
                                    <span class="skill-tag"><?php echo htmlspecialchars($skill); ?></span>
                                <?php endif; endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Education -->
                        <?php if ($freelancer['education']): ?>
                        <div style="margin-bottom: 1rem;">
                            <strong style="display: block; margin-bottom: 0.5rem;">Education:</strong>
                            <p style="margin: 0;"><?php echo htmlspecialchars($freelancer['education']); ?></p>
                        </div>
                        <?php endif; ?>

                        <!-- Certifications -->
                        <?php if ($freelancer['certifications']): ?>
                        <div>
                            <strong style="display: block; margin-bottom: 0.5rem;">Certifications:</strong>
                            <div class="certifications-list">
                                <?php 
                                $certs = explode("\n", $freelancer['certifications']);
                                foreach ($certs as $cert): 
                                    $cert = trim($cert);
                                    if (!empty($cert)):
                                ?>
                                    <div class="cert-item">✅ <?php echo htmlspecialchars($cert); ?></div>
                                <?php endif; endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Stats -->
                    <div class="stats">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $freelancer['total_contracts']; ?></span>
                            <span class="stat-label">Projects Completed</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $freelancer['total_reviews']; ?></span>
                            <span class="stat-label">Reviews</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $freelancer['avg_rating'] > 0 ? number_format($freelancer['avg_rating'], 1) : 'N/A'; ?></span>
                            <span class="stat-label">Avg Rating</span>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="actions">
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="chat.php?user_id=<?php echo $freelancer['id']; ?>" class="btn btn-primary">💬 Message</a>
                            <?php if ($_SESSION['user_type'] === 'client'): ?>
                                <a href="post-project.php" class="btn btn-outline">📋 Hire for Project</a>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-outline">🔐 Login to Contact</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>