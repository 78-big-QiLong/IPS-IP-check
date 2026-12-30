# IPCheck

**简体中文** | [English](README.en.md)

**一键检测** IP详细信息 IP纯净(置信度) DNS信息等 为透明安全可审查的检测需求而生。适用于 **PHP 8.1+** IP 环境与纯净度检测站 可自部署在虚拟主机中。

> **立即体验：[https://ips.gay](https://ips.gay)**

## 运行要求
- PHP 8.1+（启用 `curl` 扩展，出站强制 HTTPS + TLS 1.3 严格校验）
- Nginx 或 Apache
- `data/` 目录对 PHP 进程可写（用于生成 `counter.json` 访问计数与 `cache/` 上游缓存）

## Nginx 部署规则
Apache 的 `.htaccess` 在 Nginx 下不生效，请将以下规则加入站点 `server {}` 配置，并把 `index.php` 设为默认首页首位：

```nginx
index index.php index.html index.htm;

location ~* ^/(data|lib)/ {
    deny all;
    return 403;
}
location ~* /(\.htaccess|README\.md)$ {
    deny all;
    return 403;
}
```

## 离线数据库与在线数据源
本开源包不包含第三方离线数据库，下载与放置说明详见 [data/README.md](data/README.md)。不放置任何离线库时，后端仍可通过在线数据源正常运行。

### 在线数据源（运行时调用）
- 地理位置 / 双栈 IP 探测：`https://api.ip.sb`（`/geoip/{ip}`、`api-ipv4.ip.sb`、`api-ipv6.ip.sb`）
- RIR 注册机构与注册国家：`https://rdap.org/ip/{ip}`
- DNS 泄露探测：`https://bash.ws`（前端直连）

### 数据署名（Attribution）
若自行下载并启用 IP2Location / IP2Proxy LITE 数据库，请按其 CC BY-SA 4.0 许可要求在页面显眼位置（如页脚或说明页）保留署名：
- This site uses the IP2Proxy LITE database for proxy and VPN detection. https://www.ip2location.com
- This site uses the IP2Location ASN LITE database for autonomous system lookup. https://www.ip2location.com
- Licensed under [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/).
