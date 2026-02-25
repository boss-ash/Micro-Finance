<?php
$page_title = 'Clients';
$current_page = 'clients';
require_once 'db_connect.php';
require_once 'includes/helpers.php';

$check = @mysqli_query($conn, "SHOW COLUMNS FROM clients LIKE 'id_image'");
if ($check && mysqli_num_rows($check) === 0) {
    @mysqli_query($conn, "ALTER TABLE clients ADD COLUMN id_image VARCHAR(255) DEFAULT NULL AFTER contact");
    @mysqli_query($conn, "ALTER TABLE clients ADD COLUMN employment_status VARCHAR(100) DEFAULT NULL AFTER id_image");
    @mysqli_query($conn, "ALTER TABLE clients ADD COLUMN monthly_income DECIMAL(15, 2) DEFAULT NULL AFTER employment_status");
    @mysqli_query($conn, "ALTER TABLE clients ADD COLUMN emergency_contact_name VARCHAR(255) DEFAULT NULL AFTER monthly_income");
    @mysqli_query($conn, "ALTER TABLE clients ADD COLUMN emergency_contact_phone VARCHAR(50) DEFAULT NULL AFTER emergency_contact_name");
    @mysqli_query($conn, "ALTER TABLE clients ADD COLUMN emergency_contact_relation VARCHAR(100) DEFAULT NULL AFTER emergency_contact_phone");
}
$addr_check = @mysqli_query($conn, "SHOW COLUMNS FROM clients LIKE 'address_country'");
if ($addr_check && mysqli_num_rows($addr_check) === 0) {
    @mysqli_query($conn, "ALTER TABLE clients ADD COLUMN address_country VARCHAR(100) DEFAULT NULL AFTER address");
    @mysqli_query($conn, "ALTER TABLE clients ADD COLUMN address_region VARCHAR(100) DEFAULT NULL AFTER address_country");
    @mysqli_query($conn, "ALTER TABLE clients ADD COLUMN address_province VARCHAR(100) DEFAULT NULL AFTER address_region");
    @mysqli_query($conn, "ALTER TABLE clients ADD COLUMN address_city VARCHAR(150) DEFAULT NULL AFTER address_province");
    @mysqli_query($conn, "ALTER TABLE clients ADD COLUMN address_barangay VARCHAR(150) DEFAULT NULL AFTER address_city");
    @mysqli_query($conn, "ALTER TABLE clients ADD COLUMN address_street VARCHAR(255) DEFAULT NULL AFTER address_barangay");
    @mysqli_query($conn, "ALTER TABLE clients ADD COLUMN address_note TEXT DEFAULT NULL AFTER address_street");
}
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS client_id_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
)");
$t = @mysqli_query($conn, "SHOW TABLES LIKE 'client_id_images'");
if ($t && mysqli_num_rows($t) > 0) {
    $mig = @mysqli_query($conn, "SELECT id, id_image FROM clients WHERE id_image IS NOT NULL AND id_image != ''");
    if ($mig) {
        while ($row = mysqli_fetch_assoc($mig)) {
            @mysqli_query($conn, "INSERT IGNORE INTO client_id_images (client_id, image_path) VALUES (" . (int)$row['id'] . ", '" . mysqli_real_escape_string($conn, $row['id_image']) . "')");
        }
    }
}

$upload_dir = __DIR__ . '/uploads/ids/';
if (!is_dir($upload_dir)) {
    @mkdir($upload_dir, 0755, true);
}
$allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$max_size = 5 * 1024 * 1024; // 5MB

$message = '';
if (isset($_GET['archive'])) {
    $aid = (int) $_GET['archive'];
    if ($aid > 0) {
        $st = mysqli_prepare($conn, "UPDATE clients SET archived = 1 WHERE id = ?");
        mysqli_stmt_bind_param($st, 'i', $aid);
        if (mysqli_stmt_execute($st) && mysqli_affected_rows($conn) > 0) {
            $r = mysqli_query($conn, "SELECT name FROM clients WHERE id = $aid");
            $archived_name = ($r && $row = mysqli_fetch_assoc($r)) ? $row['name'] : '#' . $aid;
            log_activity($conn, 'client_archived', 'Client archived: ' . $archived_name);
            header('Location: clients.php?archived_msg=1');
            exit;
        }
        mysqli_stmt_close($st);
    }
}
if (isset($_GET['restore'])) {
    $rid = (int) $_GET['restore'];
    if ($rid > 0) {
        $st = mysqli_prepare($conn, "UPDATE clients SET archived = 0 WHERE id = ?");
        mysqli_stmt_bind_param($st, 'i', $rid);
        if (mysqli_stmt_execute($st) && mysqli_affected_rows($conn) > 0) {
            $r = mysqli_query($conn, "SELECT name FROM clients WHERE id = $rid");
            $restored_name = ($r && $row = mysqli_fetch_assoc($r)) ? $row['name'] : '#' . $rid;
            log_activity($conn, 'client_restored', 'Client restored: ' . $restored_name);
            header('Location: clients.php?restored_msg=1');
            exit;
        }
        mysqli_stmt_close($st);
    }
}
$edit_id = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$edit_client = null;
$address_data = require __DIR__ . '/includes/address_data.php';

function build_full_address($parts) {
    $p = array_filter([$parts['street'] ?? '', $parts['barangay'] ?? '', $parts['city'] ?? '', $parts['province'] ?? '', $parts['region'] ?? '', $parts['country'] ?? '']);
    $full = implode(', ', $p);
    $note = trim($parts['note'] ?? '');
    if ($note !== '') $full = $full !== '' ? $full . ' — ' . $note : $note;
    return $full;
}

function save_id_image($file, $upload_dir, $allowed_types, $max_size) {
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK || empty($file['tmp_name'])) return null;
    if ($file['size'] > $max_size) return null;
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, $allowed_types)) return null;
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION) ?: 'jpg';
    $ext = strtolower(preg_replace('/[^a-z0-9]/', '', $ext)) ?: 'jpg';
    $name = 'id_' . uniqid() . '.' . $ext;
    $path = $upload_dir . $name;
    if (move_uploaded_file($file['tmp_name'], $path)) return 'uploads/ids/' . $name;
    return null;
}

function save_multiple_id_images($files_key, $upload_dir, $allowed_types, $max_size) {
    $paths = [];
    if (!isset($_FILES[$files_key]) || !is_array($_FILES[$files_key]['name'])) return $paths;
    $names = $_FILES[$files_key]['name'];
    for ($i = 0; $i < count($names); $i++) {
        $file = [
            'name' => $_FILES[$files_key]['name'][$i],
            'type' => $_FILES[$files_key]['type'][$i],
            'tmp_name' => $_FILES[$files_key]['tmp_name'][$i],
            'error' => $_FILES[$files_key]['error'][$i],
            'size' => $_FILES[$files_key]['size'][$i]
        ];
        $p = save_id_image($file, $upload_dir, $allowed_types, $max_size);
        if ($p !== null) $paths[] = $p;
    }
    return $paths;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_client'])) {
        $name = trim($_POST['name'] ?? '');
        $contact = trim($_POST['contact'] ?? '');
        $employment_status = trim($_POST['employment_status'] ?? '');
        $monthly_income = isset($_POST['monthly_income']) && $_POST['monthly_income'] !== '' ? (float) $_POST['monthly_income'] : null;
        $emergency_name = trim($_POST['emergency_contact_name'] ?? '');
        $emergency_phone = trim($_POST['emergency_contact_phone'] ?? '');
        $emergency_relation = trim($_POST['emergency_contact_relation'] ?? '');
        $addr_country = trim($_POST['address_country'] ?? '');
        $addr_region = trim($_POST['address_region'] ?? '');
        $addr_province = trim($_POST['address_province'] ?? '');
        $addr_city = trim($_POST['address_city'] ?? '');
        if ($addr_city === 'Other') $addr_city = trim($_POST['address_city_other'] ?? '');
        $addr_barangay = trim($_POST['address_barangay'] ?? '');
        if ($addr_barangay === 'Other') $addr_barangay = trim($_POST['address_barangay_other'] ?? '');
        $addr_street = trim($_POST['address_street'] ?? '');
        $addr_note = trim($_POST['address_note'] ?? '');
        $address = build_full_address(['country' => $addr_country, 'region' => $addr_region, 'province' => $addr_province, 'city' => $addr_city, 'barangay' => $addr_barangay, 'street' => $addr_street, 'note' => $addr_note]);
        if ($address === ' — ') $address = '';
        $id_image_paths = save_multiple_id_images('id_images', $upload_dir, $allowed_types, $max_size);

        if ($name !== '') {
            $stmt = mysqli_prepare($conn, "INSERT INTO clients (name, address, address_country, address_region, address_province, address_city, address_barangay, address_street, address_note, contact, employment_status, monthly_income, emergency_contact_name, emergency_contact_phone, emergency_contact_relation) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'sssssssssssdsss', $name, $address, $addr_country, $addr_region, $addr_province, $addr_city, $addr_barangay, $addr_street, $addr_note, $contact, $employment_status, $monthly_income, $emergency_name, $emergency_phone, $emergency_relation);
            if (mysqli_stmt_execute($stmt)) {
                $client_id = (int) mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);
                $ins_img = mysqli_prepare($conn, "INSERT INTO client_id_images (client_id, image_path) VALUES (?, ?)");
                foreach ($id_image_paths as $p) {
                    mysqli_stmt_bind_param($ins_img, 'is', $client_id, $p);
                    mysqli_stmt_execute($ins_img);
                }
                if ($ins_img) mysqli_stmt_close($ins_img);
                log_activity($conn, 'client_added', 'Client added: ' . $name);
                header('Location: clients.php?added=1');
                exit;
            } else {
                $message = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i>' . mysqli_error($conn) . '</div>';
                mysqli_stmt_close($stmt);
            }
        } else {
            $message = '<div class="alert alert-warning"><i class="bi bi-info-circle me-2"></i>Name is required.</div>';
        }
    } elseif (isset($_POST['update_client'])) {
        $id = (int) ($_POST['client_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $contact = trim($_POST['contact'] ?? '');
        $employment_status = trim($_POST['employment_status'] ?? '');
        $monthly_income = isset($_POST['monthly_income']) && $_POST['monthly_income'] !== '' ? (float) $_POST['monthly_income'] : null;
        $emergency_name = trim($_POST['emergency_contact_name'] ?? '');
        $emergency_phone = trim($_POST['emergency_contact_phone'] ?? '');
        $emergency_relation = trim($_POST['emergency_contact_relation'] ?? '');
        $addr_country = trim($_POST['address_country'] ?? '');
        $addr_region = trim($_POST['address_region'] ?? '');
        $addr_province = trim($_POST['address_province'] ?? '');
        $addr_city = trim($_POST['address_city'] ?? '');
        if ($addr_city === 'Other') $addr_city = trim($_POST['address_city_other'] ?? '');
        $addr_barangay = trim($_POST['address_barangay'] ?? '');
        if ($addr_barangay === 'Other') $addr_barangay = trim($_POST['address_barangay_other'] ?? '');
        $addr_street = trim($_POST['address_street'] ?? '');
        $addr_note = trim($_POST['address_note'] ?? '');
        $address = build_full_address(['country' => $addr_country, 'region' => $addr_region, 'province' => $addr_province, 'city' => $addr_city, 'barangay' => $addr_barangay, 'street' => $addr_street, 'note' => $addr_note]);
        if ($address === ' — ') $address = '';
        $remove_ids = isset($_POST['remove_image_ids']) && is_array($_POST['remove_image_ids']) ? array_map('intval', $_POST['remove_image_ids']) : [];
        $new_paths = save_multiple_id_images('id_images', $upload_dir, $allowed_types, $max_size);

        if ($id > 0 && $name !== '') {
            $stmt = mysqli_prepare($conn, "UPDATE clients SET name = ?, address = ?, address_country = ?, address_region = ?, address_province = ?, address_city = ?, address_barangay = ?, address_street = ?, address_note = ?, contact = ?, employment_status = ?, monthly_income = ?, emergency_contact_name = ?, emergency_contact_phone = ?, emergency_contact_relation = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'sssssssssssdsssi', $name, $address, $addr_country, $addr_region, $addr_province, $addr_city, $addr_barangay, $addr_street, $addr_note, $contact, $employment_status, $monthly_income, $emergency_name, $emergency_phone, $emergency_relation, $id);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                if (!empty($remove_ids)) {
                    $del = mysqli_prepare($conn, "DELETE FROM client_id_images WHERE client_id = ? AND id = ?");
                    foreach ($remove_ids as $rid) {
                        mysqli_stmt_bind_param($del, 'ii', $id, $rid);
                        mysqli_stmt_execute($del);
                    }
                    mysqli_stmt_close($del);
                }
                if (!empty($new_paths)) {
                    $ins_img = mysqli_prepare($conn, "INSERT INTO client_id_images (client_id, image_path) VALUES (?, ?)");
                    foreach ($new_paths as $p) {
                        mysqli_stmt_bind_param($ins_img, 'is', $id, $p);
                        mysqli_stmt_execute($ins_img);
                    }
                    mysqli_stmt_close($ins_img);
                }
                log_activity($conn, 'client_updated', 'Client updated: ' . $name);
                header('Location: clients.php?updated=1');
                exit;
            } else {
                $message = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i>' . mysqli_error($conn) . '</div>';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

$edit_client_images = [];
if ($edit_id > 0) {
    $st = mysqli_prepare($conn, "SELECT id, name, address, address_country, address_region, address_province, address_city, address_barangay, address_street, address_note, contact, id_image, employment_status, monthly_income, emergency_contact_name, emergency_contact_phone, emergency_contact_relation FROM clients WHERE id = ?");
    mysqli_stmt_bind_param($st, 'i', $edit_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    if ($res && mysqli_num_rows($res) > 0) {
        $edit_client = mysqli_fetch_assoc($res);
    } else {
        $edit_id = 0;
    }
    if (isset($st)) mysqli_stmt_close($st);
    if ($edit_id > 0) {
        $r2 = mysqli_query($conn, "SELECT id, image_path FROM client_id_images WHERE client_id = " . (int)$edit_id . " ORDER BY id");
        if ($r2) while ($row = mysqli_fetch_assoc($r2)) $edit_client_images[] = $row;
        if (empty($edit_client_images) && !empty($edit_client['id_image']) && file_exists(__DIR__ . '/' . $edit_client['id_image'])) {
            @mysqli_query($conn, "INSERT INTO client_id_images (client_id, image_path) VALUES (" . (int)$edit_id . ", '" . mysqli_real_escape_string($conn, $edit_client['id_image']) . "')");
            $edit_client_images[] = ['id' => (int) mysqli_insert_id($conn), 'image_path' => $edit_client['id_image']];
        }
    }
}

$show_archived = isset($_GET['archived']) && $_GET['archived'] === '1';
$result = mysqli_query($conn, "SELECT * FROM clients WHERE archived = " . ($show_archived ? '1' : '0') . " ORDER BY name");
$images_by_client = [];
$img_result = mysqli_query($conn, "SELECT client_id, image_path FROM client_id_images ORDER BY client_id, id");
if ($img_result) {
    while ($ir = mysqli_fetch_assoc($img_result)) {
        $cid = (int) $ir['client_id'];
        if (!isset($images_by_client[$cid])) $images_by_client[$cid] = [];
        if (!empty($ir['image_path']) && file_exists(__DIR__ . '/' . $ir['image_path'])) $images_by_client[$cid][] = $ir['image_path'];
    }
}
include 'includes/header.php';
?>

<style>
.client-list-card .card-header { flex-wrap: wrap; }
.client-list-card .table td { vertical-align: middle; }
.client-list-card .table th { font-size: 0.8rem; }
[data-theme="dark"] .client-list-card .badge.bg-light { background: var(--mf-border) !important; color: var(--mf-text); }
.client-list-actions { display: inline-flex; align-items: center; gap: 0.35rem; flex-wrap: nowrap; }
.client-list-actions .btn { padding: 0.35rem 0.5rem; min-width: 32px; }
.client-list-toggle-link { color: var(--mf-muted); text-decoration: none; transition: color 0.2s ease; }
.client-list-toggle-link:hover { color: var(--mf-accent); text-decoration: none; }
.client-list-toggle-link i { opacity: 0.9; }
</style>
<div class="page-head">
    <div>
        <h1>Clients</h1>
        <p class="breadcrumb-text">Manage borrowers and view client list</p>
    </div>
</div>

<?php
if (isset($_GET['updated']) && (int)$_GET['updated'] === 1) {
    echo '<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i>Client updated successfully. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}
if (isset($_GET['added']) && (int)$_GET['added'] === 1) {
    echo '<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i>Client added successfully. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}
if (isset($_GET['archived_msg']) && (int)$_GET['archived_msg'] === 1) {
    echo '<div class="alert alert-info alert-dismissible fade show"><i class="bi bi-archive me-2"></i>Client moved to archived. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}
if (isset($_GET['restored_msg']) && (int)$_GET['restored_msg'] === 1) {
    echo '<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i>Client restored from archived. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}
echo $message;
?>

<div class="row">
    <div class="col-lg-5 mb-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-person-plus me-2"></i><?php echo $edit_client ? 'Edit Client' : 'Add New Client (Full Info)'; ?></div>
            <div class="card-body">
                <form method="post" action="" enctype="multipart/form-data" id="clientForm">
                    <?php if ($edit_client) { ?>
                        <input type="hidden" name="client_id" value="<?php echo (int)$edit_client['id']; ?>">
                    <?php } ?>

                    <div class="mb-3">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Juan Dela Cruz" value="<?php echo $edit_client ? htmlspecialchars($edit_client['name']) : ''; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <div class="small text-muted mb-2">Select location then add details</div>
                        <div class="row g-2 mb-2">
                            <div class="col-12">
                                <label class="form-label small mb-0">Country</label>
                                <select name="address_country" id="address_country" class="form-select form-select-sm">
                                    <option value="">— Select country —</option>
                                    <?php foreach ($address_data['countries'] as $c) {
                                        $sel = ($edit_client && isset($edit_client['address_country']) && $edit_client['address_country'] === $c) || (!$edit_client && $c === 'Philippines');
                                    ?>
                                        <option value="<?php echo htmlspecialchars($c); ?>" <?php echo $sel ? 'selected' : ''; ?>><?php echo htmlspecialchars($c); ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-0">Region</label>
                                <select name="address_region" id="address_region" class="form-select form-select-sm">
                                    <option value="">— Select region —</option>
                                    <?php foreach ($address_data['regions'] as $code => $label) { ?>
                                        <option value="<?php echo htmlspecialchars($code); ?>" <?php echo (isset($edit_client['address_region']) && $edit_client['address_region'] === $code) ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-0">Province</label>
                                <select name="address_province" id="address_province" class="form-select form-select-sm">
                                    <option value="">— Select province —</option>
                                    <?php
                                    $pre_region = $edit_client['address_region'] ?? '';
                                    $provinces = $address_data['provinces'][$pre_region] ?? [];
                                    foreach ($provinces as $prov) { ?>
                                        <option value="<?php echo htmlspecialchars($prov); ?>" <?php echo (isset($edit_client['address_province']) && $edit_client['address_province'] === $prov) ? 'selected' : ''; ?>><?php echo htmlspecialchars($prov); ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-0">City / Municipality</label>
                                <select name="address_city" id="address_city" class="form-select form-select-sm">
                                    <option value="">— Select city —</option>
                                    <?php
                                    $pre_prov = $edit_client['address_province'] ?? '';
                                    $cities = $address_data['cities'][$pre_prov] ?? [];
                                    $saved_city = $edit_client['address_city'] ?? '';
                                    $city_in_list = $saved_city && in_array($saved_city, $cities);
                                    foreach ($cities as $city) {
                                        $sel = ($saved_city === $city);
                                        echo '<option value="' . htmlspecialchars($city) . '"' . ($sel ? ' selected' : '') . '>' . htmlspecialchars($city) . '</option>';
                                    }
                                    ?>
                                    <option value="Other" <?php echo ($saved_city && !$city_in_list) ? 'selected' : ''; ?>>— Other (type below) —</option>
                                </select>
                                <input type="text" name="address_city_other" id="address_city_other" class="form-control form-control-sm mt-1" placeholder="Type city if not in list" value="<?php echo ($saved_city && !$city_in_list) ? htmlspecialchars($saved_city) : ''; ?>" style="display: <?php echo ($saved_city && !$city_in_list) ? 'block' : 'none'; ?>;">
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-0">Barangay</label>
                                <select name="address_barangay" id="address_barangay" class="form-select form-select-sm">
                                    <option value="">— Select barangay —</option>
                                    <?php
                                    $pre_city = $edit_client['address_city'] ?? '';
                                    if ($pre_city === 'Other' || ($saved_city && !$city_in_list)) $pre_city = $saved_city;
                                    $brgys = ($pre_city && isset($address_data['barangays'][$pre_city])) ? $address_data['barangays'][$pre_city] : [];
                                    $saved_brgy = $edit_client['address_barangay'] ?? '';
                                    $brgy_in_list = $saved_brgy && in_array($saved_brgy, $brgys);
                                    foreach ($brgys as $brgy) {
                                        $sel = ($saved_brgy === $brgy);
                                        echo '<option value="' . htmlspecialchars($brgy) . '"' . ($sel ? ' selected' : '') . '>' . htmlspecialchars($brgy) . '</option>';
                                    }
                                    ?>
                                    <option value="Other" <?php echo ($saved_brgy && !$brgy_in_list) ? 'selected' : ''; ?>>— Other (type below) —</option>
                                </select>
                                <input type="text" name="address_barangay_other" id="address_barangay_other" class="form-control form-control-sm mt-1" placeholder="Type barangay if not in list" value="<?php echo ($saved_brgy && !$brgy_in_list) ? htmlspecialchars($saved_brgy) : ''; ?>" style="display: <?php echo ($saved_brgy && !$brgy_in_list) ? 'block' : 'none'; ?>;">
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-0">Street / House no. / Building</label>
                                <input type="text" name="address_street" class="form-control form-control-sm" placeholder="Street, house no., building" value="<?php echo $edit_client ? htmlspecialchars($edit_client['address_street'] ?? '') : ''; ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-0">Address note</label>
                                <input type="text" name="address_note" class="form-control form-control-sm" placeholder="Landmark, instructions, etc." value="<?php echo $edit_client ? htmlspecialchars($edit_client['address_note'] ?? '') : ''; ?>">
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contact</label>
                        <input type="text" name="contact" class="form-control" placeholder="09XX XXX XXXX or email" value="<?php echo $edit_client ? htmlspecialchars($edit_client['contact'] ?? '') : ''; ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">ID (Images)</label>
                        <?php if (!empty($edit_client_images)) { ?>
                            <div class="d-flex flex-wrap gap-2 mb-2" id="existingIdImages">
                                <?php foreach ($edit_client_images as $img) {
                                    if (empty($img['image_path']) || !file_exists(__DIR__ . '/' . $img['image_path'])) continue;
                                ?>
                                    <div class="position-relative border rounded p-1 bg-light" style="width: 100px;">
                                        <img src="<?php echo htmlspecialchars($img['image_path']); ?>" alt="ID" class="rounded" style="width: 100%; height: 70px; object-fit: contain;">
                                        <?php if (!empty($img['id'])) { ?>
                                            <label class="small text-danger position-absolute bottom-0 start-0 m-1 mb-0" style="cursor: pointer;">
                                                <input type="checkbox" name="remove_image_ids[]" value="<?php echo (int)$img['id']; ?>"> Remove
                                            </label>
                                        <?php } ?>
                                    </div>
                                <?php } ?>
                            </div>
                        <?php } ?>
                        <div class="d-flex flex-wrap gap-2 mb-2" id="newIdImagesPreview"></div>
                        <input type="file" id="idImagesPicker" accept="image/jpeg,image/png,image/gif,image/webp" multiple style="display: none;">
                        <button type="button" class="btn btn-outline-primary btn-sm mb-1" id="addImageBtn"><i class="bi bi-plus-lg me-1"></i>Add image</button>
                        <div class="small text-muted">Click "Add image" anytime to add ID photos. Previous info is kept. Max 5MB each. JPG, PNG, GIF, WebP.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Employment Status</label>
                        <select name="employment_status" class="form-select">
                            <option value="">— Select —</option>
                            <option value="Employed" <?php echo (isset($edit_client['employment_status']) && $edit_client['employment_status'] === 'Employed') ? 'selected' : ''; ?>>Employed</option>
                            <option value="Self-employed" <?php echo (isset($edit_client['employment_status']) && $edit_client['employment_status'] === 'Self-employed') ? 'selected' : ''; ?>>Self-employed</option>
                            <option value="OFW" <?php echo (isset($edit_client['employment_status']) && $edit_client['employment_status'] === 'OFW') ? 'selected' : ''; ?>>OFW</option>
                            <option value="Unemployed" <?php echo (isset($edit_client['employment_status']) && $edit_client['employment_status'] === 'Unemployed') ? 'selected' : ''; ?>>Unemployed</option>
                            <option value="Business owner" <?php echo (isset($edit_client['employment_status']) && $edit_client['employment_status'] === 'Business owner') ? 'selected' : ''; ?>>Business owner</option>
                            <option value="Other" <?php echo (isset($edit_client['employment_status']) && $edit_client['employment_status'] === 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Monthly Income (₱)</label>
                        <input type="number" name="monthly_income" class="form-control" step="0.01" min="0" placeholder="0.00" value="<?php echo $edit_client && isset($edit_client['monthly_income']) && $edit_client['monthly_income'] !== '' ? htmlspecialchars($edit_client['monthly_income']) : ''; ?>">
                    </div>

                    <hr class="my-3">
                    <div class="small fw-600 text-muted mb-2">Emergency Contact</div>
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="emergency_contact_name" class="form-control" placeholder="Full name" value="<?php echo $edit_client ? htmlspecialchars($edit_client['emergency_contact_name'] ?? '') : ''; ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="emergency_contact_phone" class="form-control" placeholder="09XX XXX XXXX" value="<?php echo $edit_client ? htmlspecialchars($edit_client['emergency_contact_phone'] ?? '') : ''; ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Relation</label>
                        <select name="emergency_contact_relation" class="form-select">
                            <option value="">— Select —</option>
                            <option value="Spouse" <?php echo (isset($edit_client['emergency_contact_relation']) && $edit_client['emergency_contact_relation'] === 'Spouse') ? 'selected' : ''; ?>>Spouse</option>
                            <option value="Parent" <?php echo (isset($edit_client['emergency_contact_relation']) && $edit_client['emergency_contact_relation'] === 'Parent') ? 'selected' : ''; ?>>Parent</option>
                            <option value="Sibling" <?php echo (isset($edit_client['emergency_contact_relation']) && $edit_client['emergency_contact_relation'] === 'Sibling') ? 'selected' : ''; ?>>Sibling</option>
                            <option value="Child" <?php echo (isset($edit_client['emergency_contact_relation']) && $edit_client['emergency_contact_relation'] === 'Child') ? 'selected' : ''; ?>>Child</option>
                            <option value="Relative" <?php echo (isset($edit_client['emergency_contact_relation']) && $edit_client['emergency_contact_relation'] === 'Relative') ? 'selected' : ''; ?>>Relative</option>
                            <option value="Friend" <?php echo (isset($edit_client['emergency_contact_relation']) && $edit_client['emergency_contact_relation'] === 'Friend') ? 'selected' : ''; ?>>Friend</option>
                            <option value="Neighbor" <?php echo (isset($edit_client['emergency_contact_relation']) && $edit_client['emergency_contact_relation'] === 'Neighbor') ? 'selected' : ''; ?>>Neighbor</option>
                            <option value="Other" <?php echo (isset($edit_client['emergency_contact_relation']) && $edit_client['emergency_contact_relation'] === 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>

                    <?php if ($edit_client) { ?>
                        <button type="submit" name="update_client" class="btn btn-primary w-100"><i class="bi bi-pencil me-1"></i> Update Client</button>
                        <a href="clients.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                    <?php } else { ?>
                        <button type="submit" name="add_client" class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i> Add Client</button>
                    <?php } ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card client-list-card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-2 p-2 bg-primary bg-opacity-10 text-primary"><i class="bi bi-people"></i></span>
                    <div>
                        <span class="fw-600"><?php echo $show_archived ? 'Archived' : 'Client List'; ?></span>
                        <?php
                        $client_count = $result ? mysqli_num_rows($result) : 0;
                        echo '<span class="badge bg-light text-dark ms-2">' . (int)$client_count . ' client' . ($client_count !== 1 ? 's' : '') . '</span>';
                        if ($show_archived) {
                            echo ' <a href="clients.php" class="small ms-2 client-list-toggle-link">Back to list</a>';
                        } else {
                            echo ' <a href="clients.php?archived=1" class="small ms-2 client-list-toggle-link"><i class="bi bi-archive me-1"></i>Archived</a>';
                        }
                        ?>
                    </div>
                </div>
                <div class="client-list-search">
                    <div class="input-group input-group-sm" style="max-width: 240px;">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="clientSearch" class="form-control" placeholder="Search name, address, contact...">
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-modern table-hover align-middle mb-0" id="clientsTable">
                        <thead>
                            <tr>
                                <th style="width: 52px;">#</th>
                                <th>Name</th>
                                <th>Details</th>
                                <th style="width: 120px;" class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($result && mysqli_num_rows($result) > 0) {
                                mysqli_data_seek($result, 0);
                                while ($row = mysqli_fetch_assoc($result)) {
                                    $full_address = build_full_address([
                                        'street' => $row['address_street'] ?? '',
                                        'barangay' => $row['address_barangay'] ?? '',
                                        'city' => $row['address_city'] ?? '',
                                        'province' => $row['address_province'] ?? '',
                                        'region' => $row['address_region'] ?? '',
                                        'country' => $row['address_country'] ?? '',
                                        'note' => $row['address_note'] ?? ''
                                    ]);
                                    if ($full_address === '') $full_address = $row['address'] ?? '';
                                    $search_text = $row['name'] . ' ' . ($full_address ?: '') . ' ' . ($row['contact'] ?? '') . ' ' . ($row['address_barangay'] ?? '') . ' ' . ($row['address_city'] ?? '');
                                    $client_images = $images_by_client[(int)$row['id']] ?? [];
                                    if (empty($client_images) && !empty($row['id_image']) && file_exists(__DIR__ . '/' . $row['id_image'])) $client_images = [$row['id_image']];
                                    $details_json = htmlspecialchars(json_encode([
                                        'name' => $row['name'],
                                        'address' => $full_address ?: '—',
                                        'contact' => $row['contact'] ?? '—',
                                        'employment' => $row['employment_status'] ?? '—',
                                        'monthly_income' => isset($row['monthly_income']) && $row['monthly_income'] !== '' && $row['monthly_income'] !== null ? number_format((float)$row['monthly_income'], 2) : '—',
                                        'emergency_name' => $row['emergency_contact_name'] ?? '—',
                                        'emergency_phone' => $row['emergency_contact_phone'] ?? '—',
                                        'emergency_relation' => $row['emergency_contact_relation'] ?? '—',
                                        'images' => $client_images
                                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP));
                                    echo '<tr data-search="' . htmlspecialchars($search_text) . '">';
                                    echo '<td><span class="text-muted fw-500">' . (int)$row['id'] . '</span></td>';
                                    echo '<td><span class="client-list-name">' . htmlspecialchars($row['name']) . '</span></td>';
                                    echo '<td><button type="button" class="btn btn-sm btn-outline-secondary btn-view-details" data-client="' . $details_json . '"><i class="bi bi-info-circle me-1"></i>View details</button></td>';
                                    echo '<td class="text-end"><div class="client-list-actions justify-content-end">';
                                    echo '<a href="clients.php?edit=' . (int)$row['id'] . '" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>';
                                    if ($show_archived) {
                                        echo '<a href="clients.php?restore=' . (int)$row['id'] . '" class="btn btn-sm btn-outline-success" title="Restore" onclick="return confirm(\'Restore this client to active list?\');"><i class="bi bi-arrow-counterclockwise"></i></a>';
                                    } else {
                                        echo '<a href="clients.php?archive=' . (int)$row['id'] . '" class="btn btn-sm btn-outline-secondary" title="Move to archived" onclick="return confirm(\'Move this client to archived?\');"><i class="bi bi-archive"></i></a>';
                                    }
                                    echo '</div></td>';
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="4"><div class="empty-state"><i class="bi bi-people"></i><div>No clients yet</div><div class="small">Add your first client using the form on the left</div></div></td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="clientDetailsModal" tabindex="-1" aria-labelledby="clientDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="background: var(--mf-card-bg); border: 1px solid var(--mf-border); color: var(--mf-text);">
            <div class="modal-header" style="border-color: var(--mf-border);">
                <h5 class="modal-title" id="clientDetailsModalLabel" style="color: var(--mf-heading);"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="clientDetailsModalBody"></div>
            <div class="modal-footer" style="border-color: var(--mf-border);">
                <button type="button" class="btn btn-outline-primary" id="clientDetailsPrintBtn"><i class="bi bi-printer me-1"></i>Print</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
var addressProvinces = <?php echo json_encode($address_data['provinces']); ?>;
var addressCities = <?php echo json_encode($address_data['cities'] ?? []); ?>;
var addressBarangays = <?php echo json_encode($address_data['barangays'] ?? []); ?>;
(function() {
    var region = document.getElementById('address_region');
    var province = document.getElementById('address_province');
    var city = document.getElementById('address_city');
    var barangay = document.getElementById('address_barangay');
    var cityOther = document.getElementById('address_city_other');
    var barangayOther = document.getElementById('address_barangay_other');

    function fillProvinces() {
        var code = region.value;
        var list = addressProvinces[code] || [];
        province.innerHTML = '<option value="">— Select province —</option>';
        list.forEach(function(p) {
            var opt = document.createElement('option');
            opt.value = p;
            opt.textContent = p;
            province.appendChild(opt);
        });
        fillCities();
    }
    function fillCities() {
        if (!city) return;
        var prov = province.value;
        var list = addressCities[prov] || [];
        city.innerHTML = '';
        var empty = document.createElement('option');
        empty.value = '';
        empty.textContent = '— Select city —';
        city.appendChild(empty);
        list.forEach(function(c) {
            var opt = document.createElement('option');
            opt.value = c;
            opt.textContent = c;
            city.appendChild(opt);
        });
        var o = document.createElement('option');
        o.value = 'Other';
        o.textContent = '— Other (type below) —';
        city.appendChild(o);
        if (cityOther) cityOther.style.display = 'none';
        fillBarangays();
    }
    function fillBarangays() {
        if (!barangay) return;
        var c = city.value;
        var list = (c && c !== 'Other') ? (addressBarangays[c] || []) : [];
        barangay.innerHTML = '';
        var empty = document.createElement('option');
        empty.value = '';
        empty.textContent = '— Select barangay —';
        barangay.appendChild(empty);
        list.forEach(function(b) {
            var opt = document.createElement('option');
            opt.value = b;
            opt.textContent = b;
            barangay.appendChild(opt);
        });
        var o = document.createElement('option');
        o.value = 'Other';
        o.textContent = '— Other (type below) —';
        barangay.appendChild(o);
        if (barangayOther) barangayOther.style.display = 'none';
    }
    function toggleCityOther() {
        if (cityOther) cityOther.style.display = (city.value === 'Other') ? 'block' : 'none';
        fillBarangays();
    }
    function toggleBarangayOther() {
        if (barangayOther) barangayOther.style.display = (barangay.value === 'Other') ? 'block' : 'none';
    }

    if (region) region.addEventListener('change', fillProvinces);
    if (province) province.addEventListener('change', fillCities);
    if (city) city.addEventListener('change', toggleCityOther);
    if (barangay) barangay.addEventListener('change', toggleBarangayOther);
})();
document.getElementById('clientSearch')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#clientsTable tbody tr').forEach(function(tr) {
        const text = (tr.getAttribute('data-search') || tr.textContent).toLowerCase();
        tr.style.display = text.includes(q) ? '' : 'none';
    });
});
(function() {
    var modal = document.getElementById('clientDetailsModal');
    var titleEl = document.getElementById('clientDetailsModalLabel');
    var bodyEl = document.getElementById('clientDetailsModalBody');
    if (!modal || !titleEl || !bodyEl) return;
    document.getElementById('clientsTable')?.addEventListener('click', function(e) {
        var btn = e.target.closest('.btn-view-details');
        if (!btn) return;
        var raw = btn.getAttribute('data-client');
        if (!raw) return;
        try {
            var d = JSON.parse(raw);
            titleEl.textContent = d.name || 'Client details';
            var rows = [
                { label: 'Address', value: d.address },
                { label: 'Contact', value: d.contact },
                { label: 'Employment', value: d.employment },
                { label: 'Monthly income', value: d.monthly_income },
                { label: 'Emergency contact', value: (d.emergency_name !== '—' || d.emergency_phone !== '—') ? (d.emergency_name + (d.emergency_phone !== '—' ? ' — ' + d.emergency_phone : '') + (d.emergency_relation !== '—' ? ' (' + d.emergency_relation + ')' : '')) : '—' }
            ];
            var html = '<div class="small"><table class="table table-sm table-borderless mb-0"><tbody>';
            rows.forEach(function(r) {
                html += '<tr><td class="text-muted pe-3" style="width: 120px;">' + (r.label) + '</td><td>' + (r.value || '—') + '</td></tr>';
            });
            html += '</tbody></table></div>';
            if (d.images && d.images.length > 0) {
                html += '<div class="mt-3 pt-3 border-top" style="border-color: var(--mf-border) !important;"><div class="text-muted small fw-semibold mb-2">ID Images</div><div class="d-flex flex-wrap gap-3">';
                d.images.forEach(function(src, i) {
                    var name = src.split('/').pop() || 'id-image-' + (i + 1) + '.jpg';
                    html += '<div class="text-center"><a href="' + src + '" target="_blank" rel="noopener" class="d-block mb-1"><img src="' + src + '" alt="ID" class="rounded border" style="max-width: 120px; max-height: 90px; object-fit: contain; background: var(--mf-card-bg);"></a><div class="d-flex gap-1 justify-content-center flex-wrap"><a href="' + src + '" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">View</a><a href="' + src + '" download="' + name + '" class="btn btn-sm btn-outline-secondary">Download</a></div></div>';
                });
                html += '</div></div>';
            }
            bodyEl.innerHTML = html;
            new (window.bootstrap && window.bootstrap.Modal)(modal).show();
        } catch (err) {}
    });
    document.getElementById('clientDetailsPrintBtn')?.addEventListener('click', function() {
        var title = titleEl.textContent || 'Client details';
        var bodyHtml = bodyEl.innerHTML;
        try {
            bodyHtml = bodyHtml.replace(/src="([^"]+)"/g, function(m, p1) {
                return 'src="' + new URL(p1, window.location.href).href + '"';
            });
            bodyHtml = bodyHtml.replace(/<a href="([^"]+)"[^>]*>View<\/a>/g, '');
            bodyHtml = bodyHtml.replace(/<a href="[^"]*"[^>]*>Download<\/a>/g, '');
        } catch (e) {}
        var win = window.open('', '_blank');
        win.document.write('<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' + title.replace(/</g, '&lt;') + '</title><style>body{font-family:sans-serif;padding:24px;color:#333;} table{border-collapse:collapse;} td{padding:6px 12px;border-bottom:1px solid #eee;} .muted{color:#666;} img{max-width:140px;max-height:100px;object-fit:contain;margin:4px;} .img-wrap{margin-top:16px;}</style></head><body><h2>' + title.replace(/</g, '&lt;') + '</h2>' + bodyHtml + '</body></html>');
        win.document.close();
        win.focus();
        setTimeout(function() { win.print(); win.close(); }, 250);
    });
})();

(function() {
    var form = document.getElementById('clientForm');
    var picker = document.getElementById('idImagesPicker');
    var addBtn = document.getElementById('addImageBtn');
    var previewEl = document.getElementById('newIdImagesPreview');
    var pendingFiles = [];

    function renderPreview() {
        if (!previewEl) return;
        previewEl.innerHTML = '';
        pendingFiles.forEach(function(file, i) {
            var div = document.createElement('div');
            div.className = 'position-relative border rounded p-1 bg-light d-inline-block';
            div.style.width = '100px';
            var img = document.createElement('img');
            img.className = 'rounded';
            img.style.width = '100%';
            img.style.height = '70px';
            img.style.objectFit = 'contain';
            var url = URL.createObjectURL(file);
            img.src = url;
            var lbl = document.createElement('label');
            lbl.className = 'small text-danger m-1 mb-0';
            lbl.style.cursor = 'pointer';
            var cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.className = 'remove-new-image';
            cb.dataset.index = i;
            lbl.appendChild(cb);
            lbl.appendChild(document.createTextNode(' Remove'));
            div.appendChild(img);
            div.appendChild(lbl);
            previewEl.appendChild(div);
        });
    }

    addBtn?.addEventListener('click', function() { picker?.click(); });

    picker?.addEventListener('change', function() {
        var files = this.files;
        if (files && files.length) {
            for (var i = 0; i < files.length; i++) pendingFiles.push(files[i]);
            renderPreview();
        }
        this.value = '';
    });

    previewEl?.addEventListener('change', function(e) {
        var t = e.target;
        if (t.type === 'checkbox' && t.classList.contains('remove-new-image')) {
            var i = parseInt(t.getAttribute('data-index'), 10);
            if (!isNaN(i)) { pendingFiles.splice(i, 1); renderPreview(); }
        }
    });

    form?.addEventListener('submit', function(e) {
        if (pendingFiles.length === 0) return;
        e.preventDefault();
        var fd = new FormData(form);
        pendingFiles.forEach(function(file) { fd.append('id_images[]', file); });
        var hasClientId = form.querySelector('input[name="client_id"]');
        if (hasClientId) fd.append('update_client', '1'); else fd.append('add_client', '1');
        var submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...'; }
        fetch(form.action, { method: 'POST', body: fd })
            .then(function(r) {
                if (r.redirected) window.location = r.url;
                else window.location = (hasClientId ? 'clients.php?updated=1' : 'clients.php?added=1');
            })
            .catch(function() {
                if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = (hasClientId ? '<i class="bi bi-pencil me-1"></i> Update Client' : '<i class="bi bi-plus-lg me-1"></i> Add Client'); }
                alert('Failed to save. Try again.');
            });
    });
})();
</script>

<?php include 'includes/footer.php'; ?>
