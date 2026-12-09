<?php

declare(strict_types=1);

// Phase 1 URL kept alive (decision D2).
require __DIR__ . '/app/legacy.php';
legacy_redirect('/select-role');
