<?php
require_once __DIR__ . '/../config/db.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

function riskBadge(array $row): string {
    if (!empty($row['risk_override'])) {
        return $row['risk_override'];
    }
    $usage = (float) ($row['usage_percent'] ?? 0);
    $remaining = (float) ($row['remaining_hours'] ?? 0);
    $expiringDays = isset($row['days_to_expiry']) ? (int) $row['days_to_expiry'] : 9999;
    $thresholdHours = (float) ($row['threshold_low_effort_hours'] ?? 0);
    $thresholdDays = (int) ($row['threshold_expiry_days'] ?? 0);

    if ($usage >= 90 || $remaining <= $thresholdHours) {
        return 'Red';
    }
    if ($usage >= 80 || $expiringDays <= $thresholdDays) {
        return 'Amber';
    }
    return 'Low';
}

if (str_starts_with($path, '/api/')) {
    header('Content-Type: application/json');

    if ($path === '/api/ops-intelligence-summary') {
        $riskStmt = $pdo->query('SELECT client_id, client_name, usage_percent, remaining_hours, contract_expiry FROM ai_clients_at_risk_view');
        $pendingStmt = $pdo->query('SELECT COUNT(*) AS pending_count FROM task_approvals WHERE requires_approval = 1 AND approved = 0');
        $priorityStmt = $pdo->query("SELECT COUNT(*) AS priority_changes FROM decision_log WHERE context = 'Priority Change' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $parkedStmt = $pdo->query("SELECT COUNT(*) AS parked_30_plus FROM tasks_main WHERE status_amc = 'Parked' AND updated_at <= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $rapidStmt = $pdo->query('SELECT client_name, usage_percent FROM ai_client_amc_usage_view WHERE usage_percent >= 80 ORDER BY usage_percent DESC');

        echo json_encode([
            'clients_at_risk' => $riskStmt->fetchAll(),
            'pending_approvals' => (int) $pendingStmt->fetch()['pending_count'],
            'priority_changes_last_7_days' => (int) $priorityStmt->fetch()['priority_changes'],
            'parked_over_30_days' => (int) $parkedStmt->fetch()['parked_30_plus'],
            'rapid_consumption_alerts' => $rapidStmt->fetchAll(),
        ]);
        exit;
    }

    if ($path === '/api/client/update' && $method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare('UPDATE clients SET cs_owner = ?, account_manager = ?, escalation_contact = ?, risk_override = ?, internal_notes = ? WHERE id = ?');
        $stmt->execute([
            $input['cs_owner'] ?? null,
            $input['account_manager'] ?? null,
            $input['escalation_contact'] ?? null,
            $input['risk_override'] ?? null,
            $input['internal_notes'] ?? null,
            $input['id'],
        ]);
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($path === '/api/decision/create' && $method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare('INSERT INTO decision_log (client_id, context, system_recommendation, final_decision, override_reason, decided_by) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $input['client_id'],
            $input['context'],
            $input['system_recommendation'] ?? null,
            $input['final_decision'] ?? null,
            $input['override_reason'] ?? null,
            $input['decided_by'] ?? null,
        ]);
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($path === '/api/approval/update' && $method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare('UPDATE task_approvals SET approved = ?, approved_at = NOW(), approved_by = ? WHERE id = ?');
        $stmt->execute([(int)$input['approved'], $input['approved_by'] ?? 'Ops', $input['id']]);
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($path === '/api/task/toggle-approval' && $method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $taskId = (int)$input['task_id'];
        $requires = (int)$input['requires_approval'];

        $check = $pdo->prepare('SELECT id FROM task_approvals WHERE task_id = ?');
        $check->execute([$taskId]);
        $existing = $check->fetch();
        if ($existing) {
            $upd = $pdo->prepare('UPDATE task_approvals SET requires_approval = ?, approved = 0, approved_at = NULL, approved_by = NULL WHERE task_id = ?');
            $upd->execute([$requires, $taskId]);
        } else {
            $ins = $pdo->prepare('INSERT INTO task_approvals (task_id, requires_approval) VALUES (?, ?)');
            $ins->execute([$taskId, $requires]);
        }

        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
    exit;
}

$stats = $pdo->query("SELECT 
SUM(CASE WHEN usage_percent >= 90 THEN 1 ELSE 0 END) AS red_count,
SUM(CASE WHEN usage_percent BETWEEN 80 AND 89.99 THEN 1 ELSE 0 END) AS amber_count
FROM ai_client_amc_usage_view")->fetch();
$pendingApprovals = $pdo->query('SELECT COUNT(*) AS cnt FROM task_approvals WHERE requires_approval = 1 AND approved = 0')->fetch()['cnt'] ?? 0;
$syncHealth = $pdo->query('SELECT sync_status, last_sync_at, error_count FROM ai_system_health_view LIMIT 1')->fetch();

function renderHeader($stats, $pendingApprovals, $syncHealth) {
    ?>
<!doctype html>
<html>
<head>
    <title>AMC Ops Governance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background:#f8f9fb; }
        .sidebar { width:240px; min-height:100vh; background:#0f172a; color:white; position:fixed; }
        .sidebar a { color:#cbd5e1; display:block; padding:10px 16px; text-decoration:none; }
        .sidebar a:hover { background:#1e293b; color:white; }
        .main { margin-left:240px; }
        .topbar { background:white; border-bottom:1px solid #e2e8f0; }
    </style>
</head>
<body>
<div class="sidebar p-2">
    <h5 class="p-2">AMC Ops</h5>
    <a href="/">Dashboard</a>
    <a href="/ops/daily">Daily Ops</a>
    <a href="/ops/clients">Clients</a>
    <a href="/ops/approvals">Approvals</a>
    <a href="/ops/decisions">Decisions</a>
    <a href="/ops/reports">Reports</a>
    <a href="/ops/asana">Asana Governance</a>
    <a href="/ops/automation">Automation</a>
    <a href="/ops/process">Process</a>
</div>
<div class="main">
    <div class="topbar p-3 d-flex gap-4 align-items-center">
        <span class="badge text-bg-danger">Red Risk: <?= (int)$stats['red_count'] ?></span>
        <span class="badge text-bg-warning">Amber Risk: <?= (int)$stats['amber_count'] ?></span>
        <span class="badge text-bg-info">Pending Approvals: <?= (int)$pendingApprovals ?></span>
        <span class="badge text-bg-secondary">Sync: <?= htmlspecialchars($syncHealth['sync_status'] ?? 'Unknown') ?></span>
    </div>
    <div class="container-fluid p-4">
    <?php
}

function renderFooter() {
    echo '</div></div><script src="/assets/app.js"></script></body></html>';
}

if ($path === '/' || $path === '/ops/daily') {
    renderHeader($stats, $pendingApprovals, $syncHealth);
    $risk = $pdo->query('SELECT * FROM ai_clients_at_risk_view LIMIT 12')->fetchAll();
    $todayTasks = $pdo->query("SELECT * FROM active_amc_tasks ORDER BY FIELD(status_amc,'Not Started','In Progress','QA','Client Feedback','Parked')")->fetchAll();
    $approvalQueue = $pdo->query("SELECT ta.id, tm.name, tm.updated_at FROM task_approvals ta JOIN tasks_main tm ON tm.id = ta.task_id WHERE ta.requires_approval = 1 AND ta.approved = 0")->fetchAll();
    echo '<h3>Daily Ops</h3><div class="row">';
    foreach ($risk as $r) {
        echo '<div class="col-md-3"><div class="card p-3 mb-3"><strong>' . htmlspecialchars($r['client_name']) . '</strong><div>Usage: ' . round($r['usage_percent'], 1) . '%</div></div></div>';
    }
    echo '</div><h4>Today\'s Tasks</h4><table class="table bg-white"><tr><th>Name</th><th>Status</th><th>Updated</th></tr>';
    foreach ($todayTasks as $t) {
        $highlight = ($t['status_amc'] === 'Parked' && strtotime($t['updated_at']) < strtotime('-30 days')) ? 'table-danger' : '';
        echo "<tr class='{$highlight}'><td>" . htmlspecialchars($t['name']) . "</td><td>{$t['status_amc']}</td><td>{$t['updated_at']}</td></tr>";
    }
    echo '</table><h4>Approval Queue</h4><table class="table bg-white"><tr><th>Task</th><th>Waiting</th></tr>';
    foreach ($approvalQueue as $a) {
        $warn = strtotime($a['updated_at']) < strtotime('-3 days') ? 'table-danger' : '';
        echo "<tr class='{$warn}'><td>" . htmlspecialchars($a['name']) . "</td><td>{$a['updated_at']}</td></tr>";
    }
    echo '</table>';
    renderFooter();
    exit;
}

if ($path === '/ops/clients') {
    renderHeader($stats, $pendingApprovals, $syncHealth);
    $clients = $pdo->query('SELECT c.*, m.consumed_hours, m.remaining_hours, m.open_tasks, m.is_expiring_soon, u.usage_percent, DATEDIFF(c.contract_expiry, CURDATE()) AS days_to_expiry FROM clients c LEFT JOIN client_metrics m ON m.client_id = c.id LEFT JOIN ai_client_amc_usage_view u ON u.client_id = c.id WHERE c.is_archived = 0')->fetchAll();
    echo '<h3>Clients</h3><table class="table bg-white"><tr><th>Client</th><th>CS Owner</th><th>Account Manager</th><th>Usage %</th><th>Remaining</th><th>Expiry</th><th>Open Tasks</th><th>Risk</th><th>Actions</th></tr>';
    foreach ($clients as $c) {
        $risk = riskBadge($c);
        echo '<tr><td><a href="/ops/client/' . $c['id'] . '">' . htmlspecialchars($c['name']) . '</a></td><td>' . htmlspecialchars($c['cs_owner'] ?? '') . '</td><td>' . htmlspecialchars($c['account_manager'] ?? '') . '</td><td>' . round((float)$c['usage_percent'], 1) . '</td><td>' . round((float)$c['remaining_hours'], 2) . '</td><td>' . htmlspecialchars($c['contract_expiry'] ?? '') . '</td><td>' . (int)$c['open_tasks'] . '</td><td><span class="badge text-bg-secondary">' . $risk . '</span></td><td><button class="btn btn-sm btn-primary" onclick="openClientEdit(' . (int)$c['id'] . ',`' . addslashes($c['cs_owner'] ?? '') . '`,`' . addslashes($c['account_manager'] ?? '') . '`,`' . addslashes($c['escalation_contact'] ?? '') . '`,`' . addslashes($c['risk_override'] ?? '') . '`,`' . addslashes($c['internal_notes'] ?? '') . '`)">Edit</button></td></tr>';
    }
    echo '</table>';
    echo '<div class="modal" tabindex="-1" id="clientModal"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5>Edit Client</h5></div><div class="modal-body"><input type="hidden" id="c_id"><div class="mb-2"><label>CS Owner</label><input class="form-control" id="c_owner"></div><div class="mb-2"><label>Account Manager</label><input class="form-control" id="c_am"></div><div class="mb-2"><label>Escalation Contact</label><input class="form-control" id="c_es"></div><div class="mb-2"><label>Risk Override</label><select class="form-control" id="c_ro"><option value="">None</option><option>Low</option><option>Medium</option><option>High</option></select></div><div class="mb-2"><label>Internal Notes</label><textarea class="form-control" id="c_in"></textarea></div></div><div class="modal-footer"><button class="btn btn-secondary" onclick="closeModal()">Close</button><button class="btn btn-primary" onclick="saveClient()">Save</button></div></div></div></div>';
    renderFooter();
    exit;
}

if (preg_match('#^/ops/client/(\d+)$#', $path, $m)) {
    $clientId = (int)$m[1];
    renderHeader($stats, $pendingApprovals, $syncHealth);
    $stmt = $pdo->prepare('SELECT c.*, cm.consumed_hours, cm.remaining_hours, cm.open_tasks, u.usage_percent, DATEDIFF(c.contract_expiry, CURDATE()) AS days_to_expiry FROM clients c LEFT JOIN client_metrics cm ON cm.client_id = c.id LEFT JOIN ai_client_amc_usage_view u ON u.client_id = c.id WHERE c.id = ?');
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    $tasks = $pdo->prepare('SELECT t.*, IFNULL(ta.requires_approval, IF(t.effort_hours > 3 AND t.name NOT IN ("Plugin Update","Health Check","Cache clear"),1,0)) AS requires_approval, IFNULL(ta.approved,0) AS approved FROM tasks_main t LEFT JOIN task_approvals ta ON ta.task_id = t.id WHERE t.client_id = ? ORDER BY t.updated_at DESC');
    $tasks->execute([$clientId]);
    $decisions = $pdo->prepare('SELECT * FROM decision_log WHERE client_id = ? ORDER BY created_at DESC');
    $decisions->execute([$clientId]);
    echo '<h3>' . htmlspecialchars($client['name']) . '</h3><div class="row">';
    echo '<div class="col-md-3"><div class="card p-3">Usage %<h4>' . round((float)$client['usage_percent'], 1) . '%</h4></div></div>';
    echo '<div class="col-md-3"><div class="card p-3">Remaining<h4>' . round((float)$client['remaining_hours'], 2) . 'h</h4></div></div>';
    echo '<div class="col-md-3"><div class="card p-3">Expiry<h4>' . htmlspecialchars($client['contract_expiry']) . '</h4></div></div>';
    echo '<div class="col-md-3"><div class="card p-3">Risk<h4>' . riskBadge($client) . '</h4></div></div></div>';
    echo '<div class="my-3"><button class="btn btn-outline-primary" onclick="openDecisionModal(' . $clientId . ')">Log Decision</button></div>';

    echo '<h4>Tasks</h4><table class="table bg-white"><tr><th>Name</th><th>Status</th><th>Priority</th><th>Requires Approval</th><th>Approved</th></tr>';
    foreach ($tasks as $t) {
        echo '<tr><td>' . htmlspecialchars($t['name']) . '</td><td>' . htmlspecialchars($t['status_amc']) . '</td><td><button class="btn btn-sm btn-light" onclick="priorityReason(' . $clientId . ')">' . htmlspecialchars($t['status_label'] ?? 'Normal') . '</button></td><td><input type="checkbox" ' . ($t['requires_approval'] ? 'checked' : '') . ' onchange="toggleApproval(' . $t['id'] . ', this.checked)"></td><td>' . ($t['approved'] ? 'Yes' : 'No') . '</td></tr>';
    }
    echo '</table>';

    echo '<h4>Decisions</h4><table class="table bg-white"><tr><th>Date</th><th>Context</th><th>Recommendation</th><th>Final</th><th>By</th></tr>';
    foreach ($decisions as $d) {
        echo '<tr><td>' . $d['created_at'] . '</td><td>' . htmlspecialchars($d['context']) . '</td><td>' . htmlspecialchars($d['system_recommendation']) . '</td><td>' . htmlspecialchars($d['final_decision']) . '</td><td>' . htmlspecialchars($d['decided_by']) . '</td></tr>';
    }
    echo '</table>';
    echo '<div class="modal" tabindex="-1" id="decisionModal"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5>Log Decision</h5></div><div class="modal-body"><input type="hidden" id="d_client_id"><div class="mb-2"><label>Context</label><select id="d_context" class="form-control"><option>Priority Change</option><option>Renewal</option><option>Approval Override</option></select></div><div class="mb-2"><label>Recommendation</label><input id="d_reco" class="form-control" value="Follow threshold-based action"></div><div class="mb-2"><label>Final Decision</label><textarea id="d_final" class="form-control"></textarea></div><div class="mb-2"><label>Override Reason</label><textarea id="d_reason" class="form-control"></textarea></div><div class="mb-2"><label>Decided By</label><input id="d_by" class="form-control"></div></div><div class="modal-footer"><button class="btn btn-secondary" onclick="closeDecisionModal()">Close</button><button class="btn btn-primary" onclick="saveDecision()">Save</button></div></div></div></div>';
    renderFooter();
    exit;
}

if ($path === '/ops/approvals') {
    renderHeader($stats, $pendingApprovals, $syncHealth);
    $rows = $pdo->query('SELECT ta.id, tm.name, c.name AS client_name, ta.approved FROM task_approvals ta JOIN tasks_main tm ON tm.id = ta.task_id JOIN clients c ON c.id = tm.client_id WHERE ta.requires_approval = 1')->fetchAll();
    echo '<h3>Approvals</h3><table class="table bg-white"><tr><th>Task</th><th>Client</th><th>Status</th><th>Actions</th></tr>';
    foreach ($rows as $r) {
        echo '<tr><td>' . htmlspecialchars($r['name']) . '</td><td>' . htmlspecialchars($r['client_name']) . '</td><td>' . ($r['approved'] ? 'Approved' : 'Pending') . '</td><td><button class="btn btn-sm btn-success" onclick="setApproval(' . $r['id'] . ',1)">Approve</button> <button class="btn btn-sm btn-danger" onclick="setApproval(' . $r['id'] . ',0)">Reject</button></td></tr>';
    }
    echo '</table>';
    renderFooter();
    exit;
}

if ($path === '/ops/decisions') {
    renderHeader($stats, $pendingApprovals, $syncHealth);
    $rows = $pdo->query('SELECT d.*, c.name AS client_name FROM decision_log d JOIN clients c ON c.id = d.client_id ORDER BY d.created_at DESC LIMIT 200')->fetchAll();
    echo '<h3>Decisions</h3><table class="table bg-white"><tr><th>Date</th><th>Client</th><th>Context</th><th>Decision</th><th>By</th></tr>';
    foreach ($rows as $r) {
        echo '<tr><td>' . $r['created_at'] . '</td><td>' . htmlspecialchars($r['client_name']) . '</td><td>' . htmlspecialchars($r['context']) . '</td><td>' . htmlspecialchars($r['final_decision']) . '</td><td>' . htmlspecialchars($r['decided_by']) . '</td></tr>';
    }
    echo '</table>';
    renderFooter();
    exit;
}

if ($path === '/ops/asana') {
    renderHeader($stats, $pendingApprovals, $syncHealth);
    $missingEffort = $pdo->query('SELECT id, name FROM tasks_main WHERE effort_hours IS NULL OR effort_hours = 0')->fetchAll();
    $missingStatus = $pdo->query('SELECT id, name FROM tasks_main WHERE status_amc IS NULL OR status_amc = ""')->fetchAll();
    $completedBad = $pdo->query('SELECT id, name FROM tasks_main WHERE completed = 1 AND (updated_at IS NULL)')->fetchAll();
    $parked = $pdo->query("SELECT id, name FROM tasks_main WHERE status_amc = 'Parked' AND updated_at <= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchAll();
    echo '<h3>Asana Governance</h3>';
    echo '<p>Last sync: ' . htmlspecialchars($syncHealth['last_sync_at'] ?? '-') . ' | Status: ' . htmlspecialchars($syncHealth['sync_status'] ?? '-') . ' | Errors: ' . (int)($syncHealth['error_count'] ?? 0) . '</p>';
    echo '<h5>Missing effort_hours</h5><ul>'; foreach ($missingEffort as $r) echo '<li>' . htmlspecialchars($r['name']) . '</li>'; echo '</ul>';
    echo '<h5>Missing status_amc</h5><ul>'; foreach ($missingStatus as $r) echo '<li>' . htmlspecialchars($r['name']) . '</li>'; echo '</ul>';
    echo '<h5>Completed without completed_at</h5><ul>'; foreach ($completedBad as $r) echo '<li>' . htmlspecialchars($r['name']) . '</li>'; echo '</ul>';
    echo '<h5>Parked > 30 days</h5><ul>'; foreach ($parked as $r) echo '<li>' . htmlspecialchars($r['name']) . '</li>'; echo '</ul>';
    renderFooter();
    exit;
}

if ($path === '/ops/reports') {
    renderHeader($stats, $pendingApprovals, $syncHealth);
    echo '<h3>Reports</h3><p>Use /api/ops-intelligence-summary for AI summary feed. Reporting filters and exports are UI placeholders ready for backend wiring.</p>';
    echo '<form class="row g-2"><div class="col"><input class="form-control" placeholder="Client"></div><div class="col"><input class="form-control" placeholder="Month"></div><div class="col"><input class="form-control" placeholder="From"></div><div class="col"><input class="form-control" placeholder="To"></div><div class="col"><button class="btn btn-primary" type="button">Export CSV</button> <button class="btn btn-secondary" type="button">Export PDF</button></div></form>';
    renderFooter();
    exit;
}

if ($path === '/ops/process') {
    renderHeader($stats, $pendingApprovals, $syncHealth);
    echo '<h3>Process</h3><h5>Daily Checklist</h5><ul><li>Open Daily Ops</li><li>Review Risk</li><li>Review Approvals</li><li>Update Priorities</li><li>Log Decisions</li></ul>';
    echo '<h5>Weekly Checklist</h5><ul><li>Generate Summary Report</li><li>Review High Consumption</li><li>Review Parked > 30 days</li></ul>';
    echo '<h5>Monthly Checklist</h5><ul><li>Renewal Review</li><li>Zero Hours Review</li><li>Decision Audit</li></ul>';
    renderFooter();
    exit;
}

http_response_code(404);
echo 'Not found';
