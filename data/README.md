# 离线数据库插槽说明

出于许可证与仓库体积考虑，本目录不包含第三方离线数据库文件。如需本地加速与代理/ASN 增强，可自行从官方渠道下载后放入本目录（程序自动探测启用，不放则自动降级为在线数据源）：

| 文件名 | 来源 / 官方地址 | 更新频率 | 许可证 |
| --- | --- | --- | --- |
| `IP2PROXY-LITE-PX10.MMDB` | [IP2Proxy LITE](https://www.ip2location.com/register?id=lite)（Hexasoft 官方免费账号下载） | 每日 | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| `IP2LOCATION-LITE-ASN.MMDB` | [IP2Location ASN LITE](https://www.ip2location.com/register?id=lite)（Hexasoft 官方免费账号下载） | 每月 1 / 15 日 | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| `as.csv` | [quantcdn/asn-info](https://github.com/quantcdn/asn-info) | 随原仓库 | 见原仓库 |
| `GeoLite2-City.mmdb`（可选） | MaxMind GeoLite2 City | — | 见 MaxMind 许可 |
| `ip2region.xdb`（可选） | [ip2region](https://github.com/lionsoul2014/ip2region) | — | 见原仓库 |

## 署名要求（CC BY-SA 4.0）
启用上述 IP2Location / IP2Proxy LITE 数据库时，须在网站页脚或说明页保留署名并链接至 `https://www.ip2location.com`：

- This site uses the IP2Proxy LITE database for proxy and VPN detection. https://www.ip2location.com
- This site uses the IP2Location ASN LITE database for autonomous system lookup. https://www.ip2location.com
- Licensed under [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/).

请确保本目录对 PHP 可写，并在 Web 服务器侧禁止外部直访 `/data/`。
