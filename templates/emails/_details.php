<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;margin:16px 0;font-size:14px;">
<?php
$rows = [
  'Reference' => $b['ref'],
  'Date'      => date_label($b['booking_date']) . (!empty($b['short_notice']) ? ' (short notice)' : ''),
  'Start time'=> time_label($b['start_time']) . ' (about ' . site('booking.job_hours') . ' hours)',
  'Name'      => $b['customer_name'],
  'Phone'     => Booking::displayPhone($b['customer_phone']),
  'Email'     => $b['customer_email'] ?: '-',
  'Location'  => $b['address'] . ', ' . $b['district'],
  'Wall area' => $b['area_sqft'] !== null ? rtrim(rtrim((string) $b['area_sqft'], '0'), '.') . ' sq ft (printing estimate ' . rupees((int) $b['estimate_lkr']) . ', plus transport)' : 'Not given',
  'Notes'     => $b['notes'] ?: '-',
];
if ($b['transport_lkr'] !== null && in_array($b['status'], ['confirmed', 'completed'], true)) {
    $rows['Transport'] = rupees((int) $b['transport_lkr']);
    if (($total = Booking::total($b)) !== null) {
        $rows['Estimated total'] = rupees($total) . ' (printing + transport)';
    }
}
foreach ($rows as $label => $value): ?>
<tr><td style="padding:7px 0;border-bottom:1px solid #E2E8EE;color:#56636E;width:34%;vertical-align:top;"><?= e($label) ?></td>
<td style="padding:7px 0;border-bottom:1px solid #E2E8EE;font-weight:bold;"><?= nl2br(e((string) $value)) ?></td></tr>
<?php endforeach; ?>
</table>
