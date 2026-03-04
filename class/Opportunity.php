<?php
// ============================================================
//  class/Opportunity.php
//  PIPELINE STAGE 3: Proposal → Negotiation → Won / Lost
//  Uses assigned_to column. Both manager and sales exec can
//  create and manage opportunities on their contacts.
// ============================================================
class Opportunity {

    private $table = 'crm_opportunity';
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAll($search = '') {
        $cid = (int)$_SESSION['company_id'];
        $uid = (int)$_SESSION['userid'];

        $where = "WHERE o.company_id = $cid";

        // Sales exec only sees their own opportunities
        if ($_SESSION['role'] === 'sales') {
            $where .= " AND o.assigned_to = $uid";
        }

        if ($search) {
            $s = $this->conn->real_escape_string($search);
            $where .= " AND (o.title LIKE '%$s%' OR c.company LIKE '%$s%'
                         OR c.first_name LIKE '%$s%')";
        }

        return $this->conn->query(
            "SELECT o.*, c.first_name, c.last_name, c.company, c.email, c.phone,
                    u.name as rep_name
             FROM {$this->table} o
             LEFT JOIN crm_contact c ON o.contact_id  = c.id
             LEFT JOIN crm_users   u ON o.assigned_to = u.id
             $where ORDER BY
               FIELD(o.stage, 'Proposal','Negotiation','Won','Lost'),
               o.close_date ASC"
        );
    }

    public function getById($id) {
        $cid = (int)$_SESSION['company_id'];
        $uid = (int)$_SESSION['userid'];

        $where = "WHERE o.id=? AND o.company_id=?";
        if ($_SESSION['role'] === 'sales') {
            $where .= " AND o.assigned_to = $uid";
        }

        $stmt = $this->conn->prepare(
            "SELECT o.*, c.first_name, c.last_name, c.company
             FROM {$this->table} o
             LEFT JOIN crm_contact c ON o.contact_id = c.id
             $where LIMIT 1"
        );
        $stmt->bind_param("ii", $id, $cid);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function insert($data) {
        $cid = (int)$_SESSION['company_id'];
        $uid = (int)$_SESSION['userid'];

        $assigned = ($data['assigned_to'] ?? 0) ?: $uid;

        $stmt = $this->conn->prepare(
            "INSERT INTO {$this->table}
             (company_id, contact_id, title, value, stage,
              close_date, assigned_to, created_by, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            "iisdssiss",
            $cid, $data['contact_id'], $data['title'], $data['value'],
            $data['stage'], $data['close_date'], $assigned, $uid, $data['notes']
        );
        return $stmt->execute();
    }

    public function update($id, $data) {
        $cid = (int)$_SESSION['company_id'];
        $uid = (int)$_SESSION['userid'];

        if ($_SESSION['role'] === 'sales') {
            // Sales exec cannot reassign
            $stmt = $this->conn->prepare(
                "UPDATE {$this->table}
                 SET contact_id=?, title=?, value=?, stage=?,
                     close_date=?, notes=?
                 WHERE id=? AND company_id=? AND assigned_to=?"
            );
            $stmt->bind_param(
                "isdssiii",
                $data['contact_id'], $data['title'], $data['value'],
                $data['stage'], $data['close_date'], $data['notes'],
                $id, $cid, $uid
            );
        } else {
            $assigned = ($data['assigned_to'] ?? 0) ?: $uid;
            $stmt = $this->conn->prepare(
                "UPDATE {$this->table}
                 SET contact_id=?, title=?, value=?, stage=?,
                     close_date=?, assigned_to=?, notes=?
                 WHERE id=? AND company_id=?"
            );
            $stmt->bind_param(
                "isdsssiii",
                $data['contact_id'], $data['title'], $data['value'],
                $data['stage'], $data['close_date'], $assigned,
                $data['notes'], $id, $cid
            );
        }
        return $stmt->execute();
    }

    public function delete($id) {
        $cid = (int)$_SESSION['company_id'];
        $uid = (int)$_SESSION['userid'];

        if ($_SESSION['role'] === 'sales') {
            $stmt = $this->conn->prepare(
                "DELETE FROM {$this->table}
                 WHERE id=? AND company_id=? AND assigned_to=?"
            );
            $stmt->bind_param("iii", $id, $cid, $uid);
        } else {
            $stmt = $this->conn->prepare(
                "DELETE FROM {$this->table} WHERE id=? AND company_id=?"
            );
            $stmt->bind_param("ii", $id, $cid);
        }
        return $stmt->execute();
    }

    public function totalPipelineValue() {
        $cid = (int)$_SESSION['company_id'];
        $where = "WHERE company_id=$cid AND stage NOT IN ('Won','Lost')";
        if ($_SESSION['role'] === 'sales') {
            $where .= " AND assigned_to=" . (int)$_SESSION['userid'];
        }
        $res = $this->conn->query(
            "SELECT SUM(value) as total FROM {$this->table} $where"
        );
        return $res->fetch_assoc()['total'] ?? 0;
    }

    // Count won deals for dashboard
    public function countWon() {
        $cid = (int)$_SESSION['company_id'];
        $where = "WHERE company_id=$cid AND stage='Won'";
        if ($_SESSION['role'] === 'sales') {
            $where .= " AND assigned_to=" . (int)$_SESSION['userid'];
        }
        $res = $this->conn->query(
            "SELECT COUNT(*) as cnt FROM {$this->table} $where"
        );
        return $res->fetch_assoc()['cnt'];
    }
}
?>
