<?php
$page_title=$page_title ?? 'Activities'; $active_page='activities'; $teacherId=get_teacher_id($conn);

if (!function_exists('upload_activity_material')) {
    function upload_activity_material($field, $oldPath = '') {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
            return ['path' => $oldPath, 'original' => '', 'error' => ''];
        }
        if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
            return ['path' => $oldPath, 'original' => '', 'error' => 'File upload failed. Please try again.'];
        }
        $maxSize = 15 * 1024 * 1024; // 15MB
        if ($_FILES[$field]['size'] > $maxSize) {
            return ['path' => $oldPath, 'original' => '', 'error' => 'File is too large. Maximum size is 15MB.'];
        }
        $original = basename($_FILES[$field]['name']);
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'zip'];
        if (!in_array($ext, $allowed, true)) {
            return ['path' => $oldPath, 'original' => '', 'error' => 'Invalid file type. Allowed: PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX, JPG, PNG, ZIP.'];
        }
        $targetDir = __DIR__ . '/../assets/uploads/activities/';
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
        $safeName = preg_replace('/[^A-Za-z0-9_\.-]/', '_', pathinfo($original, PATHINFO_FILENAME));
        $newName = uniqid('activity_', true) . '_' . $safeName . '.' . $ext;
        $target = $targetDir . $newName;
        if (move_uploaded_file($_FILES[$field]['tmp_name'], $target)) {
            return ['path' => 'assets/uploads/activities/' . $newName, 'original' => $original, 'error' => ''];
        }
        return ['path' => $oldPath, 'original' => '', 'error' => 'Cannot save uploaded file.'];
    }
}
if(isset($_GET['delete'])){ prepared_query($conn,"DELETE FROM activities WHERE id=?","i",[(int)$_GET['delete']]); log_activity($conn,"Deleted activity"); set_flash('success','Activity deleted'); header('Location: '.$_SERVER['PHP_SELF']); exit; }
$edit=null; if(isset($_GET['edit'])) $edit=prepared_query($conn,"SELECT * FROM activities WHERE id=?","i",[(int)$_GET['edit']])->get_result()->fetch_assoc();
if($_SERVER['REQUEST_METHOD']==='POST'){
    $id=(int)($_POST['id']??0); $subject_id=(int)$_POST['subject_id']; $title=trim($_POST['title']); $desc=trim($_POST['description']); $deadline=$_POST['deadline']; $status=$_POST['status'];

    $oldActivity = null;
    if ($id > 0) {
        $oldActivity = prepared_query($conn, "SELECT activity_file_path, activity_file_original FROM activities WHERE id=? LIMIT 1", "i", [$id])->get_result()->fetch_assoc();
    }

    $uploadedMaterial = upload_activity_material('activity_file', $oldActivity['activity_file_path'] ?? '');
    if (!empty($uploadedMaterial['error'])) {
        set_flash('error', $uploadedMaterial['error']);
        header('Location: '.$_SERVER['PHP_SELF'].($id ? '?edit='.$id : ''));
        exit;
    }

    $filePath = $uploadedMaterial['path'] ?: ($oldActivity['activity_file_path'] ?? '');
    $fileOriginal = $uploadedMaterial['original'] ?: ($oldActivity['activity_file_original'] ?? '');

    if($id>0){
        prepared_query($conn,"UPDATE activities SET subject_id=?,teacher_id=?,title=?,description=?,deadline=?,status=?,activity_file_path=?,activity_file_original=? WHERE id=?","iissssssi",[$subject_id,$teacherId,$title,$desc,$deadline,$status,$filePath,$fileOriginal,$id]);
        log_activity($conn,"Updated activity"); set_flash('success','Activity updated');
    }
    else {
        prepared_query($conn,"INSERT INTO activities (subject_id,teacher_id,title,description,deadline,status,activity_file_path,activity_file_original) VALUES (?,?,?,?,?,?,?,?)","iissssss",[$subject_id,$teacherId,$title,$desc,$deadline,$status,$filePath,$fileOriginal]);
        if($status==='Open'){
            $notifText = $title.' deadline: '.$deadline;
            if ($fileOriginal) $notifText .= ' | Attachment: '.$fileOriginal;
            notify_students_for_subject($conn,$subject_id,'New Activity Posted',$notifText,'activities.php');
        }
        log_activity($conn,"Created activity"); set_flash('success','Activity created and students were notified');
    }
    header('Location: '.$_SERVER['PHP_SELF']); exit;
}
$subjects=$conn->query("SELECT sub.*, c.course_code FROM subjects sub LEFT JOIN courses c ON c.id=sub.course_id ORDER BY c.course_code, sub.subject_code");
$filterStatus=$_GET['status']??''; $filterSubject=$_GET['subject_id']??''; $where=[]; $types=''; $params=[];
if($filterStatus!==''){ $where[]='a.status=?'; $types.='s'; $params[]=$filterStatus; }
if($filterSubject!==''){ $where[]='a.subject_id=?'; $types.='i'; $params[]=(int)$filterSubject; }
$sql="SELECT a.*, sub.subject_code, sub.subject_name, c.course_code, t.first_name, t.last_name FROM activities a LEFT JOIN subjects sub ON sub.id=a.subject_id LEFT JOIN courses c ON c.id=sub.course_id LEFT JOIN teachers t ON t.id=a.teacher_id" . ($where?' WHERE '.implode(' AND ',$where):'') . " ORDER BY a.deadline ASC";
$activities=prepared_query($conn,$sql,$types,$params)->get_result();
include __DIR__.'/header.php'; include __DIR__.'/sidebar.php'; include __DIR__.'/navbar.php';
?>
<div class="page-title"><h1>Activity Management</h1><p>Create activities, set deadlines, update status, filter and manage lists.</p></div>
<div class="glass-card content-card mb-4"><h5><?= $edit?'Edit Activity':'Create Activity' ?></h5><form method="POST" enctype="multipart/form-data" class="row g-3">
<input type="hidden" name="id" value="<?= e($edit['id']??'') ?>">
<div class="col-md-4"><label>Subject</label><select name="subject_id" class="form-select" required><?php while($s=$subjects->fetch_assoc()): ?><option value="<?= $s['id'] ?>" <?= (($edit['subject_id']??'')==$s['id'])?'selected':'' ?>><?= e($s['course_code'].' - '.$s['subject_code'].' '.$s['subject_name']) ?></option><?php endwhile; ?></select></div>
<div class="col-md-4"><label>Activity Title</label><input name="title" class="form-control" required value="<?= e($edit['title']??'') ?>"></div>
<div class="col-md-2"><label>Deadline</label><input type="date" name="deadline" class="form-control" required value="<?= e($edit['deadline']??date('Y-m-d')) ?>"></div>
<div class="col-md-2"><label>Status</label><select name="status" class="form-select"><option <?= (($edit['status']??'Open')==='Open')?'selected':'' ?>>Open</option><option <?= (($edit['status']??'')==='Closed')?'selected':'' ?>>Closed</option><option <?= (($edit['status']??'')==='Draft')?'selected':'' ?>>Draft</option></select></div>
<div class="col-md-12">
    <label>Upload Activity File / Instruction Material</label>
    <input type="file" name="activity_file" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png,.zip">
    <small class="text-muted">Allowed: PDF, DOC/DOCX, PPT/PPTX, XLS/XLSX, JPG/PNG, ZIP up to 15MB.</small>
    <?php if(!empty($edit['activity_file_path'])): ?>
        <div class="mt-2">
            <a class="btn btn-sm btn-outline-primary" href="<?= APP_URL . '/' . e($edit['activity_file_path']) ?>" target="_blank">
                <i class="fa-solid fa-paperclip me-1"></i> Current File: <?= e($edit['activity_file_original'] ?: 'View File') ?>
            </a>
        </div>
    <?php endif; ?>
</div>
<div class="col-md-12"><label>Description</label><textarea name="description" class="form-control" rows="3"><?= e($edit['description']??'') ?></textarea></div>
<div class="col-md-12"><button class="btn btn-primary">Save Activity</button> <?php if($edit): ?><a class="btn btn-secondary" href="<?= e(basename($_SERVER['PHP_SELF'])) ?>">Cancel</a><?php endif; ?></div>
</form></div>
<div class="glass-card content-card" id="activityPrint"><div class="d-flex justify-content-between mb-3"><h5>Activity List</h5><button class="btn btn-outline-primary no-print" onclick="printArea('activityPrint')">Print</button></div>
<form method="GET" class="row g-2 mb-3 no-print"><div class="col-md-4"><select name="status" class="form-select"><option value="">All Status</option><option <?= $filterStatus==='Open'?'selected':'' ?>>Open</option><option <?= $filterStatus==='Closed'?'selected':'' ?>>Closed</option><option <?= $filterStatus==='Draft'?'selected':'' ?>>Draft</option></select></div><div class="col-md-4"><select name="subject_id" class="form-select"><option value="">All Subjects</option><?php $sf=$conn->query("SELECT * FROM subjects ORDER BY subject_code"); while($x=$sf->fetch_assoc()): ?><option value="<?= $x['id'] ?>" <?= ($filterSubject==$x['id'])?'selected':'' ?>><?= e($x['subject_code'].' '.$x['subject_name']) ?></option><?php endwhile; ?></select></div><div class="col-md-4"><button class="btn btn-primary w-100">Filter</button></div></form>
<div class="table-responsive"><table class="table"><thead><tr><th>Title</th><th>Subject</th><th>Description</th><th>File</th><th>Deadline</th><th>Status</th><th class="no-print">Actions</th></tr></thead><tbody><?php while($a=$activities->fetch_assoc()): ?><tr><td><?= e($a['title']) ?></td><td><?= e($a['course_code'].' - '.$a['subject_code']) ?></td><td><?= e($a['description']) ?></td><td><?php if(!empty($a['activity_file_path'])): ?><a class="btn btn-sm btn-outline-primary" href="<?= APP_URL . '/' . e($a['activity_file_path']) ?>" target="_blank"><i class="fa-solid fa-download me-1"></i><?= e($a['activity_file_original'] ?: 'Download') ?></a><?php else: ?><span class="text-muted">No file</span><?php endif; ?></td><td><?= e($a['deadline']) ?></td><td><span class="badge-soft"><?= e($a['status']) ?></span></td><td class="no-print"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= $a['id'] ?>">Edit</a> <a data-confirm-delete class="btn btn-sm btn-outline-danger" href="?delete=<?= $a['id'] ?>">Delete</a></td></tr><?php endwhile; ?></tbody></table></div></div>
<?php include __DIR__.'/footer.php'; ?>
