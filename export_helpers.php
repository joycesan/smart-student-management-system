<?php
/**
 * SmartSMS Upgrade V5 export helpers.
 * Supports CSV, Excel-compatible XLS, and browser Save-as-PDF print views.
 */
if (!function_exists('export_html_escape')) {
    function export_html_escape($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('export_safe_filename')) {
    function export_safe_filename($name, $ext) {
        $name = strtolower(trim((string)$name));
        $name = preg_replace('/[^a-z0-9_\-]+/', '_', $name);
        $name = trim($name, '_-');
        if ($name === '') $name = 'smartsms_report';
        return $name . '_' . date('Ymd_His') . '.' . $ext;
    }
}

if (!function_exists('export_send_csv')) {
    function export_send_csv($title, $headers, $rows, $filename = 'report') {
        if (ob_get_length()) ob_end_clean();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . export_safe_filename($filename, 'csv') . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['SmartSMS - Smart Student Management System']);
        fputcsv($out, [$title]);
        fputcsv($out, ['Generated Date', date('F d, Y h:i A')]);
        fputcsv($out, []);
        fputcsv($out, $headers);
        foreach ($rows as $row) {
            fputcsv($out, array_map(function ($v) { return (string)$v; }, $row));
        }
        fclose($out);
        exit;
    }
}

if (!function_exists('export_send_excel')) {
    function export_send_excel($title, $headers, $rows, $filename = 'report') {
        if (ob_get_length()) ob_end_clean();
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . export_safe_filename($filename, 'xls') . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><style>";
        echo "body{font-family:Arial,sans-serif;} table{border-collapse:collapse;width:100%;} th,td{border:1px solid #999;padding:8px;text-align:left;} th{background:#eaf2ff;font-weight:bold;} h1{font-size:22px;} .meta{color:#555;margin-bottom:16px;}";
        echo "</style></head><body>";
        echo "<h1>SmartSMS - Smart Student Management System</h1>";
        echo "<h2>" . export_html_escape($title) . "</h2>";
        echo "<div class='meta'>Generated Date: " . export_html_escape(date('F d, Y h:i A')) . "</div>";
        echo "<table><thead><tr>";
        foreach ($headers as $head) echo "<th>" . export_html_escape($head) . "</th>";
        echo "</tr></thead><tbody>";
        foreach ($rows as $row) {
            echo "<tr>";
            foreach ($row as $cell) echo "<td>" . export_html_escape($cell) . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table></body></html>";
        exit;
    }
}

if (!function_exists('export_print_view')) {
    function export_print_view($title, $headers, $rows, $filename = 'report') {
        $titleEsc = export_html_escape($title);
        echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>{$titleEsc}</title>";
        echo "<style>
            *{box-sizing:border-box} body{font-family:Arial,sans-serif;margin:0;background:#f1f5f9;color:#111827;padding:28px;}
            .report{max-width:1200px;margin:auto;background:white;border-radius:18px;padding:28px;box-shadow:0 20px 50px rgba(15,23,42,.12)}
            .top{display:flex;align-items:flex-start;justify-content:space-between;border-bottom:3px solid #2563eb;padding-bottom:18px;margin-bottom:22px;gap:18px}
            h1{margin:0;font-size:28px;color:#111827}.subtitle{margin:5px 0;color:#64748b;font-weight:bold}.generated{color:#64748b;font-size:13px}
            .actions{display:flex;gap:10px;flex-wrap:wrap}.btn{border:0;border-radius:12px;padding:11px 16px;font-weight:bold;cursor:pointer;text-decoration:none;color:white;background:#2563eb}.btn.gray{background:#475569}
            table{width:100%;border-collapse:collapse;margin-top:12px;font-size:13px} th,td{border:1px solid #cbd5e1;padding:9px;text-align:left;vertical-align:top} th{background:#e0ecff;color:#0f172a} tr:nth-child(even) td{background:#f8fafc}
            .footer{margin-top:24px;color:#64748b;font-size:12px;text-align:center}
            @media print{body{background:white;padding:0}.report{box-shadow:none;border-radius:0;max-width:none}.actions{display:none} @page{size:auto;margin:12mm}}
        </style>";
        echo "</head><body><div class='report'>";
        echo "<div class='top'><div><h1>SmartSMS Academic Report</h1><div class='subtitle'>{$titleEsc}</div><div class='generated'>Generated Date: " . export_html_escape(date('F d, Y h:i A')) . "</div></div><div class='actions'><button class='btn' onclick='window.print()'>Print / Save as PDF</button><button class='btn gray' onclick='window.close()'>Close</button></div></div>";
        echo "<table><thead><tr>";
        foreach ($headers as $head) echo "<th>" . export_html_escape($head) . "</th>";
        echo "</tr></thead><tbody>";
        if (!$rows) {
            echo "<tr><td colspan='" . count($headers) . "' style='text-align:center;color:#64748b;padding:30px'>No records found.</td></tr>";
        }
        foreach ($rows as $row) {
            echo "<tr>";
            foreach ($row as $cell) echo "<td>" . export_html_escape($cell) . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table><div class='footer'>SmartSMS - Smart Student Management System</div></div><script>setTimeout(function(){window.print();},500);</script></body></html>";
        exit;
    }
}

if (!function_exists('export_dispatch')) {
    function export_dispatch($format, $title, $headers, $rows, $filename = 'report') {
        $format = strtolower((string)$format);
        if ($format === 'excel' || $format === 'xls') {
            export_send_excel($title, $headers, $rows, $filename);
        }
        if ($format === 'pdf' || $format === 'print') {
            export_print_view($title, $headers, $rows, $filename);
        }
        export_send_csv($title, $headers, $rows, $filename);
    }
}

if (!function_exists('smartsms_report_filters')) {
    function smartsms_report_filters() {
        return [
            'from' => $_GET['from'] ?? date('Y-m-01'),
            'to' => $_GET['to'] ?? date('Y-m-d'),
            'course_id' => $_GET['course_id'] ?? '',
            'year_level' => $_GET['year_level'] ?? '',
            'section_id' => $_GET['section_id'] ?? '',
            'subject_id' => $_GET['subject_id'] ?? '',
            'remarks' => $_GET['remarks'] ?? '',
            'status' => $_GET['status'] ?? '',
            'activity_id' => $_GET['activity_id'] ?? '',
        ];
    }
}

if (!function_exists('build_staff_export_data')) {
    function build_staff_export_data($conn, $type, $role = 'admin') {
        $f = smartsms_report_filters();
        $teacherId = ($role === 'teacher') ? get_teacher_id($conn) : null;
        $type = strtolower((string)$type);

        if ($type === 'students') {
            $where = [];
            $types = '';
            $params = [];
            if ($f['course_id'] !== '') { $where[] = 's.course_id=?'; $types .= 'i'; $params[] = (int)$f['course_id']; }
            if ($f['year_level'] !== '') { $where[] = 's.year_level=?'; $types .= 's'; $params[] = $f['year_level']; }
            if ($f['section_id'] !== '') { $where[] = 's.section_id=?'; $types .= 'i'; $params[] = (int)$f['section_id']; }
            $sql = "SELECT s.student_id, s.first_name, s.middle_name, s.last_name, s.email, s.contact, s.gender, c.course_code, c.course_name, s.year_level, sec.section_name
                    FROM students s
                    LEFT JOIN courses c ON c.id=s.course_id
                    LEFT JOIN sections sec ON sec.id=s.section_id" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . "
                    ORDER BY c.course_code, s.year_level, sec.section_name, s.last_name";
            $res = prepared_query($conn, $sql, $types, $params)->get_result();
            $rows = [];
            while ($r = $res->fetch_assoc()) {
                $rows[] = [$r['student_id'], trim($r['last_name'].', '.$r['first_name'].' '.$r['middle_name']), $r['email'], $r['contact'], $r['gender'], $r['course_code'].' - '.$r['course_name'], $r['year_level'], $r['section_name']];
            }
            return ['Student List Report', ['Student ID','Name','Email','Contact','Gender','Course','Year Level','Section'], $rows, 'student_list_report'];
        }

        if ($type === 'attendance') {
            $where = ['a.attendance_date BETWEEN ? AND ?'];
            $types = 'ss';
            $params = [$f['from'], $f['to']];
            if ($role === 'teacher') { $where[] = '(a.teacher_id <=> ?)'; $types .= 'i'; $params[] = $teacherId; }
            if ($f['course_id'] !== '') { $where[] = 's.course_id=?'; $types .= 'i'; $params[] = (int)$f['course_id']; }
            if ($f['year_level'] !== '') { $where[] = 's.year_level=?'; $types .= 's'; $params[] = $f['year_level']; }
            if ($f['section_id'] !== '') { $where[] = 's.section_id=?'; $types .= 'i'; $params[] = (int)$f['section_id']; }
            $sql = "SELECT a.attendance_date, a.status, a.remarks, s.student_id, s.first_name, s.last_name, c.course_code, s.year_level, sec.section_name
                    FROM attendance a
                    LEFT JOIN students s ON s.id=a.student_id
                    LEFT JOIN courses c ON c.id=s.course_id
                    LEFT JOIN sections sec ON sec.id=s.section_id
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY a.attendance_date DESC, c.course_code, s.last_name";
            $res = prepared_query($conn, $sql, $types, $params)->get_result();
            $rows = [];
            while ($r = $res->fetch_assoc()) {
                $rows[] = [$r['attendance_date'], $r['student_id'], $r['last_name'].', '.$r['first_name'], $r['course_code'], $r['year_level'].' - '.$r['section_name'], $r['status'], $r['remarks']];
            }
            return ['Attendance Report (' . $f['from'] . ' to ' . $f['to'] . ')', ['Date','Student ID','Student','Course','Year / Section','Status','Remarks'], $rows, 'attendance_report'];
        }

        if ($type === 'grades') {
            $where = [];
            $types = '';
            $params = [];
            if ($role === 'teacher') { $where[] = '(g.teacher_id <=> ?)'; $types .= 'i'; $params[] = $teacherId; }
            if ($f['course_id'] !== '') { $where[] = 's.course_id=?'; $types .= 'i'; $params[] = (int)$f['course_id']; }
            if ($f['subject_id'] !== '') { $where[] = 'g.subject_id=?'; $types .= 'i'; $params[] = (int)$f['subject_id']; }
            if ($f['remarks'] !== '') { $where[] = 'g.remarks=?'; $types .= 's'; $params[] = $f['remarks']; }
            $sql = "SELECT g.*, s.student_id, s.first_name, s.last_name, c.course_code, sub.subject_code, sub.subject_name
                    FROM grades g
                    LEFT JOIN students s ON s.id=g.student_id
                    LEFT JOIN courses c ON c.id=s.course_id
                    LEFT JOIN subjects sub ON sub.id=g.subject_id" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . "
                    ORDER BY c.course_code, s.last_name, sub.subject_code";
            $res = prepared_query($conn, $sql, $types, $params)->get_result();
            $rows = [];
            while ($r = $res->fetch_assoc()) {
                $prelim = isset($r['prelim_grade']) ? $r['prelim_grade'] : '';
                $midterm = isset($r['midterm_grade']) ? $r['midterm_grade'] : '';
                $finals = isset($r['finalterm_grade']) ? $r['finalterm_grade'] : '';
                $rows[] = [
                    $r['student_id'],
                    $r['last_name'].', '.$r['first_name'],
                    $r['course_code'],
                    $r['subject_code'].' - '.$r['subject_name'],
                    $prelim,
                    $midterm,
                    $finals,
                    $r['activity_score'],
                    $r['quiz_score'],
                    $r['exam_score'],
                    $r['final_grade'],
                    $r['remarks']
                ];
            }
            return ['Advanced Grade Report', ['Student ID','Student','Course','Subject','Prelim','Midterm','Finals','Activity Avg','Quiz Avg','Exam Avg','Final Grade','Remarks'], $rows, 'advanced_grade_report'];
        }

        if ($type === 'submissions') {
            $where = [];
            $types = '';
            $params = [];
            if ($role === 'teacher') { $where[] = 'a.teacher_id=?'; $types .= 'i'; $params[] = $teacherId; }
            if ($f['activity_id'] !== '') { $where[] = 'a.id=?'; $types .= 'i'; $params[] = (int)$f['activity_id']; }
            if ($f['course_id'] !== '') { $where[] = 'sub.course_id=?'; $types .= 'i'; $params[] = (int)$f['course_id']; }
            if ($f['status'] !== '') {
                if ($f['status'] === 'Not Submitted') {
                    $where[] = 's.id IS NULL';
                } else {
                    $where[] = 's.status=?'; $types .= 's'; $params[] = $f['status'];
                }
            }
            $sql = "SELECT a.title, a.deadline, sub.subject_code, c.course_code, st.student_id, st.first_name, st.last_name, st.year_level, sec.section_name,
                           s.status AS submission_status, s.original_filename, s.comment, s.submitted_at, s.score, s.max_score, s.feedback, s.checked_at
                    FROM activities a
                    INNER JOIN subjects sub ON sub.id = a.subject_id
                    LEFT JOIN courses c ON c.id = sub.course_id
                    LEFT JOIN students st ON st.course_id = sub.course_id
                    LEFT JOIN sections sec ON sec.id = st.section_id
                    LEFT JOIN activity_submissions s ON s.activity_id = a.id AND s.student_id = st.id" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . "
                    ORDER BY a.deadline ASC, st.last_name ASC";
            $res = prepared_query($conn, $sql, $types, $params)->get_result();
            $rows = [];
            while ($r = $res->fetch_assoc()) {
                $status = $r['submission_status'] ?: 'Not Submitted';
                $score = ($r['score'] !== null) ? ($r['score'] . ' / ' . $r['max_score']) : '';
                $rows[] = [$r['title'], $r['subject_code'], $r['deadline'], $r['student_id'], $r['last_name'].', '.$r['first_name'], $r['course_code'], $r['year_level'].' - '.$r['section_name'], $status, $r['original_filename'], $r['submitted_at'], $score, $r['feedback'], $r['comment']];
            }
            return ['Activity Submission Report', ['Activity','Subject','Deadline','Student ID','Student','Course','Year / Section','Status','File','Submitted At','Score','Feedback','Student Comment'], $rows, 'submission_report'];
        }

        return ['Report', ['Message'], [['Invalid report type.']], 'report'];
    }
}

if (!function_exists('export_link')) {
    function export_link($base, $type, $format, $params = []) {
        $query = array_merge($params, ['type' => $type, 'format' => $format]);
        return $base . '?' . http_build_query($query);
    }
}
?>
