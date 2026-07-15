<?php

///////////////////////// Me@MahfuzReham.Com /////////////////////////
//                                                                    //
//                MD Mahfuz Reham - www.MahfuzReham.Com              //
//     Nameserver Info Sidebar Hook - Updated for latest WHMCS       //
//              UI-optimized: card layout + copy buttons             //
//                                                                    //
////////////////////////////////////////////////////////////////////////

use WHMCS\View\Menu\Item as MenuItem;
use Illuminate\Database\Capsule\Manager as Capsule;

add_hook('ClientAreaSecondarySidebar', 1, function (MenuItem $secondarySidebar) {

    // Only run on an actual service context - avoids fatal errors on
    // pages where no service is loaded
    $service = Menu::context('service');
    if (empty($service) || empty($service->server)) {
        return;
    }

    $username = (string) $service->username;
    $serverId = (int) $service->server;

    if ($username === '') {
        return;
    }

    $server = Capsule::table('tblservers')
        ->where('id', $serverId)
        ->select('hostname', 'ipaddress', 'nameserver1', 'nameserver2', 'nameserver3', 'nameserver4')
        ->first();

    if (!$server) {
        return;
    }

    // Build the ordered list of rows to display
    $rows = [];
    if (!empty($server->hostname))    $rows[] = ['Hostname', $server->hostname, 'fa-server'];
    if (!empty($server->ipaddress))   $rows[] = ['IP Address', $server->ipaddress, 'fa-network-wired'];
    if (!empty($server->nameserver1)) $rows[] = ['Nameserver 1', $server->nameserver1, 'fa-globe'];
    if (!empty($server->nameserver2)) $rows[] = ['Nameserver 2', $server->nameserver2, 'fa-globe'];
    if (!empty($server->nameserver3)) $rows[] = ['Nameserver 3', $server->nameserver3, 'fa-globe'];
    if (!empty($server->nameserver4)) $rows[] = ['Nameserver 4', $server->nameserver4, 'fa-globe'];

    if (empty($rows)) {
        return;
    }

    $html = '<div class="ns-info-card">';
    foreach ($rows as [$label, $value, $icon]) {
        $safeValue = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        $jsValue   = json_encode($value); // safe for embedding inside single-quoted onclick
        $html .= '<div class="ns-info-row">'
               . '<span class="ns-label"><i class="fa ' . $icon . '"></i>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>'
               . '<span class="ns-value">' . $safeValue . '</span>'
               . '<i class="fa fa-copy ns-copy-btn" title="Copy" onclick=\'nsCopyValue(this, ' . $jsValue . ')\'></i>'
               . '</div>';
    }
    $html .= '</div>';

    $secondarySidebar->addChild('credentials', [
        'label' => 'Nameservers Information',
        'uri'   => '#',
        'icon'  => 'fa-desktop',
    ]);

    $credentialPanel = $secondarySidebar->getChild('credentials');
    $credentialPanel->moveToBack();

    $credentialPanel->addChild('ns-info-block', [
        'label' => $html,
        'order' => 1,
    ]);
});

// Injects the CSS + copy-to-clipboard JS needed for the card above.
// Kept in the same file so installation is still just one upload.
add_hook('ClientAreaFooterOutput', 1, function ($vars) {
    return <<<HTML
<style>
.ns-info-card {
    padding: 4px 2px;
}
.ns-info-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 6px 0;
    border-bottom: 1px solid rgba(0,0,0,0.06);
    font-size: 12.5px;
}
.ns-info-row:last-child {
    border-bottom: none;
}
.ns-label {
    color: #6c757d;
    white-space: nowrap;
    flex: 0 0 auto;
}
.ns-label i {
    margin-right: 6px;
    width: 14px;
    text-align: center;
}
.ns-value {
    font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
    flex: 1 1 auto;
    text-align: right;
    word-break: break-all;
    color: #212529;
}
.ns-copy-btn {
    flex: 0 0 auto;
    cursor: pointer;
    color: #0d6efd;
    opacity: 0.55;
    transition: opacity 0.15s ease, transform 0.15s ease;
}
.ns-copy-btn:hover {
    opacity: 1;
    transform: scale(1.1);
}
.ns-copy-btn.ns-copied {
    color: #198754;
}
</style>
<script>
function nsCopyValue(el, text) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function () {
            nsFlashCopied(el);
        });
    } else {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
        nsFlashCopied(el);
    }
}
function nsFlashCopied(el) {
    el.classList.remove('fa-copy');
    el.classList.add('fa-check', 'ns-copied');
    setTimeout(function () {
        el.classList.remove('fa-check', 'ns-copied');
        el.classList.add('fa-copy');
    }, 1200);
}
</script>
HTML;
});
