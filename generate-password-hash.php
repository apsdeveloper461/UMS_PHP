<?php
/**
 * UMS - Password Hash Generator
 * This utility file helps you generate password hashes for manual user creation or password resets
 * 
 * Usage: Open this file in browser with ?password parameter
 * Example: http://localhost/UMS/generate-password-hash.php?password=admin123
 */

// For security, you can comment out this file after use or add authentication
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Hash Generator - UMS</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
        }
        
        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }
        
        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input[type="text"]:focus, input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
        }
        
        button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        button:hover {
            transform: translateY(-2px);
        }
        
        button:active {
            transform: translateY(0);
        }
        
        .result {
            margin-top: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        
        .result h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 16px;
        }
        
        .hash-output {
            background: white;
            padding: 15px;
            border-radius: 6px;
            word-break: break-all;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            color: #333;
            border: 1px solid #e0e0e0;
            margin-bottom: 10px;
        }
        
        .copy-btn {
            background: #28a745;
            padding: 8px 16px;
            width: auto;
            font-size: 14px;
            margin-top: 10px;
        }
        
        .copy-btn:hover {
            background: #218838;
        }
        
        .info {
            margin-top: 30px;
            padding: 15px;
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            border-radius: 8px;
        }
        
        .info h4 {
            color: #856404;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .info ul {
            margin-left: 20px;
            color: #856404;
            font-size: 13px;
        }
        
        .info li {
            margin-bottom: 5px;
        }
        
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .sql-query {
            background: white;
            padding: 15px;
            border-radius: 6px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            color: #333;
            border: 1px solid #e0e0e0;
            margin-top: 15px;
            overflow-x: auto;
        }
        
        .toggle-password {
            position: relative;
        }
        
        .toggle-password button {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            width: auto;
            padding: 5px 10px;
            background: #6c757d;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Password Hash Generator</h1>
        <p class="subtitle">Generate secure password hashes for UMS database</p>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="password">Enter Password (Plain Text)</label>
                <div class="toggle-password">
                    <input type="password" id="password" name="password" placeholder="e.g., admin123" required>
                </div>
            </div>
            
            <button type="submit" name="generate">🔒 Generate Hash</button>
        </form>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate'])) {
            $plainPassword = $_POST['password'];
            
            if (!empty($plainPassword)) {
                // Generate hash using PASSWORD_DEFAULT (bcrypt)
                $hash = password_hash($plainPassword, PASSWORD_DEFAULT);
                
                // Generate alternative hash with explicit bcrypt
                $hashBcrypt = password_hash($plainPassword, PASSWORD_BCRYPT, ['cost' => 10]);
                
                echo '<div class="alert alert-success">✓ Hash generated successfully!</div>';
                
                echo '<div class="result">';
                echo '<h3>Generated Hash (Copy this to database)</h3>';
                echo '<div class="hash-output" id="hashOutput">' . htmlspecialchars($hash) . '</div>';
                echo '<button class="copy-btn" onclick="copyToClipboard(\'hashOutput\')">📋 Copy Hash</button>';
                echo '</div>';
                
                echo '<div class="result">';
                echo '<h3>Sample SQL UPDATE Query</h3>';
                echo '<div class="sql-query">';
                echo "-- Update password for specific user (by email)\n";
                echo "UPDATE users \nSET password = '" . $hash . "' \nWHERE email = 'user@example.com';\n\n";
                echo "-- Update password for specific user (by ID)\n";
                echo "UPDATE users \nSET password = '" . $hash . "' \nWHERE id = 1;";
                echo '</div>';
                echo '</div>';
                
                echo '<div class="result">';
                echo '<h3>Verification</h3>';
                echo '<p style="color: #666; font-size: 14px; margin-bottom: 10px;">Original Password: <strong>' . htmlspecialchars($plainPassword) . '</strong></p>';
                
                // Verify the hash works
                if (password_verify($plainPassword, $hash)) {
                    echo '<p style="color: #28a745; font-weight: 600;">✓ Hash verification successful!</p>';
                } else {
                    echo '<p style="color: #dc3545; font-weight: 600;">✗ Hash verification failed!</p>';
                }
                echo '</div>';
            }
        }
        ?>
        
        <div class="info">
            <h4>ℹ️ How to Use:</h4>
            <ul>
                <li>Enter your desired password in plain text</li>
                <li>Click "Generate Hash" button</li>
                <li>Copy the generated hash</li>
                <li>Use the hash in your database INSERT or UPDATE queries</li>
                <li>The password will be securely stored using bcrypt encryption</li>
            </ul>
        </div>
        
        <div class="info">
            <h4>🔒 Password Security Functions Used:</h4>
            <ul>
                <li><code>password_hash($password, PASSWORD_DEFAULT)</code> - Generates secure hash</li>
                <li><code>password_verify($password, $hash)</code> - Verifies password against hash</li>
                <li>Algorithm: bcrypt (recommended by PHP)</li>
                <li>Cost factor: 10 (default, provides good security)</li>
            </ul>
        </div>
    </div>
    
    <script>
        function copyToClipboard(elementId) {
            const text = document.getElementById(elementId).textContent;
            navigator.clipboard.writeText(text).then(function() {
                alert('Hash copied to clipboard!');
            }, function(err) {
                console.error('Could not copy text: ', err);
            });
        }
        
        // Toggle password visibility
        const passwordInput = document.getElementById('password');
        passwordInput.addEventListener('dblclick', function() {
            this.type = this.type === 'password' ? 'text' : 'password';
        });
    </script>
</body>
</html>
