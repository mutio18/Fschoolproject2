<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>How It Works - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .step-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 2rem;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .step-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .step-number {
            background: #007bff;
            color: white;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
            flex-shrink: 0;
        }
        .step-content {
            flex: 1;
        }
        .role-section {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        .feature-card {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
            border-left: 4px solid #007bff;
        }
        .faq-item {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .cta-section {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 4rem 2rem;
            border-radius: 15px;
            text-align: center;
            margin-top: 3rem;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px;">
        <!-- Hero Section -->
        <div style="text-align: center; margin-bottom: 4rem;">
            <h1>How FreelanceHub Works</h1>
            <p style="font-size: 1.2rem; color: #666; max-width: 600px; margin: 0 auto;">
                Connect with talented freelancers or find amazing projects. Our platform makes it easy to collaborate and get work done.
            </p>
        </div>

        <!-- For Clients -->
        <div class="role-section">
            <h2 style="text-align: center; margin-bottom: 2rem; color: #007bff;">For Clients</h2>
            
            <div class="step-card">
                <div class="step-number">1</div>
                <div class="step-content">
                    <h3>Post Your Project</h3>
                    <p>Describe your project needs, set your budget, and define the timeline. Be specific to attract the right freelancers.</p>
                </div>
            </div>

            <div class="step-card">
                <div class="step-number">2</div>
                <div class="step-content">
                    <h3>Review Bids</h3>
                    <p>Freelancers will submit proposals with their quotes and delivery timelines. Review their profiles, ratings, and portfolios.</p>
                </div>
            </div>

            <div class="step-card">
                <div class="step-number">3</div>
                <div class="step-content">
                    <h3>Hire the Best Fit</h3>
                    <p>Choose the freelancer that matches your requirements and budget. Start a contract and communicate through our secure platform.</p>
                </div>
            </div>

            <div class="step-card">
                <div class="step-number">4</div>
                <div class="step-content">
                    <h3>Pay Securely</h3>
                    <p>Release payment only when you're satisfied with the work. Our escrow system protects both clients and freelancers.</p>
                </div>
            </div>
        </div>

        <!-- For Freelancers -->
        <div class="role-section">
            <h2 style="text-align: center; margin-bottom: 2rem; color: #28a745;">For Freelancers</h2>
            
            <div class="step-card">
                <div class="step-number">1</div>
                <div class="step-content">
                    <h3>Create Your Profile</h3>
                    <p>Showcase your skills, experience, and portfolio. A complete profile helps clients find and trust you.</p>
                </div>
            </div>

            <div class="step-card">
                <div class="step-number">2</div>
                <div class="step-content">
                    <h3>Find Projects</h3>
                    <p>Browse thousands of projects matching your skills. Use filters to find the perfect opportunities.</p>
                </div>
            </div>

            <div class="step-card">
                <div class="step-number">3</div>
                <div class="step-content">
                    <h3>Submit Proposals</h3>
                    <p>Write compelling proposals that stand out. Explain how you'll solve the client's problem and provide value.</p>
                </div>
            </div>

            <div class="step-card">
                <div class="step-number">4</div>
                <div class="step-content">
                    <h3>Get Paid</h3>
                    <p>Work on approved projects and get paid securely. Build your reputation with great reviews.</p>
                </div>
            </div>
        </div>

        <!-- Platform Features -->
        <div class="role-section">
            <h2 style="text-align: center; margin-bottom: 2rem;">Why Choose FreelanceHub?</h2>
            
            <div class="feature-grid">
                <div class="feature-card">
                    <h3>🔒 Secure Payments</h3>
                    <p>Escrow protection ensures you only pay for work you approve.</p>
                </div>
                <div class="feature-card">
                    <h3>💬 Real-time Chat</h3>
                    <p>Communicate instantly with clients or freelancers.</p>
                </div>
                <div class="feature-card">
                    <h3>⭐ Rating System</h3>
                    <p>Build your reputation with honest reviews and ratings.</p>
                </div>
                <div class="feature-card">
                    <h3>📱 Mobile Friendly</h3>
                    <p>Work from anywhere with our responsive platform.</p>
                </div>
                <div class="feature-card">
                    <h3>⚡ Quick Hiring</h3>
                    <p>Find and hire talent in minutes, not days.</p>
                </div>
                <div class="feature-card">
                    <h3>🌍 Global Talent</h3>
                    <p>Access freelancers from around the world.</p>
                </div>
            </div>
        </div>

        <!-- FAQ Section -->
        <div class="role-section">
            <h2 style="text-align: center; margin-bottom: 2rem;">Frequently Asked Questions</h2>
            
            <div class="faq-item">
                <h3>How do I get started as a client?</h3>
                <p>Simply register as a client, post your first project, and start receiving bids from qualified freelancers within hours.</p>
            </div>

            <div class="faq-item">
                <h3>What if I'm not happy with the work?</h3>
                <p>We offer dispute resolution and our escrow system ensures you don't pay until you're completely satisfied with the delivered work.</p>
            </div>

            <div class="faq-item">
                <h3>How do freelancers get paid?</h3>
                <p>Freelancers receive payment once the client approves the work. We support multiple payment methods including bank transfer, PayPal, and more.</p>
            </div>

            <div class="faq-item">
                <h3>Is there a fee for using the platform?</h3>
                <p>We charge a small service fee on completed projects. This helps us maintain and improve the platform for everyone.</p>
            </div>

            <div class="faq-item">
                <h3>Can I hire multiple freelancers for one project?</h3>
                <p>Yes! You can create teams of freelancers with different skills to work on various aspects of your project.</p>
            </div>
        </div>

        <!-- CTA Section -->
        <div class="cta-section">
            <h2 style="margin-bottom: 1rem;">Ready to Get Started?</h2>
            <p style="font-size: 1.1rem; margin-bottom: 2rem; opacity: 0.9;">
                Join thousands of clients and freelancers already using FreelanceHub
            </p>
            <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="register.php?user_type=client" class="btn" style="background: white; color: #007bff; padding: 0.75rem 2rem;">
                        Hire Freelancers
                    </a>
                    <a href="register.php?user_type=freelancer" class="btn btn-outline" style="border-color: white; color: white; padding: 0.75rem 2rem;">
                        Find Work
                    </a>
                <?php else: ?>
                    <?php if ($_SESSION['user_type'] === 'client'): ?>
                        <a href="post-project.php" class="btn" style="background: white; color: #007bff; padding: 0.75rem 2rem;">
                            Post a Project
                        </a>
                    <?php else: ?>
                        <a href="projects.php" class="btn" style="background: white; color: #007bff; padding: 0.75rem 2rem;">
                            Browse Projects
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Stats Section -->
        <div style="text-align: center; margin-top: 4rem; padding: 2rem; background: #f8f9fa; border-radius: 15px;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 2rem;">
                <div>
                    <div style="font-size: 2rem; font-weight: bold; color: #007bff;">10,000+</div>
                    <div>Freelancers</div>
                </div>
                <div>
                    <div style="font-size: 2rem; font-weight: bold; color: #007bff;">5,000+</div>
                    <div>Projects Completed</div>
                </div>
                <div>
                    <div style="font-size: 2rem; font-weight: bold; color: #007bff;">$2M+</div>
                    <div>Paid to Freelancers</div>
                </div>
                <div>
                    <div style="font-size: 2rem; font-weight: bold; color: #007bff;">98%</div>
                    <div>Client Satisfaction</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>