<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$page_title='Teacher Management'; $active_page='teachers';
if (isset($_GET['delete'])) {
    $id=(int)$_GET['delete']; $old=prepared_query($conn,"SELECT user_id FROM teachers WHERE id=?","i",[$id])->get_result()->fetch_assoc();
    prepared_query($conn,"DELETE FROM teachers WHERE id=?","i",[$id]);
    if($old && $old['user_id']) prepared_query($conn,"DELETE FROM users WHERE id=? AND role='teacher'","i",[$old['user_id']]);
    log_activity($conn,"Deleted a teacher"); set_flash('success','Teacher deleted'); header('Location: '.APP_URL.'/admin/teachers.php'); exit;
}
$edit=null; if(isset($_GET['edit'])) $edit=prepared_query($conn,"SELECT * FROM teachers WHERE id=?","i",[(int)$_GET['edit']])->get_result()->fetch_assoc();
if($_SERVER['REQUEST_METHOD']==='POST'){
    $id=(int)($_POST['id']??0); $emp=trim($_POST['employee_id']); $first=trim($_POST['first_name']); $middle=trim($_POST['middle_name']); $last=trim($_POST['last_name']); $email=trim($_POST['email']); $contact=trim($_POST['contact']); $address=trim($_POST['address']); $dept=trim($_POST['department']); $full=trim($first.' '.$last);
    if($id>0){
        $old=prepared_query($conn,"SELECT * FROM teachers WHERE id=?","i",[$id])->get_result()->fetch_assoc(); $photo=upload_photo('profile_photo',$old['profile_photo']??'assets/uploads/default.png');
        prepared_query($conn,"UPDATE teachers SET employee_id=?,first_name=?,middle_name=?,last_name=?,email=?,contact=?,address=?,department=?,profile_photo=? WHERE id=?","sssssssssi",[$emp,$first,$middle,$last,$email,$contact,$address,$dept,$photo,$id]);
        if(!empty($old['user_id'])) prepared_query($conn,"UPDATE users SET full_name=?,email=?,photo=? WHERE id=?","sssi",[$full,$email,$photo,$old['user_id']]);
        log_activity($conn,"Updated a teacher"); set_flash('success','Teacher updated');
    } else {
        $hash=password_hash('teacher123',PASSWORD_DEFAULT); prepared_query($conn,"INSERT INTO users (full_name,email,password,role,photo) VALUES (?,?,?,'teacher','assets/uploads/default.png')","sss",[$full,$email,$hash]); $user_id=$conn->insert_id; $photo=upload_photo('profile_photo','assets/uploads/default.png');
        prepared_query($conn,"INSERT INTO teachers (user_id,employee_id,first_name,middle_name,last_name,email,contact,address,department,profile_photo) VALUES (?,?,?,?,?,?,?,?,?,?)","isssssssss",[$user_id,$emp,$first,$middle,$last,$email,$contact,$address,$dept,$photo]); prepared_query($conn,"UPDATE users SET photo=? WHERE id=?","si",[$photo,$user_id]);
        log_activity($conn,"Added a teacher"); set_flash('success','Teacher added. Default password: teacher123');
    }
    header('Location: '.APP_URL.'/admin/teachers.php'); exit;
}
$teachers=$conn->query("SELECT * FROM teachers ORDER BY last_name");
include __DIR__.'/../includes/header.php'; include __DIR__.'/../includes/sidebar.php'; include __DIR__.'/../includes/navbar.php';
?>
<div class="page-title"><h1>Teacher Management</h1><p>Add, edit, delete, and upload teacher profiles.</p></div>
<div class="glass-card content-card mb-4"><h5><?= $edit?'Edit Teacher':'Add Teacher' ?></h5><form method="POST" enctype="multipart/form-data" class="row g-3">
<input type="hidden" name="id" value="<?= e($edit['id']??'') ?>">
<div class="col-md-3"><label>Employee ID</label><input name="employee_id" class="form-control" required value="<?= e($edit['employee_id']??('TCH-'.date('Y').'-'.rand(100,999))) ?>"></div>
<div class="col-md-3"><label>First name</label><input name="first_name" class="form-control" required value="<?= e($edit['first_name']??'') ?>"></div>
<div class="col-md-3"><label>Middle name</label><input name="middle_name" class="form-control" value="<?= e($edit['middle_name']??'') ?>"></div>
<div class="col-md-3"><label>Last name</label><input name="last_name" class="form-control" required value="<?= e($edit['last_name']??'') ?>"></div>
<div class="col-md-3"><label>Email</label><input type="email" name="email" class="form-control" required value="<?= e($edit['email']??'') ?>"></div>
<div class="col-md-3"><label>Contact</label><input name="contact" class="form-control" value="<?= e($edit['contact']??'') ?>"></div>
<div class="col-md-3"><label>Department</label><input name="department" class="form-control" value="<?= e($edit['department']??'') ?>"></div>
<div class="col-md-3"><label>Photo</label><input type="file" name="profile_photo" class="form-control" accept="image/*"></div>
<div class="col-md-12"><label>Address</label><input name="address" class="form-control" value="<?= e($edit['address']??'') ?>"></div>
<div class="col-md-12"><button class="btn btn-primary">Save Teacher</button> <?php if($edit): ?><a class="btn btn-secondary" href="teachers.php">Cancel</a><?php endif; ?></div>
</form></div>
<div class="glass-card content-card" id="teacherPrint"><div class="d-flex justify-content-between mb-3"><h5>Teacher List</h5><button class="btn btn-outline-primary no-print" onclick="printArea('teacherPrint')">Print</button></div><div class="table-responsive"><table class="table"><thead><tr><th>Photo</th><th>ID</th><th>Name</th><th>Email</th><th>Department</th><th class="no-print">Actions</th></tr></thead><tbody>
<?php while($t=$teachers->fetch_assoc()): ?><tr><td><img class="photo-sm" src="<?= avatar_url($t['profile_photo']) ?>"></td><td><?= e($t['employee_id']) ?></td><td><?= e($t['first_name'].' '.$t['last_name']) ?></td><td><?= e($t['email']) ?></td><td><?= e($t['department']) ?></td><td class="no-print"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= $t['id'] ?>">Edit</a> <a data-confirm-delete class="btn btn-sm btn-outline-danger" href="?delete=<?= $t['id'] ?>">Delete</a></td></tr><?php endwhile; ?>
</tbody></table></div></div>
<?php include __DIR__.'/../includes/footer.php'; ?>
