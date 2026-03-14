<?php
/**
 * api/audit.php
 * GET  ?action=list&limit=100       — fetch recent audit log entries
 * POST { action: 'add', msg, type } — save a new audit entry
 */
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$body   = json_decode(file_get_contents('php://input'), true) ?? [];
if (!$action) $action = $body['action'] ?? '';

$db = getDB();

if ($method === 'GET') {
    if ($action === 'list') {
        $limit = intval($_GET['limit'] ?? 100);
        $stmt  = $db->prepare("SELECT * FROM audit_log ORDER BY created_at DESC LIMIT ?");
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $rows]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    }
    $db->close(); exit;
}

if ($method === 'POST') {
    if ($action === 'add') {
        $msg      = trim($body['msg']  ?? '');
        $type     = trim($body['type'] ?? 'edit');
        $done_by  = trim($body['done_by'] ?? 'Owner');

        if (!in_array($type, ['edit', 'add', 'remove'])) $type = 'edit';
        if (!$msg) {
            echo json_encode(['success' => false, 'message' => 'Message is required.']);
            $db->close(); exit;
        }

        $stmt = $db->prepare("INSERT INTO audit_log (msg, type, done_by) VALUES (?, ?, ?)");
        $stmt->bind_param('sss', $msg, $type, $done_by);
        $stmt->execute();
        echo json_encode(['success' => true, 'id' => $db->insert_id]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    }
    $db->close(); exit;
}

echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
