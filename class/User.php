<?php
// ============================================================
//  User Class
//  MULTI-TENANT CHANGE: all queries now scoped to company_id.
//  login() also stores company_id in session.
// ============================================================
class User {

    private $table = 'crm_users';
    private $conn;

    public $email;
    public $password;
    public $role;
    public $user_id;
    public $new_name;
    public $new_email;
    public $new_password;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Login - now also saves company_id to session
    public function login() {
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table}
             WHERE email=? AND password=? AND role=? AND status=1"
        );
        $hash = md5($this->password);
        $stmt->bind_param("sss", $this->email, $hash, $this->role);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $_SESSION['userid']      = $row['id'];
            $_SESSION['name']        = $row['name'];
            $_SESSION['role']        = $row['role'];
            $_SESSION['company_id']  = $row['company_id'];  // store tenant
            $_SESSION['user_email']  = $row['email'];       // store own email for Reply-To
            return true;
        }
        return false;
    }

    public function loggedIn() {
        return !empty($_SESSION['userid']) && !empty($_SESSION['company_id']);
    }

    // Get all sales reps scoped to the logged-in company
    public function getAllSalesReps() {
        $cid = (int)$_SESSION['company_id'];
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table}
             WHERE company_id=? AND role='sales' ORDER BY name ASC"
        );
        $stmt->bind_param("i", $cid);
        $stmt->execute();
        return $stmt->get_result();
    }

    // Get a single user - scoped to company for safety
    public function getById($id) {
        $cid = (int)$_SESSION['company_id'];
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table} WHERE id=? AND company_id=?"
        );
        $stmt->bind_param("ii", $id, $cid);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Add sales rep - always linked to logged-in company
    public function addSalesRep() {
        $cid = (int)$_SESSION['company_id'];
        $stmt = $this->conn->prepare(
            "INSERT INTO {$this->table} (company_id,name,email,password,role,status)
             VALUES (?,?,?,?,'sales',1)"
        );
        $hash = md5($this->new_password);
        $stmt->bind_param("isss", $cid, $this->new_name, $this->new_email, $hash);
        return $stmt->execute();
    }

    // Update sales rep - scoped to company
    public function updateSalesRep() {
        $cid = (int)$_SESSION['company_id'];
        if ($this->new_password) {
            $stmt = $this->conn->prepare(
                "UPDATE {$this->table} SET name=?,email=?,password=?
                 WHERE id=? AND company_id=?"
            );
            $hash = md5($this->new_password);
            $stmt->bind_param("sssii", $this->new_name, $this->new_email, $hash, $this->user_id, $cid);
        } else {
            $stmt = $this->conn->prepare(
                "UPDATE {$this->table} SET name=?,email=?
                 WHERE id=? AND company_id=?"
            );
            $stmt->bind_param("ssii", $this->new_name, $this->new_email, $this->user_id, $cid);
        }
        return $stmt->execute();
    }

    // Delete - scoped to company
    public function deleteSalesRep($id) {
        $cid = (int)$_SESSION['company_id'];
        $stmt = $this->conn->prepare(
            "DELETE FROM {$this->table} WHERE id=? AND company_id=? AND role='sales'"
        );
        $stmt->bind_param("ii", $id, $cid);
        return $stmt->execute();
    }

    // Dropdown for forms - scoped to company
    public function salesRepDropdown() {
        $cid = (int)$_SESSION['company_id'];
        $stmt = $this->conn->prepare(
            "SELECT id,name FROM {$this->table}
             WHERE company_id=? AND role='sales' AND status=1 ORDER BY name"
        );
        $stmt->bind_param("i", $cid);
        $stmt->execute();
        return $stmt->get_result();
    }

    // Count - scoped to company
    public function countSalesReps() {
        $cid = (int)$_SESSION['company_id'];
        $res = $this->conn->query(
            "SELECT COUNT(*) as cnt FROM {$this->table}
             WHERE company_id=$cid AND role='sales' AND status=1"
        );
        return $res->fetch_assoc()['cnt'];
    }
}
?>
