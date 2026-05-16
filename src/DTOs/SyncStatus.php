<?php

namespace DanielLopes\TemplateSync\DTOs;

enum SyncStatus
{
    case Success;
    case AlreadyUpToDate;
    case Conflict;
    case Aborted;
}
