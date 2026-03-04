<?php
// ============================================================
//  Tasks Class  (CHANGED: company_id scope added everywhere)
// ============================================================
class Tasks {

    private $table = 'crm_tasks';
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAll($search = '') {
        $cid = (int)$_SESSION['company_id'];
        $where = "WHERE t.company_id = $cid";
        if ($_SESSION['role'] === 'sales') {
            $where .= " AND t.sales_rep = " . (int)$_SESSION['userid'];
        }
        if ($search) {
            $s = $this->conn->real_escape_string($search);
            $where .= " AND (t.description LIKE '%$s%' OR c.first_name LIKE '%$s%')";
        }
        return $this->conn->query(
            "SELECT t.*, c.first_name, c.last_name, u.name as rep_name
             FROM {$this->table} t
             LEFT JOIN crm_contact c ON t.contact_id = c.id
             LEFT JOIN crm_users   u ON t.sales_rep  = u.id
             $where ORDER BY t.status ASC, t.due_date ASC"
        );
    }

    public function getById($id) {
        $cid = (int)$_SESSION['company_id'];
        $stmt = $this->conn->prepare(
            "SELECT t.*, c.first_name, c.last_name, u.name as rep_name
             FROM {$this->table} t
             LEFT JOIN crm_contact c ON t.contact_id = c.id
             LEFT JOIN crm_users   u ON t.sales_rep  = u.id
             WHERE t.id=? AND t.company_id=?"
        );
        $stmt->bind_param("ii", $id, $cid);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function insert($data) {
        $cid = (int)$_SESSION['company_id'];
        $stmt = $this->conn->prepare(
            "INSERT INTO {$this->table} (company_id,description,due_date,status,contact_id,sales_rep)
             VALUES (?,?,?,?,?,?)"
        );
        $stmt->bind_param("isssii",
            $cid,
            $data['description'], $data['due_date'], $data['status'],
            $data['contact_id'],  $data['sales_rep']
        );
        return $stmt->execute();
    }

    public function update($id, $data) {
        $cid = (int)$_SESSION['company_id'];
        $stmt = $this->conn->prepare(
            "UPDATE {$this->table}
             SET description=?,due_date=?,status=?,contact_id=?,sales_rep=?
             WHERE id=? AND company_id=?"
        );
        $stmt->bind_param("sssiii i",
            $data['description'], $data['due_date'], $data['status'],
            $data['contact_id'],  $data['sales_rep'], $id, $cid
        );
        return $stmt->execute();
    }

    public function delete($id) {
        $cid = (int)$_SESSION['company_id'];
        $stmt = $this->conn->prepare(
            "DELETE FROM {$this->table} WHERE id=? AND company_id=?"
        );
        $stmt->bind_param("ii", $id, $cid);
        return $stmt->execute();
    }

    public function countPending() {
        $cid = (int)$_SESSION['company_id'];
        $where = "WHERE company_id=$cid AND status='Pending'";
        if ($_SESSION['role'] === 'sales') {
            $where .= " AND sales_rep=" . (int)$_SESSION['userid'];
        }
        $res = $this->conn->query("SELECT COUNT(*) as cnt FROM {$this->table} $where");
        return $res->fetch_assoc()['cnt'];
    }
}
?>
