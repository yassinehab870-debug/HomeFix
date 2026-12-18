<?php

declare(strict_types=1);

// Phase 1 URL kept alive (decision D2). The Phase 1 page is in git history (tag phase1-final).
require __DIR__ . '/../app/legacy.php';
legacy_redirect('/technician/dashboard');
