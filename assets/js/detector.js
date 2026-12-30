/* ==========================================================================
   IPCheck 前端全维度环境探测引擎
   职责：暗亮主题 | 简繁EN多语言 | IP隐藏遮罩 | 双栈/IPPure | WebRTC | DNS | 指纹
   ========================================================================== */
(function () {
  'use strict';

  const $ = (id) => document.getElementById(id);

  // ---------------- 1. 多语言字典（默认简中） ----------------
  const LANG_ORDER = ['zh-CN', 'zh-TW', 'en', 'ru'];

  const I18N = {
    'zh-CN': {
      pageTitle: 'IPCheck — 一键检测IP信息和置信度 多源聚合数据库',
      tagline: '一键检测IP信息和置信度 多源聚合数据库',
      themeTitle: '切换暗亮模式',
      langTitle: '切换语言',
      visitTitle: '全站累积访问量',
      visitLabel: '累积访问',
      groupLabel: '交流群',
      groupTitle: '加入 QQ 交流群',
      searchPlaceholder: '输入 IPv4 / IPv6 地址查询…',
      searchBtn: '查询',
      backLocal: '返回本机',
      errEmptyIp: '请输入要查询的 IPv4 或 IPv6 地址',
      errInvalidIp: 'IP 地址格式不正确，请输入合法的 IPv4 或 IPv6',
      recheck: '重新检测',
      currentIp: '当前公网 IP',
      copy: '复制',
      copied: '已复制',
      hideIp: '隐藏 IP',
      showIp: '显示 IP',
      countryRegion: '国家/地区',
      stateCity: '州省/城市',
      ipAttr: '属性',
      ipType: '类型',
      evaluating: '评估中',
      probing: '探测中',
      calculating: '计算中…',
      platformTitle: '平台推荐',
      platformSub: '基于当前 IP 纯净度评分的适用度参考',
      pfEcommerceName: '电商',
      pfLiveName: '直播/投稿',
      pfAiName: 'Ai',
      pfClaudeName: 'Claude',
      pfVideoName: '刷视频',
      recRecommended: '推荐',
      recUsable: '可用',
      recTry: '可以尝试',
      recNo: '不推荐',
      stackAsnTitle: 'IPv4 / IPv6 与 ASN 详情',
      stackAsnSub: '双栈连接地址与自治系统归属',
      ipv4Addr: 'IPv4 地址',
      ipv6Addr: 'IPv6 地址',
      asnSystem: 'ASN 自治系统',
      asOrg: '归属组织',
      ispName: '运营商 ISP',
      notDetected: '未检测到 / 不支持',
      geoTitle: '精细位置与注册地',
      geoSub: 'Geo 实际使用地 vs RIR 注册地比对',
      geoCountryLabel: '国家 / 地区',
      geoCityLabel: '州省 / 城市',
      geoTzLabel: '邮编 / 时区',
      geoCoordLabel: '经纬度坐标',
      regRirLabel: 'RIR 注册机构',
      regCountryLabel: '注册国家代码',
      regCidrLabel: '路由网段 CIDR',
      attrTitle: 'IP 属性与网络类型',
      attrSub: '原生/广播 · 住宅/机房 · 代理风险',
      attrNativeLabel: 'IP 属性',
      attrTypeLabel: 'IP 类型',
      netProxyLabel: '代理 / 用途标记',
      riskScoreLabel: '风险系数',
      noProxyFlag: '无代理/机房风险标记',
      notProvided: '未提供',
      unknown: '未知',
      nativeShort: '原生',
      broadcastShort: '广播',
      webrtcTitle: 'WebRTC 泄露检测',
      webrtcSub: 'STUN 候选地址与地区一致性',
      webrtcLoading: '正在向公共 STUN 节点收集 ICE 候选地址…',
      webrtcSkipped: '指定 IP 查询模式不运行本机 WebRTC 探针',
      webrtcNoLeak: '未暴露公网 WebRTC 地址（安全 / 已屏蔽）',
      webrtcDisabled: '当前浏览器已禁用 WebRTC',
      webrtcBadgeNone: '无泄露',
      webrtcBadgeSkip: '已跳过',
      webrtcBadgeMismatch: '地区不符 (-10)',
      webrtcBadgeOk: '正常一致',
      webrtcSame: '地区一致',
      webrtcLeak: '地区泄露 -10',
      webrtcLocal: '局域网内网候选地址',
      webrtcLocalTag: '内网',
      webrtcMdns: '浏览器 mDNS 隐私保护',
      webrtcMdnsTag: '已隐藏',
      webrtcPubFallback: '公网候选',
      dnsTitle: 'DNS 信息与泄露分析',
      dnsSub: '多节点递归出口地区统计',
      dnsLoading: '正在并发探测递归 DNS 出口节点…',
      dnsSkipped: '指定 IP 查询模式不运行本机 DNS 探针',
      dnsEmpty: '未捕获到第三方 DNS 出口（可能被浏览器隐私插件拦截）',
      dnsBadgeEmpty: '未捕获',
      dnsBadgeSkip: '已跳过',
      dnsBadgeOutlier: (n) => `异类 ${n} 条 (-${n})`,
      dnsBadgeOk: (r) => `一致 (${r || '正常'})`,
      dnsBaseTag: (cc) => `基准 (${cc || '-'})`,
      dnsOutlierTag: (cc) => `异类 -1 (${cc || '-'})`,
      dnsFallback: '递归出口',
      penaltyWebrtc: 'WebRTC 地区不符',
      penaltyDns: (n) => `DNS 异类地区 (${n} 条)`,
      fpTitle: '浏览器环境指纹',
      fpSub: 'Canvas · WebGL · Audio · 硬件与系统特征（SHA-256 本地计算）',
      fpCompositeLabel: '综合指纹 ID',
      fpCanvasLabel: 'Canvas 指纹',
      fpWebglLabel: 'WebGL 显卡渲染器',
      fpAudioLabel: 'Audio 声学指纹',
      fpScreenLabel: '屏幕与像素比',
      fpLocaleLabel: '浏览器时区 / 语言',
      fpHardwareLabel: '硬件并发 / 内存',
      fpFlagsLabel: '自动化 / 触控特征',
      regVsGeo: (regCc, geoCc) => `注册 ${regCc || '?'} vs 实际 ${geoCc || '?'}`,
      errRequest: (msg) => `请求失败：${msg}`,
      nonprofitNote: '非营利性组织',
      resGradeLabel: '住宅级',
      heroDisclaimer: 'IP信息有可能变化 检测可能不准确',
      feedbackBtn: '指正',
      footerFeedback: '数据库中统计来源来自多方，可能不准确 ，欢迎指错与改进建议。本站邮箱：',
      siteProbeTitle: '探测可用性',
      siteProbeRetest: '重测',
      siteProbeStart: '开始检测',
      siteProbeIdle: '待检测',
      siteProbeJump: '网站测试',
      siteProbeTesting: '检测中…',
      siteProbeRuleMode: '规则评估',
      siteProbeAvail: '可用',
      siteProbeUnsupported: '不支持',
      siteProbeUnavail: '不可用',
      siteProbeRegionBlocked: '地区不支持',
      siteProbeTimeout: '超时 / 无法联通',
      siteProbeRiskLow: '评分过低 / 易风控',
      siteProbeReachable: '已联通',
      siteProbeSummary: (ok, total) => `可用 ${ok} / ${total}`,
      siteProbePending: '探测中…',
      footerLine1: '当前站点 {host} 你访问的服务器位于香港，隐私受香港法律保护',
      footerLine2: '我们不会主动向外透露你的隐私，因为我们认为隐私是一项基本人权',
      levelMap: { ultra: '极度纯净', clean: '纯净', normal: '普通', medium: '中风险', high: '高风险' },
    },
    'zh-TW': {
      pageTitle: 'IPCheck — 一鍵檢測IP資訊和置信度 多源聚合資料庫',
      tagline: '一鍵檢測IP資訊和置信度 多源聚合資料庫',
      themeTitle: '切換深淺色模式',
      langTitle: '切換語言',
      visitTitle: '全站累積造訪量',
      visitLabel: '累積造訪',
      groupLabel: '交流群',
      groupTitle: '加入 QQ 交流群',
      searchPlaceholder: '輸入 IPv4 / IPv6 位址查詢…',
      searchBtn: '查詢',
      backLocal: '返回本機',
      errEmptyIp: '請輸入要查詢的 IPv4 或 IPv6 位址',
      errInvalidIp: 'IP 位址格式不正確，請輸入合法的 IPv4 或 IPv6',
      recheck: '重新檢測',
      currentIp: '目前公網 IP',
      copy: '複製',
      copied: '已複製',
      hideIp: '隱藏 IP',
      showIp: '顯示 IP',
      countryRegion: '國家/地區',
      stateCity: '州省/城市',
      ipAttr: '屬性',
      ipType: '類型',
      evaluating: '評估中',
      probing: '探測中',
      calculating: '計算中…',
      platformTitle: '平台推薦',
      platformSub: '基於目前 IP 純淨度評分的適用度參考',
      pfEcommerceName: '電商',
      pfLiveName: '直播/投稿',
      pfAiName: 'Ai',
      pfClaudeName: 'Claude',
      pfVideoName: '刷影片',
      recRecommended: '推薦',
      recUsable: '可用',
      recTry: '可以嘗試',
      recNo: '不推薦',
      stackAsnTitle: 'IPv4 / IPv6 與 ASN 詳情',
      stackAsnSub: '雙棧連線位址與自治系統歸屬',
      ipv4Addr: 'IPv4 位址',
      ipv6Addr: 'IPv6 位址',
      asnSystem: 'ASN 自治系統',
      asOrg: '歸屬組織',
      ispName: '營運商 ISP',
      notDetected: '未檢測到 / 不支援',
      geoTitle: '精細位置與註冊地',
      geoSub: 'Geo 實際使用地 vs RIR 註冊地比對',
      geoCountryLabel: '國家 / 地區',
      geoCityLabel: '州省 / 城市',
      geoTzLabel: '郵遞區號 / 時區',
      geoCoordLabel: '經緯度座標',
      regRirLabel: 'RIR 註冊機構',
      regCountryLabel: '註冊國家代碼',
      regCidrLabel: '路由網段 CIDR',
      attrTitle: 'IP 屬性與網路類型',
      attrSub: '原生/廣播 · 住宅/機房 · 代理風險',
      attrNativeLabel: 'IP 屬性',
      attrTypeLabel: 'IP 類型',
      netProxyLabel: '代理 / 用途標記',
      riskScoreLabel: '風險係數',
      noProxyFlag: '無代理/機房風險標記',
      notProvided: '未提供',
      unknown: '未知',
      nativeShort: '原生',
      broadcastShort: '廣播',
      webrtcTitle: 'WebRTC 洩漏檢測',
      webrtcSub: 'STUN 候選位址與地區一致性',
      webrtcLoading: '正在向公共 STUN 節點收集 ICE 候選位址…',
      webrtcSkipped: '指定 IP 查詢模式不執行本機 WebRTC 探針',
      webrtcNoLeak: '未暴露公網 WebRTC 位址（安全 / 已屏蔽）',
      webrtcDisabled: '目前瀏覽器已停用 WebRTC',
      webrtcBadgeNone: '無洩漏',
      webrtcBadgeSkip: '已跳過',
      webrtcBadgeMismatch: '地區不符 (-10)',
      webrtcBadgeOk: '正常一致',
      webrtcSame: '地區一致',
      webrtcLeak: '地區洩漏 -10',
      webrtcLocal: '區域網路內網候選位址',
      webrtcLocalTag: '內網',
      webrtcMdns: '瀏覽器 mDNS 隱私保護',
      webrtcMdnsTag: '已隱藏',
      webrtcPubFallback: '公網候選',
      dnsTitle: 'DNS 資訊與洩漏分析',
      dnsSub: '多節點遞迴出口地區統計',
      dnsLoading: '正在並發探測遞迴 DNS 出口節點…',
      dnsSkipped: '指定 IP 查詢模式不執行本機 DNS 探針',
      dnsEmpty: '未捕獲到第三方 DNS 出口（可能被瀏覽器隱私外掛攔截）',
      dnsBadgeEmpty: '未捕獲',
      dnsBadgeSkip: '已跳過',
      dnsBadgeOutlier: (n) => `異類 ${n} 條 (-${n})`,
      dnsBadgeOk: (r) => `一致 (${r || '正常'})`,
      dnsBaseTag: (cc) => `基準 (${cc || '-'})`,
      dnsOutlierTag: (cc) => `異類 -1 (${cc || '-'})`,
      dnsFallback: '遞迴出口',
      penaltyWebrtc: 'WebRTC 地區不符',
      penaltyDns: (n) => `DNS 異類地區 (${n} 條)`,
      fpTitle: '瀏覽器環境指紋',
      fpSub: 'Canvas · WebGL · Audio · 硬體與系統特徵（SHA-256 本地計算）',
      fpCompositeLabel: '綜合指紋 ID',
      fpCanvasLabel: 'Canvas 指紋',
      fpWebglLabel: 'WebGL 顯示卡渲染器',
      fpAudioLabel: 'Audio 聲學指紋',
      fpScreenLabel: '螢幕與像素比',
      fpLocaleLabel: '瀏覽器時區 / 語言',
      fpHardwareLabel: '硬體併發 / 記憶體',
      fpFlagsLabel: '自動化 / 觸控特徵',
      regVsGeo: (regCc, geoCc) => `註冊 ${regCc || '?'} vs 實際 ${geoCc || '?'}`,
      errRequest: (msg) => `請求失敗：${msg}`,
      nonprofitNote: '非營利性組織',
      resGradeLabel: '住宅級',
      heroDisclaimer: 'IP資訊有可能變化 檢測可能不準確',
      feedbackBtn: '指正',
      footerFeedback: '資料庫中統計來源來自多方，可能不準確，歡迎指錯與改進建議。本站信箱：',
      siteProbeTitle: '探測可用性',
      siteProbeRetest: '重測',
      siteProbeStart: '開始檢測',
      siteProbeIdle: '待檢測',
      siteProbeJump: '網站測試',
      siteProbeTesting: '檢測中…',
      siteProbeRuleMode: '規則評估',
      siteProbeAvail: '可用',
      siteProbeUnsupported: '不支援',
      siteProbeUnavail: '不可用',
      siteProbeRegionBlocked: '地區不支援',
      siteProbeTimeout: '逾時 / 無法連通',
      siteProbeRiskLow: '評分過低 / 易風控',
      siteProbeReachable: '已連通',
      siteProbeSummary: (ok, total) => `可用 ${ok} / ${total}`,
      siteProbePending: '探測中…',
      footerLine1: '目前站點 {host} 你造訪的伺服器位於香港，隱私受香港法律保護',
      footerLine2: '我們不會主動向外透露你的隱私，因為我們認為隱私是一項基本人權',
      levelMap: { ultra: '極度純淨', clean: '純淨', normal: '普通', medium: '中風險', high: '高風險' },
    },
    en: {
      pageTitle: 'IPCheck — One-Click IP Info & Confidence · Multi-Source Aggregated Database',
      tagline: 'One-Click IP Info & Confidence · Multi-Source Aggregated Database',
      themeTitle: 'Toggle theme',
      langTitle: 'Switch language',
      visitTitle: 'Total visits',
      visitLabel: 'Visits',
      groupLabel: 'Group',
      groupTitle: 'Join QQ Group',
      searchPlaceholder: 'Search IPv4 / IPv6 address…',
      searchBtn: 'Search',
      backLocal: 'My IP',
      errEmptyIp: 'Enter an IPv4 or IPv6 address',
      errInvalidIp: 'Invalid IPv4 or IPv6 address format',
      recheck: 'Re-check',
      currentIp: 'Public IP',
      copy: 'Copy',
      copied: 'Copied',
      hideIp: 'Hide IP',
      showIp: 'Show IP',
      countryRegion: 'Country / Region',
      stateCity: 'State / City',
      ipAttr: 'Attribute',
      ipType: 'Type',
      evaluating: 'Scoring',
      probing: 'Probing',
      calculating: 'Hashing…',
      platformTitle: 'Platform Compatibility',
      platformSub: 'Suitability reference based on IP purity score',
      pfEcommerceName: 'E-commerce',
      pfLiveName: 'Live / Upload',
      pfAiName: 'Ai',
      pfClaudeName: 'Claude',
      pfVideoName: 'Streaming',
      recRecommended: 'Recommended',
      recUsable: 'Usable',
      recTry: 'Tryable',
      recNo: 'Not Rec.',
      stackAsnTitle: 'IPv4 / IPv6 & ASN Details',
      stackAsnSub: 'Dual-stack addresses and autonomous system',
      ipv4Addr: 'IPv4 Address',
      ipv6Addr: 'IPv6 Address',
      asnSystem: 'ASN',
      asOrg: 'Organization',
      ispName: 'ISP',
      notDetected: 'Not detected / Unsupported',
      geoTitle: 'Geo & RIR Registration',
      geoSub: 'Actual Geo location vs RIR registry',
      geoCountryLabel: 'Country / Region',
      geoCityLabel: 'State / City',
      geoTzLabel: 'Postal / Timezone',
      geoCoordLabel: 'Coordinates',
      regRirLabel: 'RIR Registry',
      regCountryLabel: 'Registry Country',
      regCidrLabel: 'CIDR Block',
      attrTitle: 'IP Attributes & Network',
      attrSub: 'Native/Broadcast · Residential/DC · Risk',
      attrNativeLabel: 'Attribute',
      attrTypeLabel: 'Type',
      netProxyLabel: 'Proxy / Usage Flags',
      riskScoreLabel: 'Risk Score',
      noProxyFlag: 'No proxy / DC flags',
      notProvided: 'N/A',
      unknown: 'Unknown',
      nativeShort: 'Native',
      broadcastShort: 'Broadcast',
      webrtcTitle: 'WebRTC Leak Check',
      webrtcSub: 'STUN ICE candidates & region match',
      webrtcLoading: 'Collecting ICE candidates via STUN…',
      webrtcSkipped: 'Skipped in IP lookup mode',
      webrtcNoLeak: 'No public WebRTC IP exposed',
      webrtcDisabled: 'WebRTC is disabled in this browser',
      webrtcBadgeNone: 'No Leak',
      webrtcBadgeSkip: 'Skipped',
      webrtcBadgeMismatch: 'Mismatch (-10)',
      webrtcBadgeOk: 'Consistent',
      webrtcSame: 'Match',
      webrtcLeak: 'Leak -10',
      webrtcLocal: 'Private LAN candidate',
      webrtcLocalTag: 'LAN',
      webrtcMdns: 'mDNS privacy protection',
      webrtcMdnsTag: 'Masked',
      webrtcPubFallback: 'Public candidate',
      dnsTitle: 'DNS Leak Analysis',
      dnsSub: 'Recursive resolver egress region check',
      dnsLoading: 'Probing recursive DNS resolvers…',
      dnsSkipped: 'Skipped in IP lookup mode',
      dnsEmpty: 'No resolver captured (possibly blocked)',
      dnsBadgeEmpty: 'None',
      dnsBadgeSkip: 'Skipped',
      dnsBadgeOutlier: (n) => `${n} outlier (-${n})`,
      dnsBadgeOk: (r) => `Match (${r || 'OK'})`,
      dnsBaseTag: (cc) => `Base (${cc || '-'})`,
      dnsOutlierTag: (cc) => `Outlier -1 (${cc || '-'})`,
      dnsFallback: 'Recursive DNS',
      penaltyWebrtc: 'WebRTC region mismatch',
      penaltyDns: (n) => `DNS outliers (${n})`,
      fpTitle: 'Browser Fingerprint',
      fpSub: 'Canvas · WebGL · Audio · Hardware (local SHA-256)',
      fpCompositeLabel: 'Composite ID',
      fpCanvasLabel: 'Canvas Hash',
      fpWebglLabel: 'WebGL Renderer',
      fpAudioLabel: 'Audio Hash',
      fpScreenLabel: 'Screen / DPR',
      fpLocaleLabel: 'Timezone / Language',
      fpHardwareLabel: 'CPU / Memory',
      fpFlagsLabel: 'Automation / Touch',
      regVsGeo: (regCc, geoCc) => `RIR ${regCc || '?'} vs Geo ${geoCc || '?'}`,
      errRequest: (msg) => `Request failed: ${msg}`,
      nonprofitNote: 'Non-profit Organization',
      resGradeLabel: 'Residential-Grade',
      heroDisclaimer: 'IP info may change and detection may be inaccurate',
      feedbackBtn: 'Report',
      footerFeedback: 'Database sources are aggregated from multiple parties and may be inaccurate. Corrections and suggestions are welcome. Email: ',
      siteProbeTitle: 'Site Availability',
      siteProbeRetest: 'Retest',
      siteProbeStart: 'Start Test',
      siteProbeIdle: 'Idle',
      siteProbeJump: 'Site Test',
      siteProbeTesting: 'Probing…',
      siteProbeRuleMode: 'Rule-based',
      siteProbeAvail: 'Available',
      siteProbeUnsupported: 'Unsupported',
      siteProbeUnavail: 'Unavailable',
      siteProbeRegionBlocked: 'Region blocked',
      siteProbeTimeout: 'Timeout / Unreachable',
      siteProbeRiskLow: 'Low score / Risky',
      siteProbeReachable: 'Reachable',
      siteProbeSummary: (ok, total) => `OK ${ok} / ${total}`,
      siteProbePending: 'Probing…',
      footerLine1: 'Site {host} · This server is located in Hong Kong and protected under Hong Kong law',
      footerLine2: 'We do not voluntarily disclose your privacy, because privacy is a fundamental human right',
      levelMap: { ultra: 'Ultra Clean', clean: 'Clean', normal: 'Normal', medium: 'Medium Risk', high: 'High Risk' },
    },
    ru: {
      pageTitle: 'IPCheck — Проверка IP и достоверности в один клик · Агрегированная база',
      tagline: 'Проверка IP и достоверности в один клик · Агрегированная база',
      themeTitle: 'Сменить тему',
      langTitle: 'Сменить язык',
      visitTitle: 'Всего посещений',
      visitLabel: 'Посещения',
      groupLabel: 'Группа',
      groupTitle: 'Вступить в группу QQ',
      searchPlaceholder: 'Введите IPv4 / IPv6 адрес…',
      searchBtn: 'Поиск',
      backLocal: 'Мой IP',
      errEmptyIp: 'Введите IPv4 или IPv6 адрес',
      errInvalidIp: 'Неверный формат IPv4 или IPv6 адреса',
      recheck: 'Проверить снова',
      currentIp: 'Публичный IP',
      copy: 'Копировать',
      copied: 'Скопировано',
      hideIp: 'Скрыть IP',
      showIp: 'Показать IP',
      countryRegion: 'Страна / Регион',
      stateCity: 'Область / Город',
      ipAttr: 'Атрибут',
      ipType: 'Тип',
      evaluating: 'Оценка',
      probing: 'Проверка',
      calculating: 'Хеширование…',
      platformTitle: 'Рекомендации по платформам',
      platformSub: 'Оценка совместимости на основе чистоты IP',
      pfEcommerceName: 'Маркетплейсы',
      pfLiveName: 'Стримы / Видео',
      pfAiName: 'Ai',
      pfClaudeName: 'Claude',
      pfVideoName: 'Просмотр видео',
      recRecommended: 'Рекомендуется',
      recUsable: 'Доступно',
      recTry: 'Можно попробовать',
      recNo: 'Не рекомендуется',
      stackAsnTitle: 'IPv4 / IPv6 и ASN',
      stackAsnSub: 'Адреса dual-stack и автономная система',
      ipv4Addr: 'IPv4 адрес',
      ipv6Addr: 'IPv6 адрес',
      asnSystem: 'ASN',
      asOrg: 'Организация',
      ispName: 'Провайдер ISP',
      notDetected: 'Не обнаружено / Не поддерживается',
      geoTitle: 'Геолокация и регистрация RIR',
      geoSub: 'Фактический Geo vs регистрация RIR',
      geoCountryLabel: 'Страна / Регион',
      geoCityLabel: 'Область / Город',
      geoTzLabel: 'Индекс / Часовой пояс',
      geoCoordLabel: 'Координаты',
      regRirLabel: 'Реестр RIR',
      regCountryLabel: 'Страна регистрации',
      regCidrLabel: 'Блок CIDR',
      attrTitle: 'Атрибуты IP и тип сети',
      attrSub: 'Нативный/Broadcast · Резидентный/DC · Риск',
      attrNativeLabel: 'Атрибут IP',
      attrTypeLabel: 'Тип IP',
      netProxyLabel: 'Прокси / Назначение',
      riskScoreLabel: 'Коэффициент риска',
      noProxyFlag: 'Нет меток прокси / ЦОД',
      notProvided: 'Н/Д',
      unknown: 'Неизвестно',
      nativeShort: 'Нативный',
      broadcastShort: 'Broadcast',
      webrtcTitle: 'Проверка утечки WebRTC',
      webrtcSub: 'STUN ICE кандидаты и совпадение региона',
      webrtcLoading: 'Сбор ICE кандидатов через STUN…',
      webrtcSkipped: 'Пропущено в режиме поиска IP',
      webrtcNoLeak: 'Публичный IP через WebRTC не раскрыт',
      webrtcDisabled: 'WebRTC отключён в браузере',
      webrtcBadgeNone: 'Без утечки',
      webrtcBadgeSkip: 'Пропущено',
      webrtcBadgeMismatch: 'Несовпадение (-10)',
      webrtcBadgeOk: 'Совпадает',
      webrtcSame: 'Совпадает',
      webrtcLeak: 'Утечка -10',
      webrtcLocal: 'Локальный адрес LAN',
      webrtcLocalTag: 'LAN',
      webrtcMdns: 'Защита приватности mDNS',
      webrtcMdnsTag: 'Скрыто',
      webrtcPubFallback: 'Публичный кандидат',
      dnsTitle: 'Анализ утечки DNS',
      dnsSub: 'Статистика регионов рекурсивных DNS',
      dnsLoading: 'Проверка рекурсивных DNS узлов…',
      dnsSkipped: 'Пропущено в режиме поиска IP',
      dnsEmpty: 'DNS узлы не обнаружены (возможно заблокировано)',
      dnsBadgeEmpty: 'Нет данных',
      dnsBadgeSkip: 'Пропущено',
      dnsBadgeOutlier: (n) => `Отклонений: ${n} (-${n})`,
      dnsBadgeOk: (r) => `Совпадает (${r || 'OK'})`,
      dnsBaseTag: (cc) => `База (${cc || '-'})`,
      dnsOutlierTag: (cc) => `Чужой -1 (${cc || '-'})`,
      dnsFallback: 'Рекурсивный DNS',
      penaltyWebrtc: 'Несовпадение региона WebRTC',
      penaltyDns: (n) => `Чужие регионы DNS (${n})`,
      fpTitle: 'Отпечаток браузера',
      fpSub: 'Canvas · WebGL · Audio · Оборудование (локальный SHA-256)',
      fpCompositeLabel: 'Сводный ID',
      fpCanvasLabel: 'Canvas хеш',
      fpWebglLabel: 'WebGL рендерер',
      fpAudioLabel: 'Audio хеш',
      fpScreenLabel: 'Экран / DPR',
      fpLocaleLabel: 'Часовой пояс / Язык',
      fpHardwareLabel: 'ЦП / Память',
      fpFlagsLabel: 'Автоматизация / Тач',
      regVsGeo: (regCc, geoCc) => `RIR ${regCc || '?'} vs Geo ${geoCc || '?'}`,
      errRequest: (msg) => `Ошибка запроса: ${msg}`,
      nonprofitNote: 'Некоммерческая организация',
      resGradeLabel: 'Резидентный уровень',
      heroDisclaimer: 'Данные IP могут меняться, проверка может быть неточной',
      feedbackBtn: 'Исправить',
      footerFeedback: 'Статистика собрана из разных источников и может быть неточной. Будем рады исправлениям и предложениям. Почта: ',
      siteProbeTitle: 'Доступность сайтов',
      siteProbeRetest: 'Повтор',
      siteProbeStart: 'Начать тест',
      siteProbeIdle: 'Ожидание',
      siteProbeJump: 'Тест сайтов',
      siteProbeTesting: 'Проверка…',
      siteProbeRuleMode: 'По правилам',
      siteProbeAvail: 'Доступен',
      siteProbeUnsupported: 'Не поддерживается',
      siteProbeUnavail: 'Недоступен',
      siteProbeRegionBlocked: 'Регион недоступен',
      siteProbeTimeout: 'Таймаут / Нет связи',
      siteProbeRiskLow: 'Низкая оценка / Риск',
      siteProbeReachable: 'Доступно',
      siteProbeSummary: (ok, total) => `OK ${ok} / ${total}`,
      siteProbePending: 'Проверка…',
      footerLine1: 'Узел {host} · Сервер расположен в Гонконге и защищён законами Гонконга',
      footerLine2: 'Мы не раскрываем вашу конфиденциальность добровольно, потому что приватность — базовое право человека',
      levelMap: { ultra: 'Максимально чистый', clean: 'Чистый', normal: 'Обычный', medium: 'Средний риск', high: 'Высокий риск' },
    },
  };

  let currentLang = (() => {
    const saved = localStorage.getItem('ip_check_lang');
    return LANG_ORDER.includes(saved) ? saved : 'zh-CN';
  })();

  function t(key) {
    const dict = I18N[currentLang] || I18N['zh-CN'];
    return dict[key] !== undefined ? dict[key] : I18N['zh-CN'][key];
  }

  // 全局状态（支持切换语言/隐藏 IP 时即时重绘）
  let ipMasked = false;
  let lastRenderState = null;
  let currentSearchIp = '';
  let lastMainIp = '';
  let siteProbeRunId = 0;
  let siteProbeResults = {};
  let siteProbeStarted = false;
  let siteProbeContext = { countryCode: '', score: null, isSearch: false };

  function maskIp(ip) {
    if (!ip) return '';
    return ip.includes(':') ? '••••:••••:••••:••••' : '•••.•••.•••.•••';
  }

  function applyMaskedDisplay() {
    const eyeOpen = $('eyeOpenIcon');
    const eyeClosed = $('eyeClosedIcon');
    const btn = $('toggleIpMaskBtn');
    if (eyeOpen && eyeClosed) {
      eyeOpen.hidden = ipMasked;
      eyeClosed.hidden = !ipMasked;
    }
    if (btn) {
      btn.setAttribute('aria-pressed', String(ipMasked));
      btn.title = ipMasked ? t('showIp') : t('hideIp');
    }
    if (lastMainIp) {
      $('mainIp').textContent = ipMasked ? maskIp(lastMainIp) : lastMainIp;
    }
    if (lastRenderState) {
      const ds = lastRenderState.dualStack;
      const a = lastRenderState.data.analysis || {};
      const ipv4Text = ds.ipv4 || (a.ipVersion === 'IPv4' ? a.ip : '');
      const ipv6Text = ds.ipv6 || (a.ipVersion === 'IPv6' ? a.ip : '');
      $('detailIpv4').textContent = ipv4Text ? (ipMasked ? maskIp(ipv4Text) : ipv4Text) : t('notDetected');
      $('detailIpv6').textContent = ipv6Text ? (ipMasked ? maskIp(ipv6Text) : ipv6Text) : t('notDetected');
    }
  }

  function applyStaticI18n() {
    document.documentElement.setAttribute('lang', currentLang);
    document.title = t('pageTitle');
    document.querySelectorAll('#langMenu .lang-option').forEach((opt) => {
      opt.classList.toggle('active', opt.getAttribute('data-lang') === currentLang);
    });

    document.querySelectorAll('[data-i18n]').forEach((el) => {
      const key = el.getAttribute('data-i18n');
      const val = t(key);
      if (typeof val === 'string') {
        el.textContent = key === 'footerLine1' ? val.replace('{host}', location.hostname || 'example.com') : val;
      }
    });
    document.querySelectorAll('[data-i18n-placeholder]').forEach((el) => {
      const val = t(el.getAttribute('data-i18n-placeholder'));
      if (typeof val === 'string') el.setAttribute('placeholder', val);
    });
    document.querySelectorAll('[data-i18n-title]').forEach((el) => {
      const val = t(el.getAttribute('data-i18n-title'));
      if (typeof val === 'string') el.setAttribute('title', val);
    });
    applyMaskedDisplay();
    if (lastRenderState) {
      renderResult(lastRenderState.data, lastRenderState.dualStack, lastRenderState.webrtcRaw, lastRenderState.isSearch);
    } else {
      setTag($('pfEcommerce'), `${t('pfEcommerceName')}·${t('evaluating')}`, 'tag-neutral');
      setTag($('pfLive'), `${t('pfLiveName')}·${t('evaluating')}`, 'tag-neutral');
      setTag($('pfAi'), `${t('pfAiName')}·${t('evaluating')}`, 'tag-neutral');
      setTag($('pfClaude'), `${t('pfClaudeName')}·${t('evaluating')}`, 'tag-neutral');
      setTag($('pfVideo'), `${t('pfVideoName')}·${t('evaluating')}`, 'tag-neutral');
      renderSiteProbes();
    }
  }

  function initThemeToggle() {
    const btn = $('themeToggle');
    if (!btn) return;
    btn.addEventListener('click', () => {
      const current = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
      const next = current === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      document.documentElement.setAttribute('data-lg-env', next);
      localStorage.setItem('ip_check_theme', next);
    });
  }

  function initLangToggle() {
    const btn = $('langToggle');
    const menu = $('langMenu');
    if (!btn || !menu) return;

    const closeMenu = () => {
      menu.hidden = true;
      btn.setAttribute('aria-expanded', 'false');
    };

    btn.addEventListener('click', (ev) => {
      ev.stopPropagation();
      const willOpen = menu.hidden;
      menu.hidden = !willOpen;
      btn.setAttribute('aria-expanded', String(willOpen));
    });

    menu.querySelectorAll('.lang-option').forEach((opt) => {
      opt.addEventListener('click', () => {
        const next = opt.getAttribute('data-lang');
        if (next && LANG_ORDER.includes(next)) {
          currentLang = next;
          localStorage.setItem('ip_check_lang', currentLang);
          applyStaticI18n();
        }
        closeMenu();
      });
    });

    document.addEventListener('click', (ev) => {
      if (!menu.hidden && !menu.contains(ev.target) && !btn.contains(ev.target)) {
        closeMenu();
      }
    });

    document.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape' && !menu.hidden) closeMenu();
    });
  }

  // ---------------- 2. 工具函数 ----------------
  async function fetchRetry(url, options, timeoutMs) {
    try { return await fetchWithTimeout(url, options, timeoutMs); }
    catch (e) { return await fetchWithTimeout(url, options, timeoutMs); }
  }

  async function fetchWithTimeout(url, options = {}, timeoutMs = 4500) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), timeoutMs);
    try {
      return await fetch(url, { ...options, signal: controller.signal, cache: 'no-store' });
    } finally {
      clearTimeout(timer);
    }
  }

  async function sha256Hex(str) {
    if (window.crypto && window.crypto.subtle) {
      const buf = new TextEncoder().encode(str);
      const hash = await window.crypto.subtle.digest('SHA-256', buf);
      return Array.from(new Uint8Array(hash)).map((b) => b.toString(16).padStart(2, '0')).join('');
    }
    let h1 = 0xdeadbeef;
    let h2 = 0x41c6ce57;
    for (let i = 0; i < str.length; i++) {
      const ch = str.charCodeAt(i);
      h1 = Math.imul(h1 ^ ch, 2654435761);
      h2 = Math.imul(h2 ^ ch, 1597334677);
    }
    return ((h1 >>> 0).toString(16).padStart(8, '0') + (h2 >>> 0).toString(16).padStart(8, '0'));
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function isPrivateIp(ip) {
    if (!ip) return true;
    if (ip.includes(':')) {
      const low = ip.toLowerCase();
      return low === '::1' || low.startsWith('fe80:') || low.startsWith('fc') || low.startsWith('fd');
    }
    const parts = ip.split('.').map(Number);
    if (parts.length !== 4 || parts.some((n) => Number.isNaN(n))) return true;
    return parts[0] === 10
      || parts[0] === 127
      || (parts[0] === 172 && parts[1] >= 16 && parts[1] <= 31)
      || (parts[0] === 192 && parts[1] === 168)
      || (parts[0] === 169 && parts[1] === 254)
      || (parts[0] === 100 && parts[1] >= 64 && parts[1] <= 127);
  }

  function isValidIp(ip) {
    if (!ip || typeof ip !== 'string') return false;
    const s = ip.trim();
    const ipv4 = /^(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}$/;
    if (ipv4.test(s)) return true;
    const ipv6 = /^((?:[0-9a-fA-F]{1,4}:){7}[0-9a-fA-F]{1,4}|(?:[0-9a-fA-F]{1,4}:){1,7}:|(?:[0-9a-fA-F]{1,4}:){1,6}:[0-9a-fA-F]{1,4}|(?:[0-9a-fA-F]{1,4}:){1,5}(?::[0-9a-fA-F]{1,4}){1,2}|(?:[0-9a-fA-F]{1,4}:){1,4}(?::[0-9a-fA-F]{1,4}){1,3}|(?:[0-9a-fA-F]{1,4}:){1,3}(?::[0-9a-fA-F]{1,4}){1,4}|(?:[0-9a-fA-F]{1,4}:){1,2}(?::[0-9a-fA-F]{1,4}){1,5}|[0-9a-fA-F]{1,4}:(?:(?::[0-9a-fA-F]{1,4}){1,6})|:(?:(?::[0-9a-fA-F]{1,4}){1,7}|:))$/;
    return ipv6.test(s);
  }

  function countryCodeToFlag(code) {
    if (!code || typeof code !== 'string' || !/^[A-Za-z]{2}$/.test(code.trim())) {
      return '🌐';
    }
    const cc = code.trim().toUpperCase();
    return String.fromCodePoint(cc.charCodeAt(0) + 127397, cc.charCodeAt(1) + 127397);
  }

  function setTag(el, text, cls) {
    el.textContent = text;
    el.className = `tag-badge ${cls}`;
  }

  // ---------------- 3. 前端直连 IPv4 / IPv6 / IPPure ----------------
  async function probeDualStackAndIpPure() {
    const ipv4Task = fetchWithTimeout('https://api-ipv4.ip.sb/ip', {}, 3500)
      .then((r) => (r.ok ? r.text() : ''))
      .then((t) => t.trim())
      .catch(() => '');

    const ipv6Task = fetchWithTimeout('https://api-ipv6.ip.sb/ip', {}, 3500)
      .then((r) => (r.ok ? r.text() : ''))
      .then((t) => t.trim())
      .catch(() => '');

    // my.ippure.com 不允许跨域（CORS），浏览器直连必失败，改由后端补全
    const [ipv4, ipv6] = await Promise.all([ipv4Task, ipv6Task]);
    const ippure = null;
    return { ipv4, ipv6, ippure };
  }

  // ---------------- 4. WebRTC STUN 泄露探测 ----------------
  function probeWebRTC() {
    return new Promise((resolve) => {
      const RTCPeer = window.RTCPeerConnection || window.webkitRTCPeerConnection || window.mozRTCPeerConnection;
      if (!RTCPeer) {
        resolve({ supported: false, publicIps: [], localIps: [], mdnsHosts: [] });
        return;
      }

      const publicIps = new Set();
      const localIps = new Set();
      const mdnsHosts = new Set();
      let settled = false;

      let pc;
      try {
        pc = new RTCPeer({
          iceServers: [
            { urls: 'stun:stun.cloudflare.com:3478' },
            { urls: 'stun:stun.l.google.com:19302' },
            { urls: 'stun:stun1.l.google.com:19302' },
          ],
        });
      } catch (_) {
        resolve({ supported: false, publicIps: [], localIps: [], mdnsHosts: [] });
        return;
      }

      const finish = () => {
        if (settled) return;
        settled = true;
        try { pc.close(); } catch (_) {}
        resolve({
          supported: true,
          publicIps: Array.from(publicIps),
          localIps: Array.from(localIps),
          mdnsHosts: Array.from(mdnsHosts),
        });
      };

      const timeout = setTimeout(finish, 2600);

      pc.onicecandidate = (ev) => {
        if (!ev || !ev.candidate || !ev.candidate.candidate) {
          if (ev && !ev.candidate) {
            clearTimeout(timeout);
            finish();
          }
          return;
        }
        const cand = ev.candidate.candidate;
        const mdnsMatch = cand.match(/([a-f0-9-]+\.local)/i);
        if (mdnsMatch) mdnsHosts.add(mdnsMatch[1]);
        const ipRegex = /((?:\d{1,3}\.){3}\d{1,3}|(?:[a-f0-9]{1,4}:){2,7}[a-f0-9]{1,4})/gi;
        const matches = cand.match(ipRegex) || [];
        for (const ip of matches) {
          if (ip === '0.0.0.0' || ip === '::') continue;
          if (isPrivateIp(ip)) localIps.add(ip);
          else publicIps.add(ip);
        }
      };

      try {
        pc.createDataChannel('ip-check-probe');
        pc.createOffer()
          .then((offer) => pc.setLocalDescription(offer))
          .catch(() => {
            clearTimeout(timeout);
            finish();
          });
      } catch (_) {
        clearTimeout(timeout);
        finish();
      }
    });
  }

  // ---------------- 5. 多节点 DNS 泄露探测 ----------------
  async function probeDnsResolvers() {
    const dnsIps = new Set();
    const randomToken = () => {
      const arr = new Uint8Array(6);
      if (window.crypto && window.crypto.getRandomValues) {
        window.crypto.getRandomValues(arr);
      }
      return Array.from(arr, (b) => b.toString(16).padStart(2, '0')).join('');
    };

    // bash.ws：随机子域触发递归 DNS 解析，再取回出口 DNS 列表（支持 CORS）
    try {
      const id = (await (await fetchWithTimeout('https://bash.ws/id', {}, 3500)).text()).trim();
      if (/^[a-z0-9]{8,32}$/i.test(id)) {
        for (let i = 1; i <= 6; i++) {
          fetch(`https://${i}.${id}.bash.ws`, { mode: 'no-cors', cache: 'no-store' }).catch(() => null);
        }
        await new Promise((r) => setTimeout(r, 2200));
        const list = await (await fetchWithTimeout(`https://bash.ws/dnsleak/test/${id}?json`, {}, 3500)).json();
        (Array.isArray(list) ? list : []).forEach((x) => {
          if (x && x.type === 'dns' && typeof x.ip === 'string' && !isPrivateIp(x.ip)) dnsIps.add(x.ip.trim());
        });
      }
    } catch (_) {}

    return Array.from(dnsIps);
  }

  // ---------------- 6. 浏览器指纹采集（纯原生 SHA-256） ----------------
  async function collectFingerprint() {
    let canvasData = 'unsupported';
    try {
      const c = document.createElement('canvas');
      c.width = 240;
      c.height = 50;
      const ctx = c.getContext('2d');
      if (ctx) {
        ctx.textBaseline = 'top';
        ctx.font = '15px "SF Pro Display", Arial, sans-serif';
        ctx.fillStyle = '#0ea5e9';
        ctx.fillRect(10, 8, 92, 22);
        ctx.fillStyle = '#f43f5e';
        ctx.fillText('IPCheck · LiquidGlass 0123', 14, 12);
        canvasData = c.toDataURL();
      }
    } catch (_) {}
    const canvasHash = (await sha256Hex(canvasData)).slice(0, 16);

    let webglRenderer = 'N/A';
    try {
      const glCanvas = document.createElement('canvas');
      const gl = glCanvas.getContext('webgl') || glCanvas.getContext('experimental-webgl');
      if (gl) {
        const dbg = gl.getExtension('WEBGL_debug_renderer_info');
        if (dbg) {
          const vendor = gl.getParameter(dbg.UNMASKED_VENDOR_WEBGL) || '';
          const renderer = gl.getParameter(dbg.UNMASKED_RENDERER_WEBGL) || '';
          webglRenderer = `${renderer || vendor}`.trim() || 'WebGL';
        } else {
          webglRenderer = gl.getParameter(gl.RENDERER) || 'WebGL';
        }
      }
    } catch (_) {}

    let audioRaw = 'unsupported';
    try {
      const OfflineCtx = window.OfflineAudioContext || window.webkitOfflineAudioContext;
      if (OfflineCtx) {
        const ctx = new OfflineCtx(1, 4096, 44100);
        const osc = ctx.createOscillator();
        const comp = ctx.createDynamicsCompressor();
        osc.type = 'triangle';
        osc.frequency.value = 10000;
        osc.connect(comp);
        comp.connect(ctx.destination);
        osc.start(0);
        const rendered = await ctx.startRendering();
        const data = rendered.getChannelData(0);
        let sum = 0;
        for (let i = 500; i < 1500; i++) sum += Math.abs(data[i]);
        audioRaw = sum.toFixed(8);
      }
    } catch (_) {}
    const audioHash = (await sha256Hex(audioRaw)).slice(0, 16);

    const tz = Intl.DateTimeFormat().resolvedOptions().timeZone || '?';
    const lang = (navigator.languages && navigator.languages.join(', ')) || navigator.language || '?';
    const screenInfo = `${screen.width}×${screen.height} · ${screen.colorDepth}bit · DPR ${window.devicePixelRatio || 1}`;
    const hardware = `${navigator.hardwareConcurrency || '?'}C / ${navigator.deviceMemory ? navigator.deviceMemory + 'GB' : '?'}`;
    const flags = `WebDriver: ${navigator.webdriver ? 'Yes' : 'No'} · Touch: ${navigator.maxTouchPoints || 0}`;
    const ua = navigator.userAgent || '?';

    const composite = (await sha256Hex([canvasHash, webglRenderer, audioHash, tz, screenInfo, hardware, ua].join('|'))).slice(0, 24);
    return { composite, canvasHash, webglRenderer, audioHash, screenInfo, locale: `${tz} / ${lang}`, hardware, flags, ua };
  }

  function renderFingerprint(fp) {
    $('fpHashBadge').textContent = `#${fp.composite.slice(0, 10)}`;
    $('fpComposite').textContent = fp.composite;
    $('fpCanvas').textContent = fp.canvasHash;
    $('fpWebgl').textContent = fp.webglRenderer;
    $('fpAudio').textContent = fp.audioHash;
    $('fpScreen').textContent = fp.screenInfo;
    $('fpLocale').textContent = fp.locale;
    $('fpHardware').textContent = fp.hardware;
    $('fpFlags').textContent = fp.flags;
    $('fpUa').textContent = fp.ua;
  }

  // ---------------- 7. 网站可用性纯前端 <img> 探针 ----------------
  const SITE_TARGETS = [
    { key: 'github', name: 'GitHub', host: 'github.com', blocked: ['IR', 'KP', 'SY', 'CU'], riskMin: 0 },
    { key: 'cloudflare', name: 'Cloudflare', host: 'www.cloudflare.com', blocked: [], riskMin: 0 },
    { key: 'google', name: 'Google', host: 'www.google.com', blocked: ['CN', 'KP', 'SY', 'CU', 'IR'], riskMin: 0 },
    { key: 'youtube', name: 'YouTube', host: 'www.youtube.com', blocked: ['CN', 'KP', 'IR', 'SY', 'CU'], riskMin: 0 },
    { key: 'tiktok', name: 'TikTok', host: 'www.tiktok.com', blocked: ['CN', 'HK', 'IN', 'RU', 'AF', 'NP'], riskMin: 0 },
    { key: 'claude', name: 'Claude', host: 'claude.ai', blocked: ['CN', 'HK', 'MO', 'RU', 'BY', 'IR', 'KP', 'SY', 'CU', 'VE'], riskMin: 50 },
    { key: 'chatgpt', name: 'ChatGPT', host: 'chatgpt.com', blocked: ['CN', 'HK', 'MO', 'RU', 'BY', 'IR', 'KP', 'SY', 'CU', 'VE'], riskMin: 50 },
    { key: 'gemini', name: 'Gemini', host: 'gemini.google.com', blocked: ['CN', 'HK', 'MO', 'RU', 'BY', 'IR', 'KP', 'SY', 'CU'], riskMin: 50 },
    { key: 'grok', name: 'Grok', host: 'grok.com', blocked: ['CN', 'RU', 'IR', 'KP', 'SY', 'CU'], riskMin: 50 },
    { key: 'binance', name: 'Binance', host: 'www.binance.com', blocked: ['CN', 'US', 'CA', 'SG', 'NL', 'IR', 'KP', 'SY', 'CU', 'RU'], riskMin: 50 },
    { key: 'okx', name: 'OKX', host: 'www.okx.com', blocked: ['CN', 'US', 'HK', 'SG', 'CA', 'NL', 'IR', 'KP', 'SY', 'CU'], riskMin: 50 },
    { key: 'amazon', name: 'Amazon', host: 'www.amazon.com', blocked: ['CU', 'IR', 'KP', 'SY', 'RU', 'BY'], riskMin: 0 },
  ];

  function probeSingleFavicon(host, timeoutMs = 2000) {
    return new Promise((resolve) => {
      const img = new Image();
      img.referrerPolicy = 'no-referrer';
      img.decoding = 'async';
      let done = false;
      const start = performance.now();

      const finish = (ok, ms) => {
        if (done) return;
        done = true;
        clearTimeout(timer);
        img.onload = null;
        img.onerror = null;
        resolve({ ok, ms: Math.max(1, Math.round(ms)) });
      };

      const timer = setTimeout(() => {
        img.src = '';
        finish(false, performance.now() - start);
      }, timeoutMs);

      img.onload = () => finish(true, performance.now() - start);
      img.onerror = () => finish(false, performance.now() - start);
      img.src = `https://${host}/favicon.ico?_=${Date.now()}_${Math.random().toString(36).slice(2, 7)}`;
    });
  }

  function evaluateSiteItem(site) {
    const cc = String(siteProbeContext.countryCode || '').trim().toUpperCase();
    const score = siteProbeContext.score;
    const isSearch = siteProbeContext.isSearch;
    const res = siteProbeResults[site.key];
    const blocked = Boolean(cc && site.blocked.includes(cc));

    if (blocked) {
      const meta = (res && res.ok && !isSearch)
        ? `${t('siteProbeRegionBlocked')} · ${res.ms}ms`
        : t('siteProbeRegionBlocked');
      return { label: t('siteProbeUnsupported'), cls: 'tag-warn', meta, isOk: false };
    }

    if (isSearch) {
      if (site.riskMin > 0 && score != null && score < site.riskMin) {
        return { label: t('siteProbeUnavail'), cls: 'tag-bad', meta: `${t('siteProbeRuleMode')} · ${t('siteProbeRiskLow')}`, isOk: false };
      }
      return { label: t('siteProbeAvail'), cls: 'tag-good', meta: t('siteProbeRuleMode'), isOk: true };
    }

    if (!res) {
      return {
        label: siteProbeStarted ? t('siteProbePending') : t('siteProbeIdle'),
        cls: 'tag-neutral',
        meta: site.host,
        isOk: false,
      };
    }

    if (!res.ok) {
      return { label: t('siteProbeUnavail'), cls: 'tag-bad', meta: t('siteProbeTimeout'), isOk: false };
    }

    if (site.riskMin > 0 && score != null && score < site.riskMin) {
      return { label: t('siteProbeUnavail'), cls: 'tag-bad', meta: `${t('siteProbeRiskLow')} · ${res.ms}ms`, isOk: false };
    }

    return { label: t('siteProbeAvail'), cls: 'tag-good', meta: `${res.ms}ms`, isOk: true };
  }

  function renderSiteProbes() {
    const grid = $('siteProbeGrid');
    const badge = $('siteProbeBadge');
    if (!grid) return;

    let okCount = 0;
    let doneCount = 0;
    const isSearch = siteProbeContext.isSearch;

    grid.innerHTML = SITE_TARGETS.map((site) => {
      const ev = evaluateSiteItem(site);
      if (ev.isOk) okCount++;
      if (isSearch || siteProbeResults[site.key]) doneCount++;
      return `
        <div class="site-probe-item">
          <div class="site-probe-info">
            <span class="site-probe-name">${escapeHtml(site.name)}</span>
            <span class="site-probe-meta tabular-nums">${escapeHtml(ev.meta)}</span>
          </div>
          <span class="tag-badge ${ev.cls}">${escapeHtml(ev.label)}</span>
        </div>
      `;
    }).join('');

    if (badge) {
      if (!isSearch && !siteProbeStarted) badge.textContent = t('siteProbeIdle');
      else if (doneCount < SITE_TARGETS.length) badge.textContent = t('siteProbeTesting');
      else badge.textContent = t('siteProbeSummary')(okCount, SITE_TARGETS.length);
    }

    const btn = $('siteProbeRetestBtn');
    if (btn) btn.textContent = siteProbeStarted ? t('siteProbeRetest') : t('siteProbeStart');
  }

  function runSiteProbes() {
    const runId = ++siteProbeRunId;
    siteProbeStarted = true;
    siteProbeResults = {};
    renderSiteProbes();

    SITE_TARGETS.forEach((site) => {
      probeSingleFavicon(site.host, 2000).then((result) => {
        if (runId !== siteProbeRunId) return;
        siteProbeResults[site.key] = result;
        renderSiteProbes();
      });
    });
  }

  // ---------------- 8. 平台推荐胶囊与评分环渲染 ----------------
  function renderPlatforms(score, countryCode = '') {
    const grid = $('platformGrid');
    const claudeEl = $('pfClaude');
    const cc = String(countryCode || '').trim().toUpperCase();

    // 中国 / 俄罗斯地区隐藏全部业务评估标签
    if (cc === 'CN' || cc === 'RU') {
      if (grid) grid.hidden = true;
      return;
    }
    if (grid) grid.hidden = false;

    const s = Math.max(0, Math.min(100, Number(score) || 0));

    // 电商：80+推荐 60+可用 60以下不推荐
    if (s >= 80) setTag($('pfEcommerce'), `${t('pfEcommerceName')}·${t('recRecommended')}`, 'tag-good');
    else if (s >= 60) setTag($('pfEcommerce'), `${t('pfEcommerceName')}·${t('recUsable')}`, 'tag-info');
    else setTag($('pfEcommerce'), `${t('pfEcommerceName')}·${t('recNo')}`, 'tag-bad');

    // 直播/投稿：80+推荐 50+可以尝试 50以下不推荐
    if (s >= 80) setTag($('pfLive'), `${t('pfLiveName')}·${t('recRecommended')}`, 'tag-good');
    else if (s >= 50) setTag($('pfLive'), `${t('pfLiveName')}·${t('recTry')}`, 'tag-warn');
    else setTag($('pfLive'), `${t('pfLiveName')}·${t('recNo')}`, 'tag-bad');

    // Ai：80+推荐 50+可以尝试 50以下不推荐
    if (s >= 80) setTag($('pfAi'), `${t('pfAiName')}·${t('recRecommended')}`, 'tag-good');
    else if (s >= 50) setTag($('pfAi'), `${t('pfAiName')}·${t('recTry')}`, 'tag-warn');
    else setTag($('pfAi'), `${t('pfAiName')}·${t('recNo')}`, 'tag-bad');

    // 港澳地区隐藏 Claude 标签
    if (cc === 'HK' || cc === 'MO') {
      if (claudeEl) claudeEl.hidden = true;
    } else if (claudeEl) {
      claudeEl.hidden = false;
      // Claude：100可用 100以下不推荐
      if (s === 100) setTag(claudeEl, `${t('pfClaudeName')}·${t('recUsable')}`, 'tag-good');
      else setTag(claudeEl, `${t('pfClaudeName')}·${t('recNo')}`, 'tag-bad');
    }

    // 刷视频：80+推荐 50+可用 50以下可以尝试
    if (s >= 80) setTag($('pfVideo'), `${t('pfVideoName')}·${t('recRecommended')}`, 'tag-good');
    else if (s >= 50) setTag($('pfVideo'), `${t('pfVideoName')}·${t('recUsable')}`, 'tag-info');
    else setTag($('pfVideo'), `${t('pfVideoName')}·${t('recTry')}`, 'tag-warn');
  }

  function animateScoreRing(score, levelFallback, levelCode) {
    const arc = $('scoreArc');
    const scoreEl = $('purityScore');
    const levelEl = $('purityLevel');
    const circumference = 2 * Math.PI * 66;
    const clamped = Math.max(0, Math.min(100, Number(score) || 0));
    arc.style.strokeDashoffset = String(circumference * (1 - clamped / 100));

    const colorMap = {
      ultra: 'var(--accent-ultra)',
      clean: 'var(--accent-clean)',
      normal: 'var(--accent-normal)',
      medium: 'var(--accent-medium)',
      high: 'var(--accent-high)',
    };
    const strokeColor = colorMap[levelCode] || 'var(--accent-clean)';
    arc.style.stroke = strokeColor;
    scoreEl.textContent = String(clamped);

    const levels = t('levelMap');
    levelEl.textContent = (levels && levels[levelCode]) || levelFallback || t('unknown');
    levelEl.style.color = strokeColor;
  }

  function setStackChip(el, name, supported) {
    if (!el) return;
    el.textContent = supported ? `${name} ✓` : name;
    el.className = supported ? 'stack-chip supported' : 'stack-chip';
  }

  function renderResult(data, dualStack, webrtcRaw, isSearch = false) {
    lastRenderState = { data, dualStack, webrtcRaw, isSearch };
    const a = data.analysis || {};
    const geo = a.geo || {};
    const reg = a.registration || {};
    const net = a.network || {};
    const attr = a.attributes || {};
    const purity = data.purity || {};
    const bd = purity.breakdown || {};

    if (typeof data.visits === 'number' && data.visits > 0) {
      $('visitCount').textContent = data.visits.toLocaleString(currentLang);
    }

    // 主 IP 与小眼睛遮罩
    lastMainIp = a.ip || dualStack.ipv4 || dualStack.ipv6 || '';
    $('mainIp').textContent = lastMainIp ? (ipMasked ? maskIp(lastMainIp) : lastMainIp) : t('unknown');

    // Hero 同字号核心字段：国家/地区、州省/城市、属性、类型
    const cityLine = [geo.region, geo.city].filter(Boolean).join(' · ');
    $('heroFlag').textContent = countryCodeToFlag(geo.countryCode);
    $('heroCountry').textContent = geo.country ? `${geo.country} (${geo.countryCode || '-'})` : t('unknown');
    $('heroCity').textContent = cityLine || t('unknown');

    const nativeEl = $('heroNative');
    nativeEl.textContent = attr.nativeLabel || t('unknown');
    nativeEl.className = `hero-metric hero-pill hero-metric-nowrap ${attr.isNative ? 'hero-pill-good' : 'hero-pill-warn'}`;

    const isResGood = Boolean(attr.isResidential || attr.isGoogleDnsSpecial || attr.isNonprofitResidential);
    const typeEl = $('heroType');
    typeEl.textContent = attr.isNonprofitResidential ? t('resGradeLabel') : (attr.typeLabel || t('unknown'));
    typeEl.className = `hero-metric hero-pill hero-metric-nowrap ${isResGood ? 'hero-pill-good' : 'hero-pill-bad'}`;

    const typeNoteEl = $('heroTypeNote');
    if (attr.isNonprofitResidential) {
      typeNoteEl.textContent = t('nonprofitNote');
      typeNoteEl.hidden = false;
    } else {
      typeNoteEl.textContent = '';
      typeNoteEl.hidden = true;
    }

    // Hero 顶部 IPv4/IPv6 支持勾标
    const ipv4Text = dualStack.ipv4 || (a.ipVersion === 'IPv4' ? a.ip : '');
    const ipv6Text = dualStack.ipv6 || (a.ipVersion === 'IPv6' ? a.ip : '');
    setStackChip($('chipIpv4'), 'IPv4', Boolean(ipv4Text));
    setStackChip($('chipIpv6'), 'IPv6', Boolean(ipv6Text));

    // 纯净度评分环 & 仅显示扣分处
    const finalScore = purity.score ?? 0;
    animateScoreRing(finalScore, purity.level || t('unknown'), purity.levelCode || 'normal');
    renderPlatforms(finalScore, geo.countryCode);

    // 联动刷新网站可用性卡片（结合最新国家代码、评分与是否查询模式）
    siteProbeContext = { countryCode: geo.countryCode || '', score: finalScore, isSearch };
    renderSiteProbes();

    const bdWrap = $('scoreBreakdown');
    const penaltyRows = [];
    if ((bd.webrtcPenalty || 0) > 0) {
      penaltyRows.push(`<div class="bd-item"><span>${escapeHtml(t('penaltyWebrtc'))}</span><strong class="tabular-nums">-${bd.webrtcPenalty}</strong></div>`);
    }
    if ((bd.dnsPenalty || 0) > 0) {
      penaltyRows.push(`<div class="bd-item"><span>${escapeHtml(t('penaltyDns')(bd.dnsOutlierCount || bd.dnsPenalty))}</span><strong class="tabular-nums">-${bd.dnsPenalty}</strong></div>`);
    }
    if (penaltyRows.length > 0) {
      bdWrap.innerHTML = penaltyRows.join('');
      bdWrap.hidden = false;
    } else {
      bdWrap.innerHTML = '';
      bdWrap.hidden = true;
    }

    // IPv4 / IPv6 与 ASN 信息（已并入「IP 属性与网络类型」卡片）
    $('detailIpv4').textContent = ipv4Text ? (ipMasked ? maskIp(ipv4Text) : ipv4Text) : t('notDetected');
    $('detailIpv6').textContent = ipv6Text ? (ipMasked ? maskIp(ipv6Text) : ipv6Text) : t('notDetected');
    $('netAsn').textContent = net.asn || t('unknown');
    $('netOrg').textContent = net.asOrganization || t('unknown');
    $('netIsp').textContent = net.isp || t('unknown');

    // 精细地理位置与注册地 RIR
    $('geoBadge').textContent = geo.countryCode || '--';
    $('geoCountry').textContent = geo.country ? `${geo.country} (${geo.countryCode || '-'})` : t('unknown');
    $('geoCity').textContent = cityLine || t('unknown');
    $('geoTz').textContent = [geo.postalCode, geo.timezone].filter(Boolean).join(' / ') || t('unknown');
    $('geoCoord').textContent = (geo.latitude != null && geo.longitude != null)
      ? `${Number(geo.latitude).toFixed(4)}, ${Number(geo.longitude).toFixed(4)}`
      : t('unknown');
    $('regRir').textContent = reg.rir || t('unknown');
    $('regCountry').textContent = reg.countryCode || t('unknown');
    $('regCidr').textContent = reg.cidr || t('unknown');

    // IP 属性与风险画像
    $('attrBadge').textContent = attr.isNative ? t('nativeShort') : t('broadcastShort');
    $('attrNative').textContent = `${attr.nativeLabel || t('unknown')}（${t('regVsGeo')(reg.countryCode, geo.countryCode)}）`;
    $('attrType').textContent = attr.isNonprofitResidential
      ? `${t('resGradeLabel')}（${t('nonprofitNote')}）`
      : (attr.typeLabel || t('unknown'));
    const proxyDesc = [net.proxyType, net.usageType, net.threat].filter(Boolean).join(' / ');
    $('netProxy').textContent = proxyDesc || t('noProxyFlag');
    $('netFraud').textContent = net.fraudScore != null ? `${net.fraudScore} / 100` : t('notProvided');

    // WebRTC 渲染
    const webrtcListEl = $('webrtcList');
    if (isSearch) {
      webrtcListEl.innerHTML = `<div class="empty-hint">${escapeHtml(t('webrtcSkipped'))}</div>`;
      $('webrtcBadge').textContent = t('webrtcBadgeSkip');
    } else {
      const webrtcPub = (data.webrtc && Array.isArray(data.webrtc.publicIps)) ? data.webrtc.publicIps : [];
      const webrtcMismatch = Boolean(data.webrtc && data.webrtc.mismatch);
      const webrtcRows = [];

      for (const item of webrtcPub) {
        const same = !geo.countryCode || !item.countryCode || item.countryCode === geo.countryCode;
        webrtcRows.push(`
          <div class="probe-row">
            <div>
              <div class="probe-ip">${escapeHtml(item.ip)}</div>
              <div class="probe-meta">${escapeHtml([item.country, item.city, item.isp].filter(Boolean).join(' · ') || t('webrtcPubFallback'))}</div>
            </div>
            <span class="tag-badge ${same ? 'tag-good' : 'tag-bad'}">${escapeHtml(same ? t('webrtcSame') : t('webrtcLeak'))}</span>
          </div>
        `);
      }
      for (const lip of webrtcRaw.localIps) {
        webrtcRows.push(`
          <div class="probe-row">
            <div>
              <div class="probe-ip">${escapeHtml(lip)}</div>
              <div class="probe-meta">${escapeHtml(t('webrtcLocal'))}</div>
            </div>
            <span class="tag-badge tag-neutral">${escapeHtml(t('webrtcLocalTag'))}</span>
          </div>
        `);
      }
      for (const mdns of webrtcRaw.mdnsHosts) {
        webrtcRows.push(`
          <div class="probe-row">
            <div>
              <div class="probe-ip">${escapeHtml(mdns)}</div>
              <div class="probe-meta">${escapeHtml(t('webrtcMdns'))}</div>
            </div>
            <span class="tag-badge tag-info">${escapeHtml(t('webrtcMdnsTag'))}</span>
          </div>
        `);
      }

      if (webrtcRows.length === 0) {
        webrtcListEl.innerHTML = `<div class="empty-hint">${escapeHtml(webrtcRaw.supported ? t('webrtcNoLeak') : t('webrtcDisabled'))}</div>`;
        $('webrtcBadge').textContent = t('webrtcBadgeNone');
      } else {
        webrtcListEl.innerHTML = webrtcRows.join('');
        $('webrtcBadge').textContent = webrtcMismatch ? t('webrtcBadgeMismatch') : t('webrtcBadgeOk');
      }
    }

    // DNS 泄露渲染
    const dnsListEl = $('dnsList');
    if (isSearch) {
      dnsListEl.innerHTML = `<div class="empty-hint">${escapeHtml(t('dnsSkipped'))}</div>`;
      $('dnsBadge').textContent = t('dnsBadgeSkip');
    } else {
      const dnsResolvers = (data.dns && Array.isArray(data.dns.resolvers)) ? data.dns.resolvers : [];
      const baseRegion = (data.dns && data.dns.baseRegion) || '';
      const outlierCount = Number((data.dns && data.dns.outlierCount) || 0);

      if (dnsResolvers.length === 0) {
        dnsListEl.innerHTML = `<div class="empty-hint">${escapeHtml(t('dnsEmpty'))}</div>`;
        $('dnsBadge').textContent = t('dnsBadgeEmpty');
      } else {
        dnsListEl.innerHTML = dnsResolvers.map((d) => {
          const isBase = !baseRegion || d.locationKey === baseRegion;
          return `
            <div class="probe-row">
              <div>
                <div class="probe-ip">${escapeHtml(d.ip)}</div>
                <div class="probe-meta">${escapeHtml([d.country, d.city, d.isp].filter(Boolean).join(' · ') || t('dnsFallback'))}</div>
              </div>
              <span class="tag-badge ${isBase ? 'tag-good' : 'tag-warn'}">${escapeHtml(isBase ? t('dnsBaseTag')(d.countryCode) : t('dnsOutlierTag')(d.countryCode))}</span>
            </div>
          `;
        }).join('');
        $('dnsBadge').textContent = outlierCount > 0 ? t('dnsBadgeOutlier')(outlierCount) : t('dnsBadgeOk')(baseRegion);
      }
    }

    $('runtimeError').hidden = true;
  }

  // ---------------- 8. 主流程调度 ----------------
  async function runIpSearch(targetIp) {
    currentSearchIp = targetIp;
    $('ipResetBtn').hidden = false;
    $('runtimeError').hidden = true;

    try {
      const resp = await fetchRetry('api/analyze.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          skipCount: true,
          clientIp: targetIp,
          ippure: null,
          webrtcIps: [],
          dnsIps: [],
        }),
      }, 20000);

      if (!resp.ok) { let m = ""; try { m = (await resp.json()).error || ""; } catch (e) {} throw new Error(`HTTP ${resp.status} ${m}`); }
      const data = await resp.json();
      if (!data || !data.ok) throw new Error('Invalid response');
      renderResult(data, { ipv4: '', ipv6: '', ippure: null }, { supported: true, publicIps: [], localIps: [], mdnsHosts: [] }, true);
    } catch (err) {
      const errEl = $('runtimeError');
      errEl.textContent = t('errRequest')(/abort|fetch/i.test(err.message || '') ? 'Timeout/Network, retry' : (err.message || 'PHP 8.1+'));
      errEl.hidden = false;
      lastMainIp = targetIp;
      applyMaskedDisplay();
    }
  }

  async function runFullDetection() {
    currentSearchIp = '';
    siteProbeRunId++;
    siteProbeStarted = false;
    siteProbeResults = {};
    siteProbeContext = { ...siteProbeContext, isSearch: false };
    $('ipResetBtn').hidden = true;
    $('ipSearchError').hidden = true;
    $('runtimeError').hidden = true;
    renderSiteProbes();

    const [fp, dualStack, webrtcRaw, dnsIps] = await Promise.all([
      collectFingerprint(),
      probeDualStackAndIpPure(),
      probeWebRTC(),
      probeDnsResolvers(),
    ]);

    renderFingerprint(fp);

    const clientIp = (dualStack.ippure && dualStack.ippure.ip) || dualStack.ipv4 || dualStack.ipv6 || '';

    try {
      const resp = await fetchRetry('api/analyze.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          skipCount: true,
          clientIp,
          ippure: dualStack.ippure,
          webrtcIps: webrtcRaw.publicIps,
          dnsIps,
        }),
      }, 20000);

      if (!resp.ok) { let m = ""; try { m = (await resp.json()).error || ""; } catch (e) {} throw new Error(`HTTP ${resp.status} ${m}`); }
      const data = await resp.json();
      if (!data || !data.ok) throw new Error('Invalid response');
      renderResult(data, dualStack, webrtcRaw, false);
    } catch (err) {
      const errEl = $('runtimeError');
      errEl.textContent = t('errRequest')(/abort|fetch/i.test(err.message || '') ? 'Timeout/Network, retry' : (err.message || 'PHP 8.1+'));
      errEl.hidden = false;
      if (clientIp) {
        lastMainIp = clientIp;
        applyMaskedDisplay();
      }
    }
  }

  function initActions() {
    const maskBtn = $('toggleIpMaskBtn');
    if (maskBtn) {
      maskBtn.addEventListener('click', () => {
        ipMasked = !ipMasked;
        applyMaskedDisplay();
      });
    }

    const copyBtn = $('copyIpBtn');
    if (copyBtn) {
      copyBtn.addEventListener('click', async () => {
        if (!lastMainIp) return;
        try {
          await navigator.clipboard.writeText(lastMainIp);
          copyBtn.textContent = t('copied');
          setTimeout(() => { copyBtn.textContent = t('copy'); }, 1500);
        } catch (_) {}
      });
    }

    const recheckBtn = $('recheckBtn');
    if (recheckBtn) {
      recheckBtn.addEventListener('click', () => {
        if (currentSearchIp) runIpSearch(currentSearchIp);
        else runFullDetection();
      });
    }

    const feedbackBtn = $('feedbackJumpBtn');
    if (feedbackBtn) {
      feedbackBtn.addEventListener('click', () => {
        window.scrollTo({ top: document.documentElement.scrollHeight, behavior: 'smooth' });
      });
    }

    const siteTestJumpBtn = $('siteTestJumpBtn');
    if (siteTestJumpBtn) {
      siteTestJumpBtn.addEventListener('click', () => {
        const card = $('siteProbeCard');
        if (card) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    }

    const siteProbeRetestBtn = $('siteProbeRetestBtn');
    if (siteProbeRetestBtn) {
      siteProbeRetestBtn.addEventListener('click', () => {
        if (!siteProbeContext.isSearch) runSiteProbes();
        else renderSiteProbes();
      });
    }

    const searchForm = $('ipSearchForm');
    const searchInput = $('ipSearchInput');
    const searchError = $('ipSearchError');
    const resetBtn = $('ipResetBtn');

    if (searchForm && searchInput) {
      searchForm.addEventListener('submit', (ev) => {
        ev.preventDefault();
        const raw = searchInput.value.trim();
        if (!raw) {
          searchError.textContent = t('errEmptyIp');
          searchError.hidden = false;
          return;
        }
        if (!isValidIp(raw)) {
          searchError.textContent = t('errInvalidIp');
          searchError.hidden = false;
          return;
        }
        searchError.hidden = true;
        runIpSearch(raw);
      });
    }

    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        if (searchInput) searchInput.value = '';
        searchError.hidden = true;
        runFullDetection();
      });
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    initThemeToggle();
    initLangToggle();
    initActions();
    applyStaticI18n();
    runFullDetection();
  });
})();
