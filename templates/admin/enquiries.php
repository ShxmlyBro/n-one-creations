<?php $tabs = ['new' => 'New', 'replied' => 'Replied', 'closed' => 'Closed', 'all' => 'All']; ?>
<nav class="tabs" aria-label="Filter messages">
  <?php foreach ($tabs as $k => $label): ?><a href="/admin/enquiries?status=<?= $k ?>"<?= $status === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach; ?>
</nav>
<?php if (!$enquiries): ?>
  <p class="muted empty">No messages here.</p>
<?php else: ?>
<div class="table-wrap">
  <table class="data-table">
    <thead><tr><th scope="col">Received</th><th scope="col">From</th><th scope="col">Topic</th><th scope="col">Message</th><th scope="col">Status</th></tr></thead>
    <tbody>
    <?php foreach ($enquiries as $q): ?>
      <tr>
        <td><a href="/admin/enquiries/<?= (int) $q['id'] ?>"><strong><?= e(date('j M', strtotime($q['created_at']))) ?></strong></a><br><small><?= e(date('g:i a', strtotime($q['created_at']))) ?></small></td>
        <td><?= e($q['name']) ?><br><small><?= e($q['phone'] ? Booking::displayPhone($q['phone']) : (string) $q['email']) ?></small></td>
        <td><?= e(Enquiry::TOPICS[$q['topic']] ?? $q['topic']) ?></td>
        <td><a href="/admin/enquiries/<?= (int) $q['id'] ?>"><?= e(mb_strimwidth($q['message'], 0, 90, '...')) ?></a></td>
        <td><span class="badge badge-msg-<?= e($q['status']) ?>"><?= e(Enquiry::STATUSES[$q['status']]) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
