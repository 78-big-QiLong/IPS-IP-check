# 离线数据库插槽说明

出于许可证与仓库体积考虑，本目录不包含第三方离线数据库文件。如需本地加速与代理/ASN 增强，可自行下载后放入本目录（程序自动探测启用，不放则自动降级为在线数据源）：

- `as.csv`：ASN 信息表（格式见 `lib/AsnInfoReader.php`，可参考公开项目 quantcdn/asn-info）
- `IP2PROXY-LITE-PX10.MMDB`：代理/匿名 IP MMDB 库
- `IP2LOCATION-LITE-ASN.MMDB`：ASN MMDB 库
- `GeoLite2-City.mmdb`（可选）：MaxMind 城市地理库
- `ip2region.xdb`（可选）：ip2region 地理库

请确保本目录对 PHP 可写，并在 Web 服务器侧禁止外部直访 `/data/`。
