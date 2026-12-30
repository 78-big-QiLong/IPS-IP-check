<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/VisitCounter.php';

header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

$counter = new VisitCounter(__DIR__ . '/data/counter.json');
$totalVisits = $counter->incrementAndGet();
$currentHost = preg_replace('/:\d+$/', '', strtolower((string)($_SERVER['HTTP_HOST'] ?? 'example.com')));
if (!$currentHost || !preg_match('/^[a-z0-9.-]+$/', $currentHost)) {
    $currentHost = 'example.com';
}
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="dark" data-lg-env="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="color-scheme" content="dark light">
  <script>
    // 多机分流：仅主域名执行；MIRRORS 为空则关闭。等概率随机，'' 表示留在本机。
    (function () {
      var PRIMARY = ['example.com', 'www.example.com'];
      var MIRRORS = [
        // 'node2.example.com', 'node3.example.com', ''
      ];
      if (!MIRRORS.length || PRIMARY.indexOf(location.hostname) === -1 || /[?&]noroute=1/.test(location.search)) return;
      var h = MIRRORS[Math.floor(Math.random() * MIRRORS.length)];
      if (h) location.replace('https://' + h + location.pathname + location.search + location.hash);
    })();
  </script>
  <title>IPCheck — 一键检测IP信息和置信度 多源聚合数据库</title>
  <link rel="icon" type="image/svg+xml" href="assets/favicon.svg?v=<?php echo filemtime(__DIR__ . '/assets/favicon.svg') ?: '1'; ?>">
  <link rel="apple-touch-icon" href="assets/favicon.svg?v=<?php echo filemtime(__DIR__ . '/assets/favicon.svg') ?: '1'; ?>">
  <link rel="stylesheet" href="assets/liquid-lens/tokens.css?v=<?php echo filemtime(__DIR__ . '/assets/liquid-lens/tokens.css') ?: '1'; ?>">
  <link rel="stylesheet" href="assets/liquid-lens/liquid-glass.css?v=<?php echo filemtime(__DIR__ . '/assets/liquid-lens/liquid-glass.css') ?: '1'; ?>">
  <link rel="stylesheet" href="assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/assets/css/style.css') ?: '1'; ?>">
  <script>
    // 首帧防闪烁主题与语言初始化
    (function () {
      var saved = localStorage.getItem('ip_check_theme');
      var theme = (saved === 'light' || saved === 'dark')
        ? saved
        : (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
      document.documentElement.setAttribute('data-theme', theme);
      document.documentElement.setAttribute('data-lg-env', theme);
      var lang = localStorage.getItem('ip_check_lang');
      if (lang === 'zh-CN' || lang === 'zh-TW' || lang === 'en' || lang === 'ru') {
        document.documentElement.setAttribute('lang', lang);
      }
    })();
  </script>
</head>
<body>
  <!-- 底层极简背景画布 -->
  <div class="ambient-canvas" aria-hidden="true">
    <div class="ambient-grid"></div>
  </div>

  <!-- 顶部品牌栏：居中描边绘写 + 副标题 -->
  <header class="top-bar">
    <div class="top-center">
      <a href="./" class="brand-logo" aria-label="IPCheck">
        <svg class="brand-svg" viewBox="0 0 320 68" fill="none" role="img" aria-label="IPCheck">
          <defs>
            <linearGradient id="brandStrokeGrad" x1="0" y1="0" x2="320" y2="68" gradientUnits="userSpaceOnUse">
              <stop offset="0%" stop-color="var(--brand-grad-1)"/>
              <stop offset="50%" stop-color="var(--brand-grad-2)"/>
              <stop offset="100%" stop-color="var(--brand-grad-3)"/>
            </linearGradient>
          </defs>
          <text class="draw-stroke" x="155" y="48" text-anchor="middle" fill="none" font-family="-apple-system, BlinkMacSystemFont, 'SF Pro Display', 'Segoe UI', Arial, sans-serif" font-size="44" font-weight="800" letter-spacing="3" style="--d:0s;stroke-width:2.2">IPCheck</text>
          <!-- 装饰流星弧线 -->
          <path class="draw-accent" d="M276 22 C288 18 298 22 304 30" />
        </svg>
      </a>
      <p class="brand-tagline" data-i18n="tagline">一键检测IP信息和置信度 多源聚合数据库</p>
    </div>
  </header>

  <main class="dashboard">
    <!-- 工具栏：查询框 + 单按钮黑白切换 + 语言菜单（同一排） -->
    <div class="search-bar-wrap anim-card anim-search-dive">
      <div class="toolbar-row">
        <form id="ipSearchForm" class="search-form" autocomplete="off" novalidate>
          <div class="lg-glass lg-pill search-shell" data-glass>
            <svg class="search-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="11" cy="11" r="8"/>
              <path d="m21 21-4.3-4.3"/>
            </svg>
            <input id="ipSearchInput" class="search-input tabular-nums" type="text" inputmode="text" data-i18n-placeholder="searchPlaceholder" placeholder="输入 IPv4 / IPv6 地址查询…" aria-label="输入 IP 地址查询">
            <button id="ipResetBtn" class="search-reset-btn" type="button" data-i18n="backLocal" hidden>返回本机</button>
            <button id="ipSearchBtn" class="lg-pill lg-press search-submit-btn" type="submit" data-i18n="searchBtn">查询</button>
          </div>
        </form>

        <button id="themeToggle" class="lg-glass lg-pill lg-press toolbar-icon-btn theme-btn" data-glass type="button" aria-label="切换暗亮模式" data-i18n-title="themeTitle" title="切换暗亮模式">
          <svg class="theme-icon icon-moon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
          </svg>
          <svg class="theme-icon icon-sun" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="4"/>
            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
          </svg>
        </button>

        <div class="lang-picker">
          <button id="langToggle" class="lg-glass lg-pill lg-press toolbar-icon-btn lang-switch" data-glass type="button" aria-haspopup="menu" aria-expanded="false" aria-controls="langMenu" aria-label="切换语言" data-i18n-title="langTitle" title="切换语言">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="9"/>
              <path d="M3 12h18"/>
              <path d="M12 3a14 14 0 0 1 0 18"/>
              <path d="M12 3a14 14 0 0 0 0 18"/>
            </svg>
          </button>
          <div id="langMenu" class="lg-glass lang-menu" role="menu" hidden>
            <button class="lang-option" type="button" role="menuitem" data-lang="zh-CN">简体中文</button>
            <button class="lang-option" type="button" role="menuitem" data-lang="zh-TW">繁體中文</button>
            <button class="lang-option" type="button" role="menuitem" data-lang="en">English</button>
            <button class="lang-option" type="button" role="menuitem" data-lang="ru">Русский</button>
          </div>
        </div>
      </div>
      <div id="ipSearchError" class="search-error" role="alert" hidden></div>
    </div>

    <!-- 板块 1：Hero 主 IP 与纯净度总览 -->
    <section class="lg-glass lg-card hero-card anim-card anim-drop-scale" data-glass>
      <div class="hero-left">
        <div class="hero-kicker">
          <button id="recheckBtn" class="lg-glass lg-pill lg-press mini-btn" data-glass type="button" data-i18n="recheck">重新检测</button>
          <span class="stack-badges" id="dualStackRow">
            <span class="stack-chip" id="chipIpv4">IPv4</span>
            <span class="stack-chip" id="chipIpv6">IPv6</span>
          </span>
          <span id="runtimeError" class="runtime-error" role="alert" hidden></span>
        </div>

        <div class="hero-primary-grid">
          <div class="hero-field hero-field-ip">
            <div class="hero-field-label" data-i18n="currentIp">当前公网 IP</div>
            <div class="hero-ip-row">
              <h1 id="mainIp" class="hero-metric tabular-nums">…</h1>
              <button id="toggleIpMaskBtn" class="lg-glass lg-pill lg-press icon-btn" data-glass type="button" aria-label="隐藏或显示 IP" aria-pressed="false" data-i18n-title="hideIp" title="隐藏 IP">
                <svg id="eyeOpenIcon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                  <circle cx="12" cy="12" r="3"/>
                </svg>
                <svg id="eyeClosedIcon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
                  <path d="M10.7 5.1A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-2.2 3.2"/>
                  <path d="M6.6 6.6A17.7 17.7 0 0 0 2 12s3.5 7 10 7a10.2 10.2 0 0 0 5.4-1.6"/>
                  <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
                  <path d="m2 2 20 20"/>
                </svg>
              </button>
              <button id="copyIpBtn" class="lg-glass lg-pill lg-press copy-btn" data-glass type="button" data-i18n="copy">复制</button>
            </div>
          </div>

          <div class="hero-pair-row">
            <div class="hero-field">
              <div class="hero-field-label" data-i18n="countryRegion">国家/地区</div>
              <div class="hero-metric hero-metric-inline hero-metric-nowrap">
                <span class="hero-flag" id="heroFlag" aria-hidden="true">🌐</span>
                <span id="heroCountry">--</span>
              </div>
            </div>

            <div class="hero-field">
              <div class="hero-field-label" data-i18n="stateCity">州省/城市</div>
              <div class="hero-metric hero-metric-nowrap" id="heroCity">--</div>
            </div>
          </div>

          <div class="hero-pair-row">
            <div class="hero-field">
              <div class="hero-field-label" data-i18n="ipAttr">属性</div>
              <div class="hero-metric hero-pill hero-pill-neutral hero-metric-nowrap" id="heroNative">--</div>
            </div>

            <div class="hero-field">
              <div class="hero-field-label" data-i18n="ipType">类型</div>
              <div class="hero-metric hero-pill hero-pill-neutral hero-metric-nowrap" id="heroType">--</div>
              <div class="hero-field-note" id="heroTypeNote" hidden></div>
            </div>
          </div>
        </div>
      </div>

      <div class="hero-right">
        <div class="score-ring-box">
          <svg class="score-ring" viewBox="0 0 160 160" aria-label="IP 纯净度评分">
            <circle class="ring-track" cx="80" cy="80" r="66" />
            <circle id="scoreArc" class="ring-progress" cx="80" cy="80" r="66" stroke-dasharray="414.69" stroke-dashoffset="414.69" />
          </svg>
          <div class="score-center">
            <div class="score-value tabular-nums" id="purityScore">--</div>
            <div class="score-unit">/ 100</div>
            <div class="score-level" id="purityLevel" data-i18n="evaluating">评估中</div>
          </div>
        </div>
        <!-- 仅在有扣分项时显示 -->
        <div class="score-breakdown" id="scoreBreakdown" hidden></div>
        <div class="hero-platform-pills" id="platformGrid">
          <span class="tag-badge tag-neutral pf-pill" id="pfEcommerce">电商·评估中</span>
          <span class="tag-badge tag-neutral pf-pill" id="pfLive">直播/投稿·评估中</span>
          <span class="tag-badge tag-neutral pf-pill" id="pfAi">Ai·评估中</span>
          <span class="tag-badge tag-neutral pf-pill" id="pfClaude">Claude·评估中</span>
          <span class="tag-badge tag-neutral pf-pill" id="pfVideo">刷视频·评估中</span>
        </div>
      </div>

      <div class="hero-disclaimer">
        <span data-i18n="heroDisclaimer">IP信息有可能变化 检测可能不准确</span>
        <button id="feedbackJumpBtn" class="disclaimer-btn" type="button" data-i18n="feedbackBtn">指正</button>
      </div>
    </section>

    <!-- Bento 网格主体 -->
    <div class="bento-grid">
      <!-- 板块 2：精细地理位置与注册地 RIR -->
      <section class="lg-glass lg-card bento-card anim-card anim-left-tilt" data-glass>
        <div class="card-head">
          <div class="card-title-group">
            <span class="card-icon">🌐</span>
            <div>
              <h2 data-i18n="geoTitle">精细位置与注册地</h2>
              <p class="card-sub" data-i18n="geoSub">Geo 实际使用地 vs RIR 注册地比对</p>
            </div>
          </div>
          <span class="mini-badge" id="geoBadge">--</span>
        </div>
        <dl class="kv-list">
          <div class="kv-row"><dt data-i18n="geoCountryLabel">国家 / 地区</dt><dd id="geoCountry">--</dd></div>
          <div class="kv-row"><dt data-i18n="geoCityLabel">州省 / 城市</dt><dd id="geoCity">--</dd></div>
          <div class="kv-row"><dt data-i18n="geoTzLabel">邮编 / 时区</dt><dd id="geoTz" class="tabular-nums">--</dd></div>
          <div class="kv-row"><dt data-i18n="geoCoordLabel">经纬度坐标</dt><dd id="geoCoord" class="tabular-nums">--</dd></div>
          <div class="kv-row"><dt data-i18n="regRirLabel">RIR 注册机构</dt><dd id="regRir">--</dd></div>
          <div class="kv-row"><dt data-i18n="regCountryLabel">注册国家代码</dt><dd id="regCountry">--</dd></div>
          <div class="kv-row"><dt data-i18n="regCidrLabel">路由网段 CIDR</dt><dd id="regCidr" class="tabular-nums">--</dd></div>
        </dl>
      </section>

      <!-- 板块 4：IP 属性、双栈与网络类型（合并卡片） -->
      <section class="lg-glass lg-card bento-card anim-card anim-right-tilt" data-glass>
        <div class="card-head">
          <div class="card-title-group">
            <span class="card-icon">🛡️</span>
            <div>
              <h2 data-i18n="attrTitle">IP 属性与网络类型</h2>
              <p class="card-sub" data-i18n="attrSub">原生/广播 · 住宅/机房 · 代理风险</p>
            </div>
          </div>
          <span class="mini-badge" id="attrBadge">--</span>
        </div>
        <dl class="kv-list">
          <div class="kv-row"><dt data-i18n="ipv4Addr">IPv4 地址</dt><dd id="detailIpv4" class="mono tabular-nums">--</dd></div>
          <div class="kv-row"><dt data-i18n="ipv6Addr">IPv6 地址</dt><dd id="detailIpv6" class="mono tabular-nums">--</dd></div>
          <div class="kv-row"><dt data-i18n="attrNativeLabel">IP 属性</dt><dd id="attrNative">--</dd></div>
          <div class="kv-row"><dt data-i18n="attrTypeLabel">IP 类型</dt><dd id="attrType">--</dd></div>
          <div class="kv-row"><dt data-i18n="asnSystem">ASN 自治系统</dt><dd id="netAsn" class="tabular-nums">--</dd></div>
          <div class="kv-row"><dt data-i18n="asOrg">归属组织</dt><dd id="netOrg">--</dd></div>
          <div class="kv-row"><dt data-i18n="ispName">运营商 ISP</dt><dd id="netIsp">--</dd></div>
          <div class="kv-row"><dt data-i18n="netProxyLabel">代理 / 用途标记</dt><dd id="netProxy">--</dd></div>
          <div class="kv-row"><dt data-i18n="riskScoreLabel">风险系数</dt><dd id="netFraud" class="tabular-nums">--</dd></div>
        </dl>
      </section>

      <!-- 板块 6：WebRTC 泄露检测 -->
      <section class="lg-glass lg-card bento-card anim-card anim-bottom-left" data-glass>
        <div class="card-head">
          <div class="card-title-group">
            <span class="card-icon">📡</span>
            <div>
              <h2 data-i18n="webrtcTitle">WebRTC 泄露检测</h2>
              <p class="card-sub" data-i18n="webrtcSub">STUN 候选地址与地区一致性</p>
            </div>
          </div>
          <span class="mini-badge" id="webrtcBadge" data-i18n="probing">探测中</span>
        </div>
        <div class="list-box" id="webrtcList">
          <div class="empty-hint" data-i18n="webrtcLoading">正在向公共 STUN 节点收集 ICE 候选地址…</div>
        </div>
      </section>

      <!-- 板块 7：DNS 出口与泄露分析 -->
      <section class="lg-glass lg-card bento-card anim-card anim-bottom-right" data-glass>
        <div class="card-head">
          <div class="card-title-group">
            <span class="card-icon">🧭</span>
            <div>
              <h2 data-i18n="dnsTitle">DNS 信息与泄露分析</h2>
              <p class="card-sub" data-i18n="dnsSub">多节点递归出口地区统计</p>
            </div>
          </div>
          <span class="mini-badge" id="dnsBadge" data-i18n="probing">探测中</span>
        </div>
        <div class="list-box" id="dnsList">
          <div class="empty-hint" data-i18n="dnsLoading">正在并发探测递归 DNS 出口节点…</div>
        </div>
      </section>

      <!-- 板块 7：网站可用性探测（通栏） -->
      <section id="siteProbeCard" class="lg-glass lg-card bento-card bento-span-2 anim-card anim-swipe-wide" data-glass>
        <div class="card-head">
          <div class="card-title-group">
            <span class="card-icon">📡</span>
            <div>
              <h2 data-i18n="siteProbeTitle">探测可用性</h2>
            </div>
          </div>
          <div class="site-probe-actions">
            <span class="mini-badge tabular-nums" id="siteProbeBadge" data-i18n="siteProbeIdle">待检测</span>
            <button id="siteProbeRetestBtn" class="lg-glass lg-pill lg-press mini-btn" data-glass type="button" data-i18n="siteProbeStart">开始检测</button>
          </div>
        </div>
        <div class="site-probe-grid" id="siteProbeGrid"></div>
      </section>

      <!-- 板块 8：浏览器指纹全维度采集（通栏） -->
      <section class="lg-glass lg-card bento-card bento-span-2 anim-card anim-rise-depth" data-glass>
        <div class="card-head">
          <div class="card-title-group">
            <span class="card-icon">🧬</span>
            <div>
              <h2 data-i18n="fpTitle">浏览器环境指纹</h2>
              <p class="card-sub" data-i18n="fpSub">Canvas · WebGL · Audio · 硬件与系统特征（SHA-256 本地计算）</p>
            </div>
          </div>
          <span class="mini-badge tabular-nums" id="fpHashBadge" data-i18n="calculating">计算中…</span>
        </div>
        <div class="fp-grid">
          <div class="fp-item"><span data-i18n="fpCompositeLabel">综合指纹 ID</span><strong id="fpComposite" class="mono tabular-nums">--</strong></div>
          <div class="fp-item"><span data-i18n="fpCanvasLabel">Canvas 指纹</span><strong id="fpCanvas" class="mono tabular-nums">--</strong></div>
          <div class="fp-item"><span data-i18n="fpWebglLabel">WebGL 显卡渲染器</span><strong id="fpWebgl">--</strong></div>
          <div class="fp-item"><span data-i18n="fpAudioLabel">Audio 声学指纹</span><strong id="fpAudio" class="mono tabular-nums">--</strong></div>
          <div class="fp-item"><span data-i18n="fpScreenLabel">屏幕与像素比</span><strong id="fpScreen" class="tabular-nums">--</strong></div>
          <div class="fp-item"><span data-i18n="fpLocaleLabel">浏览器时区 / 语言</span><strong id="fpLocale">--</strong></div>
          <div class="fp-item"><span data-i18n="fpHardwareLabel">硬件并发 / 内存</span><strong id="fpHardware" class="tabular-nums">--</strong></div>
          <div class="fp-item"><span data-i18n="fpFlagsLabel">自动化 / 触控特征</span><strong id="fpFlags">--</strong></div>
          <div class="fp-item fp-item-wide"><span>User-Agent</span><strong id="fpUa" class="mono-sm">--</strong></div>
        </div>
      </section>
    </div>
  </main>

  <footer id="siteFooter" class="site-footer">
    <p class="footer-feedback"><span data-i18n="footerFeedback">数据库中统计来源来自多方，可能不准确 ，欢迎指错与改进建议。本站邮箱：</span><a href="mailto:admin@example.com" class="footer-mail">admin@example.com</a></p>
    <p data-i18n="footerLine1">当前站点 <?php echo htmlspecialchars($currentHost, ENT_QUOTES, 'UTF-8'); ?> 你访问的服务器位于香港，隐私受香港法律保护</p>
    <p data-i18n="footerLine2">我们不会主动向外透露你的隐私，因为我们认为隐私是一项基本人权</p>
    <p>© IPCheck 2027 www.example.com</p>
  </footer>

  <!-- 左下角悬浮液态玻璃胶囊组：品牌 + 交流群（按需替换为自己的链接） -->
  <div class="float-left-group">
    <a href="./" class="lg-glass lg-pill lg-press float-pill-item float-brand" data-glass aria-label="IPCheck">IPCheck</a>
    <a href="https://example.com/community" class="lg-glass lg-pill lg-press float-pill-item float-group-btn" data-glass target="_blank" rel="noopener noreferrer" data-i18n-title="groupTitle" title="加入交流群">
      <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
      </svg>
      <span data-i18n="groupLabel">交流群</span>
    </a>
  </div>

  <!-- 右下角悬浮液态玻璃胶囊组：网站测试 + 累积访问 -->
  <div class="float-right-group">
    <button id="siteTestJumpBtn" class="lg-glass lg-pill lg-press float-pill-item float-btn" data-glass type="button" data-i18n="siteProbeJump" title="滚动到探测可用性">网站测试</button>
    <div class="lg-glass lg-pill float-pill-item visit-pill" data-glass data-i18n-title="visitTitle" title="全站累积访问量">
      <span class="pulse-dot"></span>
      <span class="visit-label" data-i18n="visitLabel">累积访问</span>
      <span id="visitCount" class="visit-num tabular-nums" data-initial="<?php echo $totalVisits; ?>"><?php echo number_format($totalVisits); ?></span>
    </div>
  </div>

  <script src="assets/js/detector.js?v=<?php echo filemtime(__DIR__ . '/assets/js/detector.js') ?: '1'; ?>" defer></script>
</body>
</html>
