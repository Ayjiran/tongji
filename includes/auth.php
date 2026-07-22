<?php
/**
 * 用户认证与注册
 */

class HYS_Auth {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function login($username, $password) {
        $user = $this->db->fetchRow(
            "SELECT * FROM hys_users WHERE username = ? LIMIT 1",
            [$username]
        );
        if (!$user) return false;
        if (!password_verify($password, $user->password)) return false;
        $_SESSION['hys_user_id']   = $user->id;
        $_SESSION['hys_username']  = $user->username;
        $_SESSION['hys_logged_in'] = true;
        return true;
    }

    public function logout() {
        session_destroy();
    }

    public function isLoggedIn() {
        return !empty($_SESSION['hys_logged_in']);
    }

    public function getUserId() {
        return $_SESSION['hys_user_id'] ?? 0;
    }

    public function getUsername() {
        return $_SESSION['hys_username'] ?? '';
    }

    public function isAdmin() {
        return $this->getUserId() === 1;
    }

    public function changePassword($oldPass, $newPass) {
        $user = $this->db->fetchRow("SELECT * FROM hys_users WHERE id = ?", [$this->getUserId()]);
        if (!$user || !password_verify($oldPass, $user->password)) return false;
        $hash = password_hash($newPass, PASSWORD_BCRYPT);
        $this->db->update('hys_users', ['password' => $hash], ['id' => $this->getUserId()]);
        return true;
    }

    public function register($username, $password, $ip) {
        // 检查用户名
        $existing = $this->db->fetchRow("SELECT id FROM hys_users WHERE username = ?", [$username]);
        if ($existing) return ['success' => false, 'message' => '用户名已存在'];

        // IP 限制：24 小时内同 IP 只能注册 1 次
        $cutoff = date('Y-m-d H:i:s', strtotime('-24 hours'));
        $recent = $this->db->fetchVar(
            "SELECT COUNT(*) FROM hys_registrations WHERE ip = ? AND created_at >= ?",
            [$ip, $cutoff]
        );
        if ($recent > 0) {
            return ['success' => false, 'message' => '该 IP 24 小时内已注册过，请稍后再试'];
        }

        try {
            $this->db->getPDO()->beginTransaction();

            $hash = password_hash($password, PASSWORD_BCRYPT);
            $now = date('Y-m-d H:i:s');
            $this->db->insert('hys_users', [
                'username'   => $username,
                'password'   => $hash,
                'created_at' => $now,
            ]);
            $userId = $this->db->getPDO()->lastInsertId();

            // 记录注册日志
            $this->db->insert('hys_registrations', [
                'user_id'    => $userId,
                'ip'         => $ip,
                'created_at' => $now,
            ]);

            $this->db->getPDO()->commit();

            // 自动登录
            $_SESSION['hys_user_id']   = $userId;
            $_SESSION['hys_username']  = $username;
            $_SESSION['hys_logged_in'] = true;

            return ['success' => true, 'message' => '注册成功'];
        } catch (Exception $e) {
            $this->db->getPDO()->rollBack();
            return ['success' => false, 'message' => '注册失败：' . $e->getMessage()];
        }
    }

    public function getAvatar() {
        try {
            $user = $this->db->fetchRow(
                "SELECT avatar FROM hys_users WHERE id = ?",
                [$this->getUserId()]
            );
            return ($user && !empty($user->avatar)) ? $user->avatar : '';
        } catch (\Exception $e) {
            return '';
        }
    }

    public function setAvatar($url) {
        try {
            $this->db->update('hys_users', ['avatar' => $url], ['id' => $this->getUserId()]);
        } catch (\Exception $e) {
            return false;
        }
        return true;
    }

    public function getAllUsers() {
        try {
            return $this->db->fetchAll(
                "SELECT id, username, avatar, created_at FROM hys_users ORDER BY id ASC"
            ) ?: [];
        } catch (\Exception $e) {
            // avatar 列不存在时降级
            return $this->db->fetchAll(
                "SELECT id, username, '' as avatar, created_at FROM hys_users ORDER BY id ASC"
            ) ?: [];
        }
    }

    public function getUserById($id) {
        try {
            return $this->db->fetchRow(
                "SELECT id, username, avatar, created_at FROM hys_users WHERE id = ?",
                [$id]
            );
        } catch (\Exception $e) {
            return $this->db->fetchRow(
                "SELECT id, username, '' as avatar, created_at FROM hys_users WHERE id = ?",
                [$id]
            );
        }
    }
}
