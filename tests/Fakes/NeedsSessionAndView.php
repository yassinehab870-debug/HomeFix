<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Core\Session;
use App\Core\View;

/** Test double, used by ContainerViewHelpersTest. */
final class NeedsSessionAndView
{
    public function __construct(public Session $session, public View $view)
    {
    }
}
