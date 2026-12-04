<?php
// Optional demo data for faculty evaluation: opens the evaluation for the current term and adds anonymous sample
// evaluations from enrolled students, so the results pages have something to show.
// Safe to run more than once: students who already evaluated a class are skipped.
// Run from the web folder:  php database/seed-evaluation-demo.php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$_SERVER['SCRIPT_NAME'] = '/cli';
require __DIR__ . '/../shared/bootstrap.php';
require __DIR__ . '/../shared/academics.php';
require __DIR__ . '/../shared/evaluation.php';

$term = current_term();
if (!$term) { fwrite(STDERR, "There is no current term. Add or set one first.\n"); exit(1); }

q("INSERT INTO eval_periods (term_id, is_open, closes_on, opened_at) VALUES (?, 1, NULL, ?)
   ON CONFLICT(term_id) DO UPDATE SET is_open = 1", [(int)$term['id'], now_sql()]);

$questions = eval_questions();
$comments = [
    'Explains difficult topics patiently.', 'Gives useful examples in class.', 'Classes are well organized.',
    'Please give quizzes back sooner.', 'More practice exercises would help.', 'Always willing to answer questions.',
];
$added = 0;
foreach (q_all("SELECT id FROM sections WHERE term_id = ?", [(int)$term['id']]) as $sec) {
    foreach (q_all("SELECT student_id FROM enrollments WHERE section_id = ? AND status = 'enrolled'", [(int)$sec['id']]) as $en) {
        if (q_val("SELECT id FROM eval_submissions WHERE student_id = ? AND section_id = ?", [(int)$en['student_id'], (int)$sec['id']])) continue;
        if (random_int(1, 100) > 70) continue;   // about 70% of students answer
        $base = random_int(3, 5);                // each response leans a little good or bad, like real ones
        $ratings = []; $notes = [];
        foreach ($questions as $qn) {
            if ($qn['kind'] === 'rating') $ratings[(int)$qn['id']] = (string)max(1, min(5, $base + random_int(-1, 1)));
            elseif (random_int(0, 1)) $notes[(int)$qn['id']] = $comments[array_rand($comments)];
        }
        if (eval_submit((int)$en['student_id'], (int)$sec['id'], $ratings, $notes) === null) $added++;
    }
}
echo "Evaluation is open for " . term_label($term) . ". Added $added sample evaluations.\n";
