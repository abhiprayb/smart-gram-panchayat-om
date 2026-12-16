<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'db.php';
$message = "";

// Form Submission & Verification Logic
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_complaint'])) {
    $fullName = $conn->real_escape_string(trim($_POST['fullName']));
    $aadhaar_no = $conn->real_escape_string(trim($_POST['aadhaar_no']));
    $mobile = $conn->real_escape_string(trim($_POST['mobile']));
    $district = $conn->real_escape_string(trim($_POST['district']));
    $ward = $conn->real_escape_string(trim($_POST['ward']));
    $category = $conn->real_escape_string($_POST['category']);
    $description = $conn->real_escape_string($_POST['description']);
    
    $pincode_to_check = trim($_POST['ward']);
    if (preg_match('/\b\d{6}\b/', $pincode_to_check, $matches)) {
        $pincode_to_check = $matches[0];
    }
    $pincode_safe = $conn->real_escape_string($pincode_to_check);

    // Verify Aadhaar, Mobile, and Pincode against Citizen Registry
    $verify_sql = "SELECT citizen_name FROM citizen_registry 
                   WHERE aadhaar_no = '$aadhaar_no' 
                   AND mobile = '$mobile' 
                   AND pincode = '$pincode_safe'";
    $verify_res = $conn->query($verify_sql);

    if ($verify_res && $verify_res->num_rows > 0) {
        $verified_name = $fullName . " (Verified)";
        
        $text_location = $conn->real_escape_string($_POST['manual_location']);
        $gps_coords = isset($_POST['gps_coords']) ? $conn->real_escape_string($_POST['gps_coords']) : "";
        $manual_location = $text_location . ($gps_coords ? " | " . $gps_coords : "");
        
        $tracking_id = "GP-" . rand(10000, 99999); 
        
        $mediaPath = "";
        if (isset($_FILES['mediaUpload']) && $_FILES['mediaUpload']['error'] == 0) {
            $targetDir = "uploads/";
            if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
            $fileName = time() . "_" . basename($_FILES["mediaUpload"]["name"]);
            $targetFilePath = $targetDir . $fileName;
            if (move_uploaded_file($_FILES["mediaUpload"]["tmp_name"], $targetFilePath)) {
                $mediaPath = $targetFilePath;
            }
        }

        $sql = "INSERT INTO complaints (tracking_id, full_name, mobile, district, ward, category, manual_location, description, media_path) 
                VALUES ('$tracking_id', '$verified_name', '$mobile', '$district', '$ward', '$category', '$manual_location', '$description', '$mediaPath')";
        
        if ($conn->query($sql) === TRUE) {
            $message = "<div class='lang' data-en='Citizen Verified. Grievance Submitted Successfully. Your Tracking ID is: $tracking_id' data-hi='नागरिक सत्यापित। शिकायत सफलतापूर्वक जमा की गई। आपकी ट्रैकिंग आईडी है: $tracking_id' style='color: #166534; background: #dcfce7; padding: 12px; border-radius: 5px; text-align: center; margin-bottom: 20px; font-weight: bold; border: 1px solid #86efac;'>
                            Citizen Verified. Grievance Submitted Successfully. Your Tracking ID is: $tracking_id
                        </div>";
        } else {
            $message = "<div class='lang' data-en='Database error while submitting grievance.' data-hi='शिकायत जमा करते समय डेटाबेस त्रुटि।' style='color: #991b1b; background: #fee2e2; padding: 12px; border-radius: 5px; text-align: center; margin-bottom: 20px; font-weight: bold;'>Database error while submitting grievance.</div>";
        }
    } else {
        $message = "<div class='lang' data-en='Verification Failed: Aadhaar number, Mobile number, or Pincode does not match Panchayat records.' data-hi='सत्यापन विफल: आधार नंबर, मोबाइल नंबर या पिनकोड पंचायत रिकॉर्ड से मेल नहीं खाता है।' style='color: #991b1b; background: #fee2e2; padding: 12px; border-radius: 5px; text-align: center; margin-bottom: 20px; font-weight: bold; border: 1px solid #fca5a5;'>
                        Verification Failed: Aadhaar number, Mobile number, or Pincode does not match Panchayat records.
                    </div>";
    }
}

// Delivery-Style Vertical Tracking Logic
$trackData = null;
$trackError = "";
if (isset($_POST['track_status'])) {
    $raw_input = trim($_POST['track_id']);
    
    if (strpos(strtoupper($raw_input), 'GP-') !== 0) {
        $raw_input = 'GP-' . $raw_input;
    } else {
        $raw_input = strtoupper($raw_input);
    }
    
    $tid = $conn->real_escape_string($raw_input);
    $res = $conn->query("SELECT tracking_id, category, status, assigned_item, created_at FROM complaints WHERE tracking_id = '$tid'");
    
    if ($res && $res->num_rows > 0) {
        $trackData = $res->fetch_assoc();
    } else {
        $trackError = "<p class='lang' data-en='Invalid Tracking ID. Please check and try again.' data-hi='अमान्य ट्रैकिंग आईडी। कृपया जांचें और पुनः प्रयास करें।' style='margin-top:15px; color:#dc2626; font-weight:bold;'>Invalid Tracking ID. Please check and try again.</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Gram Panchayat | Grievance Portal</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body>
    <div class="gov-banner">
        <div class="container" style="display:flex; justify-content:space-between; align-items:center;">
            <span class="lang" data-en="Government of India | Rural Development" data-hi="भारत सरकार | ग्रामीण विकास विभाग">Government of India | Rural Development</span>
            <div style="display:flex; gap: 15px; align-items:center;">
                <button id="langToggle" onclick="toggleLanguage()" style="background:#f97316; color:#fff; padding:4px 12px; border:none; border-radius:4px; cursor:pointer; font-weight:bold;">हिंदी</button>
                <a href="admin.php" style="color:white; text-decoration:none;" class="lang" data-en="Admin Login" data-hi="एडमिन लॉगिन">Admin Login</a>
            </div>
        </div>
    </div>

    <nav class="navbar">
        <div class="container" style="display:flex; justify-content:space-between; align-items:center;">
            <div style="display:flex; align-items:center; gap:15px;">
                <div>
                    <h1 class="lang" style="color:#0f4a8a; font-size:1.5rem;" data-en="Smart Gram Panchayat" data-hi="स्मार्ट ग्राम पंचायत">Smart Gram Panchayat</h1>
                    <p class="lang" style="color:#64748b; font-size:0.85rem;" data-en="Operation & Maintenance System" data-hi="संचालन और रखरखाव प्रणाली">Operation & Maintenance System</p>
                </div>
            </div>
        </div>
    </nav>

    <section class="container section">
        <h2 class="section-title lang" data-en="Register Public Grievance" data-hi="सार्वजनिक शिकायत दर्ज करें">Register Public Grievance</h2>
        
        <?php echo $message; ?>

        <div class="form-card">
            <form method="POST" action="index.php" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="input-group">
                        <label class="lang" data-en="Full Name" data-hi="पूरा नाम">Full Name</label>
                        <input type="text" name="fullName" required>
                    </div>
                    <div class="input-group">
                        <label class="lang" data-en="Aadhaar Number (12 Digits)" data-hi="आधार नंबर (12 अंक)">Aadhaar Number (12 Digits)</label>
                        <input type="text" name="aadhaar_no" pattern="[0-9]{12}" maxlength="12" placeholder="Enter 12-digit ID" required class="lang" data-en="Enter 12-digit ID" data-hi="12 अंकों का नंबर दर्ज करें">
                    </div>

                    <div class="input-group">
                        <label class="lang" data-en="Linked Mobile Number" data-hi="लिंक्ड मोबाइल नंबर">Linked Mobile Number</label>
                        <input type="tel" name="mobile" pattern="[0-9]{10}" maxlength="10" required>
                    </div>
                    <div class="input-group">
                        <label class="lang" data-en="Pincode (6 Digits)" data-hi="पिनकोड (6 अंक)">Pincode (6 Digits)</label>
                        <input type="text" id="ward" name="ward" pattern="[0-9]{6}" maxlength="6" placeholder="e.g. 452001" required class="lang" data-en="e.g. 452001" data-hi="उदा. 452001">
                    </div>

                    <div class="input-group">
                        <label class="lang" data-en="District / Village" data-hi="जिला / गाँव">District / Village</label>
                        <input type="text" id="district" name="district" required>
                    </div>
                    <div class="input-group">
                        <label class="lang" data-en="Grievance Category" data-hi="शिकायत की श्रेणी">Grievance Category</label>
                        <select name="category" required>
                            <option value="" disabled selected class="lang" data-en="Select an issue..." data-hi="एक समस्या चुनें...">Select an issue...</option>
                            <option value="Water Leakage">Water Leakage / पाइपलाइन लीकेज</option>
                            <option value="Street Light">Street Light / स्ट्रीट लाइट खराब</option>
                            <option value="Potholes">Potholes / सड़क पर गड्ढे</option>
                            <option value="Stray Animals">Stray Animals / आवारा पशु</option>
                            <option value="Others">Others / अन्य</option>
                        </select>
                    </div>

                    <div class="input-group full-width">
                        <label class="lang" data-en="Location / Landmark Address" data-hi="स्थान / लैंडमार्क का पता">Location / Landmark Address</label>
                        <div style="display: flex; gap: 10px;">
                            <input type="text" id="manual_location" name="manual_location" placeholder="Type city or pincode and click Find" required style="flex: 1;">
                            <button type="button" onclick="searchAddress()" class="lang" data-en="Find on Map" data-hi="नक्शे पर खोजें" style="background-color: #475569; color: white; border: none; padding: 10px 15px; border-radius: 4px; cursor: pointer; font-weight: bold; white-space: nowrap;">Find on Map</button>
                        </div>
                        <input type="hidden" id="gps_coords" name="gps_coords">
                    </div>

                    <div class="input-group full-width">
                        <label class="lang" data-en="Adjust Pin to Exact Location" data-hi="पिन को सटीक स्थान पर सेट करें">Adjust Pin to Exact Location</label>
                        <div id="map" style="height: 300px; width: 100%; border: 1px solid #cbd5e1; border-radius: 4px; z-index: 1;"></div>
                        <p class="lang" data-en="Drag the pin to your exact location." data-hi="अपने सटीक स्थान पर पिन खींचें।" style="font-size: 0.8rem; color: #64748b; margin-top: 5px;">Drag the pin to your exact location.</p>
                    </div>
                    
                    <div class="input-group">
                        <label class="lang" data-en="Upload Photo" data-hi="फोटो अपलोड करें">Upload Photo</label>
                        <input type="file" name="mediaUpload" accept="image/*">
                    </div>
                    <div class="input-group full-width">
                        <label class="lang" data-en="Detailed Description" data-hi="विस्तृत विवरण">Detailed Description</label>
                        <textarea name="description" rows="4" required></textarea>
                    </div>
                </div>
                <button type="submit" name="submit_complaint" class="btn-primary lang" data-en="Verify & Submit Grievance" data-hi="सत्यापित करें और शिकायत जमा करें">Verify & Submit Grievance</button>
            </form>
        </div>
    </section>

    <section class="container section bg-light" id="tracking-section">
        <h2 class="section-title lang" data-en="Track Grievance Status" data-hi="शिकायत की स्थिति ट्रैक करें">Track Grievance Status</h2>
        <form method="POST" class="track-card">
            <input type="text" name="track_id" placeholder="Enter ID (e.g. 12345)" required style="padding:10px; flex:1;" class="lang" data-en="Enter ID (e.g. 12345)" data-hi="आईडी दर्ज करें (उदा. 12345)">
            <button type="submit" name="track_status" class="btn-primary lang" data-en="Check" data-hi="चेक करें" style="margin:0; width:auto;">Check</button>
        </form>

        <?php echo $trackError; ?>

        <?php if ($trackData): 
            $st = $trackData['status'];
            $submittedDate = date("d M Y, h:i A", strtotime($trackData['created_at']));
            
            $step1Class = "done";
            $step2Class = ($st === 'Resolved') ? "done" : (($st === 'In Progress') ? "current" : "");
            $step3Class = ($st === 'Resolved') ? "done" : "";

            $itemsDisplay = "";
            if (!empty($trackData['assigned_item']) && $trackData['assigned_item'] !== 'None') {
                $decoded = json_decode($trackData['assigned_item'], true);
                if (is_array($decoded) && count($decoded) > 0) {
                    $parts = [];
                    foreach ($decoded as $k => $v) {
                        $parts[] = htmlspecialchars($k) . " (x" . (int)$v . ")";
                    }
                    $itemsDisplay = implode(", ", $parts);
                } else {
                    $itemsDisplay = htmlspecialchars($trackData['assigned_item']);
                }
            }
        ?>
        <div class="tracker-box">
            <div class="tracker-header">
                <div>
                    <span class="lang" data-en="Tracking ID:" data-hi="ट्रैकिंग आईडी:" style="color:#64748b; font-size:0.9rem;">Tracking ID:</span>
                    <strong style="color:#0f4a8a; font-size:1.1rem;"><?php echo htmlspecialchars($trackData['tracking_id']); ?></strong>
                </div>
                <div>
                    <span class="lang" data-en="Category:" data-hi="श्रेणी:" style="color:#64748b; font-size:0.9rem;">Category:</span>
                    <strong><?php echo htmlspecialchars($trackData['category']); ?></strong>
                </div>
            </div>

            <div class="tracker-timeline">
                <!-- Step 1: Submitted -->
                <div class="tracker-step <?php echo $step1Class; ?>">
                    <div class="tracker-dot"></div>
                    <div class="tracker-title lang" data-en="Grievance Submitted" data-hi="शिकायत दर्ज की गई">Grievance Submitted</div>
                    <div class="tracker-sub">
                        <span class="lang" data-en="Registered and verified on" data-hi="पंजीकृत और सत्यापित तिथि:">Registered and verified on</span>
                        <strong><?php echo $submittedDate; ?></strong>
                    </div>
                </div>

                <!-- Step 2: In Progress -->
                <div class="tracker-step <?php echo $step2Class; ?>">
                    <div class="tracker-dot"></div>
                    <div class="tracker-title lang" data-en="In Progress" data-hi="कार्य प्रगति पर है">In Progress</div>
                    <div class="tracker-sub">
                        <?php if ($st === 'Pending'): ?>
                            <span class="lang" data-en="Waiting for Panchayat officials to review and assign resources." data-hi="पंचायत अधिकारियों द्वारा समीक्षा और संसाधन आवंटन की प्रतीक्षा है।">Waiting for Panchayat officials to review and assign resources.</span>
                        <?php else: ?>
                            <span class="lang" data-en="Maintenance team assigned to resolve the issue." data-hi="समस्या के समाधान के लिए रखरखाव टीम नियुक्त की गई है।">Maintenance team assigned to resolve the issue.</span>
                            <?php if ($itemsDisplay): ?>
                                <br><span class="lang" data-en="Allocated Materials:" data-hi="आवंटित सामग्री:">Allocated Materials:</span> <strong><?php echo $itemsDisplay; ?></strong>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Step 3: Resolved -->
                <div class="tracker-step <?php echo $step3Class; ?>">
                    <div class="tracker-dot"></div>
                    <div class="tracker-title lang" data-en="Resolved" data-hi="समाधान हो गया">Resolved</div>
                    <div class="tracker-sub">
                        <?php if ($st === 'Resolved'): ?>
                            <span class="lang" data-en="The reported grievance has been resolved and closed by the Gram Panchayat." data-hi="ग्राम पंचायत द्वारा दर्ज शिकायत का समाधान कर दिया गया है।">The reported grievance has been resolved and closed by the Gram Panchayat.</span>
                        <?php else: ?>
                            <span class="lang" data-en="Pending final completion." data-hi="अंतिम समाधान लंबित है।">Pending final completion.</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </section>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
        let currentLang = localStorage.getItem('panchayat_lang') || 'en';

        window.onload = function() {
            applyLanguage(currentLang);
            <?php if(isset($_POST['track_status'])) { echo "document.getElementById('tracking-section').scrollIntoView({behavior: 'smooth'});"; } ?>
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
                    el.innerHTML = el.getAttribute(`data-${lang}`);
                }
            });
            document.getElementById('langToggle').innerText = lang === 'en' ? 'हिंदी' : 'English';
            
            let mapBtn = document.querySelector("button[onclick='searchAddress()']");
            if(mapBtn) mapBtn.innerText = lang === 'en' ? 'Find on Map' : 'नक्शे पर खोजें';
        }

        let map = L.map('map').setView([22.7196, 75.8577], 13);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: 'OpenStreetMap'
        }).addTo(map);

        let marker = L.marker([22.7196, 75.8577], {draggable: true}).addTo(map);

        function getAddress(lat, lng) {
            document.getElementById('manual_location').value = "Fetching address...";
            document.getElementById('gps_coords').value = lat + "," + lng;
            
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
            .then(response => response.json())
            .then(data => {
                if(data.display_name) {
                    document.getElementById('manual_location').value = data.display_name;
                } else {
                    document.getElementById('manual_location').value = `Coordinates: ${lat}, ${lng}`;
                }
            })
            .catch(() => {
                document.getElementById('manual_location').value = `Coordinates: ${lat}, ${lng}`;
            });
        }

        function searchAddress() {
            let dist = document.getElementById('district').value;
            let ward = document.getElementById('ward').value;
            let manual = document.getElementById('manual_location').value;
            
            let query = "";
            if (manual && manual !== "Fetching address..." && !manual.startsWith("Coordinates")) {
                query = manual; 
            } else if (dist || ward) {
                query = `${ward}, ${dist}`; 
            }

            if (!query.trim()) {
                alert("Please enter a District, Pincode, or Address first!");
                return;
            }

            fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                if (data && data.length > 0) {
                    let lat = data[0].lat;
                    let lon = data[0].lon;
                    let newLatLng = new L.LatLng(lat, lon);
                    
                    map.setView(newLatLng, 15);
                    marker.setLatLng(newLatLng);
                    document.getElementById('manual_location').value = data[0].display_name;
                    document.getElementById('gps_coords').value = lat + "," + lon;
                } else {
                    alert("Location not found on map.");
                }
            })
            .catch(err => console.error("Geocoding failed", err));
        }

        getAddress(22.7196, 75.8577);

        marker.on('dragend', function(e) {
            let position = marker.getLatLng();
            getAddress(position.lat, position.lng);
        });

        map.on('click', function(e) {
            marker.setLatLng(e.latlng);
            getAddress(e.latlng.lat, e.latlng.lng);
        });
    </script>
</body>
</html>