<?php
// Upgrade V7 helper: Academic Ranking and Honor List.

function honor_title($average) {
    $average = (float)$average;
    if ($average >= 98) return 'With Highest Honors';
    if ($average >= 95) return 'With High Honors';
    if ($average >= 90) return 'With Honors';
    return 'No Honor';
}

function honor_badge_class($average) {
    $average = (float)$average;
    if ($average >= 98) return 'honor-highest';
    if ($average >= 95) return 'honor-high';
    if ($average >= 90) return 'honor-regular';
    return 'honor-none';
}

function get_ranking_rows($conn, $filters = []) {
    $where = [];
    $types = '';
    $params = [];

    if (!empty($filters['course_id'])) { $where[] = 's.course_id=?'; $types .= 'i'; $params[] = (int)$filters['course_id']; }
    if (!empty($filters['year_level'])) { $where[] = 's.year_level=?'; $types .= 's'; $params[] = $filters['year_level']; }
    if (!empty($filters['section_id'])) { $where[] = 's.section_id=?'; $types .= 'i'; $params[] = (int)$filters['section_id']; }
    if (!empty($filters['student_db_id'])) { $where[] = 's.id=?'; $types .= 'i'; $params[] = (int)$filters['student_db_id']; }

    $sql = "SELECT s.id, s.student_id, s.first_name, s.middle_name, s.last_name, s.email, s.profile_photo,
                   c.course_code, c.course_name, s.year_level, sec.section_name,
                   COUNT(g.id) AS subject_count,
                   ROUND(AVG(g.final_grade), 2) AS average_grade,
                   SUM(CASE WHEN g.remarks='Passed' THEN 1 ELSE 0 END) AS passed_subjects,
                   SUM(CASE WHEN g.remarks='Failed' THEN 1 ELSE 0 END) AS failed_subjects
            FROM students s
            LEFT JOIN courses c ON c.id=s.course_id
            LEFT JOIN sections sec ON sec.id=s.section_id
            LEFT JOIN grades g ON g.student_id=s.id";
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= " GROUP BY s.id, s.student_id, s.first_name, s.middle_name, s.last_name, s.email, s.profile_photo, c.course_code, c.course_name, s.year_level, sec.section_name
              HAVING subject_count > 0
              ORDER BY average_grade DESC, failed_subjects ASC, s.last_name ASC";

    $result = prepared_query($conn, $sql, $types, $params)->get_result();
    $rows = [];
    $rank = 0;
    $previousAverage = null;
    $position = 0;
    while ($row = $result->fetch_assoc()) {
        $position++;
        $avg = (float)$row['average_grade'];
        if ($previousAverage === null || abs($avg - $previousAverage) > 0.001) {
            $rank = $position;
            $previousAverage = $avg;
        }
        $row['rank_no'] = $rank;
        $row['honor_title'] = honor_title($avg);
        $row['honor_class'] = honor_badge_class($avg);
        $rows[] = $row;
    }
    return $rows;
}

function render_rank_table($rows, $showPhoto = true) {
    ?>
    <div class="table-responsive">
        <table class="table searchable-table align-middle">
            <thead>
                <tr>
                    <th>Rank</th>
                    <?php if ($showPhoto): ?><th>Photo</th><?php endif; ?>
                    <th>Student</th>
                    <th>Course</th>
                    <th>Year/Section</th>
                    <th>Subjects</th>
                    <th>Average</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="<?= $showPhoto ? 8 : 7 ?>" class="text-center text-muted py-4">No ranking data yet. Add grades first.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><span class="rank-badge">#<?= (int)$r['rank_no'] ?></span></td>
                        <?php if ($showPhoto): ?><td><img class="rank-avatar" src="<?= avatar_url($r['profile_photo'] ?? '') ?>" alt="Student"></td><?php endif; ?>
                        <td>
                            <strong><?= e(trim(($r['first_name'] ?? '') . ' ' . ($r['middle_name'] ?? '') . ' ' . ($r['last_name'] ?? ''))) ?></strong><br>
                            <small class="text-muted"><?= e($r['student_id'] ?? '') ?></small>
                        </td>
                        <td><?= e($r['course_code'] ?? 'N/A') ?></td>
                        <td><?= e(($r['year_level'] ?? 'N/A') . ' / ' . ($r['section_name'] ?? 'N/A')) ?></td>
                        <td><?= (int)$r['subject_count'] ?></td>
                        <td><strong><?= number_format((float)$r['average_grade'], 2) ?></strong></td>
                        <td><span class="honor-pill <?= e($r['honor_class']) ?>"><?= e($r['honor_title']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
?>
