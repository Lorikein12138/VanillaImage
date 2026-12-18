<div align="center">

<img src=".github/assets/VanillaClub-rounded-square-1024.png" alt="VanillaImage Logo" width="128" />

# VanillaImage

[![PHP](https://img.shields.io/badge/PHP-8.6-777BB4.svg)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20.svg)](https://laravel.com/)
[![SQLite](https://img.shields.io/badge/SQLite-003B57.svg)](https://www.sqlite.org/)
[![MySQL](https://img.shields.io/badge/MySQL-4479A1.svg)](https://www.mysql.com/)
[![Docker](https://img.shields.io/badge/Docker-Ready-2496ED.svg)](https://hub.docker.com/r/lorikein12138/vanillaimage)

**自托管图床与图片管理平台**

</div>

## 项目概述

VanillaImage 是独立维护的开源自托管图床。你可以把图片保存在自己的服务器或对象存储中，通过网页或 API 上传，按相册整理，再把直链或 Markdown 代码粘贴到博客、论坛和项目文档里。

## 核心功能

- **上传与分享** · 支持粘贴上传，生成原图直链、缩略图链接、Markdown、HTML 和 BBCode。
- **图片管理** · 按相册归类，预览原图、重命名、移动图片和调整公开权限。
- **存储策略** · 支持本地、AWS S3、阿里云 OSS、腾讯云 COS、又拍云 USS、MinIO、WebDAV、SFTP 和 FTP。
- **用户组管理** · 按组分配存储策略，限制上传大小，配置水印、原图保护和第三方图片审核。
- **站点管理** · 管理用户和图片，控制游客上传、画廊与 API 开关，自定义站点名称、Logo 和浏览器图标。

## 技术栈

| 组件 | 技术 |
| --- | --- |
| 后端 | PHP 8.6、Laravel 13、Laravel Sanctum |
| 前端 | Blade、JavaScript、CSS |
| 图像处理 | Imagick、ImageMagick |
| 数据库 | SQLite 或独立 MySQL |
| 部署 | Apache、Docker、Docker Compose |

---

## 快速开始

以下步骤适用于**全新站点和空数据库**。已有图片、账号或数据库时，请直接阅读[旧站迁移与升级](#旧站迁移与升级)。

准备好 Git、Docker 和 Docker Compose。以下示例在本机使用 Docker Hub 镜像和 SQLite，只启动一个 Web 容器。

### 1. 获取项目并启动安装器

```sh
git clone https://github.com/Lorikein12138/VanillaImage.git
cd VanillaImage
export VANILLAIMAGE_IMAGE=lorikein12138/vanillaimage:latest
docker compose pull --policy always web
VANILLAIMAGE_ALLOW_INSTALL=1 docker compose up -d --no-build --pull never web
```

### 2. 创建管理员

首次启动会生成 `data/config/.env` 和站点密钥 `APP_KEY`。本机试用可保留默认值。使用域名时，先设置[公开地址与反向代理](#公开地址与反向代理)。

打开 [安装向导](http://127.0.0.1:8080/install)，选择 **SQLite**，填写管理员邮箱和密码。默认数据库文件为容器内的 `/data/database/database.sqlite`。也可以连接[独立 MySQL](#独立-mysql)。

### 3. 关闭安装模式

安装完成后，`data/config/installed.lock` 会关闭安装入口。在同一终端重新启动服务，取消临时安装开关。

```sh
docker compose up -d --no-build --pull never web
docker compose ps
```

访问 [VanillaImage](http://127.0.0.1:8080/)，登录并上传一张图片，复制直链后在新窗口中打开，确认图片可用。

<details>
<summary>Windows PowerShell 启动命令</summary>

克隆仓库并进入项目目录后运行以下命令。

```powershell
$env:VANILLAIMAGE_IMAGE = 'lorikein12138/vanillaimage:latest'
docker compose pull --policy always web
$env:VANILLAIMAGE_ALLOW_INSTALL = '1'
docker compose up -d --no-build --pull never web
```

完成网页安装后，在同一窗口运行以下命令。

```powershell
Remove-Item Env:VANILLAIMAGE_ALLOW_INSTALL
docker compose up -d --no-build --pull never web
docker compose ps
```

</details>

## 部署方式

仓库的 [compose.yaml](compose.yaml) 默认使用本地构建。使用公开镜像时，可在每次打开终端后按快速开始设置 `VANILLAIMAGE_IMAGE`。长期部署可直接在 `compose.yaml` 的 `services.web` 下指定 `image: lorikein12138/vanillaimage:latest`。

| 来源 | `VANILLAIMAGE_IMAGE` | 如何启动 |
| --- | --- | --- |
| [Docker Hub](https://hub.docker.com/r/lorikein12138/vanillaimage) | `lorikein12138/vanillaimage:latest` | 按快速开始操作 |
| [GHCR](https://github.com/Lorikein12138/VanillaImage/pkgs/container/vanillaimage) | `ghcr.io/lorikein12138/vanillaimage:latest` | 替换快速开始中的镜像地址 |
| 本地源码 | `vanillaimage:local`（默认） | 保持变量未设置，将拉取命令换为 `docker compose build web` |

公开镜像面向 `linux/amd64`。主分支发布时，两个仓库同步更新 `latest`、`master` 和 `sha-<完整提交哈希>`。正式版本标签复用对应提交的镜像。需要固定版本时，可使用已发布的版本标签或镜像摘要。

### 独立 MySQL

默认 Compose 不启动数据库服务。新安装时先创建空库和专用账号，在安装向导中填写容器可访问的主机、端口（默认 `3306`）、库名、用户名和密码。

- **Docker Desktop** 可用 `host.docker.internal` 连接宿主机。
- **Linux Docker Engine** 可在 `compose.override.yaml` 的 `services.web` 下添加 `extra_hosts: ["host.docker.internal:host-gateway"]`。
- **远程 MySQL** 使用实际主机名和端口，限制账号来源。通过 `MYSQL_ATTR_SSL_CA` 指向容器内可读的 CA 文件。

安装和迁移需要建表或修改表结构的权限。完成后为应用账号保留日常读写所需的最小权限。

<details>
<summary>安装失败后如何恢复</summary>

MySQL 建表与配置文件写入无法在同一事务中完成。先暂停安装，核对目标数据库和 `data/config/` 中的文件。

- **只写入了部分表**。保留出错的数据库供排查，改用另一个空库重新安装。
- **表、默认配置和管理员均已写入**。修复配置目录权限，确认 `.setup-env-*` 属于该数据库后将其恢复为 `.env`。若新配置已经生效，沿用该文件。最后将匹配的 `.setup-lock-*` 恢复为 `installed.lock`，关闭安装模式并验证登录和上传。

配置文件和临时文件可能包含私密凭据，请保持受限权限。

</details>

## 配置与持久化

部署参数可直接在 `compose.yaml` 中调整，也可以通过下表中的环境变量设置。应用的数据库连接、站点密钥和会话配置保存在数据目录下的 `config/.env`。请单独备份应用配置，避免把密钥、数据库和媒体文件提交到 Git。

| Compose 变量 | 默认值 | 用途 |
| --- | --- | --- |
| `VANILLAIMAGE_IMAGE` | `vanillaimage:local` | Web 服务镜像 |
| `VANILLAIMAGE_PORT` | `8080` | 宿主机端口，仅绑定 `127.0.0.1` |
| `VANILLAIMAGE_DATA_DIR` | `./data` | 持久化目录，挂载到容器的 `/data` |
| `VANILLAIMAGE_ALLOW_INSTALL` | `0` | 仅在首次安装时临时设为 `1` |
| `VANILLAIMAGE_TRUSTED_PROXIES` | 空 | 可信反向代理的 IP 或 CIDR |
| `VANILLAIMAGE_LOCAL_ROOTS` | 空 | 额外允许的本地媒体根目录，以逗号分隔 |

### 公开地址与反向代理

对外服务使用 HTTPS 反向代理。打开安装页前，在 `data/config/.env` 中将 `APP_URL` 设为站点的公开基址，HTTPS 站点设置 `SESSION_SECURE_COOKIE=true`。安装期间仅允许管理员访问。

将 `VANILLAIMAGE_TRUSTED_PROXIES` 设为反代连接容器时实际使用的 IP 或 CIDR。反代应固定规范的 `Host`，并覆盖客户端传入的 `X-Forwarded-For`、`X-Forwarded-Proto` 和 `X-Forwarded-Port`。

### 数据目录

| 宿主机默认路径 | 内容 |
| --- | --- |
| `data/config/` | 应用配置 `.env` 和安装标记 `installed.lock` |
| `data/database/` | SQLite 数据库。独立 MySQL 需要另行备份 |
| `data/storage/` | 本地上传、公开文件、文件会话、缓存和站点标识 |
| `data/thumbnails/` | 公开缩略图 |

在「系统设置 → 网站标识」上传的 Logo 和浏览器图标保存在 `data/storage/app/site-branding/`。如需沿用自定义脚本或默认图标，可通过 Compose 覆盖配置只读挂载到 `/var/www/html/public/js/custom.js` 和 `/var/www/html/public/favicon.ico`。

## 旧站迁移与升级

**请保留原始 `APP_KEY`，不要对旧库运行安装向导。** 接管原 2.1 版站点或升级 VanillaImage 时，先在隔离副本上验证，再切换正式站点。

> **七牛存储兼容性**
>
> 当前源码已移除七牛驱动。旧策略会标记为「已停止支持」，无法编辑或用于新上传。已有图片仍可按原配置生成直链，能否访问取决于原域名和存储对象。升级前请为受影响的用户组和账号配置可用的替代策略。系统不会自动搬迁七牛文件。

### 1. 停写并备份

暂停写入，保留旧镜像和同一时间点的数据库、媒体、缩略图、原始 `.env` 与 `installed.lock`。使用对象存储或额外挂载的目录时，也要单独备份。

### 2. 恢复配置和媒体

已使用同一套持久化目录的站点可以沿用原挂载。首次接管旧站时，逐项核对以下内容。

- **配置与会话** · 将旧 `.env` 和 `installed.lock` 放入 `data/config/`。保留 `APP_KEY`、`APP_CIPHER`、`APP_URL` 和有效会话配置。若 Cookie 名、缓存或 Redis 前缀由环境变量注入或由 `APP_NAME` 推导，请沿用原有效值。
- **数据库** · 将 SQLite 文件复制到 `data/database/`，让 `DB_DATABASE` 指向容器内绝对路径。MySQL 沿用原库连接，按容器网络调整 `DB_HOST` 和 `DB_PORT`。
- **媒体与缓存** · 将 `storage/app/uploads`、`storage/app/public`、文件会话和所需缓存按原相对路径复制到 `data/storage/`。公开缩略图复制到 `data/thumbnails/`，保留原 `THUMBNAIL_PATH`。自定义媒体目录可挂载到原容器内绝对路径，并在 `VANILLAIMAGE_LOCAL_ROOTS` 中登记。
- **文件权限** · 为容器的 `www-data`（UID/GID 33）授予必要权限。SQLite 文件及其父目录都要可写，私密配置仅允许必要账号读取。

### 3. 迁移并启动

容器启动时只检查配置和数据库状态。确认已备份、已关闭安装模式并选定目标镜像后，显式执行增量迁移。使用公开镜像时先运行 `docker compose pull --policy always web`，核对镜像摘要与提交，并确认旧镜像仍可用于回滚。

```sh
docker compose run --rm --user www-data web php artisan migrate:status
docker compose run --rm --user www-data web php artisan migrate --force
docker compose up -d --no-build --pull never web
docker compose exec --user www-data web php artisan vanillaimage:ready
```

Sanctum 迁移仅新增可空的 `expires_at` 字段，保留原有令牌 ID、哈希和权限。

### 4. 验收与回滚

切换反代前，核对持久化挂载、旧账号登录、已有会话、API 令牌、原图直链、缩略图和新上传。若验收失败，保持停写，恢复配套的数据库、配置和媒体快照，使用已验证的旧镜像版本或摘要重启并复查。

## API

管理员启用 API 后，登录站点并访问 `/api` 查看接口文档和请求示例。所有接口均以 `/api/v1` 为前缀。

| 操作 | 请求 |
| --- | --- |
| 使用邮箱和密码获取令牌 | `POST /tokens` |
| 查询可用存储策略 | `GET /strategies` |
| 上传图片 | `POST /upload` |
| 查询个人资料、图片或相册 | `GET /profile`、`GET /images`、`GET /albums` |
| 删除图片或相册 | `DELETE /images/{key}`、`DELETE /albums/{id}` |
| 撤销当前账号的全部令牌 | `DELETE /tokens` |

将站点地址和令牌分别放入环境变量 `VANILLAIMAGE_URL` 和 `VANILLAIMAGE_TOKEN`，即可上传本地图片。表单字段 `file` 为图片文件，可选字段 `strategy_id` 用来指定存储策略。

```sh
curl -H "Accept: application/json" \
  -H "Authorization: Bearer $VANILLAIMAGE_TOKEN" \
  -F "file=@example.png" \
  "$VANILLAIMAGE_URL/api/v1/upload"
```

响应中 `status` 为 `true` 时，可从 `data.links.url` 读取直链，或从 `data.links.markdown` 取得 Markdown 代码。

---

## 开发检查

```sh
docker compose config
docker build --target runtime -t vanillaimage-runtime .
docker build --target tests -t vanillaimage-tests .
docker run --rm vanillaimage-tests
```

[CI](.github/workflows/ci.yml) 检查空白字符、PHP 语法、Composer 元数据和锁定依赖的安全性，并运行 PHPUnit、生产镜像构建和 Web 容器启动测试。

可使用 `php artisan vanillaimage:install` 交互式安装空库，使用 `php artisan vanillaimage:thumbnails` 补生成缩略图。

### 版本与发布

VanillaImage 从 `v1.0.0` 起独立采用语义化版本 `vX.Y.Z`。不兼容变更（如移除七牛驱动）递增主版本，兼容的新功能递增次版本，兼容的修复递增补丁版本。递增高位时将低位归零。

发布前同步 [config/VERSION](config/VERSION)。主分支镜像在 Docker Hub 和 GHCR 均发布成功后，在同一提交上创建对应版本标签。详见[发布工作流](.github/workflows/release.yml)。

## Star History

<a href="https://www.star-history.com/#Lorikein12138/VanillaImage&Date">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="https://api.star-history.com/svg?repos=Lorikein12138/VanillaImage&type=Date&theme=dark" />
    <source media="(prefers-color-scheme: light)" srcset="https://api.star-history.com/svg?repos=Lorikein12138/VanillaImage&type=Date" />
    <img alt="VanillaImage Star History" src="https://api.star-history.com/svg?repos=Lorikein12138/VanillaImage&type=Date" />
  </picture>
</a>

---

## 许可证

VanillaImage 采用 [GNU 通用公共许可证 v3.0](LICENSE)，保留 [Lsky Pro 2.1](https://github.com/lsky-org/lsky-pro/releases/tag/2.1) 的原有版权声明。详见[版权及源码来源](public/NOTICE.txt)。

---

<div align="center">

**如果 VanillaImage 对你有帮助，欢迎给项目点一个 Star！**

</div>
