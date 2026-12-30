# IPCheck

[简体中文](README.md) | **English**

**One-click inspection** of detailed IP info, IP purity (confidence score), DNS leak status, and more — built for transparent, secure, and auditable checks. Designed for **PHP 8.1+** and easily self-hosted on shared hosting.

> **Live Demo: [https://ips.gay](https://ips.gay)**

## Requirements
- PHP 8.1+ (with `curl` enabled; outbound requests enforce HTTPS + strict TLS 1.3 verification)
- Nginx or Apache
- Writable `data/` directory for the PHP process (used for `counter.json` and `cache/` upstream caching)

## Nginx Configuration
Apache `.htaccess` files are ignored by Nginx. Add the following rules inside your `server {}` block and place `index.php` first in `index`:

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

## Offline Databases & Online Data Sources
This open-source package does not bundle third-party offline databases. See [data/README.md](data/README.md) for download links and setup instructions. Without offline databases, the backend still works using online sources.

### Online Data Sources (Runtime)
- Geolocation / Dual-stack IP detection: `https://api.ip.sb` (`/geoip/{ip}`, `api-ipv4.ip.sb`, `api-ipv6.ip.sb`)
- RIR registration & country lookup: `https://rdap.org/ip/{ip}`
- DNS leak probe: `https://bash.ws` (direct from browser)

### Data Attribution
If you download and enable IP2Location / IP2Proxy LITE databases, keep the required CC BY-SA 4.0 attribution in a visible place (e.g. footer or credits page):
- This site uses the IP2Proxy LITE database for proxy and VPN detection. https://www.ip2location.com
- This site uses the IP2Location ASN LITE database for autonomous system lookup. https://www.ip2location.com
- Licensed under [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/).
