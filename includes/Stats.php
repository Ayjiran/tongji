<?php
/**
 * 统计核心类 - 从 WordPress 版本移植，去除 WP 依赖
 */

class HYS_Stats {
    private $db;
    private $siteId = null;
    private $allowedSiteIds = null; // null=all sites, []=empty, [1,2]=filtered

    public function __construct($db, $siteId = null, $allowedSiteIds = null) {
        $this->db = $db;
        $this->siteId = $siteId;
        $this->allowedSiteIds = $allowedSiteIds;
    }

    public function setSiteId($siteId) {
        $this->siteId = $siteId;
    }

    /**
     * 记录访问
     */
    public function track_visit($input) {
        $ua  = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $is_bot = $this->is_bot_ua($ua);
        $ip  = $this->get_client_ip();
        $today = date('Y-m-d');
        $now   = date('Y-m-d H:i:s');

        $ua_info = $this->parse_user_agent($ua);

        $session_id = $input['session_id'] ?? '';
        if (empty($session_id)) {
            $session_id = 'hys_' . md5($ip . $ua . $today);
        }

        $referer = $input['referer'] ?? '';
        $request_uri = $input['request_uri'] ?? '/';
        $screen = $input['screen'] ?? '';
        $color  = $input['color'] ?? '';
        $lang   = $input['lang'] ?? '';
        $keyword = $this->extract_keyword($referer);

        $is_new = $this->is_new_visitor_today($ip, $today);

        // ip2region 本地 IP 库查询
        $geo = hys_ip2region($ip);

        $this->db->insert('hys_stats_stats', [
            'site_id'          => $this->siteId,
            'session_id'       => $session_id,
            'ip'               => $ip,
            'user_agent'       => $ua,
            'referer'          => $referer,
            'request_uri'      => $request_uri,
            'browser'          => $ua_info['browser'],
            'os'               => $ua_info['os'],
            'device'           => $ua_info['device'],
            'screen_resolution'=> $screen,
            'color_depth'      => $color,
            'language'         => $lang,
            'country'          => $geo['country'],
            'region'           => $geo['region'],
            'city'             => $geo['city'],
            'search_keyword'   => $keyword,
            'is_new'           => $is_new ? 1 : 0,
            'is_bot'           => $is_bot ? 1 : 0,
            'visit_date'       => $today,
            'visit_time'       => $now,
        ]);

        $this->update_session_tracking($session_id, $ip, $request_uri);
        return true;
    }

    public function update_session($input) {
        $session_id = $input['session_id'] ?? '';
        if (empty($session_id)) return;
        $ip = $this->get_client_ip();
        $request_uri = $input['request_uri'] ?? '/';
        $this->update_session_tracking($session_id, $ip, $request_uri);
    }

    private function update_session_tracking($session_id, $ip, $request_uri) {
        $today = date('Y-m-d');
        $now   = date('Y-m-d H:i:s');

        $existing = $this->db->fetchRow(
            "SELECT * FROM hys_stats_sessions WHERE session_id = ?",
            [$session_id]
        );

        if ($existing) {
            $path = json_decode($existing->visit_path, true) ?: [];
            if (!in_array($request_uri, $path)) {
                $path[] = $request_uri;
            }
            $page_count = count($path);
            $is_bounce  = $page_count <= 1 ? 1 : 0;
            $duration   = max(0, strtotime($now) - strtotime($existing->session_time));

            $this->db->update('hys_stats_sessions', [
                'visit_path'    => json_encode($path),
                'page_count'    => $page_count,
                'total_duration'=> $duration,
                'exit_page'     => $request_uri,
                'is_bounce'     => $is_bounce,
                'updated_time'  => $now,
            ], ['session_id' => $session_id]);
        } else {
            $path = [$request_uri];
            $this->db->insert('hys_stats_sessions', [
                'site_id'      => $this->siteId,
                'session_id'   => $session_id,
                'ip'           => $ip,
                'visit_path'   => json_encode($path),
                'page_count'   => 1,
                'total_duration'=> 0,
                'entry_page'   => $request_uri,
                'exit_page'    => $request_uri,
                'is_bounce'    => 1,
                'session_date' => $today,
                'session_time' => $now,
                'updated_time' => $now,
            ]);
        }
    }

    // ===== 统计查询 =====

    public function get_overview($start = null, $end = null) {
        $where = $this->date_where($start, $end);
        $total_pv = $this->db->fetchVar("SELECT COUNT(*) FROM hys_stats_stats WHERE {$where}");
        $total_ip = $this->db->fetchVar("SELECT COUNT(DISTINCT ip) FROM hys_stats_stats WHERE {$where}");
        $total_uv = $this->db->fetchVar("SELECT SUM(is_new) FROM hys_stats_stats WHERE {$where}");
        return ['total_pv' => (int)$total_pv, 'total_uv' => (int)$total_uv, 'total_ip' => (int)$total_ip];
    }

    /**
     * 两站对比
     */
    public function compare_sites($siteIdA, $siteIdB, $start = null, $end = null) {
        $a = $this->get_site_period($siteIdA, $start, $end);
        $b = $this->get_site_period($siteIdB, $start, $end);
        $siteMgr = new HYS_Site($this->db);
        $sa = $siteMgr->getById($siteIdA);
        $sb = $siteMgr->getById($siteIdB);
        return [
            'site_a'       => $a,
            'site_b'       => $b,
            'site_a_label' => $sa ? $sa->name : '站点A',
            'site_b_label' => $sb ? $sb->name : '站点B',
        ];
    }

    private function get_site_period($siteId, $start, $end) {
        $where = "site_id = " . (int)$siteId;
        if ($start) $where .= " AND visit_date >= '$start'";
        if ($end)   $where .= " AND visit_date <= '$end'";
        $pv  = (int)($this->db->fetchVar("SELECT COUNT(*) FROM hys_stats_stats WHERE {$where}") ?: 0);
        $uv  = (int)($this->db->fetchVar("SELECT COALESCE(SUM(is_new),0) FROM hys_stats_stats WHERE {$where}") ?: 0);
        $ip  = (int)($this->db->fetchVar("SELECT COUNT(DISTINCT ip) FROM hys_stats_stats WHERE {$where}") ?: 0);
        return ['total_pv' => $pv, 'total_uv' => $uv, 'total_ip' => $ip];
    }

    public function get_today_overview() {
        $today = date('Y-m-d');
        $scope = $this->site_filter_sql();
        $total_pv = $this->db->fetchVar("SELECT COUNT(*) FROM hys_stats_stats WHERE visit_date = ? {$scope}", [$today]);
        $total_ip = $this->db->fetchVar("SELECT COUNT(DISTINCT ip) FROM hys_stats_stats WHERE visit_date = ? {$scope}", [$today]);
        $total_uv = $this->db->fetchVar("SELECT SUM(is_new) FROM hys_stats_stats WHERE visit_date = ? {$scope}", [$today]);
        $online   = $this->get_online_visitors();
        $bounce   = $this->get_bounce_rate($today, $today);
        $bots     = $this->db->fetchVar("SELECT COUNT(*) FROM hys_stats_stats WHERE visit_date = ? AND is_bot = 1 {$scope}", [$today]);
        return [
            'today_pv'  => (int)$total_pv,
            'today_uv'  => (int)$total_uv,
            'today_ip'  => (int)$total_ip,
            'new_visitors' => (int)$total_uv,
            'online'    => (int)$online,
            'bounce_rate'=> round($bounce, 1),
            'bots'      => (int)$bots,
        ];
    }

    public function get_daily_stats($start = null, $end = null) {
        if (!$start) $start = date('Y-m-d', strtotime('-30 days'));
        if (!$end)   $end   = date('Y-m-d');
        $scope = $this->site_filter_sql();
        return $this->db->fetchAll(
            "SELECT visit_date, COUNT(*) as pv, SUM(is_new) as uv, COUNT(DISTINCT ip) as ip_count
             FROM hys_stats_stats WHERE visit_date BETWEEN ? AND ? {$scope}
             GROUP BY visit_date ORDER BY visit_date ASC", [$start, $end]
        ) ?: [];
    }

    public function get_top_pages($limit = 10, $start = null, $end = null) {
        $where = $this->date_where($start, $end);
        return $this->db->fetchAll(
            "SELECT request_uri, COUNT(*) as count FROM hys_stats_stats
             WHERE {$where} GROUP BY request_uri ORDER BY count DESC LIMIT ?", [$limit]
        ) ?: [];
    }

    public function get_browser_distribution($start = null, $end = null) {
        $where = $this->date_where($start, $end);
        return $this->db->fetchAll("SELECT browser, COUNT(*) as count FROM hys_stats_stats WHERE {$where} GROUP BY browser ORDER BY count DESC LIMIT 10") ?: [];
    }

    public function get_os_distribution($start = null, $end = null) {
        $where = $this->date_where($start, $end);
        return $this->db->fetchAll("SELECT os, COUNT(*) as count FROM hys_stats_stats WHERE {$where} GROUP BY os ORDER BY count DESC LIMIT 10") ?: [];
    }

    public function get_device_distribution($start = null, $end = null) {
        $where = $this->date_where($start, $end);
        return $this->db->fetchAll("SELECT device, COUNT(*) as count FROM hys_stats_stats WHERE {$where} GROUP BY device ORDER BY count DESC LIMIT 10") ?: [];
    }

    public function get_hourly_distribution($start = null, $end = null) {
        $where = $this->date_where($start, $end);
        return $this->db->fetchAll("SELECT HOUR(visit_time) as hour, COUNT(*) as count FROM hys_stats_stats WHERE {$where} GROUP BY HOUR(visit_time) ORDER BY hour ASC") ?: [];
    }

    public function get_referer_stats($limit = 20, $start = null, $end = null) {
        $where = "referer != '' AND referer IS NOT NULL";
        if ($start) $where .= " AND visit_date >= '$start'";
        if ($end)   $where .= " AND visit_date <= '$end'";
        $where .= $this->site_filter_sql();
        return $this->db->fetchAll(
            "SELECT referer, COUNT(*) as count FROM hys_stats_stats WHERE {$where} GROUP BY referer ORDER BY count DESC LIMIT ?", [$limit]
        ) ?: [];
    }

    public function get_recent_visits($limit = 50, $start = null, $end = null, $page = null) {
        $where = $this->date_where($start, $end);

        if ($page === null) {
            // 兼容旧调用：不分页
            return $this->db->fetchAll(
                "SELECT * FROM hys_stats_stats WHERE {$where} ORDER BY visit_time DESC LIMIT ?", [$limit]
            ) ?: [];
        }

        // 分页模式：每页 $limit 条
        $perPage = max(1, (int)$limit);
        $page    = max(1, (int)$page);
        $offset  = ($page - 1) * $perPage;

        $total = (int)($this->db->fetchVar(
            "SELECT COUNT(*) FROM hys_stats_stats WHERE {$where}"
        ) ?: 0);

        $data = $this->db->fetchAll(
            "SELECT * FROM hys_stats_stats WHERE {$where} ORDER BY visit_time DESC LIMIT ? OFFSET ?",
            [$perPage, $offset]
        ) ?: [];

        return [
            'data'        => $data,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => max(1, (int)ceil($total / $perPage)),
        ];
    }

    public function get_online_visitors() {
        $threshold = date('Y-m-d H:i:s', strtotime('-5 minutes'));
        $scope = $this->site_filter_sql();
        return (int)$this->db->fetchVar(
            "SELECT COUNT(DISTINCT ip) FROM hys_stats_stats WHERE visit_time >= ? {$scope}", [$threshold]
        ) ?: 0;
    }

    public function get_geo_distribution($start = null, $end = null) {
        $where = $this->date_where($start, $end);
        $where .= " AND country != ''";
        return $this->db->fetchAll("SELECT country, region, city, COUNT(*) as count FROM hys_stats_stats WHERE {$where} GROUP BY country, region, city ORDER BY count DESC LIMIT 30") ?: [];
    }

    /**
     * 地区访问统计 Top10
     */
    public function get_region_stats($site_id = null, $date_from = null, $date_to = null) {
        $where = '1=1';
        if ($site_id) $where .= " AND site_id = " . (int)$site_id;
        else $where .= $this->site_filter_sql();
        if ($date_from) $where .= " AND visit_date >= '$date_from'";
        if ($date_to)   $where .= " AND visit_date <= '$date_to'";
        return $this->db->fetchAll(
            "SELECT region, COUNT(*) as count FROM hys_stats_stats WHERE {$where} AND region != '' GROUP BY region ORDER BY count DESC LIMIT 10"
        ) ?: [];
    }

    public function get_resolution_stats($start = null, $end = null) {
        $where = $this->date_where($start, $end);
        $where .= " AND screen_resolution != ''";
        return $this->db->fetchAll("SELECT screen_resolution, COUNT(*) as count FROM hys_stats_stats WHERE {$where} GROUP BY screen_resolution ORDER BY count DESC LIMIT 15") ?: [];
    }

    public function get_color_depth_stats($start = null, $end = null) {
        $where = $this->date_where($start, $end);
        $where .= " AND color_depth != ''";
        return $this->db->fetchAll("SELECT color_depth, COUNT(*) as count FROM hys_stats_stats WHERE {$where} GROUP BY color_depth ORDER BY count DESC LIMIT 10") ?: [];
    }

    public function get_language_stats($start = null, $end = null) {
        $where = $this->date_where($start, $end);
        $where .= " AND language != ''";
        return $this->db->fetchAll("SELECT language, COUNT(*) as count FROM hys_stats_stats WHERE {$where} GROUP BY language ORDER BY count DESC LIMIT 15") ?: [];
    }

    public function get_bot_stats($start = null, $end = null) {
        $where = "is_bot = 1";
        if ($start) $where .= " AND visit_date >= '$start'";
        if ($end)   $where .= " AND visit_date <= '$end'";
        $where .= $this->site_filter_sql();
        $total = (int)$this->db->fetchVar("SELECT COUNT(*) FROM hys_stats_stats WHERE {$where}");
        $by_bot = $this->db->fetchAll("SELECT browser as bot_name, COUNT(*) as count FROM hys_stats_stats WHERE {$where} GROUP BY browser ORDER BY count DESC LIMIT 10") ?: [];
        return ['total' => $total, 'by_bot' => $by_bot];
    }

    public function get_search_keywords($start = null, $end = null) {
        $where = "search_keyword != ''";
        if ($start) $where .= " AND visit_date >= '$start'";
        if ($end)   $where .= " AND visit_date <= '$end'";
        $where .= $this->site_filter_sql();
        return $this->db->fetchAll("SELECT search_keyword, COUNT(*) as count FROM hys_stats_stats WHERE {$where} GROUP BY search_keyword ORDER BY count DESC LIMIT 20") ?: [];
    }

    public function get_bounce_rate($start = null, $end = null) {
        $where = $this->date_where($start, $end, 'session_date');
        $total  = (int)$this->db->fetchVar("SELECT COUNT(*) FROM hys_stats_sessions WHERE {$where}");
        $bounce = (int)$this->db->fetchVar("SELECT COUNT(*) FROM hys_stats_sessions WHERE {$where} AND is_bounce = 1");
        return $total > 0 ? round(($bounce / $total) * 100, 1) : 0;
    }

    public function get_new_vs_returning($start = null, $end = null) {
        $where = $this->date_where($start, $end);
        $new = (int)$this->db->fetchVar("SELECT SUM(is_new) FROM hys_stats_stats WHERE {$where}");
        $total = (int)$this->db->fetchVar("SELECT COUNT(*) FROM hys_stats_stats WHERE {$where}");
        $returning = $total - $new;
        return ['new' => $new, 'returning' => max(0, $returning)];
    }

    public function get_visitor_loyalty($start = null, $end = null) {
        $where = $this->date_where($start, $end);
        $rows = $this->db->fetchAll(
            "SELECT ip, COUNT(DISTINCT visit_date) as days
             FROM hys_stats_stats WHERE {$where}
             GROUP BY ip"
        ) ?: [];

        $distribution = ['once' => 0, '2to5' => 0, '6to10' => 0, 'over10' => 0];
        foreach ($rows as $row) {
            $d = (int)$row->days;
            if ($d === 1) $distribution['once']++;
            elseif ($d <= 5) $distribution['2to5']++;
            elseif ($d <= 10) $distribution['6to10']++;
            else $distribution['over10']++;
        }
        return $distribution;
    }

    public function get_peak_hour($start = null, $end = null) {
        $where = $this->date_where($start, $end);
        $peak = $this->db->fetchRow(
            "SELECT HOUR(visit_time) as hour, COUNT(*) as count
             FROM hys_stats_stats WHERE {$where}
             GROUP BY HOUR(visit_time) ORDER BY count DESC LIMIT 1"
        );
        return $peak ? (int)$peak->hour : -1;
    }
    public function get_visit_paths($limit = 20, $start = null, $end = null) {
        $where = $this->date_where($start, $end, 'session_date');
        return $this->db->fetchAll(
            "SELECT session_id, ip, visit_path, page_count, entry_page, exit_page FROM hys_stats_sessions
             WHERE {$where} ORDER BY updated_time DESC LIMIT ?", [$limit]
        ) ?: [];
    }

    public function get_compare($start1, $end1, $start2, $end2) {
        return [
            'period1' => $this->get_overview($start1, $end1),
            'period2' => $this->get_overview($start2, $end2),
            'period1_label' => "$start1 ~ $end1",
            'period2_label' => "$start2 ~ $end2",
        ];
    }

    /**
     * 多站点统计摘要（用于站点列表卡片）
     * @param int $userId 可选，按用户过滤（管理员传 0 看全部）
     */
    public function get_sites_summary($userId = 0) {
        $today = date('Y-m-d');
        $userFilter = ($userId > 0) ? " AND s.user_id = " . (int)$userId : '';
        $sql = "SELECT s.id, s.name, s.url, s.site_key, s.created_at,
            COALESCE(t.pv, 0) as today_pv,
            COALESCE(t.uv, 0) as today_uv,
            COALESCE(t.ip, 0) as today_ip,
            COALESCE(a.pv, 0) as total_pv,
            COALESCE(a.uv, 0) as total_uv,
            COALESCE(a.ip, 0) as total_ip
        FROM hys_sites s
        LEFT JOIN (
            SELECT site_id, COUNT(*) as pv, SUM(is_new) as uv, COUNT(DISTINCT ip) as ip
            FROM hys_stats_stats WHERE visit_date = ?
            GROUP BY site_id
        ) t ON s.id = t.site_id
        LEFT JOIN (
            SELECT site_id, COUNT(*) as pv, SUM(is_new) as uv, COUNT(DISTINCT ip) as ip
            FROM hys_stats_stats GROUP BY site_id
        ) a ON s.id = a.site_id
        WHERE 1=1 {$userFilter}
        ORDER BY a.pv DESC";
        $rows = $this->db->fetchAll($sql, [$today]) ?: [];
        $result = [];
        foreach ($rows as $row) {
            $result[$row->id] = $row;
        }
        return $result;
    }

    /**
     * 来源分布（带域名归并）
     */
    public function get_referer_distribution($limit = 10, $start = null, $end = null) {
        $where = $this->date_where($start, $end);
        $where .= " AND referer != '' AND referer IS NOT NULL";
        return $this->db->fetchAll(
            "SELECT referer, COUNT(*) as count FROM hys_stats_stats WHERE {$where} GROUP BY referer ORDER BY count DESC LIMIT ?",
            [$limit]
        ) ?: [];
    }

    /**
     * 每小时 PV + UV（折线图专用）
     */
    public function get_hourly_pv_uv($start = null, $end = null) {
        $where = $this->date_where($start, $end);
        return $this->db->fetchAll(
            "SELECT HOUR(visit_time) as hour, COUNT(*) as pv, COALESCE(SUM(is_new), 0) as uv
             FROM hys_stats_stats WHERE {$where}
             GROUP BY HOUR(visit_time) ORDER BY hour ASC"
        ) ?: [];
    }

    // ===== 数据操作 =====

    public function delete_data($start, $end) {
        $d1 = $this->db->query("DELETE FROM hys_stats_stats WHERE visit_date BETWEEN ? AND ?", [$start, $end]);
        $d2 = $this->db->query("DELETE FROM hys_stats_sessions WHERE session_date BETWEEN ? AND ?", [$start, $end]);
        return ['stats' => $d1->rowCount(), 'sessions' => $d2->rowCount()];
    }

    public function export_csv($start = null, $end = null) {
        $where = $this->date_where($start, $end);
        $results = $this->db->fetchAll("SELECT * FROM hys_stats_stats WHERE {$where} ORDER BY visit_time DESC", [], true);
        if (empty($results)) return false;
        $output = fopen('php://temp', 'r+');
        fputcsv($output, ['ID','SiteID','Session','IP','UA','Referer','URI','Browser','OS','Device','Screen','ColorDepth','Language','Country','Region','City','Keyword','IsNew','IsBot','Date','Time']);
        foreach ($results as $row) {
            fputcsv($output, (array)$row);
        }
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        return "\xEF\xBB\xBF" . $csv;
    }

    /**
     * IP 归属地查询 (ip-api.com)
     */
    public function lookup_ip($ip) {
        $cacheKey = 'hys_ip_' . md5($ip);
        $cached = $this->db->fetchRow("SELECT `value` FROM hys_cache WHERE `key` = ?", [$cacheKey]);
        if ($cached) return json_decode($cached->value, true);

        $url = "http://ip-api.com/json/{$ip}?fields=country,regionName,city&lang=zh-CN";
        $ctx = stream_context_create(['http' => ['timeout' => 5]]);
        $body = @file_get_contents($url, false, $ctx);
        if (!$body) return null;

        $data = json_decode($body, true);
        if (!$data || ($data['status'] ?? '') === 'fail') return null;

        $result = [
            'country' => $data['country'] ?? '',
            'region'  => $data['regionName'] ?? '',
            'city'    => $data['city'] ?? '',
        ];
        $this->db->insert('hys_cache', ['key' => $cacheKey, 'value' => json_encode($result), 'expire' => time() + 86400]);
        return $result;
    }

    // ===== 内部工具 =====

    /**
     * 站点过滤 SQL 片段
     * 优先级：$this->siteId > $this->allowedSiteIds > 不限
     */
    private function site_filter_sql() {
        if ($this->siteId) {
            return " AND site_id = " . (int)$this->siteId;
        }
        if (is_array($this->allowedSiteIds)) {
            if (empty($this->allowedSiteIds)) return " AND 1=0";
            return " AND site_id IN (" . implode(',', array_map('intval', $this->allowedSiteIds)) . ")";
        }
        return '';
    }

    private function date_where($start, $start2 = null, $col = 'visit_date') {
        $where = '1=1';
        if ($start) $where .= " AND {$col} >= '$start'";
        if ($start2) $where .= " AND {$col} <= '$start2'";
        $where .= $this->site_filter_sql();
        return $where;
    }

    private function get_client_ip() {
        $headers = ['HTTP_CLIENT_IP','HTTP_X_FORWARDED_FOR','HTTP_X_FORWARDED','HTTP_X_CLUSTER_CLIENT_IP','HTTP_FORWARDED_FOR','HTTP_FORWARDED','REMOTE_ADDR'];
        foreach ($headers as $key) {
            if (!empty($_SERVER[$key])) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
                }
            }
        }
        return '0.0.0.0';
    }

    private function is_new_visitor_today($ip, $today) {
        $count = $this->db->fetchVar(
            "SELECT COUNT(*) FROM hys_stats_stats WHERE ip = ? AND visit_date = ?", [$ip, $today]
        );
        return $count == 0;
    }

    private function is_bot_ua($ua) {
        $bots = ['bot','spider','crawler','slurp','bingpreview','facebookexternalhit','googlebot','baiduspider','sogou','yisou','360spider','bytespider','petalbot','ahrefsbot','semrush','dotbot','mj12bot'];
        foreach ($bots as $bot) {
            if (stripos($ua, $bot) !== false) return true;
        }
        return false;
    }

    private function extract_keyword($referer) {
        if (empty($referer)) return '';
        $engines = [
            'google' => ['q'],
            'bing'   => ['q'],
            'baidu'  => ['wd', 'word'],
            'sogou'  => ['query'],
            '360'    => ['q'],
            'yahoo'  => ['p'],
        ];
        $parsed = parse_url($referer);
        if (!$parsed || empty($parsed['host'])) return '';
        $host = $parsed['host'];
        foreach ($engines as $engine => $params) {
            if (stripos($host, $engine) !== false) {
                parse_str($parsed['query'] ?? '', $query);
                foreach ($params as $p) {
                    if (!empty($query[$p])) return mb_substr(urldecode($query[$p]), 0, 200);
                }
            }
        }
        return '';
    }

    private function parse_user_agent($ua) {
        $browser = 'Other'; $os = 'Other'; $device = 'Desktop';

        $browsers = ['Edg/'=>'Edge','Edge/'=>'Edge','OPR/'=>'Opera','Chrome/'=>'Chrome','Safari/'=>'Safari','Firefox/'=>'Firefox','MSIE'=>'IE','Trident'=>'IE'];
        foreach ($browsers as $k => $v) {
            if (stripos($ua, $k) !== false) { $browser = $v; break; }
        }
        if ($browser === 'Chrome' && stripos($ua, 'Chrome') !== false && stripos($ua, 'Edg') === false && stripos($ua, 'OPR') === false) {
            // keep Chrome
        } elseif ($browser === 'Safari' && stripos($ua, 'Chrome') !== false) {
            $browser = 'Chrome';
        }

        $os_list = ['Windows NT 10'=>'Windows 10','Windows NT 6.3'=>'Windows 8.1','Windows NT 6.2'=>'Windows 8','Windows NT 6.1'=>'Windows 7','Windows NT 6.0'=>'Windows Vista','Windows NT 5.1'=>'Windows XP','Mac OS X'=>'macOS','Linux'=>'Linux','Android'=>'Android','iPhone'=>'iOS','iPad'=>'iOS','CrOS'=>'Chrome OS'];
        foreach ($os_list as $k => $v) {
            if (stripos($ua, $k) !== false) { $os = $v; break; }
        }

        if (stripos($ua, 'Mobile') !== false || stripos($ua, 'Android') !== false) $device = 'Mobile';
        elseif (stripos($ua, 'iPad') !== false || stripos($ua, 'Tablet') !== false) $device = 'Tablet';

        return compact('browser', 'os', 'device');
    }
}
