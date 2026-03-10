<?php
// admin.php - Premium Admin Dashboard for Drac Fitness Center
require_once 'db_config.php';

// Handle POST actions (Delete & Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // --- REGISTRATIONS ACTIONS ---
    if ($action === 'delete_reg') {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM registrations WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: admin.php?page_reg=" . ($_GET['page_reg'] ?? 1) . "&page_enq=" . ($_GET['page_enq'] ?? 1) . "#registrations");
        exit;
    }
    elseif ($action === 'edit_reg') {
        $id = (int)$_POST['id'];
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $enquiry_for = trim($_POST['enquiry_for']);
        
        $stmt = $pdo->prepare("UPDATE registrations SET name=?, email=?, phone=?, enquiry_for=? WHERE id=?");
        $stmt->execute([$name, $email, $phone, $enquiry_for, $id]);
        header("Location: admin.php?page_reg=" . ($_GET['page_reg'] ?? 1) . "&page_enq=" . ($_GET['page_enq'] ?? 1) . "#registrations");
        exit;
    }
    
    // --- ENQUIRIES ACTIONS ---
    if ($action === 'delete_enq') {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM enquiries WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: admin.php?page_reg=" . ($_GET['page_reg'] ?? 1) . "&page_enq=" . ($_GET['page_enq'] ?? 1) . "#enquiries");
        exit;
    }
    elseif ($action === 'edit_enq') {
        $id = (int)$_POST['id'];
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $interest = trim($_POST['interest']);
        $message = trim($_POST['message']);
        
        $stmt = $pdo->prepare("UPDATE enquiries SET name=?, email=?, phone=?, interest=?, message=? WHERE id=?");
        $stmt->execute([$name, $email, $phone, $interest, $message, $id]);
        header("Location: admin.php?page_reg=" . ($_GET['page_reg'] ?? 1) . "&page_enq=" . ($_GET['page_enq'] ?? 1) . "#enquiries");
        exit;
    }
}

try {
    // Search Parameters
    $search_reg = isset($_GET['search_reg']) ? trim($_GET['search_reg']) : '';
    $search_enq = isset($_GET['search_enq']) ? trim($_GET['search_enq']) : '';

    $limit = 10;
    
    // Registrations pagination
    $page_reg = isset($_GET['page_reg']) ? max(1, (int)$_GET['page_reg']) : 1;
    $offset_reg = ($page_reg - 1) * $limit;
    
    // Enquiries pagination
    $page_enq = isset($_GET['page_enq']) ? max(1, (int)$_GET['page_enq']) : 1;
    $offset_enq = ($page_enq - 1) * $limit;

    // Build Queries for Registrations
    $query_reg = "SELECT * FROM registrations";
    $count_query_reg = "SELECT COUNT(*) FROM registrations";
    $params_reg = [];
    
    if($search_reg !== '') {
        $where_reg = " WHERE name LIKE :search OR email LIKE :search OR phone LIKE :search";
        $query_reg .= $where_reg;
        $count_query_reg .= $where_reg;
        $params_reg[':search'] = "%$search_reg%";
    }

    // Build Queries for Enquiries
    $query_enq = "SELECT * FROM enquiries";
    $count_query_enq = "SELECT COUNT(*) FROM enquiries";
    $params_enq = [];
    
    if($search_enq !== '') {
        $where_enq = " WHERE name LIKE :search OR email LIKE :search OR phone LIKE :search";
        $query_enq .= $where_enq;
        $count_query_enq .= $where_enq;
        $params_enq[':search'] = "%$search_enq%";
    }

    // Total counts dynamically
    $stmt = $pdo->prepare($count_query_enq);
    $stmt->execute($params_enq);
    $total_enq = $stmt->fetchColumn();

    $stmt = $pdo->prepare($count_query_reg);
    $stmt->execute($params_reg);
    $total_reg = $stmt->fetchColumn();
    
    $total_pages_reg = ceil($total_reg / $limit);
    $total_pages_enq = ceil($total_enq / $limit);

    // Fetch Paginated & Searched Data (Sorting and Limiting)
    $query_reg .= " ORDER BY created_at DESC LIMIT $limit OFFSET $offset_reg";
    $stmt_reg = $pdo->prepare($query_reg);
    foreach($params_reg as $key => &$val) { $stmt_reg->bindParam($key, $val); }
    $stmt_reg->execute();
    $registrations = $stmt_reg->fetchAll();

    $query_enq .= " ORDER BY created_at DESC LIMIT $limit OFFSET $offset_enq";
    $stmt_enq = $pdo->prepare($query_enq);
    foreach($params_enq as $key => &$val) { $stmt_enq->bindParam($key, $val); }
    $stmt_enq->execute();
    $enquiries = $stmt_enq->fetchAll();
} catch (\PDOException $e) {
    die("Error fetching data: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Drac Fitness Center</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;600;700&family=Open+Sans:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --orange: #ff6600;
            --orange-dark: #cc5200;
            --black: #0a0a0a;
            --dark: #111111;
            --dark2: #1a1a1a;
            --glass: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.1);
        }
        
        body {
            background-color: var(--black);
            color: #ffffff;
            font-family: 'Open Sans', sans-serif;
            overflow-x: hidden;
        }

        h1, h2, h3, h4, h5 {
            font-family: 'Oswald', sans-serif;
            color: white;
        }

        /* ─── SIDEBAR / HEADER ─── */
        .dashboard-wrapper {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background: var(--dark2);
            border-right: 1px solid var(--glass-border);
            padding: 30px 20px;
            position: fixed;
            height: 100vh;
            z-index: 1000;
            transition: 0.3s;
        }

        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 40px;
            width: calc(100% - 280px);
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 50px;
            text-decoration: none;
            color: white !important;
        }

        .sidebar-brand img {
            height: 50px;
            width: auto;
        }

        .sidebar .nav-link {
            color: #ccc;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: 0.3s;
            text-decoration: none;
        }

        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: var(--orange);
            color: white !important;
        }

        /* ─── CARDS ─── */
        .stat-card {
            background: var(--glass);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            padding: 25px;
            display: flex;
            align-items: center;
            gap: 20px;
            transition: 0.3s;
            margin-bottom: 30px;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: var(--orange);
            background: rgba(255,102,0,0.1);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: rgba(255,102,0,0.2);
            color: var(--orange);
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-size: 24px;
        }

        .stat-info h3 {
            margin: 0;
            font-size: 28px;
            color: white;
        }

        .stat-info p {
            margin: 0;
            color: #bbb;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* ─── TABLES ─── */
        .content-card {
            background: #ffffff; /* Light background for the table container */
            border: 1px solid #ddd;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            background: transparent !important;
            border: none;
            padding: 0;
        }

        .card-title {
            font-size: 22px;
            color: #333; /* Darker title for light bg */
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }

        .card-title::before {
            content: '';
            width: 4px;
            height: 24px;
            background: var(--orange);
            border-radius: 2px;
        }

        .table {
            color: #000000; /* Black text as requested */
            vertical-align: middle;
            margin-bottom: 0;
        }

        .table thead th {
            font-weight: 700;
            text-transform: uppercase;
            font-size: 13px;
            color: #000000; /* Black headers */
            border-bottom: 2px solid #eee;
            background: #f8f9fa;
            padding: 15px;
        }

        .table tbody td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
            color: #000000; /* Black content */
        }

        .table-hover tbody tr:hover {
            background: #f1f1f1;
            color: #000000;
        }

        .badge-reg {
            background: rgba(255,102,0,0.1);
            color: var(--orange-dark);
            border: 1px solid rgba(255,102,0,0.3);
            padding: 4px 10px;
            border-radius: 6px;
            font-weight: bold;
        }

        .action-btns a {
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            text-decoration: none;
            transition: 0.3s;
            font-size: 16px;
        }

        .btn-call { background: #e3f2fd; color: #1976d2; }
        .btn-wa { background: #e8f5e9; color: #2e7d32; }
        
        .action-btns a:hover { transform: scale(1.1); box-shadow: 0 4px 8px rgba(0,0,0,0.1); }

        .text-muted { color: #666666 !important; }
        .content-card .text-white { color: #000000 !important; } /* Force black text only inside tables */

        @media (max-width: 992px) {
            .sidebar { width: 80px; padding: 20px 10px; }
            .sidebar-brand span, .sidebar .nav-link span { display: none; }
            .main-content { margin-left: 80px; padding: 20px; width: calc(100% - 80px); }
            .sidebar-brand { justify-content: center; margin-bottom: 30px; }
        }

        @media (max-width: 576px) {
            .stat-card { padding: 15px; }
            .stat-info h3 { font-size: 20px; }
            .sidebar { width: 0; padding: 0; left: -100px; }
            .main-content { margin-left: 0; width: 100%; }
        }
    </style>
</head>
<body>

<div class="dashboard-wrapper">
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <a href="index.php" class="sidebar-brand">
            <img src="images/gym_logo.png" alt="Logo">
            <span>Admin</span>
        </a>
        
        <nav class="nav flex-column">
            <a class="nav-link active" href="#"><i class="fa fa-th-large"></i> <span>Dashboard</span></a>
            <a class="nav-link" href="#registrations"><i class="fa fa-users"></i> <span>Registrations</span></a>
            <a class="nav-link" href="#enquiries"><i class="fa fa-envelope"></i> <span>Enquiries</span></a>
            <div class="mt-auto pt-5">
                <a class="nav-link" href="index.php"><i class="fa fa-arrow-left"></i> <span>Exit</span></a>
            </div>
        </nav>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="mb-1">Drac Admin Dashboard</h2>
                <p class="text-muted">Real-time gym management.</p>
            </div>
        </div>

        <!-- STATS -->
        <div class="row">
            <div class="col-md-6 col-lg-4">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fa fa-id-card"></i></div>
                    <div class="stat-info">
                        <h3><?= $total_reg ?></h3>
                        <p>Total Registrations</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fa fa-comment-dots"></i></div>
                    <div class="stat-info">
                        <h3><?= $total_enq ?></h3>
                        <p>General Enquiries</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4 d-none d-lg-flex">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fa fa-calendar-check"></i></div>
                    <div class="stat-info">
                        <h3><?= date('d M') ?></h3>
                        <p>Current Date</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- REGISTRATIONS TABLE -->
        <div id="registrations" class="content-card">
            <div class="card-header d-flex flex-wrap flex-md-nowrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <h4 class="card-title m-0">Join Now Registrations</h4>
                    
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Enquiry For</th>
                            <th>Contact Info</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($registrations)): ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted">
                                <i class="fa fa-search fa-3x mb-3 text-secondary" style="opacity: 0.2;"></i><br>
                                <strong>No data found.</strong><br>
                                <small>There are no registrations matching your search criteria.</small>
                            </td></tr>
                        <?php else: ?>
                            <?php foreach($registrations as $reg): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-white"><?= htmlspecialchars($reg['name']) ?></div>
                                    <small class="text-muted">ID: #<?= $reg['id'] ?></small>
                                </td>
                                <td><span class="badge-reg"><?= htmlspecialchars($reg['enquiry_for']) ?></span></td>
                                <td>
                                    <div class="text-white fw-bold"><i class="fa fa-phone small me-1"></i> <?= htmlspecialchars($reg['phone']) ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars($reg['email']) ?></div>
                                </td>
                                <td>
                                    <div class="text-white"><?= date('d M, Y', strtotime($reg['created_at'])) ?></div>
                                    <small class="text-muted"><?= date('h:i A', strtotime($reg['created_at'])) ?></small>
                                </td>
                                <td class="action-btns d-flex gap-1">
                                    <button class="btn btn-sm btn-outline-primary" style="height:36px;width:36px;" onclick="editReg(<?= $reg['id'] ?>, '<?= htmlspecialchars(addslashes($reg['name'])) ?>', '<?= htmlspecialchars(addslashes($reg['email'])) ?>', '<?= htmlspecialchars(addslashes($reg['phone'])) ?>', '<?= htmlspecialchars(addslashes($reg['enquiry_for'])) ?>')" title="Edit"><i class="fa fa-pen"></i></button>
                                    
                                    <form method="POST" action="admin.php?page_reg=<?= $page_reg ?>&page_enq=<?= $page_enq ?>#registrations" class="d-inline" onsubmit="return confirm('Delete this registration?');">
                                        <input type="hidden" name="action" value="delete_reg">
                                        <input type="hidden" name="id" value="<?= $reg['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" style="height:36px;width:36px;" title="Delete"><i class="fa fa-trash"></i></button>
                                    </form>

                                    <a href="https://wa.me/91<?= preg_replace('/[^0-9]/', '', $reg['phone']) ?>?text=Hello%20<?= urlencode($reg['name']) ?>%2C%20this%20is%20Drac%20Fitness%20Pudukkottai." target="_blank" class="btn-wa" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- REGISTRATIONS PAGINATION -->
            <?php if(isset($total_pages_reg) && $total_pages_reg > 1): ?>
            <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                <span class="text-muted small fw-bold">Page <?= $page_reg ?> of <?= $total_pages_reg ?></span>
                <div class="btn-group">
                    <a href="?page_reg=<?= max(1, $page_reg - 1) ?>&page_enq=<?= $page_enq ?>&search_reg=<?= urlencode($search_reg) ?>&search_enq=<?= urlencode($search_enq) ?>#registrations" class="btn btn-sm btn-outline-secondary <?= ($page_reg <= 1) ? 'disabled' : '' ?>">Previous</a>
                    <a href="?page_reg=<?= min($total_pages_reg, $page_reg + 1) ?>&page_enq=<?= $page_enq ?>&search_reg=<?= urlencode($search_reg) ?>&search_enq=<?= urlencode($search_enq) ?>#registrations" class="btn btn-sm btn-outline-secondary <?= ($page_reg >= $total_pages_reg) ? 'disabled' : '' ?>">Next</a>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- ENQUIRIES TABLE -->
        <div id="enquiries" class="content-card">
            <div class="card-header d-flex flex-wrap flex-md-nowrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <h4 class="card-title m-0">General Enquiries</h4>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Interest</th>
                            <th>Message</th>
                            <th>Date</th>
                            <th>Contact / Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($enquiries)): ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted">
                                <i class="fa fa-search fa-3x mb-3 text-secondary" style="opacity: 0.2;"></i><br>
                                <strong>No data found.</strong><br>
                                <small>There are no enquiries matching your search criteria.</small>
                            </td></tr>
                        <?php else: ?>
                            <?php foreach($enquiries as $enq): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-white"><?= htmlspecialchars($enq['name']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($enq['email']) ?></small>
                                </td>
                                <td><span class="fw-bold" style="color:var(--orange);"><?= htmlspecialchars($enq['interest']) ?></span></td>
                                <td style="max-width: 200px;"><small class="text-white"><?= nl2br(htmlspecialchars($enq['message'])) ?></small></td>
                                <td class="text-white small"><?= date('d M, Y', strtotime($enq['created_at'])) ?></td>
                                <td>
                                    <div class="text-white small fw-bold mb-2"><?= htmlspecialchars($enq['phone']) ?></div>
                                    <div class="action-btns d-flex flex-wrap gap-1">
                                        <button class="btn btn-sm btn-outline-primary" style="height:36px;width:36px;" onclick="editEnq(<?= $enq['id'] ?>, '<?= htmlspecialchars(addslashes($enq['name'])) ?>', '<?= htmlspecialchars(addslashes($enq['email'])) ?>', '<?= htmlspecialchars(addslashes($enq['phone'])) ?>', '<?= htmlspecialchars(addslashes($enq['interest'])) ?>', '<?= htmlspecialchars(addslashes(str_replace(["\r", "\n"], ['\r', '\n'], $enq['message']))) ?>')" title="Edit"><i class="fa fa-pen"></i></button>
                                    
                                        <form method="POST" action="admin.php?page_reg=<?= $page_reg ?>&page_enq=<?= $page_enq ?>#enquiries" class="d-inline" onsubmit="return confirm('Delete this enquiry?');">
                                            <input type="hidden" name="action" value="delete_enq">
                                            <input type="hidden" name="id" value="<?= $enq['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" style="height:36px;width:36px;" title="Delete"><i class="fa fa-trash"></i></button>
                                        </form>

                                        <a href="https://wa.me/91<?= preg_replace('/[^0-9]/', '', $enq['phone']) ?>?text=Hi%20<?= urlencode($enq['name']) ?>%2C%20regarding%20your%20enquiry%20at%20Drac%20Fitness..." target="_blank" class="btn-wa" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- ENQUIRIES PAGINATION -->
            <?php if(isset($total_pages_enq) && $total_pages_enq > 1): ?>
            <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                <span class="text-muted small fw-bold">Page <?= $page_enq ?> of <?= $total_pages_enq ?></span>
                <div class="btn-group">
                    <a href="?page_reg=<?= $page_reg ?>&page_enq=<?= max(1, $page_enq - 1) ?>&search_reg=<?= urlencode($search_reg) ?>&search_enq=<?= urlencode($search_enq) ?>#enquiries" class="btn btn-sm btn-outline-secondary <?= ($page_enq <= 1) ? 'disabled' : '' ?>">Previous</a>
                    <a href="?page_reg=<?= $page_reg ?>&page_enq=<?= min($total_pages_enq, $page_enq + 1) ?>&search_reg=<?= urlencode($search_reg) ?>&search_enq=<?= urlencode($search_enq) ?>#enquiries" class="btn btn-sm btn-outline-secondary <?= ($page_enq >= $total_pages_enq) ? 'disabled' : '' ?>">Next</a>
                </div>
            </div>
            <?php endif; ?>
        </div>
        </div>

        <footer class="mt-5 pt-4 text-center border-top border-secondary">
            <p class="text-muted small">© <?= date('Y') ?> Drac Fitness Admin. All Rights Reserved. | Developed by <a href="https://ukinfotech.co.in/" target="_blank" style="color:var(--orange); text-decoration:none;">UK Info Tech</a></p>
        </footer>
    </main>
</div>

<!-- EDIT REGISTRATION MODAL -->
<div class="modal fade" id="editRegModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content text-dark">
      <div class="modal-header">
        <h5 class="modal-title text-dark">Edit Registration</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="admin.php?page_reg=<?= $page_reg ?>&page_enq=<?= $page_enq ?>#registrations">
          <div class="modal-body">
              <input type="hidden" name="action" value="edit_reg">
              <input type="hidden" name="id" id="edit_reg_id">
              <div class="mb-3">
                  <label>Name</label>
                  <input type="text" name="name" id="edit_reg_name" class="form-control" required>
              </div>
              <div class="mb-3">
                  <label>Email</label>
                  <input type="email" name="email" id="edit_reg_email" class="form-control" required>
              </div>
              <div class="mb-3">
                  <label>Phone</label>
                  <input type="text" name="phone" id="edit_reg_phone" class="form-control" required>
              </div>
              <div class="mb-3">
                  <label>Enquiry For</label>
                  <input type="text" name="enquiry_for" id="edit_reg_enquiry" class="form-control" required>
              </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-orange text-white" style="background:var(--orange);">Save changes</button>
          </div>
      </form>
    </div>
  </div>
</div>

<!-- EDIT ENQUIRY MODAL -->
<div class="modal fade" id="editEnqModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content text-dark">
      <div class="modal-header">
        <h5 class="modal-title text-dark">Edit Enquiry</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="admin.php?page_reg=<?= $page_reg ?>&page_enq=<?= $page_enq ?>#enquiries">
          <div class="modal-body">
              <input type="hidden" name="action" value="edit_enq">
              <input type="hidden" name="id" id="edit_enq_id">
              <div class="mb-3">
                  <label>Name</label>
                  <input type="text" name="name" id="edit_enq_name" class="form-control" required>
              </div>
              <div class="mb-3">
                  <label>Email</label>
                  <input type="email" name="email" id="edit_enq_email" class="form-control" required>
              </div>
              <div class="mb-3">
                  <label>Phone</label>
                  <input type="text" name="phone" id="edit_enq_phone" class="form-control" required>
              </div>
              <div class="mb-3">
                  <label>Interest</label>
                  <input type="text" name="interest" id="edit_enq_interest" class="form-control" required>
              </div>
              <div class="mb-3">
                  <label>Message</label>
                  <textarea name="message" id="edit_enq_message" class="form-control" rows="3" required></textarea>
              </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-orange text-white" style="background:var(--orange);">Save changes</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // JS Auto-search feature implementation
    const searchRegInput = document.querySelector('input[name="search_reg"]');
    const searchEnqInput = document.querySelector('input[name="search_enq"]');

    function createAutoSearch(inputElem) {
        let timeout;
        inputElem.addEventListener('input', function() {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                inputElem.closest('form').submit();
            }, 600); // Wait 600ms before auto-submitting search
        });
        
        // Put cursor at the end of input
        if (inputElem.value.length) {
            inputElem.focus();
            let val = inputElem.value;
            inputElem.value = '';
            inputElem.value = val;
        }
    }

    if(searchRegInput) createAutoSearch(searchRegInput);
    if(searchEnqInput) createAutoSearch(searchEnqInput);

    // Edit Modals Populate functions
    function editReg(id, name, email, phone, enquiryFor) {
        document.getElementById('edit_reg_id').value = id;
        document.getElementById('edit_reg_name').value = name;
        document.getElementById('edit_reg_email').value = email;
        document.getElementById('edit_reg_phone').value = phone;
        document.getElementById('edit_reg_enquiry').value = enquiryFor;
        new bootstrap.Modal(document.getElementById('editRegModal')).show();
    }

    function editEnq(id, name, email, phone, interest, message) {
        document.getElementById('edit_enq_id').value = id;
        document.getElementById('edit_enq_name').value = name;
        document.getElementById('edit_enq_email').value = email;
        document.getElementById('edit_enq_phone').value = phone;
        document.getElementById('edit_enq_interest').value = interest;
        document.getElementById('edit_enq_message').value = message.replace(/\\r\\n/g, "\n").replace(/\\n/g, "\n");
        new bootstrap.Modal(document.getElementById('editEnqModal')).show();
    }
</script>

</body>
</html>
