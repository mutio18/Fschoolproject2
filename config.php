<?php
// config.php
session_start();

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'freelancing_platform');

class Database {
    private $connection;
    
    public function __construct() {
        $this->connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($this->connection->connect_error) {
            die("Connection failed: " . $this->connection->connect_error);
        }
    }
    
    public function getConnection() {
        return $this->connection;
    }
}

// Add these helper functions:

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

function requireClient() {
    requireLogin();
    if ($_SESSION['user_type'] !== 'client') {
        header("Location: dashboard.php");
        exit();
    }
}

function requireFreelancer() {
    requireLogin();
    if ($_SESSION['user_type'] !== 'freelancer') {
        header("Location: dashboard.php");
        exit();
    }
}
function calculateQualificationMatch($projectQualifications, $freelancerBid) {
    $matchScore = 50; // Base score
    
    // Simple matching logic - you can make this more sophisticated
    if (!empty($projectQualifications)) {
        $qualifications = strtolower($projectQualifications);
        $freelancerSkills = strtolower($freelancerBid['skills'] ?? '');
        
        // Check for common keywords
        $keywords = ['php', 'javascript', 'python', 'design', 'seo', 'wordpress', 'react'];
        foreach ($keywords as $keyword) {
            if (strpos($qualifications, $keyword) !== false && 
                strpos($freelancerSkills, $keyword) !== false) {
                $matchScore += 10;
            }
        }
        
        // Experience matching
        if (strpos($qualifications, 'experience') !== false && !empty($freelancerBid['experience'])) {
            $matchScore += 15;
        }
        
        // Education matching
        if (strpos($qualifications, 'degree') !== false && !empty($freelancerBid['education'])) {
            $matchScore += 10;
        }
    }
    
    return min($matchScore, 100); // Cap at 100%
}
?>