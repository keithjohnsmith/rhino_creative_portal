<?php
/**
 * Client Request Management
 * Handles service requests and reversal requests from clients
 */

/**
 * Create a service request
 */
function createServiceRequest($clientId, $serviceId, $requestedBy, $description, $suggestedDeliveryDate = null) {
    $db = Database::getInstance()->getConnection();
    
    if (empty($description)) {
        throw new Exception('Description is required for service requests');
    }
    
    $stmt = $db->prepare("
        INSERT INTO service_requests 
        (client_id, service_id, requested_by, description, suggested_delivery_date, status)
        VALUES (?, ?, ?, ?, ?, 'pending')
    ");
    
    $stmt->execute([
        $clientId,
        $serviceId,
        $requestedBy,
        $description,
        $suggestedDeliveryDate
    ]);
    
    $requestId = $db->lastInsertId();
    
    // Send notification to Account Managers
    notifyServiceRequest($requestId);
    
    return $requestId;
}

/**
 * Get service requests for a client
 */
function getServiceRequests($clientId, $status = null, $limit = 50) {
    $db = Database::getInstance()->getConnection();
    
    $limit = (int)$limit;
    
    $sql = "
        SELECT 
            sr.*,
            s.name as service_name,
            s.credit_cost,
            s.category,
            u.email as requested_by_email,
            approver.email as approved_by_email
        FROM service_requests sr
        JOIN services s ON sr.service_id = s.id
        JOIN users u ON sr.requested_by = u.id
        LEFT JOIN users approver ON sr.approved_by = approver.id
        WHERE sr.client_id = ?
    ";
    
    $params = [$clientId];
    
    if ($status) {
        $sql .= " AND sr.status = ?";
        $params[] = $status;
    }
    
    $sql .= " ORDER BY sr.created_at DESC LIMIT $limit";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    
    return $stmt->fetchAll();
}

/**
 * Get pending service requests (for Account Managers)
 */
function getPendingServiceRequests($limit = 50) {
    $db = Database::getInstance()->getConnection();
    
    $limit = (int)$limit;
    
    $stmt = $db->prepare("
        SELECT 
            sr.*,
            s.name as service_name,
            s.credit_cost,
            s.category,
            c.name as client_name,
            c.email as client_email,
            u.email as requested_by_email
        FROM service_requests sr
        JOIN services s ON sr.service_id = s.id
        JOIN clients c ON sr.client_id = c.id
        JOIN users u ON sr.requested_by = u.id
        WHERE sr.status = 'pending'
        ORDER BY sr.created_at ASC
        LIMIT $limit
    ");
    
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Approve service request and create booking
 */
function approveServiceRequest($requestId, $approvedBy, $notes = '') {
    $db = Database::getInstance()->getConnection();
    
    // Get request details
    $stmt = $db->prepare("
        SELECT sr.*, s.credit_cost 
        FROM service_requests sr
        JOIN services s ON sr.service_id = s.id
        WHERE sr.id = ?
    ");
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();
    
    if (!$request) {
        throw new Exception('Service request not found');
    }
    
    if ($request['status'] !== 'pending') {
        throw new Exception('Request has already been processed');
    }
    
    $db->beginTransaction();
    
    try {
        // Create booking (this will deduct credits)
        require_once __DIR__ . '/functions.php';
        
        $client = getCurrentClient($request['client_id']);
        
        // Deduct credits
        $stmt = $db->prepare("
            UPDATE clients 
            SET credit_balance = credit_balance - ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$request['credit_cost'], $request['client_id']]);
        
        // Create transaction
        $stmt = $db->prepare("
            INSERT INTO transactions (client_id, type, amount, description, status, created_at)
            VALUES (?, 'debit', ?, ?, 'completed', NOW())
        ");
        $description = 'Service Request: ' . $request['service_name'];
        $stmt->execute([$request['client_id'], $request['credit_cost'], $description]);
        
        // Create booking
        $stmt = $db->prepare("
            INSERT INTO bookings (client_id, service_id, scheduled_date, status, notes, service_request_id)
            VALUES (?, ?, ?, 'scheduled', ?, ?)
        ");
        $scheduledDate = $request['suggested_delivery_date'] ?: date('Y-m-d');
        $bookingNotes = $request['description'] . ($notes ? "\n\nAM Notes: " . $notes : '');
        $stmt->execute([
            $request['client_id'],
            $request['service_id'],
            $scheduledDate,
            $bookingNotes,
            $requestId
        ]);
        
        $bookingId = $db->lastInsertId();
        
        // Update request status
        $stmt = $db->prepare("
            UPDATE service_requests
            SET status = 'approved', 
                approved_by = ?, 
                approved_at = NOW(),
                booking_id = ?,
                notes = ?
            WHERE id = ?
        ");
        $stmt->execute([$approvedBy, $bookingId, $notes, $requestId]);
        
        $db->commit();
        
        // Send notification
        notifyServiceRequestApproved($requestId);
        
        return $bookingId;
        
    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
}

/**
 * Reject service request
 */
function rejectServiceRequest($requestId, $approvedBy, $reason) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        UPDATE service_requests
        SET status = 'rejected',
            approved_by = ?,
            approved_at = NOW(),
            rejection_reason = ?
        WHERE id = ? AND status = 'pending'
    ");
    
    $stmt->execute([$approvedBy, $reason, $requestId]);
    
    if ($stmt->rowCount() > 0) {
        notifyServiceRequestRejected($requestId);
        return true;
    }
    
    return false;
}

/**
 * Create a reversal request
 */
function createReversalRequest($clientId, $transactionId, $requestedBy, $reason) {
    $db = Database::getInstance()->getConnection();
    
    if (empty($reason)) {
        throw new Exception('Reason is required for reversal requests');
    }
    
    // Verify transaction belongs to client
    $stmt = $db->prepare("
        SELECT * FROM transactions 
        WHERE id = ? AND client_id = ? AND type = 'debit'
    ");
    $stmt->execute([$transactionId, $clientId]);
    $transaction = $stmt->fetch();
    
    if (!$transaction) {
        throw new Exception('Transaction not found or cannot be reversed');
    }
    
    $stmt = $db->prepare("
        INSERT INTO reversal_requests 
        (client_id, transaction_id, requested_by, reason, status)
        VALUES (?, ?, ?, ?, 'pending')
    ");
    
    $stmt->execute([
        $clientId,
        $transactionId,
        $requestedBy,
        $reason
    ]);
    
    $requestId = $db->lastInsertId();
    
    // Send notification to Account Managers
    notifyReversalRequest($requestId);
    
    return $requestId;
}

/**
 * Get reversal requests for a client
 */
function getReversalRequests($clientId, $status = null) {
    $db = Database::getInstance()->getConnection();
    
    $sql = "
        SELECT 
            rr.*,
            t.amount,
            t.description as transaction_description,
            t.created_at as transaction_date,
            u.email as requested_by_email,
            approver.email as approved_by_email
        FROM reversal_requests rr
        JOIN transactions t ON rr.transaction_id = t.id
        JOIN users u ON rr.requested_by = u.id
        LEFT JOIN users approver ON rr.approved_by = approver.id
        WHERE rr.client_id = ?
    ";
    
    $params = [$clientId];
    
    if ($status) {
        $sql .= " AND rr.status = ?";
        $params[] = $status;
    }
    
    $sql .= " ORDER BY rr.created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    
    return $stmt->fetchAll();
}

/**
 * Send notification for new service request
 */
function notifyServiceRequest($requestId) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT sr.*, s.name as service_name, c.name as client_name
        FROM service_requests sr
        JOIN services s ON sr.service_id = s.id
        JOIN clients c ON sr.client_id = c.id
        WHERE sr.id = ?
    ");
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();
    
    if (!$request) return;
    
    // Get all Account Managers
    $stmt = $db->query("SELECT id FROM users WHERE role = 'account_manager'");
    $users = $stmt->fetchAll();
    
    $title = '📋 New Service Request';
    $message = sprintf(
        "%s has requested: %s. Suggested delivery: %s. Review and approve in the requests section.",
        $request['client_name'],
        $request['service_name'],
        $request['suggested_delivery_date'] ?: 'Not specified'
    );
    
    foreach ($users as $user) {
        createNotification(
            $user['id'],
            $request['client_id'],
            'general',
            $title,
            $message,
            'info'
        );
    }
}

/**
 * Send notification for approved service request
 */
function notifyServiceRequestApproved($requestId) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT sr.*, s.name as service_name
        FROM service_requests sr
        JOIN services s ON sr.service_id = s.id
        WHERE sr.id = ?
    ");
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();
    
    if (!$request) return;
    
    // Notify the client user
    $stmt = $db->prepare("SELECT id FROM users WHERE client_id = ? AND role = 'client'");
    $stmt->execute([$request['client_id']]);
    $user = $stmt->fetch();
    
    if ($user) {
        $title = '✅ Service Request Approved';
        $message = sprintf(
            "Your request for %s has been approved and scheduled. Credits have been deducted from your account.",
            $request['service_name']
        );
        
        createNotification(
            $user['id'],
            $request['client_id'],
            'service_completed',
            $title,
            $message,
            'info'
        );
    }
}

/**
 * Send notification for rejected service request
 */
function notifyServiceRequestRejected($requestId) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT sr.*, s.name as service_name
        FROM service_requests sr
        JOIN services s ON sr.service_id = s.id
        WHERE sr.id = ?
    ");
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();
    
    if (!$request) return;
    
    // Notify the client user
    $stmt = $db->prepare("SELECT id FROM users WHERE client_id = ? AND role = 'client'");
    $stmt->execute([$request['client_id']]);
    $user = $stmt->fetch();
    
    if ($user) {
        $title = '❌ Service Request Declined';
        $message = sprintf(
            "Your request for %s has been declined. Reason: %s",
            $request['service_name'],
            $request['rejection_reason'] ?: 'Not specified'
        );
        
        createNotification(
            $user['id'],
            $request['client_id'],
            'general',
            $title,
            $message,
            'warning'
        );
    }
}

/**
 * Send notification for new reversal request
 */
function notifyReversalRequest($requestId) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT rr.*, t.description, c.name as client_name
        FROM reversal_requests rr
        JOIN transactions t ON rr.transaction_id = t.id
        JOIN clients c ON rr.client_id = c.id
        WHERE rr.id = ?
    ");
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();
    
    if (!$request) return;
    
    // Get all Account Managers
    $stmt = $db->query("SELECT id FROM users WHERE role = 'account_manager'");
    $users = $stmt->fetchAll();
    
    $title = '🔄 New Reversal Request';
    $message = sprintf(
        "%s has requested a reversal for: %s. Reason: %s",
        $request['client_name'],
        $request['description'],
        $request['reason']
    );
    
    foreach ($users as $user) {
        createNotification(
            $user['id'],
            $request['client_id'],
            'general',
            $title,
            $message,
            'warning'
        );
    }
}
