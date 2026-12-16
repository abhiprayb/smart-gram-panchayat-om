<?php
require 'db.php';

$pincodes = ['452001', '452010', '453331', '453441', '453551'];

$names = [
    // Pincode 452001 (10 members)
    'Ramesh Sharma', 'Sunita Verma', 'Mahesh Patel', 'Kavita Yadav', 'Suresh Tiwari',
    'Anita Joshi', 'Rajesh Chouhan', 'Meena Rathore', 'Dinesh Solanki', 'Pooja Malviya',
    // Pincode 452010 (10 members)
    'Mukesh Parmar', 'Rekha Sisodia', 'Kamlesh Nagar', 'Seema Prajapati', 'Naresh Kushwah',
    'Geeta Sen', 'Santosh Thakur', 'Asha Mandloi', 'Vinod Dubey', 'Savita Gurjar',
    // Pincode 453331 (10 members)
    'Ashok Patidar', 'Lalita Jat', 'Prakash Gehlot', 'Nirmala Soni', 'Deepak Vishwakarma',
    'Kiran Panwar', 'Manoj Choudhary', 'Usha Khandelwal', 'Harish Bairagi', 'Sangeeta Silawat',
    // Pincode 453441 (10 members)
    'Rakesh Bhilala', 'Mamta Ahirwar', 'Yogesh Parihar', 'Sarita Tomar', 'Jitendra Dixit',
    'Vandana Agrawal', 'Kailash Meena', 'Babita Paliwal', 'Omprakash Sahu', 'Nandini Trivedi',
    // Pincode 453551 (10 members)
    'Subhash Baghel', 'Archana Mahajan', 'Brijesh Shrivastava', 'Manju Chaturvedi', 'Govind Patle',
    'Shobha Dwivedi', 'Lokesh Banjara', 'Pushpa Kori', 'Devendra Songara', 'Chanda Lodhi'
];

$count_res = $conn->query("SELECT COUNT(*) as total FROM citizen_registry");
$existing = ($count_res) ? (int)$count_res->fetch_assoc()['total'] : 0;

if ($existing == 0) {
    foreach ($names as $index => $name) {
        $pincode = $pincodes[intdiv($index, 10)];
        $aadhaar = rand(2000, 8999) . rand(1000, 9999) . rand(1000, 9999);
        $mobile = '9' . rand(100000000, 999999999);
        
        $safe_name = $conn->real_escape_string(ucwords($name));
        $conn->query("INSERT IGNORE INTO citizen_registry (citizen_name, aadhaar_no, mobile, pincode) 
                      VALUES ('$safe_name', '$aadhaar', '$mobile', '$pincode')");
    }
    $status_msg = "Successfully inserted 50 sample residents across 5 pincodes.";
} else {
    $status_msg = "Registry already contains $existing residents.";
}

$all_citizens = $conn->query("SELECT * FROM citizen_registry ORDER BY pincode ASC, id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Panchayat Citizen Registry (Test Data)</title>
    <link rel="stylesheet" href="style.css">
</head>
<body style="padding: 30px; background: #f4f7f9;">
    <div class="container">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h2 class="section-title" style="margin-bottom:0;">Sample Citizen Verification Registry</h2>
            <a href="index.php" class="btn-primary" style="width:auto; margin:0; text-decoration:none;">Go to Portal</a>
        </div>
        <p style="background:#dcfce7; color:#166534; padding:10px; border-radius:5px; font-weight:bold; margin-bottom:20px;">
            <?php echo $status_msg; ?> Use any matching combination below to submit a verified complaint.
        </p>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Resident Name</th>
                    <th>Aadhaar Number</th>
                    <th>Linked Mobile</th>
                    <th>Pincode</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $all_citizens->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo htmlspecialchars($row['citizen_name']); ?></td>
                    <td><strong><?php echo htmlspecialchars($row['aadhaar_no']); ?></strong></td>
                    <td><?php echo htmlspecialchars($row['mobile']); ?></td>
                    <td><?php echo htmlspecialchars($row['pincode']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>