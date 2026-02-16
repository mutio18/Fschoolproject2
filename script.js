// script.js

// Form validation and interactive features
document.addEventListener('DOMContentLoaded', function() {
    // Password strength indicator
    const passwordInput = document.getElementById('password');
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            const strengthIndicator = document.getElementById('password-strength');
            if (strengthIndicator) {
                const strength = calculatePasswordStrength(this.value);
                strengthIndicator.textContent = `Strength: ${strength}`;
                strengthIndicator.className = `password-strength ${strength.toLowerCase()}`;
            }
        });
    }

    // Project filter functionality
    const filterButtons = document.querySelectorAll('.filter-btn');
    filterButtons.forEach(button => {
        button.addEventListener('click', function() {
            const filter = this.getAttribute('data-filter');
            filterProjects(filter);
        });
    });

    // Bid amount calculator
    const bidCalculator = document.getElementById('bid-calculator');
    if (bidCalculator) {
        const hourlyRate = document.getElementById('hourly-rate');
        const estimatedHours = document.getElementById('estimated-hours');
        const totalAmount = document.getElementById('total-amount');

        function calculateTotal() {
            if (hourlyRate && estimatedHours && totalAmount) {
                const rate = parseFloat(hourlyRate.value) || 0;
                const hours = parseFloat(estimatedHours.value) || 0;
                totalAmount.value = (rate * hours).toFixed(2);
            }
        }

        hourlyRate?.addEventListener('input', calculateTotal);
        estimatedHours?.addEventListener('input', calculateTotal);
    }

    // Real-time notifications
    initializeNotifications();
});

function calculatePasswordStrength(password) {
    let strength = 0;
    
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
    if (password.match(/\d/)) strength++;
    if (password.match(/[^a-zA-Z\d]/)) strength++;
    
    switch (strength) {
        case 0:
        case 1:
            return 'Weak';
        case 2:
        case 3:
            return 'Medium';
        case 4:
            return 'Strong';
        default:
            return 'Weak';
    }
}

function filterProjects(filter) {
    const projects = document.querySelectorAll('.project-card');
    projects.forEach(project => {
        if (filter === 'all' || project.getAttribute('data-category') === filter) {
            project.style.display = 'block';
        } else {
            project.style.display = 'none';
        }
    });
}

function initializeNotifications() {
    // Check for new notifications every 30 seconds
    setInterval(() => {
        if (document.hidden) return; // Don't check if tab is not active
        
        fetch('check_notifications.php')
            .then(response => response.json())
            .then(data => {
                if (data.count > 0) {
                    showNotification(`You have ${data.count} new notifications`);
                }
            })
            .catch(error => console.error('Error checking notifications:', error));
    }, 30000);
}

function showNotification(message) {
    // Create notification element
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: #007bff;
        color: white;
        padding: 1rem;
        border-radius: 5px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        z-index: 10000;
        cursor: pointer;
    `;
    notification.textContent = message;
    
    notification.addEventListener('click', () => {
        notification.remove();
    });
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}

// AJAX functions for dynamic content loading
async function submitBid(projectId, formData) {
    try {
        const response = await fetch(`submit_bid.php?project_id=${projectId}`, {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Bid submitted successfully!');
            return true;
        } else {
            showNotification('Error: ' + result.message);
            return false;
        }
    } catch (error) {
        console.error('Error submitting bid:', error);
        showNotification('Error submitting bid. Please try again.');
        return false;
    }
}

// Search functionality
function searchProjects(query) {
    const projects = document.querySelectorAll('.project-card');
    projects.forEach(project => {
        const title = project.querySelector('h3').textContent.toLowerCase();
        const description = project.querySelector('p').textContent.toLowerCase();
        
        if (title.includes(query.toLowerCase()) || description.includes(query.toLowerCase())) {
            project.style.display = 'block';
        } else {
            project.style.display = 'none';
        }
    });
}

// Initialize search
const searchInput = document.getElementById('project-search');
if (searchInput) {
    searchInput.addEventListener('input', function() {
        searchProjects(this.value);
    });
}
//location records
document.getElementById('work_type').addEventListener('change', function() {
    const locationField = document.getElementById('location-field');
    if (this.value === 'onsite' || this.value === 'hybrid') {
        locationField.style.display = 'block';
        document.getElementById('location').required = true;
    } else {
        locationField.style.display = 'none';
        document.getElementById('location').required = false;
    }
});

// Trigger on page load
document.getElementById('work_type').dispatchEvent(new Event('change'));
