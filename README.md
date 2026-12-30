# IPCheck

零依赖、零数据库的 **PHP 8.1+** IP 环境与纯净度检测站（液态玻璃 UI，支持暗亮双主题与简中 / 繁中 / EN / RU 四语）。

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

## 上线前需替换的占位配置
- `index.php`：
  - 主域名与多机随机分流：`PRIMARY`、`MIRRORS`（`MIRRORS` 为空数组时默认关闭分流）
  - 品牌名、`title`、SVG 描边文案
  - 页脚反馈邮箱：`admin@example.com`
  - 页脚地区与法律说明、版权行：`© IPCheck 2027 www.example.com`
  - 左下角交流群外链：`https://example.com/community`
- `assets/js/detector.js`：四语 `pageTitle`、`tagline`、`footerLine1` 默认域名 `example.com`
- `lib/SecureHttpClient.php`：`USER_AGENT` 中的站点标识与域名
- `assets/favicon.svg`：站点图标文字

## 离线数据库
本开源包不包含第三方离线数据库，详见 `data/README.md`。不放置任何离线库时，后端仍可通过在线 `api.ip.sb` 与 `rdap.org` 正常运行。
