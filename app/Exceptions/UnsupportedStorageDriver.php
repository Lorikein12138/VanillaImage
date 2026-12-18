<?php

namespace App\Exceptions;

use League\Flysystem\FilesystemException;
use RuntimeException;

final class UnsupportedStorageDriver extends RuntimeException implements FilesystemException
{
}
