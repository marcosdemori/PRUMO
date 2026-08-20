<?php if(app()->environment('local')): ?>
<script>
if ('serviceWorker' in navigator) {
  window.addEventListener('load', async () => {
    try {
      const registrations = await navigator.serviceWorker.getRegistrations();
      await Promise.all(registrations.map(registration => registration.unregister()));
      if ('caches' in window) {
        const keys = await caches.keys();
        await Promise.all(keys.filter(key => key.startsWith('prumo-shell-')).map(key => caches.delete(key)));
      }
    } catch (_) {}
  });
}
</script>
<?php else: ?>
<script>
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => navigator.serviceWorker.register('<?php echo e(asset("service-worker.js")); ?>', {updateViaCache:'none'}).catch(()=>{}));
}
</script>
<?php endif; ?>
<?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views/partials/service-worker.blade.php ENDPATH**/ ?>