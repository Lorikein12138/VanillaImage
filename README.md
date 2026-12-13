# VanillaImage

VanillaImage 是独立维护的自托管图床，使用 PHP 8.6、Laravel 13 和 Imagick 运行。它兼容原 2.1 版的网页、API、数据库结构和账号。

## 版本

VanillaImage 从 `v1.0.0` 开始独立采用语义化版本 `vX.Y.Z`。不兼容变更递增 X，向后兼容的新功能递增 Y，兼容性修复递增 Z。递增较高位时将低位归零。每次发布前更新 [config/VERSION](config/VERSION)，待主分支镜像成功发布到 Docker Hub 和 GHCR 后，在同一提交上创建同名 Git 标签。

## Docker

默认 Compose 仅运行 VanillaImage Web 容器，绑定宿主机的 `127.0.0.1:8080`。可用 `VANILLAIMAGE_PORT` 和 `VANILLAIMAGE_DATA_DIR` 调整端口和数据目录。图床对外服务使用 HTTPS 反向代理。

GitHub Actions 对 PR 构建并检查镜像。主分支构建一次，并将 `latest`、`master` 和 `sha-<commit>` 同时发布到 Docker Hub 和 GHCR。正式版本标签复用该提交的镜像。

部署时设置 `VANILLAIMAGE_IMAGE=docker.io/lorikein12138/vanillaimage:latest`，执行 `docker compose pull` 和 `docker compose up -d`。也可使用公开的 `ghcr.io/lorikein12138/vanillaimage:latest`，或执行 `docker compose build` 从源码构建。回退时可指定已验证的版本标签或镜像摘要。

### 新安装

```sh
VANILLAIMAGE_ALLOW_INSTALL=1 docker compose up -d
```

打开 `http://127.0.0.1:8080/install`，选择 SQLite 或独立 MySQL，再创建首个管理员。默认 SQLite 文件是容器内的 `/data/database/database.sqlite`。安装器只接受空库，创建 `installed.lock` 后关闭安装入口。随后普通执行 `docker compose up -d` 取消安装模式。Windows PowerShell 可以用 `$env:VANILLAIMAGE_ALLOW_INSTALL = '1'` 启用，完成后用 `Remove-Item Env:VANILLAIMAGE_ALLOW_INSTALL` 取消。

安装前会检查连接参数，并在 `config/` 同目录预备私密配置和安装标记。MySQL 的 DDL 和文件发布无法一起提交。如果中途失败，先暂停安装并核对实际目标库。若只有部分表，用另一个空库重新安装，保留出错库供排查。若表、默认配置和管理员已经完整写入，修复目录权限后，确认遗留的 `.setup-env-*` 是该库的配置并恢复为 `.env`。如果新配置已发布则沿用现有文件。最后将匹配的 `.setup-lock-*` 恢复为 `installed.lock`，关闭安装模式后启动并验收。配置文件中含私密凭据，应保留其受限权限。

如使用宿主机或远程 MySQL，预先创建空数据库并准备专用账号。在安装页填写主机、端口（通常 3306）、库名、用户名和密码。Docker Desktop 可用 `host.docker.internal` 访问宿主机，Linux Engine 可在 Compose override 中为 `web` 添加 `extra_hosts: ["host.docker.internal:host-gateway"]`。对远程库使用容器可达的实际主机名及端口，限制数据库账号来源，通过 `MYSQL_ATTR_SSL_CA` 引用容器内可读的 CA 文件。用受控迁移账号执行所需 DDL，平时为应用配置目标库的最小数据操作权限。

首次启动会在新数据目录创建 `config/.env` 和站点密钥。打开安装页之前，在该文件内设置公开基址 `APP_URL` 和需要的会话参数。HTTPS 站点设置 `SESSION_SECURE_COOKIE=true`。将 `VANILLAIMAGE_TRUSTED_PROXIES` 设置为反代实际连接容器的可信 IP 或 CIDR。反代应固定规范 Host，并覆盖客户端发送的 `X-Forwarded-For`、`X-Forwarded-Proto` 和 `X-Forwarded-Port`。

### 接管或升级站点

1. 停写后备份数据库、媒体、缩略图、原 `.env` 和 `installed.lock`。在隔离副本上先验收。
2. 把原 `.env` 和 `installed.lock` 放到 `data/config/`。沿用 APP_KEY、APP_CIPHER、APP_URL 和浏览器正在用的 Session 配置。若原 Cookie 名、缓存或 Redis 前缀由环境注入或从 APP_NAME 推导，带入其原有效值。SQLite 文件复制到 `data/database/` 后让 `DB_DATABASE` 指向容器内绝对路径。MySQL 延用旧数据库的连接信息，在私密配置里按容器网络调整 `DB_HOST` 和 `DB_PORT`。
3. 把 `storage/app/uploads`、`storage/app/public`、文件会话和所需缓存复制到 `data/storage/` 的原相对目录。把公开缩略图文件复制到 `data/thumbnails/`，保留 `THUMBNAIL_PATH` 来维持公开 URL。可将自定义媒体绑定到原容器内绝对路径，在 `VANILLAIMAGE_LOCAL_ROOTS` 里以逗号列明允许的媒体根。为容器 `www-data`（UID/GID 33）配置持久目录和文件的必要权限，私密配置限制其他账号读取。SQLite 文件及其目录均要可写。
4. 在备份后检查并执行迁移，再启动服务。启动只检查已有配置和库状态。迁移需要显式执行。

   ```sh
   docker compose run --rm --user www-data web php artisan migrate:status
   docker compose run --rm --user www-data web php artisan migrate --force
   docker compose up -d
   ```

5. 核对已有账号、令牌、会话、媒体直链、缩略和新上传，再切换反代。保留旧镜像和停写快照用于回退。Sanctum 迁移只加可空的 `expires_at`，保持既有令牌 ID、哈希和权限。管理端的容器更新也使用该流程。

Apache 的 PHP 执行入口固定在镜像内。旧公开媒体从已登记的本地策略下读取，缩略图和原图保护保留各自的原 URL。数据库和私密配置位于公开目录之外。

管理员可在「系统设置 → 网站标识」独立设置 Logo 和浏览器图标。文件随 `data/storage/app/site-branding/` 持久化，备份存储目录时一并保留。自行维护的 `custom.js` 和原有默认图标仍可通过部署 override 只读挂载至 `/var/www/html/public/js/custom.js` 和 `/var/www/html/public/favicon.ico`。

## 开发检查

```sh
docker build --target runtime -t vanillaimage-runtime .
docker build --target tests -t vanillaimage-tests .
docker run --rm vanillaimage-tests
docker compose config
```

部署镜像使用 Composer 锁文件。PHP 语法、锁定依赖审计、PHPUnit、镜像构建和独立 Web 容器冒烟均由 CI 检查。

交互式空库安装使用 `php artisan vanillaimage:install`，补生成缩略图使用 `php artisan vanillaimage:thumbnails`。镜像更新按上文执行。

## 来源与许可证

项目采用 GNU General Public License v3.0 并保留原有版权。 [版权及源码来源](public/NOTICE.txt) · [许可证](LICENSE)
