<?php
/**
 * ============================================================================
 * UserDTO - User Account Data Transfer Object
 * ============================================================================
 * 
 * PURPOSE:
 * Represents a user account from the accounts.users table
 * Handles authentication, authorization, and user identification
 * 
 * USAGE:
 * - Authentication: Login (php/auth/login.php), registration (php/auth/register.php)
 * - Authorization: Role-based access control (customer | technician | admin)
 * - User management: Admin panel (php/admin/users.php)
 * - Session storage: User data stored in $_SESSION after login
 * 
 * SECURITY FEATURES:
 * - toArray() deliberately excludes passwordHash to prevent accidental exposure
 * - Password hashes are only needed during login verification, never for display
 * - If you need to work with passwords, access $user->passwordHash directly in backend
 * 
 * USER ROLES:
 * - customer: Default role for new signups, can shop and build PCs
 * - technician: Can view and manage service appointments
 * - admin: Full system access, can manage products/users/orders
 * 
 * DATABASE TABLE: accounts.users
 * Schema: accounts | Table: users
 */

// Represents a row from accounts.users table
class UserDTO
{
    /**
     * CONSTRUCTOR PARAMETERS:
     * @param int $id - Primary key, unique user identifier
     * @param string $email - User's email (unique, used for login)
     * @param string|null $passwordHash - Bcrypt hash of password (nullable for security)
     * @param string $role - Access level: customer, technician, or admin
     * @param string $createdAt - Account creation timestamp (ISO 8601 format)
     * 
     * READONLY PROPERTIES:
     * All properties are readonly (PHP 8.1+) - cannot be modified after construction
     * This prevents accidental data corruption and enforces immutability
     * To "update" a DTO, create a new instance from updated database row
     */
    public function __construct(
        public readonly int     $id,
        public readonly string  $email,
        public readonly ?string $passwordHash,
        public readonly string  $role,
        public readonly string  $createdAt,
    ) {}

    /**
     * CREATE DTO FROM DATABASE ROW
     * 
     * Converts an associative array (from PDO fetch) into a UserDTO object
     * 
     * USAGE EXAMPLE:
     * $stmt = $pdo->query('SELECT * FROM accounts.users WHERE id = 1');
     * $row = $stmt->fetch();  // ['id' => 1, 'email' => 'user@example.com', ...]
     * $user = UserDTO::fromRow($row);  // Now you have a UserDTO object
     * 
     * WHY USE DTOs?
     * - Type safety: $user->id is guaranteed to be an int
     * - IDE autocomplete: Editor knows what properties exist
     * - Security: toArray() controls what data is exposed
     * - Consistency: Same data structure across the application
     * 
     * @param array $row - Associative array from database (column => value)
     * @return static - New UserDTO instance
     */
    public static function fromRow(array $row): static
    {
        return new static(
            id:           (int)$row['id'],              // Cast to int for type safety
            email:        $row['email'],
            passwordHash: $row['password_hash'] ?? null, // May not be in SELECT query
            role:         $row['role'],
            createdAt:    $row['created_at'],
        );
    }

    /**
     * CONVERT TO JSON-SERIALIZABLE ARRAY
     * 
     * Prepares user data for JSON output to frontend
     * CRITICAL: Excludes passwordHash to prevent security leak!
     * 
     * USAGE EXAMPLE:
     * $user = UserDTO::fromRow($row);
     * echo json_encode($user->toArray());  // Safe to send to frontend
     * 
     * WHY EXCLUDE passwordHash?
     * Password hashes should NEVER be sent to the frontend, even though they're hashed
     * - Reduces attack surface (no hash to analyze)
     * - Follows principle of least privilege (frontend doesn't need it)
     * - Prevents accidental logging or display
     * 
     * SECURITY NOTE:
     * This is the ONLY method that should be used when sending user data to the client
     * Never use json_encode($user) directly - it would include passwordHash!
     * 
     * RETURN FORMAT:
     * {
     *   "id": 123,
     *   "email": "user@example.com",
     *   "role": "customer",
     *   "created_at": "2024-01-15 10:30:00"
     * }
     * 
     * @return array - User data WITHOUT password hash
     */
    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'email'      => $this->email,
            'role'       => $this->role,
            'created_at' => $this->createdAt,
            // NOTE: passwordHash intentionally omitted for security
        ];
    }
}
