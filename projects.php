<?php
require_once 'config.php';
require_once 'bookmark_function.php'; 
$db = new Database();
$conn = $db->getConnection();

// Get all open projects
$projects = [];
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$min_experience = $_GET['min_experience'] ?? '';
$salary = $_GET['salary'] ?? '';
$work_type_filter = $_GET['work_type_filter'] ?? '';
$duration_filter = $_GET['duration_filter'] ?? '';

// UPDATED QUERY: Added application count
$query = "SELECT p.*, u.username as client_name, c.name as category_name,
          (SELECT COUNT(*) FROM job_applications WHERE project_id = p.id) as application_count
          FROM projects p 
          JOIN users u ON p.client_id = u.id 
          JOIN categories c ON p.category_id = c.id 
          WHERE p.status = 'open'";

$params = [];
$types = '';

if (!empty($search)) {
    $query .= " AND (p.title LIKE ? OR p.description LIKE ? OR p.qualifications LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $types .= 'sss';
}

if (!empty($category)) {
    $query .= " AND c.id = ?";
    $params[] = $category;
    $types .= 'i';
}

if (!empty($min_experience)) {
    $query .= " AND (p.qualifications LIKE ? OR p.qualifications LIKE ? OR p.qualifications LIKE ?)";
    $exp_terms = [
        "%$min_experience+ years%",
        "%$min_experience+ years experience%",
        "%$min_experience year%"
    ];
    $params = array_merge($params, $exp_terms);
    $types .= 'sss';
}

if (!empty($salary)) {
    $query .= " AND p.salary = ?";
    $params[] = $salary;
    $types .= 'd';
}

if (!empty($work_type_filter)) {
    $query .= " AND p.work_type = ?";
    $params[] = $work_type_filter;
    $types .= 's';
}

if (!empty($duration_filter)) {
    $query .= " AND p.contract_duration_months = ?";
    $params[] = $duration_filter;
    $types .= 'i';
}

$query .= " ORDER BY p.created_at DESC";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $projects[] = $row;
}

// Get categories for filter
$categories = $conn->query("SELECT * FROM categories")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Projects - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .filter-section {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .qualification-badge {
            background: #e7f3ff;
            color: #0066cc;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.8rem;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
            display: inline-block;
        }
        .project-highlights {
            margin: 1rem 0;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 5px;
            border-left: 3px solid #007bff;
        }
        .work-type-badge {
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 15px;
            font-size: 0.8rem;
            margin-right: 0.5rem;
        }
        .applications-badge {
            background: #17a2b8;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            display: inline-block;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px;">
        <h1>Browse Projects</h1>
        
        <!-- Enhanced Search and Filter -->
        <div class="filter-section">
            <h3 style="margin-bottom: 1rem;">Filter Projects</h3>
            <form method="GET" class="search-filter">
                <div class="filter-grid">
                    <div class="form-group">
                        <label for="search">Search Keywords</label>
                        <input type="text" id="search" name="search" placeholder="Title, description, or skills..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select id="category" name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="min_experience">Min Experience</label>
                        <select id="min_experience" name="min_experience">
                            <option value="">Any experience</option>
                            <option value="1" <?php echo $min_experience == '1' ? 'selected' : ''; ?>>1+ years</option>
                            <option value="2" <?php echo $min_experience == '2' ? 'selected' : ''; ?>>2+ years</option>
                            <option value="3" <?php echo $min_experience == '3' ? 'selected' : ''; ?>>3+ years</option>
                            <option value="4" <?php echo $min_experience == '4' ? 'selected' : ''; ?>>4+ years</option>
                            <option value="5" <?php echo $min_experience == '5' ? 'selected' : ''; ?>>5+ years</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="work_type_filter">Work Type</label>
                        <select id="work_type_filter" name="work_type_filter">
                            <option value="">All work types</option>
                            <option value="remote" <?php echo $work_type_filter == 'remote' ? 'selected' : ''; ?>>🖥️ Remote</option>
                            <option value="onsite" <?php echo $work_type_filter == 'onsite' ? 'selected' : ''; ?>>🏢 On-site</option>
                            <option value="hybrid" <?php echo $work_type_filter == 'hybrid' ? 'selected' : ''; ?>>🔀 Hybrid</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="salary">Salary (KES)</label>
                        <input type="number" id="salary" name="salary" 
                               placeholder="No limit" min="0"
                               value="<?php echo htmlspecialchars($salary); ?>">
                    </div>

                    <div class="form-group">
                        <label for="duration_filter">Contract Duration</label>
                        <select id="duration_filter" name="duration_filter">
                            <option value="">Any duration</option>
                            <option value="1" <?php echo $duration_filter == '1' ? 'selected' : ''; ?>>1 month</option>
                            <option value="3" <?php echo $duration_filter == '3' ? 'selected' : ''; ?>>3 months</option>
                            <option value="6" <?php echo $duration_filter == '6' ? 'selected' : ''; ?>>6 months</option>
                            <option value="12" <?php echo $duration_filter == '12' ? 'selected' : ''; ?>>1 year</option>
                            <option value="24" <?php echo $duration_filter == '24' ? 'selected' : ''; ?>>2 years</option>
                        </select>
                    </div>
                </div>
                
                <div style="display: flex; gap: 1rem; align-items: end;">
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="projects.php" class="btn btn-outline">Clear All</a>
                    <div style="margin-left: auto; color: #666; font-size: 0.9rem;">
                        Found <?php echo count($projects); ?> projects
                    </div>
                </div>
            </form>
        </div>

        <!-- Projects Grid -->
        <div class="projects-grid">
            <?php foreach ($projects as $project): ?>
            <div class="project-card">
                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                    <h3 style="margin: 0; flex: 1;"><?php echo htmlspecialchars($project['title']); ?></h3>
                    <div style="text-align: right;">
                        <span class="salary" style="font-size: 1.2rem; font-weight: bold; display: block;">
                            KES <?php echo number_format($project['salary']); ?>
                        </span>
                        <span class="applications-badge" style="margin-top: 0.25rem;">
                            <?php echo $project['application_count']; ?> applications
                        </span>
                    </div>
                </div>
                
                <?php if (isset($_SESSION['user_id'])): ?>
<div style="margin-bottom: 1rem;">
    <?php if (isProjectBookmarked($_SESSION['user_id'], $project['id'])): ?>
        <form method="POST" style="display: inline;">
            <input type="hidden" name="remove_bookmark" value="1">
            <input type="hidden" name="project_id" value="<?php echo $project['id']; ?>">
            <button type="submit" class="btn btn-outline btn-sm">★ Remove Bookmark</button>
        </form>
    <?php else: ?>
        <form method="POST" style="display: inline;">
            <input type="hidden" name="add_bookmark" value="1">
            <input type="hidden" name="project_id" value="<?php echo $project['id']; ?>">
            <button type="submit" class="btn btn-outline btn-sm">☆ Add Bookmark</button>
        </form>
    <?php endif; ?>
</div>

<?php 
// Handle bookmark actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_bookmark'])) {
        if (addBookmark($_SESSION['user_id'], $_POST['project_id'])) {
            echo "<div class='success'>Project bookmarked!</div>";
        }
    }
    if (isset($_POST['remove_bookmark'])) {
        if (removeBookmark($_SESSION['user_id'], $_POST['project_id'])) {
            echo "<div class='success'>Bookmark removed!</div>";
        }
    }
}
?>
<?php endif; ?>
                
                <p style="margin-bottom: 1rem;"><?php echo substr(htmlspecialchars($project['description']), 0, 200); ?>...</p>
                
                <!-- Work Type and Location -->
                <div class="project-meta" style="margin-bottom: 1rem;">
                    <span class="work-type-badge" style="background: <?php 
                        echo $project['work_type'] == 'remote' ? '#28a745' : 
                              ($project['work_type'] == 'onsite' ? '#007bff' : '#6f42c1'); 
                    ?>;">
                        <?php 
                        $workTypeIcons = [
                            'remote' => ' Remote',
                            'onsite' => ' On-site', 
                            'hybrid' => ' Hybrid'
                        ];
                        echo $workTypeIcons[$project['work_type']];
                        ?>
                    </span>
                    <?php if ($project['work_type'] !== 'remote' && !empty($project['location'])): ?>
                        <span style="font-size: 0.9rem;">📍 <?php echo htmlspecialchars($project['location']); ?></span>
                    <?php endif; ?>
                </div>
                
                <!-- Qualifications Preview -->
                <?php if (!empty($project['qualifications'])): ?>
                <div class="project-highlights">
                    <strong>📋 Required Qualifications:</strong>
                    <div style="margin-top: 0.5rem;">
                        <?php 
                        // Extract key qualifications for preview
                        $qualifications = $project['qualifications'];
                        $preview_qualifications = array_slice(explode("\n", $qualifications), 0, 3);
                        foreach ($preview_qualifications as $qual): 
                            $qual = trim($qual);
                            if (!empty($qual)):
                        ?>
                            <span class="qualification-badge"><?php echo htmlspecialchars($qual); ?></span>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                        <?php if (count(explode("\n", $qualifications)) > 3): ?>
                            <span class="qualification-badge">+ more</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="project-meta">
                    <div>
                        <strong>Category:</strong> <?php echo htmlspecialchars($project['category_name']); ?>
                    </div>
                    <div>
                        <strong>Client:</strong> <?php echo htmlspecialchars($project['client_name']); ?>
                    </div>
                    <div>
                        <strong>Duration:</strong> <?php echo $project['contract_duration_months']; ?> months
                    </div>
                </div>
                
                <div class="project-meta">
                    <span class="deadline">
                        <strong>Due:</strong> <?php echo date('M d, Y', strtotime($project['deadline'])); ?>
                    </span>
                    <span style="color: #666; font-size: 0.9rem;">
                        Posted: <?php echo date('M d', strtotime($project['created_at'])); ?>
                    </span>
                </div>
                
                <a href="project-details.php?id=<?php echo $project['id']; ?>" class="btn btn-primary mt-1" style="width: 100%;">
                    View Project & Apply
                </a>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($projects)): ?>
            <div class="text-center" style="padding: 3rem; background: white; border-radius: 10px;">
                <h3>No projects found</h3>
                <p>Try adjusting your search criteria or browse <a href="categories.php">all categories</a></p>
                <div style="margin-top: 1.5rem;">
                    <a href="projects.php" class="btn btn-primary">View All Projects</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>