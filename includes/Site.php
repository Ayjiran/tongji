<?php
/**
 * 站点管理
 */

class HYS_Site {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getAll($userId = 0) {
        if ($userId > 0) {
            return $this->db->fetchAll(
                "SELECT * FROM hys_sites WHERE user_id = ? ORDER BY id DESC",
                [$userId]
            ) ?: [];
        }
        return $this->db->fetchAll("SELECT * FROM hys_sites ORDER BY id DESC") ?: [];
    }

    public function getById($id) {
        return $this->db->fetchRow("SELECT * FROM hys_sites WHERE id = ?", [$id]);
    }

    public function getByKey($siteKey) {
        return $this->db->fetchRow("SELECT * FROM hys_sites WHERE site_key = ?", [$siteKey]);
    }

    public function create($name, $url, $userId = 0) {
        $key = $this->generateKey();
        $data = [
            'name'        => $name,
            'url'         => $url,
            'site_key'    => $key,
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ];
        if ($userId > 0) {
            $data['user_id'] = $userId;
        }
        $this->db->insert('hys_sites', $data);
        return $key;
    }

    public function update($id, $name, $url) {
        $this->db->update('hys_sites', [
            'name'       => $name,
            'url'        => $url,
            'updated_at' => date('Y-m-d H:i:s'),
        ], ['id' => $id]);
    }

    public function delete($id) {
        $site = $this->getById($id);
        if (!$site) return false;
        $this->db->delete('hys_stats_stats', ['site_id' => $id]);
        $this->db->delete('hys_stats_sessions', ['site_id' => $id]);
        $this->db->delete('hys_sites', ['id' => $id]);
        return true;
    }

    public function regenerateKey($id) {
        $key = $this->generateKey();
        $this->db->update('hys_sites', ['site_key' => $key, 'updated_at' => date('Y-m-d H:i:s')], ['id' => $id]);
        return $key;
    }

    private function generateKey() {
        return 'hys_' . bin2hex(random_bytes(12));
    }

    public function getEmbedCode($siteKey) {
        $baseUrl = rtrim((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']), '/');
        return '<script src="' . $baseUrl . '/api/track.js?key=' . $siteKey . '"></script>';
    }

    public function getStatsSummary($siteId) {
        $total = $this->db->fetchVar("SELECT COUNT(*) FROM hys_stats_stats WHERE site_id = ?", [$siteId]) ?: 0;
        $today = $this->db->fetchVar(
            "SELECT COUNT(*) FROM hys_stats_stats WHERE site_id = ? AND visit_date = ?",
            [$siteId, date('Y-m-d')]
        ) ?: 0;
        return ['total' => (int)$total, 'today' => (int)$today];
    }
}
