<?php
require_once 'config.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Get reviews for the current user
$reviews = [];
$stmt = $conn->prepare("
    SELECT r.*, 
           u.username as reviewer_name,
           u.user_type as reviewer_type,
           p.title as project_title
    FROM reviews r
    JOIN users u ON r.reviewer_id = u.id
    JOIN contracts c ON r.contract_id = c.id
    JOIN projects p ON c.project_id = p.id
    WHERE r.reviewee_id = ?
    ORDER BY r.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$reviews_result = $stmt->get_result();
while ($row = $reviews_result->fetch_assoc()) {
    $reviews[] = $row;
}

// Calculate average rating
$avg_rating_stmt = $conn->prepare("SELECT AVG(rating) as avg_rating FROM reviews WHERE reviewee_id = ?");
$avg_rating_stmt->bind_param("i", $user_id);
$avg_rating_stmt->execute();
$avg_rating = $avg_rating_stmt->get_result()->fetch_assoc()['avg_rating'] ?? 0;

// Get contracts eligible for review
$eligible_contracts = [];
$stmt = $conn->prepare("
    SELECT c.*, 
           p.title as project_title,
           CASE 
               WHEN ? = c.client_id THEN u_f.username
               ELSE u_c.username
           END as other_party_name
    FROM contracts c
    JOIN projects p ON c.project_id = p.id
    LEFT JOIN users u_f ON c.freelancer_id = u_f.id
    LEFT JOIN users u_c ON c.client_id = u_c.id
    WHERE (c.client_id = ? OR c.freelancer_id = ?)
    AND c.status = 'completed'
    AND NOT EXISTS (
        SELECT 1 FROM reviews 
        WHERE contract_id = c.id AND reviewer_id = ?
    )
");
$stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$eligible_contracts_result = $stmt->get_result();
while ($row = $eligible_contracts_result->fetch_assoc()) {
    $eligible_contracts[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reviews - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .rating-stars {
            color: #ffc107;
            font-size: 1.2rem;
        }
        .review-card {
            background: white;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .review-header {
            display: flex;
            justify-content: between;
            align-items: start;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px;">
        <h1>Reviews & Ratings</h1>

        <!-- Rating Overview -->
        <div class="rating-overview" style="background: white; padding: 2rem; border-radius: 10px; margin-bottom: 2rem; text-align: center;">
            <h2>Your Rating</h2>
            <div class="rating-stars" style="font-size: 2rem; margin: 1rem 0;">
                <?php
                $full_stars = floor($avg_rating);
                $half_star = ($avg_rating - $full_stars) >= 0.5;
                $empty_stars = 5 - $full_stars - ($half_star ? 1 : 0);
                
                for ($i = 0; $i < $full_stars; $i++) {
                    echo '★';
                }
                if ($half_star) {
                    echo '½';
                }
                for ($i = 0; $i < $empty_stars; $i++) {
                    echo '☆';
                }
                ?>
            </div>
            <h3 style="color: #007bff; margin: 0;"><?php echo number_format($avg_rating, 1); ?> out of 5</h3>
            <p style="color: #666; margin: 0.5rem 0 0 0;">Based on <?php echo count($reviews); ?> reviews</p>
        </div>

        <!-- Leave Reviews Section -->
        <?php if (!empty($eligible_contracts)): ?>
        <div class="leave-reviews" style="background: white; padding: 2rem; border-radius: 10px; margin-bottom: 2rem;">
            <h2>Leave Reviews</h2>
            <p>You can leave reviews for these completed contracts:</p>
            
            <?php foreach ($eligible_contracts as $contract): ?>
            <div class="contract-item" style="border: 1px solid #eee; padding: 1rem; margin-bottom: 1rem; border-radius: 5px;">
                <h4><?php echo htmlspecialchars($contract['project_title']); ?></h4>
                <p>With: <?php echo htmlspecialchars($contract['other_party_name']); ?></p>
                <p>Amount: KES <?php echo number_format($contract['salary']); ?></p>
                <a href="complete-project.php?id=<?php echo $contract['id']; ?>" class="btn btn-primary">Complete & Review</a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Received Reviews -->
        <div class="received-reviews">
            <h2>Reviews Received (<?php echo count($reviews); ?>)</h2>
            
            <?php if (empty($reviews)): ?>
                <div style="background: white; padding: 3rem; text-align: center; border-radius: 10px;">
                    <h3>No reviews yet</h3>
                    <p>Complete projects to receive reviews from clients or freelancers.</p>
                </div>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                <div class="review-card">
                    <div class="review-header">
                        <div>
                            <h4 style="margin: 0;"><?php echo htmlspecialchars($review['project_title']); ?></h4>
                            <p style="margin: 0.25rem 0; color: #666;">
                                By <?php echo htmlspecialchars($review['reviewer_name']); ?> 
                                (<?php echo ucfirst($review['reviewer_type']); ?>)
                            </p>
                        </div>
                        <div class="rating-stars">
                            <?php
                            for ($i = 1; $i <= 5; $i++) {
                                echo $i <= $review['rating'] ? '★' : '☆';
                            }
                            ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($review['comment'])): ?>
                    <div class="review-comment" style="margin-top: 1rem;">
                        <p style="margin: 0;"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <div style="margin-top: 1rem; font-size: 0.8rem; color: #999;">
                        Posted on <?php echo date('F j, Y', strtotime($review['created_at'])); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>