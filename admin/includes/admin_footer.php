<?php /** Pied de page admin */ ?>
  </div><!-- /.admin-content -->
</div><!-- /.admin-main -->
</div><!-- /.admin-layout -->
<script>
// Confirmations suppression
document.querySelectorAll('[data-confirm]').forEach(btn => {
  btn.addEventListener('click', e => {
    if (!confirm(btn.dataset.confirm || 'Confirmer cette action ?')) e.preventDefault();
  });
});
</script>
</body>
</html>
<?php ob_end_flush(); ?>
