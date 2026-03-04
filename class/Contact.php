<?php
// ============================================================
//  class/Contact.php
//  REDESIGNED: Uses assigned_to (replaces sales_rep).
//  Sales executives can VIEW assigned contacts but cannot
//  ADD, EDIT, or DELETE them — enforced at backend level.
// ============================================================
class Contact {

    private $table = 'crm_contact';
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // ----------------------------------------------------------
    //  READ — manager sees all company contacts.
    //  Sales exec sees only contacts assigned to them.
    // ----------------------------------------------------------
    public function getAll($search = '') {
        $cid = (int)$_SESSION['company_id'];
        $uid = (int)$_SESSION['userid'];

        $where = "WHERE c.company_id = $cid";

        // BACKEND ENFORCEMENT: sales exec only sees their contacts
        if ($_SESSION['role'] === 'sales') {
            $where .= " AND c.assigned_to = $uid";
        }

        if ($search) {
            $s = $this->conn->real_escape_string($search);
            $where .= " AND (c.first_name LIKE '%$s%' OR c.last_name LIKE '%$s%'
                         OR c.company LIKE '%$s%' OR c.email LIKE '%$s%')";
        }

        return $this->conn->query(
            "SELECT c.*, u.name as rep_name,
                    l.id as source_lead_id
             FROM {$this->table} c
             LEFT JOIN crm_users   u ON c.assigned_to            = u.id
             LEFT JOIN crm_leads   l ON c.converted_from_lead_id = l.id
             $where ORDER BY c.id DESC"
        );
    }

    public function getById($id) {
        $cid = (int)$_SESSION['company_id'];
        $uid = (int)$_SESSION['userid'];

        $where = "WHERE c.id=? AND c.company_id=?";
        if ($_SESSION['role'] === 'sales') {
            $where .= " AND c.assigned_to = $uid";
        }

        $stmt = $this->conn->prepare(
            "SELECT c.*, u.name as rep_name
             FROM {$this->table} c
             LEFT JOIN crm_users u ON c.assigned_to = u.id
             $where LIMIT 1"
        );
        $stmt->bind_param("ii", $id, $cid);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // ----------------------------------------------------------
    //  CREATE — manager only
    // ----------------------------------------------------------
    public function insert($data) {
        if ($_SESSION['role'] !== 'manager') return false;

        $cid = (int)$_SESSION['company_id'];
        $uid = (int)$_SESSION['userid'];

        $stmt = $this->conn->prepare(
            "INSERT INTO {$this->table}
             (company_id, first_name, last_name, email, phone, company,
              industry, budget, status, assigned_to, created_by, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            "isssssssdisi",
            $cid,
            $data['first_name'], $data['last_name'],
            $data['email'], $data['phone'], $data['company'],
            $data['industry'], $data['budget'], $data['status'],
            $data['assigned_to'], $uid, $data['notes']
        );
        return $stmt->execute();
    }

    // ----------------------------------------------------------
    //  UPDATE — manager only
    // ----------------------------------------------------------
    public function update($id, $data) {
        if ($_SESSION['role'] !== 'manager') return false;

        $cid = (int)$_SESSION['company_id'];
        $stmt = $this->conn->prepare(
            "UPDATE {$this->table}
             SET first_name=?, last_name=?, email=?, phone=?, company=?,
                 industry=?, budget=?, status=?, assigned_to=?, notes=?
             WHERE id=? AND company_id=?"
        );
        $stmt->bind_param(
            "ssssssdsisii",
            $data['first_name'], $data['last_name'],
            $data['email'], $data['phone'], $data['company'],
            $data['industry'], $data['budget'], $data['status'],
            $data['assigned_to'], $data['notes'], $id, $cid
        );
        return $stmt->execute();
    }

    // ----------------------------------------------------------
    //  DELETE — manager only
    // ----------------------------------------------------------
    public function delete($id) {
        if ($_SESSION['role'] !== 'manager') return false;

        $cid = (int)$_SESSION['company_id'];
        $stmt = $this->conn->prepare(
            "DELETE FROM {$this->table} WHERE id=? AND company_id=?"
        );
        $stmt->bind_param("ii", $id, $cid);
        return $stmt->execute();
    }

    // ----------------------------------------------------------
    //  COUNT — for dashboard
    // ----------------------------------------------------------
    public function count() {
        $cid = (int)$_SESSION['company_id'];
        $where = "WHERE company_id=$cid";
        if ($_SESSION['role'] === 'sales') {
            $where .= " AND assigned_to=" . (int)$_SESSION['userid'];
        }
        $res = $this->conn->query(
            "SELECT COUNT(*) as cnt FROM {$this->table} $where"
        );
        return $res->fetch_assoc()['cnt'];
    }

    // ----------------------------------------------------------
    //  DROPDOWN — used in Tasks and Opportunities forms.
    //  Sales exec sees only their assigned contacts.
    // ----------------------------------------------------------
    public function dropdown() {
        $cid = (int)$_SESSION['company_id'];
        $where = "WHERE company_id=$cid";
        if ($_SESSION['role'] === 'sales') {
            $where .= " AND assigned_to=" . (int)$_SESSION['userid'];
        }
        return $this->conn->query(
            "SELECT id, first_name, last_name, company
             FROM {$this->table}
             $where ORDER BY first_name ASC"
        );
    }
}
?>
