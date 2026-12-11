<?php

declare(strict_types=1);

namespace App\Events;

/** An event that tells the people it affects (FR-5.1). Read by NotifyPartiesListener. */
interface NotifiesUsers
{
    /** @return UserNotice[] */
    public function notices(): array;
}
