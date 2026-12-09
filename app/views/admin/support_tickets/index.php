<?php
$tickets = $tickets ?? [];
$total = $total ?? 0;
$page = $page ?? 1;
$per_page = $per_page ?? 20;
$total_pages = $total_pages ?? 1;
$filters = $filters ?? [];
$page_title = $page_title ?? 'Support Tickets';
$base = defined('BASE_URL') ? BASE_URL : '/' . trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
?>
<div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1">Support Tickets</h2>
                <p class="text-muted mb-0">Manage customer support requests</p>
            </div>
            <div>
                <a href="<?php echo e($base); ?>/admin/support_tickets/create" class="btn btn-primary me-2">
                    <i class="fas fa-plus me-2"></i>New Ticket
                </a>
                <a href="<?php echo e($base); ?>/admin/dashboard" class="btn btn-outline-secondary">Back</a>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body aps-cp-card-body">
                <form method="GET" class="row g-3">
    <?php echo CSRFProtection::csrfField(); ?>
                    <div class="col-md-3">
                        <input aria-label="Search" type="text" name="search" class="form-control" placeholder="Search tickets..." value="<?php echo htmlspecialchars($filters['search'] ?? ''); ?>">
                    </div>
                    <div class="col-md-2">
                        <select aria-label="Status" name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="open" <?php echo ($filters['status'] ?? '') === 'open' ? 'selected' : ''; ?>>Open</option>
                            <option value="in_progress" <?php echo ($filters['status'] ?? '') === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="resolved" <?php echo ($filters['status'] ?? '') === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                            <option value="closed" <?php echo ($filters['status'] ?? '') === 'closed' ? 'selected' : ''; ?>>Closed</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select aria-label="Priority" name="priority" class="form-select">
                            <option value="">All Priority</option>
                            <option value="low" <?php echo ($filters['priority'] ?? '') === 'low' ? 'selected' : ''; ?>>Low</option>
                            <option value="medium" <?php echo ($filters['priority'] ?? '') === 'medium' ? 'selected' : ''; ?>>Medium</option>
                            <option value="high" <?php echo ($filters['priority'] ?? '') === 'high' ? 'selected' : ''; ?>>High</option>
                            <option value="urgent" <?php echo ($filters['priority'] ?? '') === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Tickets Table -->
        <div class="card border-0 shadow-sm">
            <div class="card-body aps-cp-card-body">
                <?php if (!empty($tickets)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover aps-mcards">
                            <thead>
                                <tr>
                                    <th scope="col">Ticket #</th>
                                    <th scope="col">Subject</th>
                                    <th scope="col">Customer</th>
                                    <th scope="col">Priority</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Assigned To</th>
                                    <th scope="col">Created</th>
                                    <th scope="col">Response by (SLA)</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tickets as $ticket): ?>
                                    <tr>
                                        <td data-label="Ticket #"><?php echo htmlspecialchars($ticket['ticket_number'] ?? '-'); ?></td>
                                        <td data-label="Subject"><?php echo htmlspecialchars($ticket['subject'] ?? '-'); ?></td>
                                        <td data-label="Customer"><?php echo htmlspecialchars($ticket['customer_name'] ?? '-'); ?></td>
                                        <td data-label="Priority">
                                            <span class="badge bg-<?php echo ($ticket['priority'] ?? '') === 'urgent' ? 'danger' : (($ticket['priority'] ?? '') === 'high' ? 'warning' : (($ticket['priority'] ?? '') === 'medium' ? 'info' : 'secondary')); ?>">
                                                <?php echo ucfirst($ticket['priority'] ?? 'low'); ?>
                                            </span>
                                        </td>
                                        <td data-label="Status">
                                            <span class="badge bg-<?php echo ($ticket['status'] ?? '') === 'open' ? 'danger' : (($ticket['status'] ?? '') === 'in_progress' ? 'warning' : (($ticket['status'] ?? '') === 'resolved' ? 'success' : 'secondary')); ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $ticket['status'] ?? 'unknown')); ?>
                                            </span>
                                        </td>
                                        <td data-label="Assigned To"><?php echo htmlspecialchars($ticket['assigned_agent_name'] ?? 'Unassigned'); ?></td>
                                        <td data-label="Created"><?php echo isset($ticket['created_at']) ? date('M d, Y', strtotime($ticket['created_at'])) : '-'; ?></td>
                                        <td data-label="Response by (SLA)">
                                            <?php if (!empty($ticket['sla_deadline'])): ?>
                                                <?php echo date('M d, Y h:i A', strtotime($ticket['sla_deadline'])); ?>
                                                <?php if (\App\Services\SupportTicketService::isOverdue($ticket)): ?>
                                                    <span class="badge bg-danger">Overdue</span>
                                                <?php endif; ?>
                                            <?php else: ?>—<?php endif; ?>
                                        </td>
                                        <td data-label="Actions">
                                            <a href="<?php echo e($base); ?>/admin/support_tickets/show/<?php echo $ticket['id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                            <a href="<?php echo e($base); ?>/admin/support_tickets/edit/<?php echo $ticket['id']; ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if ($total_pages > 1): ?>
                        <nav class="mt-3">
                            <ul class="pagination justify-content-center">
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo e($i); ?>"><?php echo e($i); ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-ticket-alt fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No tickets found</p>
                        <a href="<?php echo e($base); ?>/admin/support_tickets/create" class="btn btn-primary">Create First Ticket</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    

