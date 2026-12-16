<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'db.php';
session_start();

// Handle Login
if (isset($_POST['login'])) {
    if ($_POST['username'] === 'admin' && $_POST['password'] === 'panchayat123') {
        $_SESSION['admin_logged_in'] = true;
    } else {
        $error = "Invalid Credentials";
    }
}

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit;
}

if (!isset($_SESSION['admin_logged_in'])) {
    ?>
    <!DOCTYPE html>
    <html>
    <head><title>Admin Login</title><link rel="stylesheet" href="style.css"></head>
    <body style="background:#e2e8f0; display:flex; justify-content:center; align-items:center; height:100vh; margin:0;">
        <form method="POST" style="background:#fff; padding:40px; border-radius:8px; box-shadow:0 4px 6px rgba(0,0,0,0.1); width:100%; max-width:400px; position:relative;">
            <a href="index.php" style="position:absolute; top:15px; right:20px; font-size:1.8rem; text-decoration:none; color:#94a3b8; font-weight:bold; line-height:1;" title="Go Back">&times;</a>
            <h2 style="color:#0f4a8a; margin-bottom:20px;">Admin Login</h2>
            <?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>
            <label>Username</label><br>
            <input type="text" name="username" style="width:100%; padding:10px; margin:10px 0;" required><br>
            <label>Password</label><br>
            <input type="password" name="password" style="width:100%; padding:10px; margin:10px 0;" required><br>
            <button type="submit" name="login" class="btn-primary">Login</button>
        </form>
    </body>
    </html>
    <?php
    exit;
}

$registry_msg = "";

// 1. Add Citizen to Verification Registry
if (isset($_POST['add_citizen'])) {
    $c_name = $conn->real_escape_string(trim($_POST['citizen_name']));
    $c_aadhaar = $conn->real_escape_string(trim($_POST['aadhaar_no']));
    $c_mobile = $conn->real_escape_string(trim($_POST['mobile']));
    $c_pincode = $conn->real_escape_string(trim($_POST['pincode']));

    $dup_check = $conn->query("SELECT id FROM citizen_registry WHERE aadhaar_no = '$c_aadhaar'");
    if ($dup_check && $dup_check->num_rows > 0) {
        $registry_msg = "<div style='color:#991b1b; background:#fee2e2; padding:10px; border-radius:4px; margin-bottom:15px; font-weight:bold;'>Record with this Aadhaar number already exists in the registry.</div>";
    } else {
        if ($conn->query("INSERT INTO citizen_registry (citizen_name, aadhaar_no, mobile, pincode) VALUES ('$c_name', '$c_aadhaar', '$c_mobile', '$c_pincode')")) {
            $registry_msg = "<div style='color:#166534; background:#dcfce7; padding:10px; border-radius:4px; margin-bottom:15px; font-weight:bold;'>Resident added to verification registry.</div>";
        }
    }
}

// 2. Delete Citizen from Verification Registry
if (isset($_POST['delete_citizen'])) {
    $cit_id = (int)$_POST['citizen_id'];
    $conn->query("DELETE FROM citizen_registry WHERE id = $cit_id");
    $registry_msg = "<div style='color:#166534; background:#dcfce7; padding:10px; border-radius:4px; margin-bottom:15px; font-weight:bold;'>Resident record deleted from registry.</div>";
}

// 3. Add Inventory
if (isset($_POST['add_inventory'])) {
    $item = $conn->real_escape_string($_POST['item_name']);
    $cat = $conn->real_escape_string($_POST['category']);
    $qty = (int)$_POST['stock'];
    $conn->query("INSERT INTO inventory (item_name, category, stock) VALUES ('$item', '$cat', $qty)");
}

// 4. Delete Inventory
if (isset($_POST['delete_inventory'])) {
    $inv_id = (int)$_POST['inv_id'];
    $conn->query("DELETE FROM inventory WHERE id = $inv_id");
}

// 5. Update Grievance & Multi-Quantity Stock Engine
if (isset($_POST['update_grievance'])) {
    $id = (int)$_POST['complaint_id'];
    $new_status = $conn->real_escape_string($_POST['status']);
    $new_qtys = isset($_POST['assigned_qty']) ? $_POST['assigned_qty'] : []; 
    
    $check_query = $conn->query("SELECT assigned_item FROM complaints WHERE id = $id");
    $old_items_str = 'None';
    
    if ($check_query && $check_query->num_rows > 0) {
        $row = $check_query->fetch_assoc();
        $old_items_str = $row['assigned_item'];
    }
    
    $old_items = [];
    if ($old_items_str && $old_items_str !== 'None') {
        $decoded = json_decode($old_items_str, true);
        if (is_array($decoded)) {
            $old_items = $decoded;
        } else {
            $arr = array_map('trim', explode(',', $old_items_str));
            foreach($arr as $itm) { if(!empty($itm)) $old_items[$itm] = 1; }
        }
    }

    $final_items = [];
    $all_items = array_unique(array_merge(array_keys($old_items), array_keys($new_qtys)));

    foreach ($all_items as $item_name) {
        $old_q = isset($old_items[$item_name]) ? (int)$old_items[$item_name] : 0;
        $new_q = isset($new_qtys[$item_name]) ? (int)$new_qtys[$item_name] : 0;
        
        if ($new_q > 0) {
            $final_items[$item_name] = $new_q;
        }
        
        $diff = $new_q - $old_q;
        
        if ($diff != 0) {
            $safe_item = $conn->real_escape_string($item_name);
            $conn->query("UPDATE inventory SET stock = stock - ($diff) WHERE item_name = '$safe_item'");
        }
    }

    $final_assigned_str = empty($final_items) ? 'None' : $conn->real_escape_string(json_encode($final_items));
    $conn->query("UPDATE complaints SET status = '$new_status', assigned_item = '$final_assigned_str' WHERE id = $id");
}

// 6. Delete Complaint
if (isset($_POST['delete_complaint'])) {
    $id = (int)$_POST['complaint_id'];
    
    $img_query = $conn->query("SELECT media_path FROM complaints WHERE id = $id");
    if ($img_query && $img_query->num_rows > 0) {
        $img_check = $img_query->fetch_assoc();
        if (!empty($img_check['media_path']) && file_exists($img_check['media_path'])) {
            unlink($img_check['media_path']); 
        }
    }
    $conn->query("DELETE FROM complaints WHERE id = $id");
}

// Fetch Data
$active_complaints = $conn->query("SELECT * FROM complaints WHERE status != 'Resolved' ORDER BY created_at DESC");
$resolved_complaints = $conn->query("SELECT * FROM complaints WHERE status = 'Resolved' ORDER BY created_at DESC");
$inventory_db = $conn->query("SELECT * FROM inventory ORDER BY category ASC");
$citizens_db = $conn->query("SELECT * FROM citizen_registry ORDER BY pincode ASC, id DESC");

$inv_list = [];
$inv_string_for_ai = "";
if ($inventory_db && $inventory_db->num_rows > 0) {
    while($inv = $inventory_db->fetch_assoc()) {
        $inv_list[] = $inv;
        if($inv['stock'] > 0) {
            $inv_string_for_ai .= $inv['item_name'] . ", ";
        }
    }
    $inventory_db->data_seek(0);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | Panchayat System</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .checklist-box { border: 1px solid #cbd5e1; border-radius: 4px; padding: 10px; max-height: 140px; overflow-y: auto; background: #fff; font-size: 0.9rem; }
        .qty-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; padding-bottom: 8px; border-bottom: 1px solid #f1f5f9; }
        .qty-row:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
        .qty-input { width: 60px; padding: 4px; border: 1px solid #cbd5e1; border-radius: 4px; text-align: center; }
        .scroll-table-wrap { max-height: 320px; overflow-y: auto; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
    </style>
</head>
<body style="background-color: #e2e8f0;">
    <nav class="navbar" style="background-color: #0f4a8a; color: white;">
        <div class="container" style="display:flex; justify-content:space-between; align-items:center;">
            <h1 class="lang" data-en="Panchayat Admin Portal" data-hi="पंचायत एडमिन पोर्टल" style="color: white;">Panchayat Admin Portal</h1>
            <div style="display:flex; gap: 15px; align-items:center;">
                <button id="langToggle" onclick="toggleLanguage()" style="background:#f97316; color:#fff; padding:4px 12px; border:none; border-radius:4px; cursor:pointer; font-weight:bold;">हिंदी</button>
                <a href="admin.php?logout=true" class="lang" data-en="Logout" data-hi="लॉग आउट" style="color:#f97316; font-weight:bold; text-decoration:none;">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container section dashboard-grid">

        <!-- CITIZEN VERIFICATION REGISTRY MANAGEMENT -->
        <div>
            <h2 class="section-title lang" data-en="Citizen Verification Registry" data-hi="नागरिक सत्यापन रजिस्ट्री">Citizen Verification Registry</h2>
            <?php echo $registry_msg; ?>
            <div style="background:white; padding:20px; border-radius:8px; margin-bottom:20px; box-shadow:0 2px 4px rgba(0,0,0,0.05);">
                <form method="POST" style="display:flex; gap:15px; align-items:flex-end; flex-wrap:wrap;">
                    <div>
                        <label class="lang" data-en="Resident Name" data-hi="निवासी का नाम">Resident Name</label><br>
                        <input type="text" name="citizen_name" required>
                    </div>
                    <div>
                        <label class="lang" data-en="Aadhaar Number (12 Digits)" data-hi="आधार नंबर (12 अंक)">Aadhaar Number (12 Digits)</label><br>
                        <input type="text" name="aadhaar_no" pattern="[0-9]{12}" maxlength="12" placeholder="12-digit ID" required style="width:170px;">
                    </div>
                    <div>
                        <label class="lang" data-en="Linked Mobile (10 Digits)" data-hi="लिंक्ड मोबाइल (10 अंक)">Linked Mobile (10 Digits)</label><br>
                        <input type="tel" name="mobile" pattern="[0-9]{10}" maxlength="10" placeholder="10-digit mobile" required style="width:150px;">
                    </div>
                    <div>
                        <label class="lang" data-en="Pincode (6 Digits)" data-hi="पिनकोड (6 अंक)">Pincode (6 Digits)</label><br>
                        <input type="text" name="pincode" pattern="[0-9]{6}" maxlength="6" placeholder="e.g. 452001" required style="width:120px;">
                    </div>
                    <button type="submit" name="add_citizen" class="btn-primary lang" data-en="Add Resident" data-hi="निवासी जोड़ें" style="margin-top:0; width:auto;">Add Resident</button>
                </form>
            </div>

            <div class="scroll-table-wrap">
                <table class="admin-table reg-table">
                    <thead>
                        <tr>
                            <th class="lang" data-en="Resident Name" data-hi="निवासी का नाम">Resident Name</th>
                            <th class="lang" data-en="Aadhaar Number" data-hi="आधार नंबर">Aadhaar Number</th>
                            <th class="lang" data-en="Linked Mobile" data-hi="लिंक्ड मोबाइल">Linked Mobile</th>
                            <th class="lang" data-en="Pincode" data-hi="पिनकोड">Pincode</th>
                            <th class="lang" data-en="Action" data-hi="कार्रवाई">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($citizens_db && $citizens_db->num_rows > 0): ?>
                            <?php while($cit = $citizens_db->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($cit['citizen_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($cit['aadhaar_no']); ?></td>
                                <td><?php echo htmlspecialchars($cit['mobile']); ?></td>
                                <td><?php echo htmlspecialchars($cit['pincode']); ?></td>
                                <td>
                                    <form method="POST" onsubmit="return confirm('Delete this resident record?');">
                                        <input type="hidden" name="citizen_id" value="<?php echo $cit['id']; ?>">
                                        <button type="submit" name="delete_citizen" class="lang" data-en="Delete" data-hi="हटाएं" style="background:#dc2626; color:white; border:none; padding:4px 10px; border-radius:4px; font-weight:bold; cursor:pointer;">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center;">No resident records found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- INVENTORY PORTAL -->
        <div>
            <h2 class="section-title lang" data-en="Inventory Management" data-hi="इन्वेंटरी प्रबंधन">Inventory Management</h2>
            <div style="background:white; padding:20px; border-radius:8px; margin-bottom:20px; box-shadow:0 2px 4px rgba(0,0,0,0.05);">
                <form method="POST" style="display:flex; gap:15px; align-items:flex-end; flex-wrap:wrap;">
                    <div>
                        <label class="lang" data-en="Item Name" data-hi="आइटम का नाम">Item Name</label><br>
                        <input type="text" name="item_name" required>
                    </div>
                    <div>
                        <label class="lang" data-en="Category" data-hi="श्रेणी">Category</label><br>
                        <select name="category" style="padding:10px;" required>
                            <option value="Plumbing">Plumbing</option>
                            <option value="Electrical">Electrical</option>
                            <option value="Hardware">Hardware</option>
                            <option value="Sanitation">Sanitation</option>
                            <option value="Animal Control">Animal Control</option>
                            <option value="Construction">Construction</option>
                        </select>
                    </div>
                    <div>
                        <label class="lang" data-en="Stock Qty" data-hi="स्टॉक मात्रा">Stock Qty</label><br>
                        <input type="number" name="stock" min="1" required style="width:100px;">
                    </div>
                    <button type="submit" name="add_inventory" class="btn-primary lang" data-en="Add Item" data-hi="आइटम जोड़ें" style="margin-top:0; width:auto;">Add Item</button>
                </form>
            </div>

            <div style="overflow-x: auto;">
                <table class="admin-table inv-table">
                    <thead>
                        <tr>
                            <th class="lang" data-en="Item Name" data-hi="आइटम का नाम">Item Name</th>
                            <th class="lang" data-en="Category" data-hi="श्रेणी">Category</th>
                            <th class="lang" data-en="Available Stock" data-hi="उपलब्ध स्टॉक">Available Stock</th>
                            <th class="lang" data-en="Action" data-hi="कार्रवाई">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($inv_list) > 0): ?>
                            <?php foreach($inv_list as $item): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($item['item_name']); ?></strong></td>
                                <td><?php echo $item['category']; ?></td>
                                <td>
                                    <span style="font-weight:bold; color:<?php echo $item['stock'] > 5 ? 'green' : 'red'; ?>">
                                        <?php echo $item['stock']; ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" onsubmit="return confirm('Delete this inventory item?');">
                                        <input type="hidden" name="inv_id" value="<?php echo $item['id']; ?>">
                                        <button type="submit" name="delete_inventory" class="lang" data-en="Delete" data-hi="हटाएं" style="background:#dc2626; color:white; border:none; padding:4px 10px; border-radius:4px; font-weight:bold; cursor:pointer;">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center;">No inventory items found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ACTIVE GRIEVANCES -->
        <div>
            <h2 class="section-title lang" data-en="Active Grievances" data-hi="सक्रिय शिकायतें">Active Grievances</h2>
            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th class="lang" data-en="Tracking ID" data-hi="ट्रैकिंग आईडी">Tracking ID</th>
                            <th class="lang" data-en="Citizen Details" data-hi="नागरिक विवरण">Citizen Details</th>
                            <th class="lang" data-en="Issue & AI Analysis" data-hi="समस्या और एआई विश्लेषण">Issue & AI Analysis</th>
                            <th class="lang" data-en="Action & Assignment" data-hi="कार्रवाई और असाइनमेंट">Action & Assignment</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($active_complaints && $active_complaints->num_rows > 0): ?>
                            <?php while($row = $active_complaints->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo $row['tracking_id']; ?></strong><br><small><?php echo date("d M, Y", strtotime($row['created_at'])); ?></small></td>
                                <td><?php echo htmlspecialchars($row['full_name']); ?><br>Ph: <?php echo htmlspecialchars($row['mobile']); ?><br>Pincode: <?php echo htmlspecialchars($row['ward']); ?></td>
                                <td style="max-width: 300px;">
                                    <strong><?php echo htmlspecialchars($row['category']); ?></strong><br>
                                    <?php 
                                        $loc_parts = explode(" | ", $row['manual_location']);
                                        $loc_text = $loc_parts[0];
                                        $loc_gps = isset($loc_parts[1]) ? $loc_parts[1] : "";
                                    ?>
                                    Loc: <?php echo htmlspecialchars($loc_text); ?><br>
                                    <?php if($loc_gps): ?>
                                        <a href="https://www.google.com/maps/search/?api=1&query=<?php echo urlencode($loc_gps); ?>" target="_blank" class="lang" data-en="View Exact Map Pin" data-hi="सटीक मैप पिन देखें" style="color:#d97706; font-size:0.85rem; font-weight:bold; text-decoration:underline;">View Exact Map Pin</a><br>
                                    <?php endif; ?>
                                    
                                    <small id="desc-<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['description']); ?></small><br>
                                    
                                    <?php if(!empty($row['media_path'])): ?>
                                        <a href="<?php echo htmlspecialchars($row['media_path']); ?>" target="_blank" class="lang" data-en="View Photo" data-hi="फोटो देखें" style="color:#0f4a8a; font-size:0.85rem; font-weight:bold; text-decoration:underline; display:inline-block; margin-top:5px;">View Photo</a><br>
                                    <?php endif; ?>
                                    
                                    <button type="button" class="lang" data-en="Analyze with AI" data-hi="एआई से विश्लेषण करें" onclick="analyzeAI(<?php echo $row['id']; ?>)" style="background:#8b5cf6; color:white; border:none; padding:4px 8px; font-size: 0.8rem; border-radius:4px; cursor:pointer; margin-top:5px;">
                                        Analyze with AI
                                    </button>
                                    
                                    <div id="ai-result-<?php echo $row['id']; ?>" class="ai-result"></div>
                                </td>
                                <td>
                                    <form method="POST" style="display:flex; flex-direction:column; gap:10px;">
                                        <input type="hidden" name="complaint_id" value="<?php echo $row['id']; ?>">
                                        
                                        <select name="status" style="padding:5px; border-radius:4px; border:1px solid #cbd5e1;">
                                            <option value="Pending" class="lang" data-en="Status: Pending" data-hi="स्थिति: लंबित" <?php if($row['status']=='Pending') echo 'selected'; ?>>Status: Pending</option>
                                            <option value="In Progress" class="lang" data-en="Status: In Progress" data-hi="स्थिति: प्रगति पर" <?php if($row['status']=='In Progress') echo 'selected'; ?>>Status: In Progress</option>
                                            <option value="Resolved" class="lang" data-en="Status: Resolved" data-hi="स्थिति: समाधान हो गया" <?php if($row['status']=='Resolved') echo 'selected'; ?>>Status: Resolved</option>
                                        </select>

                                        <div class="checklist-box">
                                            <strong class="lang" data-en="Assign Quantities:" data-hi="मात्रा असाइन करें:" style="font-size:0.8rem; color:#64748b; display:block; margin-bottom:5px;">Assign Quantities:</strong>
                                            <?php 
                                                $assigned_str = isset($row['assigned_item']) ? $row['assigned_item'] : 'None';
                                                $old_assigned = [];
                                                if ($assigned_str && $assigned_str !== 'None') {
                                                    $decoded = json_decode($assigned_str, true);
                                                    if (is_array($decoded)) {
                                                        $old_assigned = $decoded;
                                                    } else {
                                                        $arr = array_map('trim', explode(',', $assigned_str));
                                                        foreach($arr as $itm) { if(!empty($itm)) $old_assigned[$itm] = 1; }
                                                    }
                                                }
                                                
                                                foreach($inv_list as $item): 
                                                    $itemName = $item['item_name'];
                                                    $old_q = isset($old_assigned[$itemName]) ? (int)$old_assigned[$itemName] : 0;
                                                    $max_q = $item['stock'] + $old_q; 
                                            ?>
                                                <div class="qty-row">
                                                    <label style="font-size: 0.8rem; margin: 0; flex: 1;">
                                                        <?php echo htmlspecialchars($itemName); ?> 
                                                        <span style="color:#f97316; font-weight:bold;">(Stock: <?php echo $item['stock']; ?>)</span>
                                                    </label>
                                                    <input type="number" class="qty-input" name="assigned_qty[<?php echo htmlspecialchars($itemName); ?>]" value="<?php echo $old_q; ?>" min="0" max="<?php echo $max_q; ?>">
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        
                                        <button type="submit" name="update_grievance" class="lang" data-en="Save Changes" data-hi="बदलाव सेव करें" style="background:#0f4a8a; color:white; border:none; padding:5px 10px; cursor:pointer; border-radius:4px; width:100%; font-weight:bold;">Save Changes</button>
                                    </form>

                                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this grievance?');" style="margin-top: 5px;">
                                        <input type="hidden" name="complaint_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" name="delete_complaint" class="lang" data-en="Delete Complaint" data-hi="शिकायत हटाएं" style="background:#dc2626; color:white; border:none; padding:5px 10px; cursor:pointer; border-radius:4px; width:100%; font-weight:bold;">Delete Complaint</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center;">No active complaints found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- RESOLVED / ASSIGNMENT RECORD -->
        <div style="margin-top: 20px;">
            <h2 class="section-title lang" data-en="Assignment Record (Resolved)" data-hi="असाइनमेंट रिकॉर्ड (समाधान हो गया)">Assignment Record (Resolved)</h2>
            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th class="lang" data-en="Tracking ID" data-hi="ट्रैकिंग आईडी">Tracking ID</th>
                            <th class="lang" data-en="Location" data-hi="स्थान">Location</th>
                            <th class="lang" data-en="Items Assigned & Consumed" data-hi="असाइन किए गए आइटम">Items Assigned & Consumed</th>
                            <th class="lang" data-en="Action" data-hi="कार्रवाई">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($resolved_complaints && $resolved_complaints->num_rows > 0): ?>
                            <?php while($row = $resolved_complaints->fetch_assoc()): ?>
                            <tr style="background-color: #f8fafc;">
                                <td><strong><?php echo $row['tracking_id']; ?></strong><br><small><?php echo date("d M, Y", strtotime($row['created_at'])); ?></small></td>
                                <td>
                                    <?php 
                                        $loc_parts = explode(" | ", $row['manual_location']);
                                        $loc_text = $loc_parts[0];
                                        $loc_gps = isset($loc_parts[1]) ? $loc_parts[1] : "";
                                        echo htmlspecialchars($loc_text); 
                                    ?>
                                    <br>
                                    <?php if($loc_gps): ?>
                                        <a href="https://www.google.com/maps/search/?api=1&query=<?php echo urlencode($loc_gps); ?>" target="_blank" class="lang" data-en="View Exact Map Pin" data-hi="सटीक मैप पिन देखें" style="color:#d97706; font-size:0.85rem; font-weight:bold; text-decoration:underline;">View Exact Map Pin</a>
                                    <?php endif; ?>
                                </td>
                                <td style="color:#0f4a8a; font-size: 0.9rem; font-weight:bold;">
                                    <?php 
                                        $assigned_str = isset($row['assigned_item']) ? $row['assigned_item'] : 'None';
                                        if ($assigned_str === 'None' || empty($assigned_str)) {
                                            echo "None";
                                        } else {
                                            $decoded = json_decode($assigned_str, true);
                                            if (is_array($decoded)) {
                                                $out = [];
                                                foreach($decoded as $name => $qty) {
                                                    $out[] = htmlspecialchars($name) . " <span style='color:#dc2626;'>(x" . $qty . ")</span>";
                                                }
                                                echo implode("<br>", $out);
                                            } else {
                                                echo htmlspecialchars($assigned_str); 
                                            }
                                        }
                                    ?>
                                </td>
                                <td>
                                    <form method="POST" onsubmit="return confirm('Delete this resolved record permanently?');">
                                        <input type="hidden" name="complaint_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" name="delete_complaint" class="lang" data-en="Delete Record" data-hi="रिकॉर्ड हटाएं" style="background:#dc2626; color:white; border:none; padding:5px 10px; cursor:pointer; border-radius:4px; font-weight:bold;">Delete Record</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="lang" data-en="No resolved records yet." data-hi="अभी तक कोई रिकॉर्ड नहीं है।" style="text-align:center;">No resolved records yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script>
    let currentLang = localStorage.getItem('panchayat_lang') || 'en';
    const availableInventory = "<?php echo addslashes($inv_string_for_ai); ?>";

    window.onload = function() {
        applyLanguage(currentLang);
    };

    function toggleLanguage() {
        currentLang = currentLang === 'en' ? 'hi' : 'en';
        localStorage.setItem('panchayat_lang', currentLang);
        applyLanguage(currentLang);
    }

    function applyLanguage(lang) {
        document.querySelectorAll('.lang').forEach(el => {
            if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
                if (el.placeholder) el.placeholder = el.getAttribute(`data-${lang}`);
            } else {
                el.innerText = el.getAttribute(`data-${lang}`);
            }
        });
        document.getElementById('langToggle').innerText = lang === 'en' ? 'हिंदी' : 'English';
    }

    function analyzeAI(complaintId) {
        const textElem = document.getElementById('desc-' + complaintId);
        const resultBox = document.getElementById('ai-result-' + complaintId);
        const originalText = textElem.innerText;
        
        resultBox.style.display = 'block';
        resultBox.innerHTML = currentLang === 'en' ? "Processing AI Analysis..." : "एआई विश्लेषण की प्रक्रिया चल रही है...";

        const formData = new FormData();
        formData.append('text', originalText);
        formData.append('inventory', availableInventory);
        formData.append('lang', currentLang);

        fetch('ai_helper.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())
        .then(data => {
            let title = currentLang === 'en' ? 'AI Analysis:' : 'एआई विश्लेषण:';
            resultBox.innerHTML = `<strong>${title}</strong><br>${data.replace(/\|/g, '<br>')}`;
        })
        .catch(error => {
            resultBox.innerHTML = currentLang === 'en' ? "AI request failed." : "एआई अनुरोध विफल रहा।";
        });
    }
    </script>
</body>
</html>