<?php
// GET /api/health.php -> which commit is live? Railway and Render set these variables themselves.
header('Content-Type: application/json');
$commit = getenv('RAILWAY_GIT_COMMIT_SHA') ?: getenv('RENDER_GIT_COMMIT') ?: 'local';
echo json_encode(['status' => 'ok', 'commit' => substr($commit, 0, 7)]);
