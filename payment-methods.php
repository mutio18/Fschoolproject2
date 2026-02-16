<?php
require_once 'config.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

$success = '';
$error = '';

// Handle adding payment method
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_payment_method'])) {
    $payment_type = $_POST['payment_type'];
    
    if ($payment_type === 'card') {
        // Credit/Debit Card
        $card_number = str_replace(' ', '', $_POST['card_number']);
        $expiry_month = $_POST['expiry_month'];
        $expiry_year = $_POST['expiry_year'];
        $cvv = $_POST['cvv'];
        $card_holder = trim($_POST['card_holder']);
        
        if (empty($card_number) || empty($card_holder) || empty($cvv)) {
            $error = 'All card fields are required.';
        } elseif (strlen($card_number) !== 16 || !is_numeric($card_number)) {
            $error = 'Please enter a valid 16-digit card number.';
        } else {
            $last_four = substr($card_number, -4);
            $expiry_date = $expiry_month . '/' . $expiry_year;
            
            $stmt = $conn->prepare("INSERT INTO payment_methods (user_id, payment_type, card_last_four, card_holder, expiry_date, is_default) VALUES (?, 'card', ?, ?, ?, ?)");
            $is_default = 1; // Make first card default
            
            if ($stmt->bind_param("issii", $user_id, $last_four, $card_holder, $expiry_date, $is_default) && $stmt->execute()) {
                $success = 'Card added successfully!';
            } else {
                $error = 'Failed to add card. Please try again.';
            }
        }
        
    } elseif ($payment_type === 'mpesa') {
        // M-Pesa
        $phone_number = trim($_POST['mpesa_phone']);
        $account_name = trim($_POST['mpesa_account_name']);
        
        if (empty($phone_number) || empty($account_name)) {
            $error = 'Phone number and account name are required for M-Pesa.';
        } else {
            // Format phone number - FIXED: More flexible validation
            $formatted_phone = formatPhoneNumber($phone_number);
            
            // Validate the formatted phone
            if (!validateMpesaPhone($formatted_phone)) {
                $error = 'Please enter a valid Kenyan phone number (e.g., 0712345678 or +254712345678)';
            } else {
                $stmt = $conn->prepare("INSERT INTO payment_methods (user_id, payment_type, mpesa_phone, account_name, is_default) VALUES (?, 'mpesa', ?, ?, ?)");
                $is_default = 1;
                
                if ($stmt->bind_param("issi", $user_id, $formatted_phone, $account_name, $is_default) && $stmt->execute()) {
                    $success = 'M-Pesa number added successfully!';
                } else {
                    $error = 'Failed to add M-Pesa number. Please try again.';
                }
            }
        }
        
    } elseif ($payment_type === 'paypal') {
        // PayPal
        $paypal_email = trim($_POST['paypal_email']);
        
        if (empty($paypal_email) || !filter_var($paypal_email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid PayPal email address.';
        } else {
            $stmt = $conn->prepare("INSERT INTO payment_methods (user_id, payment_type, paypal_email, is_default) VALUES (?, 'paypal', ?, ?)");
            $is_default = 1;
            
            if ($stmt->bind_param("issi", $user_id, $paypal_email, $is_default) && $stmt->execute()) {
                $success = 'PayPal account added successfully!';
            } else {
                $error = 'Failed to add PayPal account. Please try again.';
            }
        }
    }
}

// Handle setting default payment method
if (isset($_GET['set_default'])) {
    $payment_method_id = intval($_GET['set_default']);
    
    // Remove current default
    $conn->query("UPDATE payment_methods SET is_default = 0 WHERE user_id = $user_id");
    
    // Set new default
    $stmt = $conn->prepare("UPDATE payment_methods SET is_default = 1 WHERE id = ? AND user_id = ?");
    if ($stmt->bind_param("ii", $payment_method_id, $user_id) && $stmt->execute()) {
        $success = 'Default payment method updated!';
    }
}

// Handle deleting payment method
if (isset($_GET['delete'])) {
    $payment_method_id = intval($_GET['delete']);
    
    $stmt = $conn->prepare("DELETE FROM payment_methods WHERE id = ? AND user_id = ?");
    if ($stmt->bind_param("ii", $payment_method_id, $user_id) && $stmt->execute()) {
        $success = 'Payment method removed successfully!';
    }
}

// Get user's payment methods
$payment_methods = [];
$stmt = $conn->prepare("SELECT * FROM payment_methods WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $payment_methods[] = $row;
}

// Helper function to format phone number - FIXED VERSION
function formatPhoneNumber($phone) {
    // Remove all non-numeric characters except +
    $phone = preg_replace('/[^0-9\+]/', '', $phone);
    
    // If it starts with +, keep it, otherwise process
    if (strpos($phone, '+') === 0) {
        $phone = str_replace('+', '', $phone);
        if (strlen($phone) === 12 && substr($phone, 0, 3) === '254') {
            return '+' . $phone; // Already in +254 format
        }
    }
    
    // Handle various formats
    if (strlen($phone) === 9 && $phone[0] === '7') {
        // 712345678 -> 254712345678
        $phone = '254' . $phone;
    } elseif (strlen($phone) === 10 && $phone[0] === '0') {
        // 0712345678 -> 254712345678
        $phone = '254' . substr($phone, 1);
    } elseif (strlen($phone) === 12 && substr($phone, 0, 3) === '254') {
        // Already in 254 format
        $phone = $phone;
    } else {
        return $phone; // Return as-is if no match
    }
    
    return '+'.$phone; // Add + prefix
}

// NEW: Helper function to validate M-Pesa phone
function validateMpesaPhone($phone) {
    // Remove + sign for validation
    $phone = str_replace('+', '', $phone);
    
    // Check if it's exactly 12 digits starting with 254
    if (strlen($phone) === 12 && substr($phone, 0, 3) === '254') {
        // Check if the next digit is 7 (Kenyan mobile numbers start with 7 after 254)
        $fourth_digit = $phone[3];
        return in_array($fourth_digit, ['7', '1']);
    }
    
    return false;
}

// Helper function to display phone number - FIXED VERSION
function displayPhoneNumber($phone) {
    if (strpos($phone, '+254') === 0 && strlen($phone) === 13) {
        // +254712345678 -> 0712 345 678
        $phone = str_replace('+254', '0', $phone);
        return substr($phone, 0, 4) . ' ' . substr($phone, 4, 3) . ' ' . substr($phone, 7, 3);
    } elseif (strlen($phone) === 12 && substr($phone, 0, 3) === '254') {
        // 254712345678 -> 0712 345 678
        $phone = '0' . substr($phone, 3);
        return substr($phone, 0, 4) . ' ' . substr($phone, 4, 3) . ' ' . substr($phone, 7, 3);
    }
    return $phone;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Methods - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .payment-method {
            background: white;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-radius: 10px;
            border: 2px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .payment-method.default {
            border-color: #007bff;
            background: #f8f9ff;
        }
        .payment-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .payment-icon {
            font-size: 2rem;
            color: #666;
        }
        .payment-type-badge {
            background: #e9ecef;
            color: #495057;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            margin-right: 0.5rem;
        }
        .default-badge {
            background: #007bff;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            margin-left: 1rem;
        }
        .payment-type-tabs {
            display: flex;
            border-bottom: 2px solid #dee2e6;
            margin-bottom: 2rem;
            gap: 0;
        }
        .payment-tab {
            padding: 1rem 2rem;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            font-weight: 500;
            color: #6c757d;
            transition: all 0.3s;
        }
        .payment-tab.active {
            color: #007bff;
            border-bottom-color: #007bff;
            background: #f8f9ff;
        }
        .payment-form {
            display: none;
        }
        .payment-form.active {
            display: block;
        }
        .payment-actions {
            display: flex;
            gap: 0.5rem;
        }
        .card-brand {
            font-size: 0.9rem;
            color: #666;
            margin-left: 0.5rem;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
        }
        .phone-examples {
            font-size: 0.85rem;
            color: #666;
            margin-top: 0.25rem;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px; max-width: 1200px; margin: 0 auto;">
        <h1 style="margin-bottom: 2rem;">Payment Methods</h1>

        <?php if ($success): ?>
            <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 5px; margin-bottom: 2rem;">
                ✅ <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 5px; margin-bottom: 2rem;">
                ❌ <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="payment-layout" style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
            <!-- Payment Methods List -->
            <div>
                <h2 style="margin-bottom: 1.5rem;">Your Payment Methods</h2>

                <?php if (empty($payment_methods)): ?>
                    <div style="background: white; padding: 3rem; text-align: center; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                        <div style="font-size: 3rem; color: #dee2e6; margin-bottom: 1rem;">💳</div>
                        <h3 style="color: #6c757d;">No payment methods yet</h3>
                        <p style="color: #868e96;">Add a payment method to receive payments or pay for services.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($payment_methods as $method): ?>
                    <div class="payment-method <?php echo $method['is_default'] ? 'default' : ''; ?>">
                        <div class="payment-info">
                            <div class="payment-icon">
                                <?php 
                                $icons = [
                                    'card' => '💳',
                                    'mpesa' => '📱',
                                    'paypal' => '🅿️'
                                ];
                                echo $icons[$method['payment_type']] ?? '💰';
                                ?>
                            </div>
                            <div>
                                <h4 style="margin: 0;">
                                    <span class="payment-type-badge">
                                        <?php echo strtoupper($method['payment_type']); ?>
                                    </span>
                                    <?php if ($method['payment_type'] === 'card'): ?>
                                        **** **** **** <?php echo $method['card_last_four']; ?>
                                        <span class="card-brand">
                                            <?php 
                                            $first_digit = substr($method['card_last_four'], 0, 1);
                                            echo $first_digit == '4' ? 'VISA' : ($first_digit == '5' ? 'MasterCard' : 'Card');
                                            ?>
                                        </span>
                                    <?php elseif ($method['payment_type'] === 'mpesa'): ?>
                                        <?php echo displayPhoneNumber($method['mpesa_phone']); ?>
                                    <?php elseif ($method['payment_type'] === 'paypal'): ?>
                                        <?php echo htmlspecialchars($method['paypal_email']); ?>
                                    <?php endif; ?>
                                </h4>
                                <p style="margin: 0.25rem 0; color: #666;">
                                    <?php if ($method['payment_type'] === 'card'): ?>
                                        <?php echo htmlspecialchars($method['card_holder']); ?> • 
                                        Expires <?php echo $method['expiry_date']; ?>
                                    <?php elseif ($method['payment_type'] === 'mpesa'): ?>
                                        <?php echo htmlspecialchars($method['account_name']); ?>
                                    <?php elseif ($method['payment_type'] === 'paypal'): ?>
                                        PayPal Account
                                    <?php endif; ?>
                                </p>
                                <p style="margin: 0.25rem 0; font-size: 0.85rem; color: #888;">
                                    Added: <?php echo date('M d, Y', strtotime($method['created_at'])); ?>
                                </p>
                            </div>
                            <?php if ($method['is_default']): ?>
                                <span class="default-badge">Default</span>
                            <?php endif; ?>
                        </div>
                        <div class="payment-actions">
                            <?php if (!$method['is_default']): ?>
                                <a href="payment-methods.php?set_default=<?php echo $method['id']; ?>" 
                                   class="btn btn-outline btn-sm">Set Default</a>
                            <?php endif; ?>
                            <a href="payment-methods.php?delete=<?php echo $method['id']; ?>" 
                               class="btn btn-outline btn-sm" 
                               onclick="return confirm('Are you sure you want to remove this payment method?')"
                               style="color: #dc3545; border-color: #dc3545;">Remove</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Add Payment Method Form -->
            <div>
                <div class="form-container" style="margin: 0; background: white; padding: 2rem; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <h2 style="margin-bottom: 1.5rem;">Add Payment Method</h2>
                    
                    <!-- Payment Type Tabs -->
                    <div class="payment-type-tabs">
                        <button type="button" class="payment-tab active" data-type="card">💳 Card</button>
                        <button type="button" class="payment-tab" data-type="mpesa">📱 M-Pesa</button>
                        <button type="button" class="payment-tab" data-type="paypal">🅿️ PayPal</button>
                    </div>
                    
                    <!-- Card Form -->
                    <form method="POST" action="" class="payment-form active" id="cardForm">
                        <input type="hidden" name="add_payment_method" value="1">
                        <input type="hidden" name="payment_type" value="card">
                        
                        <div class="form-group">
                            <label for="card_holder">Card Holder Name *</label>
                            <input type="text" id="card_holder" name="card_holder" 
                                   placeholder="John Doe" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="card_number">Card Number *</label>
                            <input type="text" id="card_number" name="card_number" 
                                   placeholder="1234 5678 9012 3456" maxlength="19" required>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                            <div class="form-group">
                                <label for="expiry_month">Expiry Month *</label>
                                <select id="expiry_month" name="expiry_month" required>
                                    <option value="">MM</option>
                                    <?php for ($i = 1; $i <= 12; $i++): ?>
                                        <option value="<?php echo sprintf('%02d', $i); ?>">
                                            <?php echo sprintf('%02d', $i); ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="expiry_year">Expiry Year *</label>
                                <select id="expiry_year" name="expiry_year" required>
                                    <option value="">YYYY</option>
                                    <?php for ($i = date('Y'); $i <= date('Y') + 10; $i++): ?>
                                        <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="cvv">CVV *</label>
                                <input type="text" id="cvv" name="cvv" placeholder="123" maxlength="4" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.9rem; font-size: 1rem; margin-top: 1rem;">
                            Add Card
                        </button>
                    </form>
                    
                    <!-- M-Pesa Form -->
                    <form method="POST" action="" class="payment-form" id="mpesaForm">
                        <input type="hidden" name="add_payment_method" value="1">
                        <input type="hidden" name="payment_type" value="mpesa">
                        
                        <div class="form-group">
                            <label for="mpesa_account_name">Account Name *</label>
                            <input type="text" id="mpesa_account_name" name="mpesa_account_name" 
                                   placeholder="Your full name as registered with M-Pesa" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="mpesa_phone">Phone Number *</label>
                            <input type="text" id="mpesa_phone" name="mpesa_phone" 
                                   placeholder="0712 345 678" required>
                            <div class="phone-examples">
                                Acceptable formats: 0712345678, +254712345678, 254712345678
                            </div>
                        </div>
                        
                        <div style="background: #e7f3ff; padding: 1rem; border-radius: 5px; margin: 1rem 0; border-left: 4px solid #007bff;">
                            <p style="margin: 0; font-size: 0.9rem; color: #0066cc;">
                                <strong>📱 Note:</strong> This should be your M-Pesa registered phone number. 
                                We'll format it to international format (+254...) automatically.
                            </p>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.9rem; font-size: 1rem; background: #ff9900; border-color: #ff9900; margin-top: 1rem;">
                            Add M-Pesa
                        </button>
                    </form>
                    
                    <!-- PayPal Form -->
                    <form method="POST" action="" class="payment-form" id="paypalForm">
                        <input type="hidden" name="add_payment_method" value="1">
                        <input type="hidden" name="payment_type" value="paypal">
                        
                        <div class="form-group">
                            <label for="paypal_email">PayPal Email Address *</label>
                            <input type="email" id="paypal_email" name="paypal_email" 
                                   placeholder="your-email@example.com" required>
                        </div>
                        
                        <div style="background: #e7f3ff; padding: 1rem; border-radius: 5px; margin: 1rem 0; border-left: 4px solid #003087;">
                            <p style="margin: 0; font-size: 0.9rem; color: #0066cc;">
                                <strong>🅿️ Note:</strong> Make sure this email is associated with an active PayPal account.
                            </p>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.9rem; font-size: 1rem; background: #003087; border-color: #003087; margin-top: 1rem;">
                            Add PayPal
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Payment type tabs
        document.querySelectorAll('.payment-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                const type = this.dataset.type;
                
                // Update tabs
                document.querySelectorAll('.payment-tab').forEach(t => {
                    t.classList.remove('active');
                });
                this.classList.add('active');
                
                // Update forms
                document.querySelectorAll('.payment-form').forEach(form => {
                    form.classList.remove('active');
                });
                document.getElementById(type + 'Form').classList.add('active');
            });
        });
        
        // Format card number with spaces
        document.getElementById('card_number')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            let matches = value.match(/\d{4,16}/g);
            let match = matches ? matches[0] : '';
            let parts = [];
            
            for (let i = 0; i < match.length; i += 4) {
                parts.push(match.substring(i, i + 4));
            }
            
            if (parts.length) {
                e.target.value = parts.join(' ');
            }
        });
        
        // Format M-Pesa phone number with spaces for display
        document.getElementById('mpesa_phone')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9+]/gi, '');
            
            // Don't auto-add country code - let backend handle it
            // Just format with spaces for readability
            
            if (value.startsWith('+254') && value.length >= 10) {
                // Format: +254 712 345 678
                let clean = value.replace('+254', '');
                if (clean.length > 0) {
                    e.target.value = '+254 ' + formatWithSpaces(clean, [3, 3, 3]);
                }
            } else if (value.startsWith('254') && value.length >= 9) {
                // Format: 254 712 345 678
                let clean = value.replace('254', '');
                if (clean.length > 0) {
                    e.target.value = '254 ' + formatWithSpaces(clean, [3, 3, 3]);
                }
            } else if (value.startsWith('0') && value.length >= 4) {
                // Format: 0712 345 678
                let clean = value.substring(1);
                if (clean.length > 0) {
                    e.target.value = '0' + formatWithSpaces(clean, [3, 3, 3]);
                }
            } else if (value.length > 0 && !value.includes('+') && !value.startsWith('0')) {
                // If user types just numbers, assume it's local format
                if (value.length >= 4) {
                    e.target.value = formatWithSpaces(value, [3, 3, 3]);
                }
            }
        });
        
        function formatWithSpaces(str, pattern) {
            let result = '';
            let index = 0;
            for (let segment of pattern) {
                if (index >= str.length) break;
                result += str.substr(index, segment) + ' ';
                index += segment;
            }
            return result.trim();
        }
        
        // CVV input - only numbers
        document.getElementById('cvv')?.addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/[^0-9]/g, '');
        });
        
        // Initialize with current tab active
        document.addEventListener('DOMContentLoaded', function() {
            const activeTab = document.querySelector('.payment-tab.active');
            if (activeTab) {
                const type = activeTab.dataset.type;
                document.getElementById(type + 'Form')?.classList.add('active');
            }
        });
    </script>
</body>
</html>