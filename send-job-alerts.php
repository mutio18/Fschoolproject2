<?php
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

file_put_contents(__DIR__ . '/mail_debug.log', "SCRIPT STARTED: " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);

require_once 'config.php';

class JobAlertSender
{
    private $conn;
    private $mail;

    public function __construct()
    {
        $db = new Database();
        $this->conn = $db->getConnection();
        $this->createAlertLogsTable();
        $this->initializeMailer();
    }

    private function initializeMailer()
    {
        $this->mail = new PHPMailer(true);
        
        try {
            // Server settings for Gmail SMTP
            $this->mail->isSMTP();
            $this->mail->Host = 'smtp.gmail.com';
            $this->mail->SMTPAuth = true;
            
            // CHANGE THESE TO YOUR GMAIL CREDENTIALS
            $this->mail->Username = 'fmutunga533@gmail.com'; // Your Gmail address
            $this->mail->Password = 'yetlaceapxindbul';    // Gmail App Password (16 characters)
            
            $this->mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $this->mail->Port = 587;
            
            // From email address
            $this->mail->setFrom('noreply@freelancehub.com', 'FreelanceHub');
            
            file_put_contents(__DIR__ . '/mail_debug.log', "Mailer initialized\n", FILE_APPEND);
            
        } catch (Exception $e) {
            file_put_contents(__DIR__ . '/mail_debug.log', "Mailer Error: " . $e->getMessage() . "\n", FILE_APPEND);
        }
    }

    private function createAlertLogsTable()
    {
        $sql = "
        CREATE TABLE IF NOT EXISTS alert_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            subscription_id INT NOT NULL,
            projects_count INT NOT NULL,
            sent_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )";
        $this->conn->query($sql);
    }

    public function sendAlerts($frequency)
    {
        $intervals = [
            'instant' => '30 DAY',
            'daily'   => '30 DAY',
            'weekly'  => '30 DAY'
        ];

        if (!isset($intervals[$frequency])) {
            return;
        }

        $subscriptions = $this->getSubscriptions($frequency);
        
        file_put_contents(__DIR__ . '/mail_debug.log', "Processing $frequency alerts. Found " . count($subscriptions) . " subscriptions\n", FILE_APPEND);

        foreach ($subscriptions as $sub) {
            $projects = $this->getMatchingProjects($sub, $intervals[$frequency]);

            if (!empty($projects)) {
                $sent = $this->sendEmail($sub, $projects);

                if ($sent) {
                    $this->logAlert($sub['id'], count($projects));
                    file_put_contents(__DIR__ . '/mail_debug.log', "Alert sent to {$sub['email']} with " . count($projects) . " projects\n", FILE_APPEND);
                } else {
                    file_put_contents(__DIR__ . '/mail_debug.log', "Failed to send alert to {$sub['email']}\n", FILE_APPEND);
                }
            } else {
                file_put_contents(__DIR__ . '/mail_debug.log', "NO PROJECTS for {$sub['email']} | " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
            }
        }
    }

    private function getSubscriptions($frequency)
    {
        $sql = "
        SELECT js.*, u.email, u.username, c.name AS category_name
        FROM job_alert_subscriptions js
        JOIN users u ON js.user_id = u.id
        JOIN categories c ON js.category_id = c.id
        WHERE js.is_active = 1
          AND js.frequency = ?
          AND u.job_alerts = 1
          AND u.email_notifications = 1
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $frequency);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    private function getMatchingProjects($sub, $interval)
    {
        $sql = "
        SELECT * FROM projects
        WHERE category_id = ?
          AND status = 'open'
          AND created_at >= DATE_SUB(NOW(), INTERVAL $interval)
        ";

        $params = [$sub['category_id']];
        $types = "i";

        if (!empty($sub['keywords'])) {
            $keywords = explode(',', $sub['keywords']);
            $sql .= " AND (";
            foreach ($keywords as $i => $kw) {
                $sql .= ($i ? " OR " : "") . "(title LIKE ? OR description LIKE ?)";
                $params[] = '%' . trim($kw) . '%';
                $params[] = '%' . trim($kw) . '%';
                $types .= "ss";
            }
            $sql .= ")";
        }

        if ($sub['min_salary']) {
            $sql .= " AND salary >= ?";
            $params[] = $sub['min_salary'];
            $types .= "d";
        }

        if ($sub['max_salary']) {
            $sql .= " AND salary <= ?";
            $params[] = $sub['max_salary'];
            $types .= "d";
        }

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            file_put_contents(__DIR__ . '/mail_debug.log', "SQL ERROR: " . $this->conn->error . "\n", FILE_APPEND);
            return [];
        }
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    private function sendEmail($sub, $projects)
    {
        try {
            // Clear all recipients for this email
            $this->mail->clearAddresses();
            $this->mail->clearCCs();
            $this->mail->clearBCCs();
            
            // Set recipient
            $this->mail->addAddress($sub['email'], $sub['username']);
            
            // Subject
            $this->mail->Subject = "🎯 New Job Alerts - " . count($projects) . " Projects Match Your Criteria";
            
            // HTML Body
            $htmlBody = '
            <!DOCTYPE html>
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px 20px; text-align: center; border-radius: 10px 10px 0 0; }
                    .content { padding: 30px; background-color: #f9f9f9; border: 1px solid #ddd; border-top: none; }
                    .project-card { background: white; border-radius: 5px; padding: 15px; margin: 15px 0; border-left: 4px solid #667eea; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
                    .salary { color: #28a745; font-weight: bold; }
                    .btn { display: inline-block; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                    .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; border-top: 1px solid #eee; margin-top: 30px; }
                </style>
            </head>
            <body>
                <div class="container">
                    <div class="header">
                        <h1 style="margin:0;">🎯 New Job Alerts</h1>
                        <p>FreelanceHub - Find Your Next Opportunity</p>
                    </div>
                    <div class="content">
                        <h2>Hello ' . htmlspecialchars($sub['username']) . ',</h2>
                        
                        <p>We found <strong>' . count($projects) . ' new projects</strong> that match your job alert criteria in <strong>' . htmlspecialchars($sub['category_name']) . '</strong> category:</p>';
            
            foreach ($projects as $p) {
                $htmlBody .= '
                <div class="project-card">
                    <h3 style="margin-top:0;">' . htmlspecialchars($p['title']) . '</h3>
                    <p><strong>Salary:</strong> <span class="salary">KES ' . number_format($p['salary']) . '</span></p>
                    <p>' . substr(htmlspecialchars($p['description']), 0, 150) . '...</p>
                    <a href="http://localhost/Fschoolproject2/project-details.php?id=' . $p['id'] . '" style="color: #667eea; text-decoration: none; font-weight: bold;">View Project →</a>
                </div>';
            }
            
            $htmlBody .= '
                        <div style="text-align:center; margin:30px 0;">
                            <a href="http://localhost/Fschoolproject2/projects.php" class="btn">Browse All Projects</a>
                        </div>
                        
                        <p><strong>Alert Settings:</strong><br>
                        Category: ' . htmlspecialchars($sub['category_name']) . '<br>';
            
            if (!empty($sub['keywords'])) {
                $htmlBody .= 'Keywords: ' . htmlspecialchars($sub['keywords']) . '<br>';
            }
            if ($sub['min_salary']) {
                $htmlBody .= 'Min Salary: KES ' . number_format($sub['min_salary']) . '<br>';
            }
            if ($sub['max_salary']) {
                $htmlBody .= 'Max Salary: KES ' . number_format($sub['max_salary']) . '<br>';
            }
            
            $htmlBody .= 'Frequency: ' . ucfirst($sub['frequency']) . '</p>
                        
                        <p>To update your job alert settings, visit your <a href="http://localhost/Fschoolproject2/profile.php#alerts">profile page</a>.</p>
                    </div>
                    <div class="footer">
                        <p>This is an automated email. Please do not reply to this message.</p>
                        <p>To unsubscribe from job alerts, update your preferences in your account settings.</p>
                        <p>&copy; ' . date('Y') . ' FreelanceHub. All rights reserved.</p>
                    </div>
                </div>
            </body>
            </html>';
            
            $this->mail->isHTML(true);
            $this->mail->Body = $htmlBody;
            
            // Plain text alternative
            $plainText = "New Job Alerts on FreelanceHub\n\n";
            $plainText .= "Hello " . $sub['username'] . ",\n\n";
            $plainText .= "We found " . count($projects) . " new projects matching your alert in " . $sub['category_name'] . " category:\n\n";
            
            foreach ($projects as $p) {
                $plainText .= "- " . $p['title'] . " (KES " . number_format($p['salary']) . ")\n";
            }
            
            $plainText .= "\nVisit: http://localhost/Fschoolproject2/projects.php\n\n";
            $plainText .= "To update your alert settings, visit your profile.\n\n";
            $plainText .= "Best regards,\nFreelanceHub Team";
            
            $this->mail->AltBody = $plainText;
            
            // Send email
            $this->mail->send();
            return true;
            
        } catch (Exception $e) {
            file_put_contents(__DIR__ . '/mail_debug.log', "PHPMailer Error for {$sub['email']}: " . $this->mail->ErrorInfo . "\n", FILE_APPEND);
            return false;
        }
    }

    private function logAlert($subscription_id, $count)
    {
        $stmt = $this->conn->prepare("
            INSERT INTO alert_logs (subscription_id, projects_count)
            VALUES (?, ?)
        ");
        $stmt->bind_param("ii", $subscription_id, $count);
        $stmt->execute();
    }
}

/* ================= RUN ================= */

$sender = new JobAlertSender();
file_put_contents(__DIR__ . '/mail_debug.log', "Starting job alerts...\n", FILE_APPEND);

$sender->sendAlerts('instant');
$sender->sendAlerts('daily');
$sender->sendAlerts('weekly');

file_put_contents(__DIR__ . '/mail_debug.log', "Job alerts completed at " . date('Y-m-d H:i:s') . "\n\n", FILE_APPEND);

echo "Job alerts processed. Check mail_debug.log for details.";