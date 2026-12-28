<?php

declare(strict_types=1);

namespace Application\Entity;

enum JobStatus: string
{
    case Open   = 'open';
    case Closed = 'closed';
}
