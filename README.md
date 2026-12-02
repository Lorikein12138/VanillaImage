# VanillaImage

VanillaImage 是一个使用 Go 重写的自托管图床与图片管理项目，以 [Lsky Pro 2.1（兰空图床）](https://github.com/lsky-org/lsky-pro/releases/tag/2.1) 为参考。

项目目前处于初始化阶段，提供可运行的 HTTP 服务骨架和健康检查。图片上传、存储和管理功能待实现。

## 本地运行

在仓库根目录使用 Go 1.27.3 运行以下命令。服务监听 `127.0.0.1:8080`。

```sh
go run .
```

另开一个终端请求健康检查，预期返回 HTTP 200 和正文 `ok`。

```sh
curl -i http://127.0.0.1:8080/healthz
```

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
