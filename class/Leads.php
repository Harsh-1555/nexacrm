<?php
// ============================================================
//  class/Leads.php
//  REDESIGNED: Leads are now standalone records with full
//  contact details (name, email, phone, company, source).
//  Backend enforces role-based filtering — sales execs only
//  ever see leads WHERE assigned_to = their own user ID.
// ============================================================
class Leads {

    private $table = 'crm_leads';
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // ----------------------------------------------------------
    //  READ — always scoped to company; sales role also scoped
    //  to assigned_to = current user (enforced in SQL, not just
    //  in the view layer).
    // ----------------------------------------------------------
    public function getAll($search = '') {
        $cid = (int)$_SESSION['company_id'];
        $uid = (int)$_SESSION['userid'];

        $where = "WHERE l.company_id = $cid";

        // BACKEND ENFORCEMENT: sales execs only see their own leads
        if ($_SESSION['role'] === 'sales') {
            $where .= " AND l.assigned_to = $uid";
        }

        if ($search) {
            $s = $this->conn->real_escape_string($search);
            $where .= " AND (l.name LIKE '%$s%' OR l.company LIKE '%$s%'
                         OR l.email LIKE '%$s%' OR l.phone LIKE '%$s%')";
        }

        return $this->conn->query(
            "SELECT l.*, u.name as rep_name
             FROM {$this->table} l
             LEFT JOIN crm_users u ON l.assigned_to = u.id
             $where ORDER BY l.is_converted ASC, l.id DESC"
        );
    }

    public function getById($id) {
        $cid = (int)$_SESSION['company_id'];
        $uid = (int)$_SESSION['userid'];

        $where = "WHERE l.id = ? AND l.company_id = ?";
        // Sales exec can only fetch their own lead
        if ($_SESSION['role'] === 'sales') {
            $where .= " AND l.assigned_to = $uid";
        }

        $stmt = $this->conn->prepare(
            "SELECT l.*, u.name as rep_name
             FROM {$this->table} l
             LEFT JOIN crm_users u ON l.assigned_to = u.id
             $where LIMIT 1"
        );
        $stmt->bind_param("ii", $id, $cid);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // ----------------------------------------------------------
    //  CREATE — sales exec creates the lead; assigned_to is set
    //  to their own ID by default (manager can reassign later).
    // ----------------------------------------------------------
    public function insert($data) {
        $cid = (int)$_SESSION['company_id'];
        $uid = (int)$_SESSION['userid'];

        $stmt = $this->conn->prepare(
            "INSERT INTO {$this->table}
             (company_id, name, email, phone, company, source, stage,
              notes, assigned_to, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $assigned = $data['assigned_to'] ?? $uid;
        $stmt->bind_param(
            "isssssssii",
            $cid,
            $data['name'], $data['email'], $data['phone'],
            $data['company'], $data['source'], $data['stage'],
            $data['notes'], $assigned, $uid
        );
        return $stmt->execute();
    }

    // ----------------------------------------------------------
    //  UPDATE — sales exec can update stage/notes on their leads.
    //  Manager can also reassign.
    // ----------------------------------------------------------
    public function update($id, $data) {
        $cid = (int)$_SESSION['company_id'];
        $uid = (int)$_SESSION['userid'];

        if ($_SESSION['role'] === 'sales') {
            // Sales exec: update only their own lead, cannot reassign
            $stmt = $this->conn->prepare(
                "UPDATE {$this->table}
                 SET name=?, email=?, phone=?, company=?, source=?,
                     stage=?, notes=?
                 WHERE id=? AND company_id=? AND assigned_to=?"
            );
            $stmt->bind_param(
                "sssssssiii",
                $data['name'], $data['email'], $data['phone'],
                $data['company'], $data['source'], $data['stage'],
                $data['notes'], $id, $cid, $uid
            );
        } else {
            // Manager: full update including reassignment
            $stmt = $this->conn->prepare(
                "UPDATE {$this->table}
                 SET name=?, email=?, phone=?, company=?, source=?,
                     stage=?, notes=?, assigned_to=?
                 WHERE id=? AND company_id=?"
            );
            $stmt->bind_param(
                "sssssssiii",
                $data['name'], $data['email'], $data['phone'],
                $data['company'], $data['source'], $data['stage'],
                $data['notes'], $data['assigned_to'], $id, $cid
            );
        }
        return $stmt->execute();
    }

    // ----------------------------------------------------------
    //  DELETE — manager only (enforced here AND in the UI)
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
    //  CONVERT — manager promotes Lead → Contact.
    //  Marks lead as converted, stores link to new contact.
    //  Returns new contact ID on success, false on failure.
    // ----------------------------------------------------------
    public function convertToContact($leadId) {
        if ($_SESSION['role'] !== 'manager') return false;

        $cid = (int)$_SESSION['company_id'];
        $uid = (int)$_SESSION['userid'];

        // Fetch the lead
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table}
             WHERE id=? AND company_id=? AND is_converted=0"
        );
        $stmt->bind_param("ii", $leadId, $cid);
        $stmt->execute();
        $lead = $stmt->get_result()->fetch_assoc();

        if (!$lead) return false;

        // Split name into first / last
        $parts = explode(' ', trim($lead['name']), 2);
        $firstName = $parts[0];
        $lastName  = $parts[1] ?? '';

        // Insert into crm_contact
        $ins = $this->conn->prepare(
            "INSERT INTO crm_contact
             (company_id, first_name, last_name, email, phone, company,
              status, assigned_to, created_by, converted_from_lead_id, notes)
             VALUES (?, ?, ?, ?, ?, ?, 'Contact', ?, ?, ?, ?)"
        );
        $ins->bind_param(
            "isssssiiis",
            $cid, $firstName, $lastName,
            $lead['email'], $lead['phone'], $lead['company'],
            $lead['assigned_to'], $uid, $leadId, $lead['notes']
        );
        if (!$ins->execute()) return false;

        $newContactId = $this->conn->insert_id;

        // Mark lead as converted
        $upd = $this->conn->prepare(
            "UPDATE {$this->table}
             SET is_converted=1, converted_contact_id=?, stage='Qualified'
             WHERE id=? AND company_id=?"
        );
        $upd->bind_param("iii", $newContactId, $leadId, $cid);
        $upd->execute();

        return $newContactId;
    }

    // ----------------------------------------------------------
    //  COUNT — for dashboard tile (role-scoped)
    // ----------------------------------------------------------
    public function count() {
        $cid = (int)$_SESSION['company_id'];
        $where = "WHERE company_id=$cid AND is_converted=0";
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
