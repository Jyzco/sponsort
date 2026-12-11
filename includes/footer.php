<?php
/**
 * Reusable SponSort Footer & Modal Root
 */
?>
<?php if (!empty($isWorkspace)): ?>
    </div><!-- /.workspace-content -->
  </main><!-- /.workspace-main -->
</div><!-- /.app-shell -->
<?php endif; ?>

<div class="modal-backdrop hidden" id="appModal" role="dialog" aria-modal="true">
  <div class="modal-card">
    <div class="modal-head">
      <h3 id="appModalTitle">Detail</h3>
      <button type="button" class="btn-icon" onclick="closeAppModal()" aria-label="Tutup">&times;</button>
    </div>
    <div class="modal-body" id="appModalBody"></div>
  </div>
</div>

<script src="assets/js/app.js"></script>
</body>
</html>
