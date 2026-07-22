/**
 * 幻隐网站统计 - 前端嵌入追踪脚本 v1.0.0
 * 采用 _hys.push 队列模式，支持异步加载
 * 此文件由 API 动态生成，根据 site_key 返回定制化追踪代码
 */
(function() {
    'use strict';

    var SITE_KEY = '<?php echo $site_key; ?>';
    var API_URL  = '<?php echo $api_url; ?>';

    var sessionId = null;
    var lastUri   = null;
    var autoTrack = true;

    // ============================================================
    // _hys 队列处理（参考百度统计 _hmt.push 模式）
    // ============================================================
    var _hys = window._hys || (window._hys = []);
    var queued = _hys.slice();
    _hys.push = function(cmd) {
        handleCommand(cmd);
    };

    function handleCommand(cmd) {
        if (!cmd || !cmd.length) return;
        var action = cmd[0];
        switch (action) {
            case '_setAutoTrack':
                autoTrack = !!cmd[1];
                break;
            case '_trackPageview':
                trackVisit();
                break;
            case '_setCustomVar':
                // 预留：自定义变量
                break;
        }
    }

    for (var i = 0; i < queued.length; i++) {
        handleCommand(queued[i]);
    }
    // ============================================================

    function getSessionId() {
        var key = 'hys_sid_' + SITE_KEY.substring(0, 8);
        var sid = sessionStorage.getItem(key);
        if (!sid) {
            sid = 'hys_' + Math.random().toString(36).substr(2, 16) + Date.now().toString(36);
            sessionStorage.setItem(key, sid);
        }
        return sid;
    }

    function send(data, isBeacon) {
        data.key = SITE_KEY;
        var formData = new FormData();
        for (var k in data) formData.append(k, data[k]);

        if (isBeacon && navigator.sendBeacon) {
            navigator.sendBeacon(API_URL, formData);
        } else {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', API_URL, true);
            xhr.send(formData);
        }
    }

    function trackVisit() {
        send({
            action: 'collect',
            session_id: sessionId,
            referer: document.referrer || '',
            request_uri: window.location.pathname + window.location.search,
            screen: screen.width + 'x' + screen.height,
            color: screen.colorDepth + '',
            lang: navigator.language || navigator.userLanguage || ''
        });
    }

    function trackPageChange() {
        var currentUri = window.location.pathname + window.location.search;
        if (currentUri !== lastUri) {
            lastUri = currentUri;
            trackVisit();
        }
    }

    if (autoTrack) {
        sessionId = getSessionId();
        lastUri   = window.location.pathname + window.location.search;
        trackVisit();

        window.addEventListener('beforeunload', function() {
            send({
                action: 'update_session',
                session_id: sessionId,
                request_uri: lastUri
            }, true);
        });

        // SPA 路由变化监听
        var _pushState = history.pushState;
        var _replaceState = history.replaceState;
        history.pushState = function() { _pushState.apply(this, arguments); setTimeout(trackPageChange, 100); };
        history.replaceState = function() { _replaceState.apply(this, arguments); setTimeout(trackPageChange, 100); };
        window.addEventListener('popstate', function() { setTimeout(trackPageChange, 100); });
    } else {
        // 禁用自动追踪时，等待用户通过 _hys.push(['_trackPageview']) 手动触发
        sessionId = getSessionId();
    }
})();
