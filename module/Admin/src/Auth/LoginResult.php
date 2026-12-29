<?php

declare(strict_types=1);

namespace Admin\Auth;

enum LoginResult
{
    case Success;
    case WrongDetails;
    case TooManyAttempts;
}
