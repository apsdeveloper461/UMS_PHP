<?php
/**
 * UMS - Password Helper Functions
 * 
 * This file contains reusable password hashing and verification functions
 * that you can include in your own scripts.
 */

/**
 * Generate a secure password hash
 * 
 * @param string $password The plain text password
 * @return string The hashed password
 * 
 * Example:
 *   $hash = hashPassword('admin123');
 *   echo $hash; // $2y$10$abcdef...
 */
function hashPassword($password) {
    // Using PASSWORD_DEFAULT uses bcrypt algorithm
    // It automatically handles salt generation
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify a password against a hash
 * 
 * @param string $password The plain text password to verify
 * @param string $hash The hash to verify against
 * @return bool True if password matches, false otherwise
 * 
 * Example:
 *   if (verifyPassword('admin123', $storedHash)) {
 *       echo "Password is correct!";
 *   }
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate a password hash with custom cost
 * Higher cost = more secure but slower
 * 
 * @param string $password The plain text password
 * @param int $cost Cost factor (4-31, default 10)
 * @return string The hashed password
 * 
 * Example:
 *   $hash = hashPasswordCustom('admin123', 12); // More secure, slower
 */
function hashPasswordCustom($password, $cost = 10) {
    $options = ['cost' => $cost];
    return password_hash($password, PASSWORD_BCRYPT, $options);
}

/**
 * Check if a password hash needs to be rehashed
 * (useful when updating password algorithms)
 * 
 * @param string $hash The current hash
 * @return bool True if rehash is needed
 */
function needsRehash($hash) {
    return password_needs_rehash($hash, PASSWORD_DEFAULT);
}

/**
 * Get information about a password hash
 * 
 * @param string $hash The hash to get info about
 * @return array Hash information
 * 
 * Example:
 *   $info = getHashInfo($hash);
 *   echo "Algorithm: " . $info['algoName']; // bcrypt
 */
function getHashInfo($hash) {
    return password_get_info($hash);
}

// ============================================================
// EXAMPLE USAGE
// ============================================================

// Only run examples if this file is accessed directly
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    echo "<pre>";
    echo "==============================================\n";
    echo "  Password Helper Functions - Examples\n";
    echo "==============================================\n\n";
    
    // Example 1: Generate hash
    echo "1. Generate Password Hash:\n";
    echo "   -----------------------------------\n";
    $plainPassword = "admin123";
    $hash = hashPassword($plainPassword);
    echo "   Plain Password: $plainPassword\n";
    echo "   Generated Hash: $hash\n\n";
    
    // Example 2: Verify password
    echo "2. Verify Password:\n";
    echo "   -----------------------------------\n";
    $correctPassword = "admin123";
    $wrongPassword = "wrong123";
    
    echo "   Correct password ('$correctPassword'): " . 
         (verifyPassword($correctPassword, $hash) ? "✓ VALID" : "✗ INVALID") . "\n";
    echo "   Wrong password ('$wrongPassword'): " . 
         (verifyPassword($wrongPassword, $hash) ? "✓ VALID" : "✗ INVALID") . "\n\n";
    
    // Example 3: Custom cost
    echo "3. Custom Cost Factor:\n";
    echo "   -----------------------------------\n";
    $hashLowCost = hashPasswordCustom($plainPassword, 4);
    $hashHighCost = hashPasswordCustom($plainPassword, 12);
    echo "   Low cost (4): " . substr($hashLowCost, 0, 30) . "...\n";
    echo "   High cost (12): " . substr($hashHighCost, 0, 30) . "...\n\n";
    
    // Example 4: Hash info
    echo "4. Hash Information:\n";
    echo "   -----------------------------------\n";
    $info = getHashInfo($hash);
    echo "   Algorithm: " . $info['algoName'] . "\n";
    echo "   Options: " . print_r($info['options'], true) . "\n";
    
    // Example 5: Database queries
    echo "\n5. SQL Queries:\n";
    echo "   -----------------------------------\n";
    echo "   INSERT INTO users (email, password, ...) \n";
    echo "   VALUES ('admin@ums.edu', '$hash', ...);\n\n";
    echo "   UPDATE users \n";
    echo "   SET password = '$hash' \n";
    echo "   WHERE email = 'admin@ums.edu';\n\n";
    
    echo "==============================================\n";
    echo "</pre>";
}
