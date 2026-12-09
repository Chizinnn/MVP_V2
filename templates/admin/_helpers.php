<?php
/**
 * Shared view helpers for Back Office templates.
 */

if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

function csrfField()
{
    global $csrfToken;
    return '<input type="hidden" name="csrf" value="' . e($csrfToken) . '">';
}

function returnField($url = null)
{
    $url = $url ?? ('admin.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    return '<input type="hidden" name="return" value="' . e($url) . '">';
}

function money($amount, $decimals = 2)
{
    return '£' . number_format((float)$amount, $decimals);
}

function shortDateTime($value)
{
    if (empty($value)) {
        return '—';
    }
    $ts = strtotime((string)$value);
    return $ts ? date('d M Y · H:i', $ts) : (string)$value;
}

function shortDate($value)
{
    if (empty($value)) {
        return '—';
    }
    $ts = strtotime((string)$value);
    return $ts ? date('d M Y', $ts) : (string)$value;
}

/**
 * Return Tailwind badge HTML for booking, enquiry, vehicle, driver, or staff status.
 *
 * @param string $status
 * @return string
 */
function statusBadge($status)
{
    $map = [
        'CONFIRMED' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'COMPLETED' => 'bg-sky-50 text-sky-800 border-sky-200',
        'PENDING_PAYMENT' => 'bg-amber-50 text-amber-900 border-amber-300',
        'CANCELLED' => 'bg-rose-50 text-rose-800 border-rose-200',
        'EXPIRED' => 'bg-slate-100 text-slate-600 border-slate-200',
        'Open' => 'bg-amber-50 text-amber-900 border-amber-300',
        'In Progress' => 'bg-sky-50 text-sky-800 border-sky-200',
        'Resolved' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'Available' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'Maintenance' => 'bg-amber-50 text-amber-900 border-amber-300',
        'Deactivated' => 'bg-slate-100 text-slate-600 border-slate-300',
        'En-route' => 'bg-amber-50 text-amber-900 border-amber-300',
        'Busy' => 'bg-rose-50 text-rose-800 border-rose-200',
        'Off-duty' => 'bg-slate-100 text-slate-600 border-slate-300',
        'Suspended' => 'bg-rose-50 text-rose-800 border-rose-200',
        'Active' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'Gold' => 'bg-amber-100 text-amber-900 border-amber-300',
        'Silver' => 'bg-slate-100 text-slate-700 border-slate-300',
        'Bronze' => 'bg-orange-50 text-orange-800 border-orange-200',
        'High' => 'bg-rose-600 text-white border-rose-600',
        'ONLINE' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'CALL_CENTRE' => 'bg-violet-50 text-violet-800 border-violet-200',
        'IN_PERSON' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
    ];
    $labels = ['PENDING_PAYMENT' => 'Pending Payment', 'CALL_CENTRE' => 'Call Centre', 'IN_PERSON' => 'In Person', 'ONLINE' => 'Online'];
    $cls = $map[$status] ?? 'bg-slate-100 text-slate-700 border-slate-200';
    $label = $labels[$status] ?? ucwords(strtolower(str_replace('_', ' ', (string)$status)));
    if (in_array($status, ['Open', 'In Progress', 'Resolved', 'Available', 'Maintenance', 'Deactivated', 'En-route', 'Busy', 'Off-duty', 'Suspended', 'Active', 'Gold', 'Silver', 'Bronze', 'High'], true)) {
        $label = $status;
    }
    return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full border text-[11px] font-mono font-bold whitespace-nowrap ' . $cls . '">' . e($label) . '</span>';
}

/**
 * Render an MOT / TFL expiry badge (red when expired, amber within 30 days).
 *
 * @param string|null $date
 * @param int         $daysLeft
 * @return string
 */
function expiryBadge($date, $daysLeft)
{
    if (empty($date)) {
        return '<span class="text-xs text-slate-400">Not set</span>';
    }
    $days = (int)$daysLeft;
    if ($days < 0) {
        return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-600 text-white text-[11px] font-mono font-bold">Expired ' . e(shortDate($date)) . '</span>';
    }
    if ($days <= 30) {
        return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-100 border border-amber-300 text-amber-900 text-[11px] font-mono font-bold">' . e(shortDate($date)) . ' · ' . $days . 'd left</span>';
    }
    return '<span class="text-xs font-mono text-slate-600">' . e(shortDate($date)) . '</span>';
}

function initials($name)
{
    $parts = preg_split('/\s+/', trim((string)$name));
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $out .= strtoupper(substr($p, 0, 1));
    }
    return $out ?: 'E';
}

function svgIcon($path, $class = 'w-5 h-5')
{
    return '<svg class="' . e($class) . '" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="' . e($path) . '"/></svg>';
}
