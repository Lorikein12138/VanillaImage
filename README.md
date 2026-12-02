# VanillaImage

VanillaImage 是一个使用 Go 重写的自托管图床与图片管理项目，以 [Lsky Pro 2.1（兰空图床）](https://github.com/lsky-org/lsky-pro/releases/tag/2.1) 为参考。

首个正式版本以 Lsky Pro 2.1 的功能、接口、配置和用户流程为兼容基线。当前开发构建实现了单管理员上传、列出和删除 JPEG、PNG 图片的流程，图片内容和元数据存于本地 SQLite，持有直链的人可以读取图片。

## 本地运行

在仓库根目录使用 Go 1.27.3 运行以下命令。默认监听 `127.0.0.1:8080`。未配置令牌时，仅提供健康检查，无需数据库。

```sh
go run .
```

另开一个终端请求健康检查，预期返回 HTTP 200 和正文 `ok`。

```sh
curl -i http://127.0.0.1:8080/healthz
```

### 启用图床

启用图床时，先在启动服务的终端中配置管理员令牌。用安全随机数生成令牌，使用至少 32 个字母、数字或 Bearer 允许的符号。轮换令牌时更新环境变量并重启服务。

| 环境变量 | 作用与默认值 |
| --- | --- |
| `VANILLAIMAGE_TOKEN` | 启用图片接口和直链所需的管理员 Bearer 令牌，默认留空。 |
| `VANILLAIMAGE_DATA_DIR` | 存放 `images.sqlite3` 的目录，默认取系统用户配置目录下的 `VanillaImage`，例如 Windows 上的 `%APPDATA%\VanillaImage`。 |
| `VANILLAIMAGE_LISTEN_ADDR` | HTTP 监听地址，默认 `127.0.0.1:8080`。 |
| `VANILLAIMAGE_PUBLIC_URL` | 生成直链的绝对 HTTP 或 HTTPS 基址，默认 `http://127.0.0.1:8080`。更改对外域名、端口或代理路径时一并设置。 |

PowerShell 启动示例

```powershell
$env:VANILLAIMAGE_TOKEN = Read-Host '管理员令牌' -MaskInput
go run .
```

服务适用于单实例使用本地数据目录。对公网提供服务时，通过反向代理终止 HTTPS，并将 `VANILLAIMAGE_PUBLIC_URL` 指向对外的 HTTPS 地址。若基址含路径前缀，由代理去掉该前缀再转发。直链不要求认证，响应为 `Cache-Control: no-store`，删除成功后继续访问直链会得到 HTTP 404。

### 图片接口

所有 `/api/v1/` 图片管理接口使用 `Authorization: Bearer <令牌>`。成功返回 HTTP 200，JSON 包含 `status`、`message` 和 `data`。

| 请求 | 说明 |
| --- | --- |
| `POST /api/v1/upload` | 用 `multipart/form-data` 发送恰好一个 `file` 文件，`strategy_id` 可省略或为 `1`。结果含 `key`、`name`、`pathname`、`origin_name`、`size`（KiB）、`mimetype`、`extension`、`md5`、`sha1` 和 `links.url`。 |
| `GET /api/v1/images` | 每页 40 条，`page` 默认 1。列表元素另含 `width`、`height` 和 UTC 时间 `date`。`order` 支持 `newest`（默认）、`earliest`、`utmost`、`least`。`keyword` 按原文件名做区分大小写的字面量子串匹配。 |
| `DELETE /api/v1/images/{key}` | 删除图片及元数据，已删除或不存在的 key 也返回成功。 |
| `GET /api/v1/strategies` | 返回本地存储策略 `{"id":1,"name":"Local"}`。 |
| `GET /i/{name}` 或 `HEAD /i/{name}` | 通过公开直链读取图片，HEAD 仅返回类型、长度等响应头。 |

以下示例假定调用终端已经设置相同的令牌

```powershell
curl.exe -H "Authorization: Bearer $env:VANILLAIMAGE_TOKEN" -F "file=@photo.png" http://127.0.0.1:8080/api/v1/upload
```

上传按实际解码结果识别 JPEG 或 PNG，支持单文件最多 16 MiB，整个 multipart 请求最多 16 MiB 加 64 KiB。宽高分别最多 8192 像素，总像素最多 1600 万。认证失败返回 401，参数或损坏文件返回 400，超限返回 413，不支持的格式返回 415。并发处理上限为 2 个上传和 4 个图片 GET，超出时返回 503。

接口参考 Lsky Pro 2.1 的路径、主要成功字段和分页结构。当前开发构建使用标准 HTTP 错误码，要求管理接口始终认证，并只生成 `links.url`。Web 界面、账号与令牌签发、相册、游客上传、第三方存储、完整过滤参数与旧库导入留待后续。

## 测试与构建

```sh
gofmt -l .
go vet ./...
go test -count=1 ./...
go test -race -count=1 ./...
go build ./...
```

`gofmt -l .` 无输出表示格式检查通过。运行 `-race` 需要启用 CGO，并安装受 Go 支持的 C 编译器。

## 版权与许可

原项目版权声明

> Copyright (c) 2018-present Lsky Pro.

VanillaImage 采用 GNU 通用公共许可证第 3 版（GPL v3），完整条款见 [LICENSE](LICENSE)。
