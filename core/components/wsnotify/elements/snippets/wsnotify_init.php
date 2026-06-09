<?php
/**
 * Сниппет для инициализации WSNotify WebSocket клиента
 * 
 * Параметры:
 * &channels - список каналов через запятую (по умолчанию все активные)
 * &debug - включить отладку (по умолчанию false)
 * &showNotifications - показывать уведомления (по умолчанию true)
 * &autoConnect - автоматически подключаться (по умолчанию true)
 */

// Проверяем, включены ли WebSocket уведомления
if (!$modx->getOption('wsnotify_enabled', null, false)) {
    return '';
}

// Получаем сервис WSNotify
$wsnotify = $modx->getService('wsnotify', 'WSNotify', MODX_CORE_PATH . 'components/wsnotify/model/');
if (!$wsnotify) {
    $modx->log(modX::LOG_LEVEL_ERROR, '[WSNotify] Service not available');
    return '';
}

// Параметры сниппета
$channels = $scriptProperties['channels'] ?? '';
$debug = (bool)($scriptProperties['debug'] ?? false);
$showNotifications = (bool)($scriptProperties['showNotifications'] ?? true);
$autoConnect = (bool)($scriptProperties['autoConnect'] ?? true);

// Получаем настройки WebSocket
$websocketUrl = $modx->getOption('wsnotify_websocket_url', null, 'http://localhost:3100');
$siteKey = $modx->getOption('wsnotify_site_key', null, 'default');

// Получаем данные пользователя
$userId = $modx->user->get('id');
$userGroups = [];

if ($userId > 0) {
    $groups = $modx->user->getUserGroups();
    foreach ($groups as $groupId => $groupData) {
        $group = $modx->getObject('modUserGroup', $groupId);
        if ($group) {
            $userGroups[] = $group->get('name');
        }
    }
}

// Получаем список каналов
$channelsList = [];
if (!empty($channels)) {
    $channelsList = array_map('trim', explode(',', $channels));
} else {
    // Получаем только каналы по умолчанию
    $defaultChannels = $wsnotify->getChannels(true);
    foreach ($defaultChannels as $channel) {
        $channelsList[] = $channel['name'];
    }
}

// Формируем конфигурацию для JavaScript
$config = [
    'url' => $websocketUrl,
    'siteKey' => $siteKey,
    'userId' => $userId,
    'userGroups' => $userGroups,
    'channels' => $channelsList,
    'debug' => $debug,
    'showNotifications' => $showNotifications,
    'autoConnect' => $autoConnect
];

// Путь к ресурсам
$assetsUrl = $modx->getOption('assets_url') . 'components/wsnotify/client/';

// Версия для cache-busting клиентских скриптов (mtime файлов): после деплоя
// браузер грузит свежий client/main.js (window.wsnotifyClient и т.п.), а не кэш.
$cliVer = max(
    @filemtime(MODX_BASE_PATH . 'assets/components/wsnotify/client/js/main.js') ?: 0,
    @filemtime(MODX_BASE_PATH . 'assets/components/wsnotify/client/js/websocket-client.js') ?: 0
) ?: 1;

// Генерируем HTML
$output = '';

// Подключаем CSS
$output .= '<link rel="stylesheet" href="' . $assetsUrl . 'css/websocket-client.css">' . "\n";

// JS-loader: грузим socket.io → websocket-client → main цепочкой ПОСЛЕ DOMContentLoaded.
// Зачем: при недоступном wsnotify-сервере синхронные <script src> вешали страницу
// на 10+ сек до ERR_CONNECTION. defer не спасает — DOMContentLoaded ждёт defer-скрипты.
// Дин. загрузка через createElement не блокирует DOMContentLoaded вовсе.
// После успеха диспатчим CustomEvent("wsnotify:ready") — на него можно подписываться
// в модулях (Lusya/Smena/etc) для отложенной подписки на каналы.
$output .= '<script>' . "\n";
// '{' → '{ ' (пробел): шаблоны рендерятся Fenom, а вывод сниппета прогоняется
// через Fenom повторно; компактный JSON ({"url":...}) Fenom принимает за тег и
// падает. Пробел после '{' делает его не-тегом для Fenom, но валидным JS.
$output .= 'window.wsnotifyConfig = ' . str_replace('{', '{ ', json_encode($config, JSON_UNESCAPED_UNICODE)) . ';' . "\n";
$output .= <<<JS
(function(){
    function load(src){
        return new Promise(function(resolve){
            var s = document.createElement("script");
            s.src = src;
            s.onload = function(){ resolve(true); };
            s.onerror = function(){ console.warn("[WSNotify] script failed:", src); resolve(false); };
            document.head.appendChild(s);
        });
    }
    function bootstrap(){
        load("{$websocketUrl}/socket.io/socket.io.js").then(function(ok){
            if(!ok) return;
            load("{$assetsUrl}js/websocket-client.js?v={$cliVer}").then(function(ok){
                if(!ok) return;
                load("{$assetsUrl}js/main.js?v={$cliVer}").then(function(ok){
                    if(!ok) return;

JS;

if ($autoConnect) {
    $output .= '                    if(typeof initWSNotify === "function"){' . "\n";
    $output .= '                        initWSNotify(window.wsnotifyConfig);' . "\n";
    $output .= '                    }' . "\n";
}

$output .= <<<JS
                    document.dispatchEvent(new CustomEvent("wsnotify:ready"));
                });
            });
        });
    }
    if(document.readyState === "loading"){
        document.addEventListener("DOMContentLoaded", bootstrap);
    } else {
        bootstrap();
    }
})();
JS;
$output .= "\n</script>\n";

return $output;
