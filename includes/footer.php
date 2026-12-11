<?php
/**
 * Penutup halaman: menutup layout ruang kerja, modal bersama (<dialog>), dan script.
 */
?>
<?php if (!empty($isWorkspace)): ?>
    </div><!-- /.workspace-content -->
  </main><!-- /.workspace-main -->
</div><!-- /.app-shell -->
<?php endif; ?>

<dialog class="modal" id="appModal" aria-labelledby="appModalTitle">
  <button type="button" class="btn-icon modal-close" onclick="closeAppModal()" aria-label="Tutup"><?= icon('x', 20) ?></button>
  <div class="modal-head">
    <h2 id="appModalTitle">Detail</h2>
  </div>
  <div class="modal-body" id="appModalBody"></div>
</dialog>

<script src="assets/js/app.js"></script>
</body>
</html>
