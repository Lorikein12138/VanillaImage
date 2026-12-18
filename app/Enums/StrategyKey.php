<?php

namespace App\Enums;

final class StrategyKey
{
    /** @var int 本地 */
    const Local = 1;

    /** @var int S3 */
    const S3 = 2;

    /** @var int 阿里云 Oss */
    const Oss = 3;

    /** @var int 腾讯云 Cos */
    const Cos = 4;

    // ID 5 is retired. Existing strategy records may still reference it.

    /** @var int 又拍云 Uss */
    const Uss = 6;

    /** @var int Sftp */
    const Sftp = 7;

    /** @var int Ftp */
    const Ftp = 8;

    /** @var int WebDav */
    const Webdav = 9;

    /** @var int Minio */
    const Minio = 10;
}
