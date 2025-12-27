<?php
/**
 * UMS - Password Hash Generator (CLI Version)
 * 
 * Usage from terminal:
 * php hash-password.php mypassword123
 * 
 * Or run without arguments for interactive mode:
 * php hash-password.php
 */

// Check if running from CLI
if (php_sapi_name() !== 'cli') {
    die("This script must be run from command line\n");
}

echo "\n";
echo "═══════════════════════════════════════════════════════════\n";
echo "  🔐 UMS Password Hash Generator (CLI)\n";
echo "═══════════════════════════════════════════════════════════\n\n";

// Get password from command line argument or ask for it
if (isset($argv[1]) && !empty($argv[1])) {
    $password = $argv[1];
} else {
    echo "Enter password to hash: ";
    $password = trim(fgets(STDIN));
    
    if (empty($password)) {
        echo "❌ Error: Password cannot be empty\n\n";
        exit(1);
    }
}

// Generate hash
echo "🔄 Generating hash...\n\n";
$hash = password_hash($password, PASSWORD_DEFAULT);

// Display results
echo "✅ Hash Generated Successfully!\n";
echo "───────────────────────────────────────────────────────────\n\n";

echo "Plain Password:\n";
echo "  $password\n\n";

echo "Generated Hash:\n";
echo "  $hash\n\n";

// Verify hash
$verified = password_verify($password, $hash);
echo "Verification: " . ($verified ? "✓ PASSED" : "✗ FAILED") . "\n\n";

// Show SQL queries
echo "───────────────────────────────────────────────────────────\n";
echo "SQL Queries:\n";
echo "───────────────────────────────────────────────────────────\n\n";

echo "1. Update by Email:\n";
echo "   UPDATE users SET password = '$hash'\n";
echo "   WHERE email = 'user@example.com';\n\n";

echo "2. Update by ID:\n";
echo "   UPDATE users SET password = '$hash'\n";
echo "   WHERE id = 1;\n\n";

echo "3. Insert New User:\n";
echo "   INSERT INTO users (user_id, email, password, first_name, last_name, role)\n";
echo "   VALUES ('ADM2025001', 'admin@ums.edu', '$hash', 'Admin', 'User', 'admin');\n\n";

echo "───────────────────────────────────────────────────────────\n";
echo "💡 Tip: You can also use the web version at:\n";
echo "   http://localhost/UMS/generate-password-hash.php\n";
echo "───────────────────────────────────────────────────────────\n\n";

// Show usage info
echo "ℹ️  Functions Used:\n";
echo "   • password_hash(\$password, PASSWORD_DEFAULT)\n";
echo "   • password_verify(\$password, \$hash)\n";
echo "   • Algorithm: bcrypt (recommended)\n\n";
